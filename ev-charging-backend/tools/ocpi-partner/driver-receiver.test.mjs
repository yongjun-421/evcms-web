import assert from 'node:assert/strict';
import { mkdtempSync, readFileSync, unlinkSync, rmdirSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { Readable } from 'node:stream';
import test from 'node:test';
import { driverReceiver } from './driver-receiver.mjs';

test('MY-DRV keeps both session states and one immutable CDR through retries and restart', async () => {
  const directory = mkdtempSync(join(tmpdir(), 'ocpi-driver-test-'));
  const file = join(directory, 'records.json');
  const origin = 'http://127.0.0.1:9001';
  const id = '12345678-1234-4234-9234-123456789abc';
  const sessions = `/ocpi/2.2.1/sessions/MY/FYP/${id}`;
  const cdrs = '/ocpi/2.2.1/cdrs';
  const active = {
    id, status: 'ACTIVE', country_code: 'MY', party_id: 'FYP', authorization_reference: 'valid-auth-reference',
    auth_method: 'AUTH_REQUEST', currency: 'MYR', cdr_token: {
      country_code: 'MY', party_id: 'DRV', uid: 'FYP-DEMO-RFID', type: 'RFID', contract_id: 'MY-DRV-DEMO',
    },
    start_date_time: '2026-11-11T00:00:00Z', last_updated: '2026-11-11T00:00:00Z',
    location_id: 'FYP-DEMO-STATION', evse_uid: 'FYP-DEMO-EVSE', connector_id: '1', kwh: 0,
  };
  const completed = { ...active, status: 'COMPLETED', kwh: 6, total_cost: { excl_vat: 3.60, incl_vat: 3.82 },
    end_date_time: '2026-11-11T00:30:00Z', last_updated: '2026-11-11T00:30:00Z',
    charging_periods: [{ start_date_time: active.start_date_time, tariff_id: 'example', dimensions: [
      { type: 'ENERGY', volume: 6 }, { type: 'TIME', volume: 0.5 },
    ] }] };
  const cdr = { ...completed, session_id: id, total_energy: 6, total_time: 0.5, tariffs: [{ id: 'example' }],
    cdr_location: { id: active.location_id, evse_uid: active.evse_uid, connector_id: active.connector_id } };
  let handle = driverReceiver(file, origin);
  const send = async (method, path, payload) => {
    const req = Readable.from(payload ? [Buffer.from(JSON.stringify(payload))] : []);
    req.method = method;
    let response;
    assert.equal(await handle(req, (...args) => { response = args; }, path), true);
    return response;
  };
  try {
    assert.equal((await send('POST', cdrs, cdr))[0], 400);
    assert.equal((await send('PUT', sessions, active))[0], 200);
    assert.equal((await send('PUT', sessions, completed))[0], 200);
    const receipt = await send('POST', cdrs, cdr);
    assert.equal(receipt[0], 201);
    assert.equal(receipt[4].Location, `${origin}${cdrs}/${id}`);
    handle = driverReceiver(file, origin);
    assert.equal((await send('PUT', sessions, active))[0], 200);
    assert.equal((await send('GET', sessions))[1].status, 'COMPLETED');
    assert.deepEqual(await send('POST', cdrs, cdr), receipt);
    assert.equal((await send('POST', cdrs, { ...cdr, total_time: 0.25 }))[0], 400);
    assert.equal((await send('POST', cdrs, { ...cdr, tariffs: [{ id: 'replacement' }] }))[0], 409);
    assert.deepEqual((await send('GET', `${cdrs}/${id}`))[1], cdr);
    const saved = JSON.parse(readFileSync(file, 'utf8'));
    assert.deepEqual(Object.keys(saved.cdrs), [id]);
  } finally {
    for (const name of [file, `${file}.tmp`]) {
      try { unlinkSync(name); }
      catch (error) { if (error.code !== 'ENOENT') throw error; }
    }
    rmdirSync(directory);
  }
});
