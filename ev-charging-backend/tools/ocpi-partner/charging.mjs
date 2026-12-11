import { readFileSync, writeFileSync, existsSync } from 'node:fs';
import { randomUUID } from 'node:crypto';
import { buildCdr } from './billing.mjs';
import { simulatedSessionReading } from './session-reading.mjs';

// Persistent fictional sessions; energy is generated from elapsed time, never from hardware.
export function chargingSimulator(root, backendOrigin, callback, clock = () => Date.now()) {
  const file = `${root}.local/ocpi-simulator-charging.json`;
  const state = existsSync(file) ? JSON.parse(readFileSync(file, 'utf8')) : { sessions: [], jobs: [] };
  state.targets ??= {};
  const save = () => writeFileSync(file, JSON.stringify(state, null, 2), { mode: 0o600 });
  const scenario = () => {
    const path = `${root}.local/ocpi-charging-scenario.json`;
    return existsSync(path) ? JSON.parse(readFileSync(path, 'utf8')) : {};
  };
  const stamp = () => new Date(clock()).toISOString();
  function finish(s, requestedEnd = clock()) {
    if (s.data.status === 'COMPLETED') return;
    const targetEnd = Number.isFinite(s.energyLimit) ? Date.parse(s.data.start_date_time) + Math.ceil(s.energyLimit / s.power * 3600000) : Infinity;
    s.data.kwh = energy(s);
    s.data.end_date_time = new Date(Math.min(requestedEnd, targetEnd)).toISOString();
    s.data.status = 'COMPLETED'; s.data.last_updated = stamp();
    try { s.cdr = buildCdr(s); } catch { s.billingError = 'Unsupported demo tariff or missing billing snapshot'; }
  }
  function settle() {
    let changed = false;
    for (const job of state.jobs) {
      if (job.applied || Date.parse(job.due) > clock()) continue;
      const s = state.sessions.find(s => s.data.id === job.session);
      if (job.result === 'ACCEPTED') {
        if (job.type === 'START_SESSION') {
          s.data.status = 'ACTIVE'; s.data.start_date_time = stamp();
        } else if (s.data.status !== 'COMPLETED') {
          finish(s);
        }
      } else if (job.type === 'START_SESSION') {
        s.failed = true; // No session started; report failure only through CommandResult.
      }
      s.data.last_updated = stamp(); job.applied = true; changed = true;
    }
    for (const s of state.sessions) {
      if (!s.failed && s.data.status === 'ACTIVE' && Number.isFinite(s.energyLimit)
        && clock() >= Date.parse(s.data.start_date_time) + Math.ceil(s.energyLimit / s.power * 3600000)) {
        finish(s); changed = true;
      }
    }
    if (changed) save();
  }
  function energy(s) {
    if (s.data.status !== 'ACTIVE') return s.data.kwh;
    return Number(Math.min(s.energyLimit ?? Infinity, Math.max(0, clock() - Date.parse(s.data.start_date_time)) / 3600000 * s.power).toFixed(6));
  }
  function wire(s) {
    return simulatedSessionReading(s, clock());
  }
  let delivering = false;
  const timer = setInterval(async () => {
    if (delivering) return;
    delivering = true;
    try {
      settle();
      if (scenario().dropCallbacks) return;
      for (const job of state.jobs.filter(j => j.applied && !j.delivered && (j.attempts || 0) < 3)) {
        job.attempts = (job.attempts || 0) + 1;
        try { await callback(job.url, { result: job.result }); job.delivered = true; }
        catch { /* Session polling remains available if callback delivery fails. */ }
        save();
      }
    } catch { /* Invalid scenario leaves saved state unchanged. */ }
    finally { delivering = false; }
  }, 1000);
  timer.unref();

  const busy = (location, evse) => state.sessions.some(s => !s.failed && s.data.status !== 'COMPLETED' && s.data.location_id === location && s.data.evse_uid === evse);
  function decorate(catalog) {
    settle();
    for (const location of catalog.locations) for (const evse of location.evses) {
      if (busy(location.id, evse.uid)) evse.status = 'CHARGING';
    }
    return catalog;
  }
  async function handle(req, reply, path, origin) {
    if (path === '/simulation/charging-targets') {
      // server.mjs authenticates this private loopback setup route before dispatch.
      if (req.method !== 'POST') { reply(405, undefined, 2000, 'Unsupported method'); return true; }
      try {
        let raw = '';
        for await (const chunk of req) { raw += chunk; if (raw.length > 4096) throw Error('Too large'); }
        const body = JSON.parse(raw), id = body.authorization_reference;
        if (!/^[a-f0-9-]{36}$/.test(id || '') || !Number.isFinite(body.energy_kwh) || body.energy_kwh <= 0 || body.energy_kwh > 10000) throw Error('Invalid target');
        const existing = state.sessions.find(s => s.data.authorization_reference === id);
        if (existing) {
          if (Number.isFinite(existing.energyLimit) && Math.abs(existing.energyLimit - body.energy_kwh) > 0.000001) {
            reply(409, undefined, 2001, 'Target is already fixed'); return true;
          }
          // Upgrade legacy running demos without reducing already delivered/metered energy.
          existing.energyLimit ??= Math.max(body.energy_kwh, energy(existing)); save(); settle();
          reply(200, { configured: true }); return true;
        }
        if (state.targets[id] && state.targets[id].energy !== body.energy_kwh) {
          reply(409, undefined, 2001, 'Target is already fixed'); return true;
        }
        for (const [key, value] of Object.entries(state.targets)) if (clock() - value.created > 3600000) delete state.targets[key];
        if (Object.keys(state.targets).length >= 1000) throw Error('Too many pending targets');
        state.targets[id] = { energy: body.energy_kwh, created: clock() }; save();
        reply(200, { configured: true });
      } catch { reply(400, undefined, 2001, 'Invalid simulation target'); }
      return true;
    }
    if (!path.startsWith('/ocpi/2.2.1/commands/') && !['/ocpi/2.2.1/sessions', '/ocpi/2.2.1/cdrs'].includes(path)) return false;
    try {
      const config = scenario();
      if (config.offline) { reply(503, undefined, 3000, 'Simulated charging service unavailable'); return true; }
      settle();
      if (['/ocpi/2.2.1/sessions', '/ocpi/2.2.1/cdrs'].includes(path)) {
        const cdrs = path.endsWith('/cdrs');
        if (cdrs && config.cdrOffline) { reply(503, undefined, 3000, 'Demo billing unavailable'); return true; }
        if (req.method !== 'GET') { reply(405, undefined, 2000, 'Unsupported method'); return true; }
        const url = new URL(req.url, origin);
        const from = url.searchParams.get('date_from'), to = url.searchParams.get('date_to');
        const offset = Number(url.searchParams.get('offset') || 0), limit = Math.min(Number(url.searchParams.get('limit') || 100), 100);
        if ((from && !Number.isFinite(Date.parse(from))) || (to && !Number.isFinite(Date.parse(to))) || !Number.isInteger(offset) || offset < 0 || !Number.isInteger(limit) || limit < 1) {
          reply(400, undefined, 2001, 'Invalid pagination'); return true;
        }
        const records = cdrs ? (config.withholdCdr ? [] : state.sessions.filter(s => s.cdr).map(s => s.cdr)) : state.sessions.filter(s => !s.failed).map(wire);
        const sessions = records.filter(s => (!from || Date.parse(s.last_updated) >= Date.parse(from)) && (!to || Date.parse(s.last_updated) < Date.parse(to)));
        const headers = { 'X-Total-Count': String(sessions.length), 'X-Limit': String(limit) };
        if (offset + limit < sessions.length) { url.searchParams.set('offset', String(offset + limit)); headers.Link = `<${url.href}>; rel="next"`; }
        reply(200, sessions.slice(offset, offset + limit), 1000, 'Success', headers); return true;
      }
      if (req.method !== 'POST') { reply(405, undefined, 2000, 'Unsupported method'); return true; }
      let raw = '';
      for await (const chunk of req) { raw += chunk; if (raw.length > 16384) throw Error('Body too large'); }
      const body = JSON.parse(raw), type = path.split('/').at(-1);
      const callbackUrl = new URL(body.response_url);
      if (callbackUrl.origin !== backendOrigin() || callbackUrl.username || callbackUrl.password || callbackUrl.search || callbackUrl.hash
        || !/^\/ocpi\/2\.2\.1\/commands\/[a-f0-9-]{36}$/.test(callbackUrl.pathname)) throw Error('Invalid callback');
      const acknowledge = result => { reply(200, { result, timeout: 30 }); return true; };
      if (!['START_SESSION', 'STOP_SESSION'].includes(type)) return acknowledge('NOT_SUPPORTED');
      if (state.jobs.some(j => j.url === body.response_url)) return acknowledge('ACCEPTED');
      let session;
      if (type === 'START_SESSION') {
        if (config.rejectStart) return acknowledge('REJECTED');
        const t = body.token;
        if (!t || t.type !== 'APP_USER' || t.country_code !== 'MY' || t.party_id !== 'FYP' || t.valid !== true || t.whitelist !== 'NEVER'
          || typeof t.uid !== 'string' || !t.uid || t.uid.length > 36 || typeof t.contract_id !== 'string' || !t.contract_id
          || !/^[a-f0-9-]{36}$/.test(body.authorization_reference || '')) throw Error('Invalid authorization');
        const existing = state.sessions.find(s => s.data.authorization_reference === body.authorization_reference);
        if (existing) return acknowledge('REJECTED');
        const catalog = JSON.parse(readFileSync(`${root}tools/ocpi-partner/catalog.json`, 'utf8'));
        const catalogScenarioPath = `${root}.local/ocpi-catalog-scenario.json`;
        const catalogScenario = existsSync(catalogScenarioPath) ? JSON.parse(readFileSync(catalogScenarioPath, 'utf8')) : {};
        if (catalogScenario.offline) return acknowledge('REJECTED');
        if (catalogScenario.price !== undefined) catalog.tariffs[0].elements[0].price_components[0].price = catalogScenario.price;
        if (catalogScenario.removeTariff) catalog.tariffs = catalog.tariffs.filter(t => t.id !== catalogScenario.removeTariff);
        if (catalogScenario.status) catalog.locations[0].evses[0].status = catalogScenario.status;
        if (catalogScenario.removeStation) catalog.locations[0].publish = false;
        const location = catalog.locations.find(l => l.id === body.location_id && l.publish);
        const evse = location?.evses.find(e => e.uid === body.evse_uid);
        const connector = evse?.connectors.find(c => c.id === body.connector_id);
        if (!connector || evse.status !== 'AVAILABLE' || busy(location.id, evse.uid)) return acknowledge('REJECTED');
        const tariffs = catalog.tariffs.filter(t => connector.tariff_ids?.includes(t.id));
        session = { power: connector.max_electric_power / 1000,
          ...(state.targets[body.authorization_reference] ? { energyLimit: state.targets[body.authorization_reference].energy } : {}),
          billing: tariffs.length === 1 ? { location, evse, connector, tariff: tariffs[0] } : null, data: {
          country_code: 'MY', party_id: 'SIM', id: randomUUID(), start_date_time: stamp(), kwh: 0,
          cdr_token: { country_code: t.country_code, party_id: t.party_id, uid: t.uid, type: t.type, contract_id: t.contract_id },
          auth_method: 'COMMAND', authorization_reference: body.authorization_reference,
          location_id: location.id, evse_uid: evse.uid, connector_id: connector.id, currency: 'MYR', status: 'PENDING', last_updated: stamp(),
        } };
        state.sessions.push(session);
        delete state.targets[body.authorization_reference];
      } else {
        if (config.rejectStop) return acknowledge('REJECTED');
        session = state.sessions.find(s => !s.failed && s.data.id === body.session_id);
        if (!session) return acknowledge('UNKNOWN_SESSION');
        if (session.data.status === 'PENDING') return acknowledge('REJECTED');
      }
      // Normal demo stops settle now, so the next checkout read can retrieve its
      // verified completed session and CDR immediately. Delay remains opt-in for tests.
      const stopDelay = Number.isInteger(config.stopDelayMs) && config.stopDelayMs >= 0 && config.stopDelayMs <= 30000 ? config.stopDelayMs : 0;
      state.jobs.push({ type, url: body.response_url, session: session.data.id,
        due: new Date(clock() + (type === 'STOP_SESSION' ? stopDelay : 1200)).toISOString(), result: (type === 'START_SESSION' ? config.failStart : config.failStop) ? 'FAILED' : 'ACCEPTED' });
      save();
      if (type === 'STOP_SESSION') settle();
      return acknowledge('ACCEPTED');
    } catch { reply(400, undefined, 2001, 'Invalid simulator charging request'); return true; }
  }
  return { handle, decorate, close: () => clearInterval(timer) };
}
