// Festive 2026–2027 date period helpers (all boundaries Asia/Ho_Chi_Minh, UTC+7)
// Period 1 ('p1'): now -> 2026-12-25 23:59:59 +07:00
// Period 2 ('p2'): 2026-12-26 00:00:00 +07:00 -> 2027-01-01 23:59:59 +07:00
// Period 3 ('p3'): from 2027-01-02 00:00:00 +07:00

export const FESTIVE_P2_START_MS = Date.UTC(2026, 11, 25, 17, 0, 0);
export const FESTIVE_P3_START_MS = Date.UTC(2027, 0, 1, 17, 0, 0);

export const FESTIVE_DATES = ['2026-12-24', '2026-12-25', '2026-12-31', '2027-01-01'];

/**
 * Parse a `?now=` date/time string in Asia/Ho_Chi_Minh (UTC+7) when no timezone suffix is provided.
 */
export function parseVietnamTimestamp(nowStr) {
  if (!nowStr || typeof nowStr !== 'string') return null;
  const trimmed = nowStr.trim();
  if (!trimmed) return null;
  let normalized = trimmed;
  if (/^\d{4}-\d{2}-\d{2}$/.test(normalized)) {
    normalized = `${normalized}T00:00:00+07:00`;
  } else if (/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?$/.test(normalized)) {
    normalized = normalized.replace(' ', 'T');
    if (normalized.length === 16) normalized += ':00';
    normalized += '+07:00';
  }
  const ms = Date.parse(normalized);
  return Number.isFinite(ms) ? ms : null;
}

/**
 * Return the active festive period ('p1', 'p2', or 'p3') for a timestamp or Date.
 */
export function getFestivePeriod(dateOrMs = Date.now()) {
  const ms = dateOrMs instanceof Date ? dateOrMs.getTime() : Number(dateOrMs);
  if (!Number.isFinite(ms)) return 'p1';
  if (ms >= FESTIVE_P3_START_MS) return 'p3';
  if (ms >= FESTIVE_P2_START_MS) return 'p2';
  return 'p1';
}

export function isFestiveDate(ymd) {
  return FESTIVE_DATES.includes(String(ymd || '').trim());
}
