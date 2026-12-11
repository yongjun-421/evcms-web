// Local demo pricing policy: round each charge line half-up to cents, then its VAT to cents.
// Supports the demo's ENERGY/TIME/FLAT components and daily time windows in Malaysia.
const roundDivide = (n, d) => (n + d / 2n) / d;
const fail = () => { throw Error('Unsupported or invalid demo billing data'); };
const scaled = (v, scale, max) => {
  if (typeof v !== 'number' || !Number.isFinite(v) || v < 0 || v > max || Math.abs(v * scale - Math.round(v * scale)) > 0.00001) fail();
  return BigInt(Math.round(v * scale));
};
function validate(tariff, zone) {
  if (zone !== 'Asia/Kuala_Lumpur' || !tariff || tariff.currency !== 'MYR' || !tariff.elements?.length || tariff.min_price || tariff.max_price || tariff.type) fail();
  for (const e of tariff.elements) {
    const keys = Object.keys(e.restrictions || {});
    if (keys.some(k => !['start_time', 'end_time'].includes(k))) fail();
    for (const v of Object.values(e.restrictions || {})) if (!/^([01]\d|2[0-3]):[0-5]\d$/.test(v)) fail();
    if (!e.price_components?.length) fail();
    const types = new Set();
    for (const c of e.price_components) {
      if (!['ENERGY', 'TIME', 'FLAT'].includes(c.type) || types.has(c.type) || !Number.isInteger(c.step_size) || c.step_size < 1 || c.step_size > 3600000) fail();
      types.add(c.type); scaled(c.price, 10000, 1000); scaled(c.vat, 100, 100);
      if (c.type === 'FLAT' && (keys.length || c.step_size !== 1)) fail();
    }
  }
}
function applicable(restrictions, ms) {
  const r = restrictions || {}, time = new Date(ms + 8 * 3600000).toISOString().slice(11, 16);
  const start = r.start_time || '00:00', end = r.end_time || '24:00';
  return start > end ? time >= start || time < end : time >= start && time < end;
}
function ratesAt(tariff, ms) {
  const rates = {};
  for (const e of tariff.elements) if (applicable(e.restrictions, ms)) {
    for (const c of e.price_components) if (!rates[c.type]) rates[c.type] = c;
  }
  return rates;
}
export function billingBreakdown(tariff, zone, periods, endTime) {
  validate(tariff, zone);
  if (!Array.isArray(periods) || !periods.length || periods.length > 1000) fail();
  const lines = [], total = { ENERGY: 0n, TIME: 0n };
  const end = Date.parse(endTime), first = Date.parse(periods[0].start_date_time);
  if (!Number.isFinite(first) || !Number.isFinite(end) || end <= first || end - first > 7 * 86400000) fail();
  if ((tariff.start_date_time && first < Date.parse(tariff.start_date_time)) || (tariff.end_date_time && end > Date.parse(tariff.end_date_time))) fail();
  periods.forEach((p, index) => {
    const start = Date.parse(p.start_date_time), finish = index + 1 < periods.length ? Date.parse(periods[index + 1].start_date_time) : end;
    if (!Number.isFinite(start) || !Number.isFinite(finish) || finish <= start || p.tariff_id !== tariff.id) fail();
    if (!Array.isArray(p.dimensions) || p.dimensions.length !== 2) fail();
    const energy = p.dimensions.find(d => d.type === 'ENERGY'), time = p.dimensions.find(d => d.type === 'TIME');
    if (!energy || !time || !Number.isFinite(time.volume) || time.volume < 0 || Math.abs(time.volume * 3600000 - (finish - start)) > 1) fail();
    const quantities = { ENERGY: scaled(energy.volume, 1000000, 10000), TIME: BigInt(finish - start), FLAT: 1n };
    const rates = ratesAt(tariff, start);
    total.ENERGY += quantities.ENERGY; total.TIME += quantities.TIME;
    for (const type of ['ENERGY', 'TIME', 'FLAT']) {
      if (!rates[type] || (type === 'FLAT' && index !== 0)) continue;
      lines.push({ type, start: p.start_date_time, end: new Date(finish).toISOString(), rate: rates[type], actual: quantities[type], billed: quantities[type] });
    }
  });
  if (total.ENERGY > 10000000000n) fail();
  for (const type of ['ENERGY', 'TIME']) {
    const last = lines.filter(l => l.type === type).at(-1);
    if (last) {
      const step = BigInt(last.rate.step_size) * 1000n;
      last.billed += ((total[type] + step - 1n) / step) * step - total[type];
    }
  }
  const rows = lines.map(l => {
    const denominator = l.type === 'ENERGY' ? 100000000n : l.type === 'TIME' ? 360000000n : 100n;
    const cents = roundDivide(l.billed * scaled(l.rate.price, 10000, 1000), denominator);
    const tax = roundDivide(cents * scaled(l.rate.vat, 100, 100), 10000n);
    const divisor = l.type === 'ENERGY' ? 1000000 : l.type === 'TIME' ? 3600000 : 1;
    return { type: l.type, start: l.start, end: l.end, quantity: Number(l.actual) / divisor, billed_quantity: Number(l.billed) / divisor,
      unit: l.type === 'ENERGY' ? 'kWh' : l.type === 'TIME' ? 'hour' : 'session', unit_price: l.rate.price,
      vat_percent: l.rate.vat, subtotal: Number(cents) / 100, tax: Number(tax) / 100, total: Number(cents + tax) / 100 };
  });
  const sum = key => rows.reduce((n, l) => n + Math.round(l[key] * 100), 0) / 100;
  return { currency: tariff.currency, lines: rows, subtotal: sum('subtotal'), tax: sum('tax'), total: sum('total') };
}
export function buildCdr(session) {
  const { data: d, billing } = session;
  if (!billing || d.status !== 'COMPLETED') fail();
  const { location, evse, connector, tariff } = billing;
  validate(tariff, location.time_zone);
  const start = Date.parse(d.start_date_time), end = Date.parse(d.end_date_time);
  if (!Number.isFinite(start) || !Number.isFinite(end) || end <= start || end - start > 7 * 86400000) fail();
  const cuts = new Set([start, end]);
  for (let day = Math.floor((start + 8 * 3600000) / 86400000) * 86400000 - 8 * 3600000; day < end; day += 86400000) {
    for (const e of tariff.elements) for (const time of Object.values(e.restrictions || {})) {
      const [h, m] = time.split(':').map(Number), point = day + h * 3600000 + m * 60000;
      if (point > start && point < end) cuts.add(point);
    }
  }
  const points = [...cuts].sort((a, b) => a - b), totalEnergy = scaled(d.kwh, 1000000, 10000);
  const periods = points.slice(0, -1).map((a, i) => {
    const b = points[i + 1];
    const before = totalEnergy * BigInt(a - start) / BigInt(end - start), after = totalEnergy * BigInt(b - start) / BigInt(end - start);
    return { start_date_time: new Date(a).toISOString(), tariff_id: tariff.id, dimensions: [
      { type: 'ENERGY', volume: Number(after - before) / 1000000 }, { type: 'TIME', volume: Number(((b - a) / 3600000).toFixed(9)) },
    ] };
  });
  const bill = billingBreakdown(tariff, location.time_zone, periods, d.end_date_time);
  const totalFor = type => { const lines = bill.lines.filter(l => l.type === type); return {
    excl_vat: lines.reduce((n, l) => n + Math.round(l.subtotal * 100), 0) / 100,
    incl_vat: lines.reduce((n, l) => n + Math.round(l.total * 100), 0) / 100,
  }; };
  return { country_code: d.country_code, party_id: d.party_id, id: d.id, session_id: d.id,
    start_date_time: d.start_date_time, end_date_time: d.end_date_time, cdr_token: d.cdr_token,
    auth_method: d.auth_method, authorization_reference: d.authorization_reference,
    cdr_location: { id: location.id, name: location.name, address: location.address, city: location.city, country: location.country,
      coordinates: location.coordinates, evse_uid: evse.uid, evse_id: evse.evse_id, connector_id: connector.id,
      connector_standard: connector.standard, connector_format: connector.format, connector_power_type: connector.power_type },
    currency: tariff.currency, tariffs: [tariff], charging_periods: periods,
    total_cost: { excl_vat: bill.subtotal, incl_vat: bill.total }, total_fixed_cost: totalFor('FLAT'),
    total_energy: d.kwh, total_energy_cost: totalFor('ENERGY'), total_time: Number(((end - start) / 3600000).toFixed(9)),
    total_time_cost: totalFor('TIME'), total_parking_time: 0, last_updated: new Date().toISOString(),
  };
}
