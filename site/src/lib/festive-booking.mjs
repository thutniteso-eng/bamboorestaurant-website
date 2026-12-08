// Shared pure helpers for AG-024 festive web booking, temporary estimates, and POS Vietnamese notes.

export const FESTIVE_SET_PRICES_VND = {
  set1: 690000,
  set2: 890000,
  set3: 1350000,
  set4: 1790000,
  set5: 550000
};

export const FESTIVE_DEPOSIT_PER_ADULT_VND = 500000;

// Strictly matches 30-minute slots accepted by PublicApiController ($bookableSlots) for 17:00-21:00.
export const FESTIVE_BOOKING_SLOTS = [
  '17:00',
  '17:30',
  '18:00',
  '18:30',
  '19:00',
  '19:30',
  '20:00',
  '20:30',
  '21:00'
];

export const FESTIVE_EVENING_VI_LABELS = {
  '2026-12-24': 'Giáng Sinh 24/12',
  '2026-12-25': 'Giáng Sinh 25/12',
  '2026-12-31': 'Giao thừa 31/12',
  '2027-01-01': 'Năm mới 01/01'
};

const VND_FORMAT_BY_LOCALE = {
  en: { sep: ',', suffix: '₫' },
  vi: { sep: '.', suffix: 'đ' },
  fr: { sep: ' ', suffix: ' ₫' },
  de: { sep: '.', suffix: ' ₫' },
  ru: { sep: ' ', suffix: ' ₫' },
  ko: { sep: ',', suffix: '동' },
  ja: { sep: ',', suffix: 'ドン' },
  zh: { sep: ',', suffix: '越南盾' }
};

export function formatVndByLocale(amount, lang = 'en') {
  const rounded = Math.max(0, Math.round(Number(amount) || 0));
  const fmt = VND_FORMAT_BY_LOCALE[lang] || VND_FORMAT_BY_LOCALE.en;
  const digits = String(rounded).replace(/\B(?=(\d{3})+(?!\d))/g, fmt.sep);
  return `${digits}${fmt.suffix}`;
}

export function calculateFestiveEstimates(chosenSets = [], adults = 0) {
  let foodTotalVnd = 0;
  let hasSets = false;
  if (Array.isArray(chosenSets)) {
    for (const s of chosenSets) {
      const qty = Math.max(0, parseInt(String(s?.qty ?? 0), 10) || 0);
      if (qty <= 0) continue;
      const unitPrice = Number.isFinite(Number(s?.priceVnd))
        ? Number(s.priceVnd)
        : (FESTIVE_SET_PRICES_VND[s?.id] || 0);
      foodTotalVnd += unitPrice * qty;
      hasSets = true;
    }
  }
  const safeAdults = Math.max(0, parseInt(String(adults ?? 0), 10) || 0);
  const depositTotalVnd = safeAdults * FESTIVE_DEPOSIT_PER_ADULT_VND;
  return { hasSets, foodTotalVnd, depositTotalVnd };
}

export function isVietnamAfterHours(dateOrMs = Date.now()) {
  const ms = dateOrMs instanceof Date ? dateOrMs.getTime() : Number(dateOrMs);
  const safeMs = Number.isFinite(ms) ? ms : Date.now();
  // Shift UTC+7 hours without relying on OS timezone settings
  const vnDate = new Date(safeMs + 7 * 60 * 60 * 1000);
  const hour = vnDate.getUTCHours();
  return hour < 9 || hour >= 21;
}

export function buildFestivePosNote({
  date,
  adults,
  kids,
  chosenSets = [],
  lang = 'en',
  guestNote = '',
  maxLength = 1000
}) {
  const eveningName = FESTIVE_EVENING_VI_LABELS[date] || String(date || '');
  const safeAdults = Math.max(1, parseInt(String(adults ?? 1), 10) || 1);
  const safeKids = Math.max(0, parseInt(String(kids ?? 0), 10) || 0);
  const depositFormatted = formatVndByLocale(safeAdults * FESTIVE_DEPOSIT_PER_ADULT_VND, 'vi');

  const activeSets = Array.isArray(chosenSets)
    ? chosenSets.filter((s) => (parseInt(String(s?.qty ?? 0), 10) || 0) > 0)
    : [];
  const setText = activeSets.length
    ? activeSets
        .map((s) => {
          const title = String(s.enTitle || s.title || s.id || '').trim();
          const qty = parseInt(String(s.qty), 10) || 0;
          return `${title} × ${qty}`;
        })
        .join('; ')
    : 'chưa chọn';

  const baseLines = [
    `[LỄ HỘI – CHỜ CỌC] Tối ${eveningName}`,
    `NL: ${safeAdults} · TE (<12t): ${safeKids} · Cọc: ${depositFormatted}`,
    `Set: ${setText}`,
    `Ngôn ngữ khách: ${String(lang || 'en').trim()}`
  ];

  const baseNote = baseLines.join('\n');
  const trimmedGuest = String(guestNote || '').trim();
  if (!trimmedGuest) {
    return baseNote;
  }

  const guestPrefix = '\nGhi chú khách: ';
  const remaining = maxLength - baseNote.length - guestPrefix.length;
  if (remaining <= 0) {
    return baseNote;
  }
  const clippedGuest =
    trimmedGuest.length > remaining ? `${trimmedGuest.slice(0, Math.max(0, remaining - 1))}…` : trimmedGuest;
  return `${baseNote}${guestPrefix}${clippedGuest}`;
}

export function buildBookPageFestiveNote(guestNote = '', maxLength = 1000) {
  const prefix = '[LỄ HỘI – CHỜ CỌC] (chưa chọn set — đặt từ trang Đặt bàn)';
  const trimmed = String(guestNote || '').trim();
  if (!trimmed) return prefix;
  const joiner = '\n';
  const remaining = maxLength - prefix.length - joiner.length;
  if (remaining <= 0) return prefix;
  const clipped = trimmed.length > remaining ? `${trimmed.slice(0, Math.max(0, remaining - 1))}…` : trimmed;
  return `${prefix}${joiner}${clipped}`;
}
