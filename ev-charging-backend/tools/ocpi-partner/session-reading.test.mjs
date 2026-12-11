import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { buildCdr } from './billing.mjs';
import { simulatedSessionReading } from './session-reading.mjs';
const catalog = JSON.parse(readFileSync(new URL('./catalog.json', import.meta.url)));
function fixture(tariffId = 'DC-STANDARD') {
  const location = catalog.locations.find(l => l.evses.some(e => e.connectors.some(c => c.tariff_ids.includes(tariffId))));
  const evse = location.evses.find(e => e.connectors.some(c => c.tariff_ids.includes(tariffId)));
  const connector = evse.connectors.find(c => c.tariff_ids.includes(tariffId));
  return { power: 10, billing: structuredClone({ location, evse, connector, tariff: catalog.tariffs.find(t => t.id === tariffId) }),
    data: { id: 'preview', country_code: 'MY', party_id: 'SIM', status: 'ACTIVE', kwh: 0,
      start_date_time: '2026-11-13T01:00:00Z', last_updated: '2026-11-13T01:00:00Z' } };
}
test('live cost uses the final-bill calculation including session fees, increments and VAT without saving a CDR', () => {
  for (const tariff of ['DC-STANDARD', 'AC-STANDARD', 'AC-OFFPEAK']) {
    const session = fixture(tariff), before = structuredClone(session), now = Date.parse(session.data.start_date_time) + 3600000;
    const reading = simulatedSessionReading(session, now);
    assert.equal(reading.kwh, 10); assert.equal(reading.status, 'ACTIVE');
    const completed = { ...reading, status: 'COMPLETED', end_date_time: reading.last_updated };
    assert.deepEqual(reading.total_cost, buildCdr({ ...session, data: completed }).total_cost);
    assert.deepEqual(session, before); assert.equal(session.cdr, undefined);
    if (tariff === 'DC-STANDARD') assert.equal(reading.total_cost.incl_vat, 6.36);
  }
});
test('pending or unsupported pricing stays unknown rather than showing a zero bill', () => {
  const session = fixture(); session.data.status = 'PENDING';
  assert.equal(simulatedSessionReading(session).total_cost, undefined);
  session.data.status = 'ACTIVE'; session.billing = null;
  assert.equal(simulatedSessionReading(session, Date.parse(session.data.start_date_time) + 1000).total_cost, undefined);
});
test('completed meter and cost never grow with the clock', () => {
  const session = fixture(), end = '2026-11-13T02:00:00Z';
  Object.assign(session.data, { status: 'COMPLETED', kwh: 10, end_date_time: end, last_updated: end });
  const reading = simulatedSessionReading(session, Date.parse(end) + 86400000);
  assert.equal(reading.kwh, 10); assert.equal(reading.last_updated, end); assert.equal(reading.total_cost.incl_vat, 6.36);
});
