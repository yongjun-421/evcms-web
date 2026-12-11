import { buildCdr } from './billing.mjs';

// Preview the same tariff calculation without creating or saving a final CDR.
export function simulatedSessionReading(session, now = Date.now()) {
  const data = { ...session.data };
  if (data.status === 'ACTIVE') {
    data.kwh = Number(Math.min(session.energyLimit ?? Infinity, Math.max(0, now - Date.parse(data.start_date_time)) / 3600000 * session.power).toFixed(6));
    data.last_updated = new Date(now).toISOString();
  }
  if (['ACTIVE', 'COMPLETED'].includes(data.status)) {
    try {
      const preview = buildCdr({ ...session, data: { ...data, status: 'COMPLETED', end_date_time: data.end_date_time || data.last_updated } });
      data.total_cost = preview.total_cost;
    } catch { delete data.total_cost; }
  }
  return data;
}
