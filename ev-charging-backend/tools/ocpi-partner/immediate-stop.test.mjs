import test from 'node:test';
import assert from 'node:assert/strict';
import { mkdtempSync, mkdirSync, readFileSync, writeFileSync, realpathSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, sep } from 'node:path';
import { randomUUID } from 'node:crypto';
import { chargingSimulator } from './charging.mjs';
const catalog = JSON.parse(readFileSync(new URL('./catalog.json', import.meta.url)));
function harness(t, scenario = {}) {
  const root = realpathSync(mkdtempSync(join(tmpdir(), 'fyp-instant-stop-')));
  mkdirSync(join(root, '.local'));
  const location = catalog.locations[0], evse = location.evses[0], connector = evse.connectors[0];
  const start = new Date(Date.now() - 60000).toISOString(), id = randomUUID();
  const session = { power: connector.max_electric_power / 1000,
    billing: { location, evse, connector, tariff: catalog.tariffs.find(t => connector.tariff_ids.includes(t.id)) },
    data: { id, country_code: 'MY', party_id: 'SIM', status: 'ACTIVE', kwh: 0,
      start_date_time: start, last_updated: start, currency: 'MYR', location_id: location.id, evse_uid: evse.uid, connector_id: connector.id,
      authorization_reference: randomUUID(), auth_method: 'COMMAND',
      cdr_token: { uid: 'demo-token', type: 'APP_USER', country_code: 'MY', party_id: 'FYP', contract_id: 'MY-FYP-demo' } } };
  writeFileSync(join(root, '.local', 'ocpi-simulator-charging.json'), JSON.stringify({ sessions: [session], jobs: [] }));
  writeFileSync(join(root, '.local', 'ocpi-charging-scenario.json'), JSON.stringify(scenario));
  const simulator = chargingSimulator(root + sep, () => 'http://127.0.0.1:8000', async () => {});
  t.after(() => {
    simulator.close();
    const target = realpathSync(root), temp = realpathSync(tmpdir());
    assert.ok(target.startsWith(temp + sep));
    rmSync(target, { recursive: true, force: true });
  });
  const command = randomUUID();
  async function call(path, body) {
    let response;
    const req = { method: body ? 'POST' : 'GET', url: path, async *[Symbol.asyncIterator]() { yield JSON.stringify(body); } };
    await simulator.handle(req, (http, data) => { response = { http, data }; }, path, 'http://127.0.0.1:9000');
    return response;
  }
  return { call, stop: () => call('/ocpi/2.2.1/commands/STOP_SESSION', {
    session_id: id, response_url: `http://127.0.0.1:8000/ocpi/2.2.1/commands/${command}`,
  }) };
}
test('normal demo stop exposes its completed session and final CDR on the first reads without waiting for a callback or timer', async t => {
  const h = harness(t);
  assert.equal((await h.stop()).data.result, 'ACCEPTED');
  const sessions = (await h.call('/ocpi/2.2.1/sessions')).data;
  assert.equal(sessions[0].status, 'COMPLETED'); assert.ok(sessions[0].end_date_time);
  const records = (await h.call('/ocpi/2.2.1/cdrs')).data;
  assert.equal(records.length, 1); assert.ok(records[0].total_cost.incl_vat > 0);
  const end = sessions[0].end_date_time;
  await h.stop();
  assert.equal((await h.call('/ocpi/2.2.1/sessions')).data[0].end_date_time, end);
  assert.equal((await h.call('/ocpi/2.2.1/cdrs')).data.length, 1);
});
for (const [name, scenario] of [['rejected', { rejectStop: true }], ['failed', { failStop: true }], ['delayed', { stopDelayMs: 30000 }]]) {
  test(`${name} stop cannot invent a completed session or a payable CDR`, async t => {
    const h = harness(t, scenario); await h.stop();
    assert.equal((await h.call('/ocpi/2.2.1/sessions')).data[0].status, 'ACTIVE');
    assert.equal((await h.call('/ocpi/2.2.1/cdrs')).data.length, 0);
  });
}
