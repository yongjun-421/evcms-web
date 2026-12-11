// Fictional, loopback-only OCPI partner. No packages or real provider credentials.
import http from 'node:http';
import { randomBytes, randomUUID, timingSafeEqual } from 'node:crypto';
import { readFileSync, writeFileSync, existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import assert from 'node:assert/strict';
import { chargingSimulator } from './charging.mjs';
import { driverReceiver, readDriverPayload } from './driver-receiver.mjs';

const root = fileURLToPath(new URL('../../', import.meta.url));
const driverProvider = process.argv.includes('--driver-provider');
const port = driverProvider ? 9001 : 9000;
const stateFile = `${root}.local/${driverProvider ? 'ocpi-driver-state' : 'ocpi-simulator-state'}.json`;
const bootstrapFile = `${root}.local/${driverProvider ? 'ocpi-driver-bootstrap' : 'ocpi-demo-bootstrap'}.json`;
const origin = `http://127.0.0.1:${port}`;
const driverRecords = driverProvider ? driverReceiver(`${root}.local/ocpi-driver-received.json`, origin) : null;
const roles = [driverProvider
  ? { role: 'EMSP', country_code: 'MY', party_id: 'DRV', business_details: { name: 'FYP Simulated Driver Provider' } }
  : { role: 'CPO', country_code: 'MY', party_id: 'SIM', business_details: { name: 'FYP Simulated Charging Network' } }];
const driverTokenUpdatedAt = new Date().toISOString();
let state = existsSync(stateFile) ? JSON.parse(readFileSync(stateFile, 'utf8')) : {};
let callbackCount = 0;
let catalogSignature = '';
let catalogTimestamp = new Date().toISOString();
const save = () => writeFileSync(stateFile, JSON.stringify(state, null, 2), { mode: 0o600 });
const secret = () => randomBytes(24).toString('hex');
const header = token => `Token ${Buffer.from(token).toString('base64')}`;
const matches = value => {
  const expected = Buffer.from(header(state.incomingToken || ''));
  const supplied = Buffer.from(value || '');
  return !!state.incomingToken && expected.length === supplied.length && timingSafeEqual(expected, supplied);
};
const envelope = (data, status_code = 1000, status_message = 'Success') => ({
  ...(data === undefined ? {} : { data }), status_code, status_message, timestamp: new Date().toISOString(),
});
const charging = driverProvider ? null : chargingSimulator(root, () => state.backendOrigin, async (url, data) => {
  successful(await request(url, state.outgoingToken, 'POST', data));
});
const server = http.createServer(async (req, res) => {
  const reply = (status, data, code = 1000, message = 'Success', headers = {}) => {
    res.writeHead(status, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store', ...headers });
    res.end(JSON.stringify(envelope(data, code, message)));
  };
  if (!matches(req.headers.authorization)) return reply(401, undefined, 2000, 'Invalid credentials');
  const url = new URL(req.url, origin);
  const path = url.pathname;
  if (driverProvider && req.method === 'POST' && path.startsWith('/ocpi/2.2.1/tokens/')) {
    const match = /^\/ocpi\/2\.2\.1\/tokens\/([a-zA-Z0-9_-]{1,36})\/authorize$/.exec(path);
    const uid = match?.[1].toUpperCase();
    if (!uid || !['FYP-DEMO-RFID', 'FYP-BLOCKED-RFID'].includes(uid) || (url.searchParams.get('type') ?? 'RFID') !== 'RFID') {
      return reply(404, undefined, 2004, 'Unknown token');
    }
    let location;
    try {
      location = await readDriverPayload(req, 2048);
    } catch {
      return reply(400, undefined, 2001, 'Invalid location reference');
    }
    if (!location?.location_id || !Array.isArray(location.evse_uids)) {
      return reply(200, undefined, 2002, 'A location and EVSE are required for this demo');
    }
    const valid = uid === 'FYP-DEMO-RFID';
    const token = {
      country_code: 'MY', party_id: 'DRV', uid, type: 'RFID', contract_id: 'MY-DRV-DEMO',
      issuer: 'FYP Simulated Driver Provider', valid, whitelist: 'NEVER', last_updated: driverTokenUpdatedAt,
    };
    if (!valid) return reply(200, { allowed: 'BLOCKED', token });
    if (location.location_id !== 'FYP-DEMO-STATION' || !location.evse_uids.includes('FYP-DEMO-EVSE')) {
      return reply(200, { allowed: 'NOT_ALLOWED', token });
    }
    return reply(200, { allowed: 'ALLOWED', token, authorization_reference: randomUUID(),
      location: { location_id: 'FYP-DEMO-STATION', evse_uids: ['FYP-DEMO-EVSE'] } });
  }
  if (driverRecords && await driverRecords(req, reply, path)) return;
  if (charging && await charging.handle(req, reply, path, origin)) return;
  if (req.method !== 'GET') return reply(405, undefined, 2000, 'Simulator supports discovery and credential retrieval only');
  if (path === '/ocpi/versions') {
    callbackCount++;
    return reply(200, [{ version: '2.2.1', url: `${origin}/ocpi/2.2.1` }]);
  }
  if (path === '/ocpi/2.2.1') {
    callbackCount++;
    return reply(200, { version: '2.2.1', endpoints: [
      { identifier: 'credentials', role: 'SENDER', url: `${origin}/ocpi/2.2.1/credentials` },
      ...(driverProvider ? [
        { identifier: 'tokens', role: 'SENDER', url: `${origin}/ocpi/2.2.1/tokens` },
        { identifier: 'sessions', role: 'RECEIVER', url: `${origin}/ocpi/2.2.1/sessions` },
        { identifier: 'cdrs', role: 'RECEIVER', url: `${origin}/ocpi/2.2.1/cdrs` },
      ] : [
      { identifier: 'locations', role: 'SENDER', url: `${origin}/ocpi/2.2.1/locations` },
      { identifier: 'tariffs', role: 'SENDER', url: `${origin}/ocpi/2.2.1/tariffs` },
      { identifier: 'commands', role: 'RECEIVER', url: `${origin}/ocpi/2.2.1/commands` },
      { identifier: 'sessions', role: 'SENDER', url: `${origin}/ocpi/2.2.1/sessions` },
      { identifier: 'cdrs', role: 'SENDER', url: `${origin}/ocpi/2.2.1/cdrs` },
      ]),
    ] });
  }
  if (path === '/ocpi/2.2.1/credentials') return reply(200, { token: state.incomingToken, url: `${origin}/ocpi/versions`, roles });
  const catalogMatch = path.match(/^\/ocpi\/2\.2\.1\/(locations|tariffs)(?:\/(.+))?$/);
  if (charging && catalogMatch) {
    try {
      const catalog = JSON.parse(readFileSync(`${root}tools/ocpi-partner/catalog.json`, 'utf8'));
      const scenarioPath = `${root}.local/ocpi-catalog-scenario.json`;
      const scenario = existsSync(scenarioPath) ? JSON.parse(readFileSync(scenarioPath, 'utf8')) : {};
      const signature = JSON.stringify({ catalog, scenario });
      if (signature !== catalogSignature) { catalogTimestamp = new Date().toISOString(); catalogSignature = signature; }
      if (scenario.offline) return reply(503, undefined, 3000, 'Simulated partner unavailable');
      if (scenario.price !== undefined) catalog.tariffs[0].elements[0].price_components[0].price = scenario.price;
      if (scenario.status) catalog.locations[0].evses[0].status = scenario.status;
      if (scenario.removeTariff) catalog.tariffs = catalog.tariffs.filter(t => t.id !== scenario.removeTariff);
      if (scenario.removeStation) catalog.locations[0].evses.forEach(e => { e.status = 'REMOVED'; });
      charging.decorate(catalog);
      // Changing prices/status requires a new source timestamp.
      const updated = scenario.timestamp || new Date().toISOString();
      for (const item of [...catalog.tariffs, ...catalog.locations]) item.last_updated = updated;
      for (const item of catalog.locations) for (const e of item.evses) {
        e.last_updated = updated;
        for (const c of e.connectors) c.last_updated = updated;
      }
      let objects = catalog[catalogMatch[1]];
      if (catalogMatch[2]) {
        if (catalogMatch[1] !== 'locations') return reply(404, undefined, 2003, 'Unknown object');
        const [locationId, evseId, connectorId] = catalogMatch[2].split('/').map(decodeURIComponent);
        let item = objects.find(o => o.id === locationId);
        if (evseId) item = item?.evses.find(e => e.uid === evseId);
        if (connectorId) item = item?.connectors.find(c => c.id === connectorId);
        return item ? reply(200, item) : reply(404, undefined, 2003, 'Unknown object');
      }
      const url = new URL(req.url, origin);
      const from = url.searchParams.get('date_from'), to = url.searchParams.get('date_to');
      if ((from && !Number.isFinite(Date.parse(from))) || (to && !Number.isFinite(Date.parse(to)))) return reply(400, undefined, 2001, 'Invalid date filter');
      if (from) objects = objects.filter(o => Date.parse(o.last_updated) >= Date.parse(from));
      if (to) objects = objects.filter(o => Date.parse(o.last_updated) < Date.parse(to));
      const offset = Number(url.searchParams.get('offset') || 0);
      const requestedLimit = Number(url.searchParams.get('limit') || 1);
      if (!Number.isInteger(offset) || offset < 0 || !Number.isInteger(requestedLimit) || requestedLimit < 1) return reply(400, undefined, 2001, 'Invalid pagination');
      const limit = Math.min(requestedLimit, 1); // Intentionally small pages to exercise real pagination.
      const headers = { 'X-Total-Count': String(objects.length), 'X-Limit': String(limit) };
      if (offset + limit < objects.length) {
        url.searchParams.set('offset', String(offset + limit)); url.searchParams.set('limit', String(limit));
        headers.Link = `<${url.href}>; rel="next"`;
      }
      return reply(200, objects.slice(offset, offset + limit), 1000, 'Success', headers);
    } catch { return reply(500, undefined, 3000, 'Invalid simulator fixture'); }
  }
  return reply(404, undefined, 2000, 'Unknown endpoint');
});

async function request(url, token, method = 'GET', data) {
  // Simulator never sends tokens to arbitrary destinations supplied by another server.
  if (new URL(url).origin !== state.backendOrigin) throw new Error('Unexpected backend origin');
  const response = await fetch(url, {
    method, redirect: 'error', signal: AbortSignal.timeout(20000),
    headers: { Authorization: header(token), ...(data ? { 'Content-Type': 'application/json' } : {}) },
    ...(data ? { body: JSON.stringify(data) } : {}),
  });
  return { http: response.status, body: await response.json() };
}
function successful(result) {
  if (result.http !== 200 || result.body.status_code !== 1000) {
    throw new Error(`OCPI request failed: HTTP ${result.http}, OCPI ${result.body.status_code}`);
  }
  return result.body.data;
}

async function connect() {
  const bootstrap = JSON.parse(readFileSync(bootstrapFile, 'utf8'));
  const backend = new URL(bootstrap.versions_url);
  if (!['127.0.0.1', 'localhost'].includes(backend.hostname) || backend.protocol !== 'http:') {
    throw new Error('This simulator requires a loopback HTTP backend');
  }
  state.backendOrigin = backend.origin;
  let token = state.outgoingToken || bootstrap.token;
  let versionsResponse = await request(bootstrap.versions_url, token);
  if (versionsResponse.http === 401 && state.outgoingToken) {
    token = bootstrap.token;
    versionsResponse = await request(bootstrap.versions_url, token);
  }
  const versions = successful(versionsResponse);
  const version = versions.find(v => v.version === '2.2.1');
  if (!version) throw new Error('Backend does not support OCPI 2.2.1');
  const details = successful(await request(version.url, token));
  const endpoint = details.endpoints.find(e => e.identifier === 'credentials')?.url;
  if (!endpoint) throw new Error('Backend does not advertise credentials');
  if (token === state.outgoingToken) {
    successful(await request(endpoint, token));
    const updated = successful(await request(endpoint, token, 'PUT', { token: state.incomingToken, url: `${origin}/ocpi/versions`, roles }));
    state.outgoingToken = updated.token;
    save();
    console.log(`Existing demo connection updated. ${driverProvider ? 'Tokens' : 'Locations and Tariffs'} endpoints discovered. No credentials printed.`);
    return;
  }
  state.incomingToken = secret();
  save(); // Accept Laravel's discovery callback before sending the registration.
  const payload = { token: state.incomingToken, url: `${origin}/ocpi/versions`, roles };
  const credentials = successful(await request(endpoint, token, 'POST', payload));
  assert.equal(typeof credentials.token, 'string');
  assert.ok(credentials.token.length > 0);
  if (driverProvider) assert.equal(credentials.roles[0]?.role, 'CPO');
  state.outgoingToken = credentials.token;
  save();
  assert.ok(callbackCount >= 2, 'Backend must discover our endpoints before accepting registration');
  assert.equal((await request(bootstrap.versions_url, bootstrap.token)).http, 401, 'Bootstrap token must be invalidated');
  assert.equal((await request(bootstrap.versions_url, 'invalid-token')).http, 401);
  assert.equal((await request(endpoint, state.outgoingToken, 'POST', payload)).http, 405, 'Duplicate registration must be rejected');
  successful(await request(endpoint, state.outgoingToken));

  // Demonstrate rotation without creating a second partner.
  const oldToken = state.outgoingToken;
  state.incomingToken = secret();
  save();
  const rotated = successful(await request(endpoint, oldToken, 'PUT', { ...payload, token: state.incomingToken }));
  state.outgoingToken = rotated.token;
  save();
  assert.notEqual(state.outgoingToken, oldToken);
  assert.equal((await request(bootstrap.versions_url, oldToken)).http, 401);
  successful(await request(endpoint, state.outgoingToken));
  console.log('PASS: discovery, registration, two-way authentication, bootstrap invalidation, invalid-token rejection, duplicate rejection and credential rotation.');
  console.log(driverProvider
    ? 'Connected: MY-DRV (simulated eMSP) <-> MY-FYP (local CPO). Demo RFID: FYP-DEMO-RFID.'
    : 'Connected: MY-SIM (simulated CPO) <-> MY-FYP (local eMSP). Credentials remain in ignored local storage.');
}

server.on('error', error => { console.error(`Simulator could not start: ${error.code || 'error'}`); process.exitCode = 1; });
server.listen(port, '127.0.0.1', async () => {
  console.log(`Fictional OCPI partner listening on ${origin}; no real chargers or payments.`);
  if (process.argv.includes('--connect')) {
    try { await connect(); }
    catch (error) {
      console.error(`Connection check failed: ${error.message}`);
      console.error(`Check Laravel, the migration and ocpi:prepare-demo${driverProvider ? ' --driver-provider' : ''}. A lost registration response may require local re-provisioning.`);
      server.close(); process.exitCode = 1;
    }
  }
});
