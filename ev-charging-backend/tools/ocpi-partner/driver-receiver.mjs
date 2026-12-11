import { readFileSync, renameSync, writeFileSync } from 'node:fs';
import { isDeepStrictEqual } from 'node:util';

const uuid = '[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}';
const sessionPath = new RegExp(`^/ocpi/2\\.2\\.1/sessions/MY/FYP/(${uuid})$`);
const cdrPath = new RegExp(`^/ocpi/2\\.2\\.1/cdrs/(${uuid})$`);
const cdrCollection = '/ocpi/2.2.1/cdrs';
const amount = value => Number.isFinite(value) && value >= 0;
const time = value => typeof value === 'string' ? Date.parse(value) : NaN;
const referenceFields = ['country_code', 'party_id', 'authorization_reference', 'start_date_time', 'auth_method', 'currency'];
const sameStart = (a, b) => referenceFields.every(key => a[key] === b[key])
  && isDeepStrictEqual(a.cdr_token, b.cdr_token);

export async function readDriverPayload(req, limit = 32768) {
  const chunks = [];
  let size = 0;
  for await (const chunk of req) {
    size += chunk.length;
    if (size > limit) throw new Error('Request too large');
    chunks.push(chunk);
  }
  return JSON.parse(Buffer.concat(chunks).toString('utf8') || 'null');
}

export function driverReceiver(file, origin) {
  let state;
  try { state = JSON.parse(readFileSync(file, 'utf8')); }
  catch (error) {
    if (error.code !== 'ENOENT') throw error;
    state = { sessions: {}, cdrs: {} };
  }
  const save = (type, id, value) => {
    const next = { ...state, [type]: { ...state[type], [id]: value } };
    writeFileSync(`${file}.tmp`, JSON.stringify(next, null, 2), { mode: 0o600 });
    renameSync(`${file}.tmp`, file);
    state = next;
  };
  const validIdentity = payload => payload?.country_code === 'MY' && payload.party_id === 'FYP'
    && payload.cdr_token?.country_code === 'MY' && payload.cdr_token.party_id === 'DRV'
    && payload.cdr_token.uid === 'FYP-DEMO-RFID' && payload.cdr_token.type === 'RFID'
    && payload.cdr_token.contract_id === 'MY-DRV-DEMO'
    && payload.auth_method === 'AUTH_REQUEST' && payload.currency === 'MYR'
    && typeof payload.authorization_reference === 'string' && /^[\x21-\x7E]{1,36}$/.test(payload.authorization_reference)
    && Number.isFinite(time(payload.start_date_time)) && time(payload.last_updated) >= time(payload.start_date_time);

  return async function handle(req, reply, path) {
    const sid = sessionPath.exec(path)?.[1], cid = cdrPath.exec(path)?.[1];
    if (!sid && !cid && path !== cdrCollection) return false;
    const respond = (...args) => { reply(...args); return true; };
    if (req.method === 'GET' && (sid || cid)) {
      const session = state.sessions[sid];
      const value = sid ? session?.completed ?? session?.active : state.cdrs[cid];
      return value ? respond(200, value) : respond(404, undefined, 2003, 'Unknown record');
    }
    if (!(sid && req.method === 'PUT') && !(path === cdrCollection && req.method === 'POST')) {
      return respond(405, undefined, 2000, 'Unsupported method');
    }
    let payload;
    try { payload = await readDriverPayload(req); }
    catch { return respond(400, undefined, 2001, 'Invalid record payload'); }
    if (!validIdentity(payload)) return respond(400, undefined, 2001, 'Invalid sender or driver identity');
    try {
      if (sid) {
        const prior = state.sessions[sid];
        const active = payload.status === 'ACTIVE';
        if (payload.id !== sid || !['ACTIVE', 'COMPLETED'].includes(payload.status)
          || payload.location_id !== 'FYP-DEMO-STATION' || payload.evse_uid !== 'FYP-DEMO-EVSE'
          || payload.connector_id !== '1' || !amount(payload.kwh)
          || (active ? payload.kwh !== 0 : (!prior?.active || !sameStart(prior.active, payload)
            || !(time(payload.end_date_time) > time(payload.start_date_time))
            || time(payload.last_updated) < time(payload.end_date_time)
            || !amount(payload.total_cost?.excl_vat) || !amount(payload.total_cost?.incl_vat)))) {
          return respond(400, undefined, 2001, 'Invalid session transition');
        }
        const stage = active ? 'active' : 'completed';
        if (prior?.[stage]) {
          return isDeepStrictEqual(prior[stage], payload) ? respond(200) : respond(409, undefined, 2001, 'Session snapshot changed');
        }
        save('sessions', sid, { ...prior, [stage]: payload });
        console.log(`MY-DRV received ${payload.status} session ${sid}`);
        return respond(200);
      }

      const id = payload.id;
      const completed = typeof id === 'string' && cdrPath.test(`${cdrCollection}/${id}`) && state.sessions[id]?.completed;
      if (!completed || payload.session_id !== id || !sameStart(completed, payload)
        || payload.end_date_time !== completed.end_date_time || payload.total_energy !== completed.kwh
        || !isDeepStrictEqual(payload.total_cost, completed.total_cost)
        || !isDeepStrictEqual(payload.charging_periods, completed.charging_periods)
        || !Array.isArray(payload.tariffs) || payload.tariffs.length !== 1
        || !amount(payload.total_time)
        || Math.abs(payload.total_time * 3600000 - (time(payload.end_date_time) - time(payload.start_date_time))) > 1
        || payload.cdr_location?.id !== completed.location_id || payload.cdr_location?.evse_uid !== completed.evse_uid
        || payload.cdr_location?.connector_id !== completed.connector_id) {
        return respond(400, undefined, 2001, 'CDR does not match the completed session');
      }
      const existing = state.cdrs[id];
      if (existing && !isDeepStrictEqual(existing, payload)) return respond(409, undefined, 2001, 'CDR is immutable');
      if (!existing) {
        save('cdrs', id, payload);
        console.log(`MY-DRV received final CDR ${id}`);
      }
      return respond(201, undefined, 1000, 'Success', { Location: `${origin}${cdrCollection}/${id}` });
    } catch (error) {
      console.error(`Could not save driver record (${error.code || 'error'}).`);
      return respond(500, undefined, 3000, 'Could not save the demo record');
    }
  };
}
