import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { buildCdr, billingBreakdown } from './billing.mjs';
const catalog = JSON.parse(readFileSync(new URL('./catalog.json', import.meta.url)));
export function fixture(tariffId = 'DC-STANDARD', start = '2026-10-29T01:00:00Z', end = '2026-10-29T02:00:00Z', kwh = 10) {
  const location = catalog.locations.find(l => l.evses.some(e => e.connectors.some(c => c.tariff_ids.includes(tariffId))));
  const evse = location.evses.find(e => e.connectors.some(c => c.tariff_ids.includes(tariffId)));
  const connector = evse.connectors.find(c => c.tariff_ids.includes(tariffId));
  return { billing: structuredClone({ location, evse, connector, tariff: catalog.tariffs.find(t => t.id === tariffId) }),
    data: { id: 'final-demo-record', country_code: 'MY', party_id: 'SIM', status: 'COMPLETED',
      cdr_token: { country_code: 'MY', party_id: 'FYP', uid: 'test-token', type: 'APP_USER', contract_id: 'MY-FYP-test' },
      auth_method: 'COMMAND', authorization_reference: 'test-authorization', kwh, start_date_time: start, end_date_time: end } };
}
test('DC adds session fee and VAT with explicit expected totals', () => {
  const cdr = buildCdr(fixture());
  assert.deepEqual(cdr.total_cost, { excl_vat: 6, incl_vat: 6.36 });
  assert.deepEqual(cdr.total_fixed_cost, { excl_vat: 1, incl_vat: 1.06 });
});
test('AC charges energy and rounds 61 seconds up to two billing minutes', () => {
  const cdr = buildCdr(fixture('AC-STANDARD', '2026-10-29T01:00:00Z', '2026-10-29T01:01:01Z', 1));
  assert.deepEqual(cdr.total_cost, { excl_vat: 0.47, incl_vat: 0.49 });
  assert.equal(cdr.total_time_cost.excl_vat, 0.07);
});
test('overnight rate switches at 06:00 Malaysia and keeps all energy', () => {
  const cdr = buildCdr(fixture('AC-OFFPEAK', '2026-10-29T21:30:00Z', '2026-10-29T22:30:00Z'));
  assert.equal(cdr.charging_periods.length, 2);
  assert.deepEqual(cdr.total_cost, { excl_vat: 3.75, incl_vat: 3.98 });
  assert.deepEqual(cdr.charging_periods.map(p => p.dimensions[0].volume), [5, 5]);
});
test('a session ending at a boundary does not charge the next rate', () => {
  const cdr = buildCdr(fixture('AC-OFFPEAK', '2026-10-29T21:00:00Z', '2026-10-29T22:00:00Z'));
  assert.equal(cdr.charging_periods.length, 1);
  assert.equal(cdr.total_cost.incl_vat, 3.18);
});
test('energy step rounds once per session across a rate change', () => {
  const s = fixture('AC-OFFPEAK', '2026-10-29T21:30:00Z', '2026-10-29T22:30:00Z', 0.7);
  s.billing.tariff.elements.forEach(e => e.price_components[0].step_size = 600);
  const cdr = buildCdr(s), bill = billingBreakdown(s.billing.tariff, s.billing.location.time_zone, cdr.charging_periods, s.data.end_date_time);
  assert.equal(bill.lines.reduce((n, l) => n + l.billed_quantity, 0), 1.2);
  assert.equal(bill.lines[0].billed_quantity, 0.35);
  assert.equal(bill.lines[1].billed_quantity, 0.85);
});
test('unsupported restrictions, missing snapshots and negative readings fail explicitly', () => {
  const s = fixture(); s.billing.tariff.elements[0].restrictions = { min_kwh: 1 };
  assert.throws(() => buildCdr(s), /Unsupported/);
  assert.throws(() => buildCdr({ data: fixture().data }), /Unsupported/);
  const invalid = fixture(); invalid.data.kwh = -1;
  assert.throws(() => buildCdr(invalid), /Unsupported/);
});
