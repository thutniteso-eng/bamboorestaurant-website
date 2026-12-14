// Shared pure helpers for AG-029 festive dish pre-ordering, temporary estimates, and POS Vietnamese notes.

export const FESTIVE_DECOR_PRICE_VND = 490000;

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

export function calculateFestivePreorderTotals(chosenDishes = [], decorEnabled = false) {
  let itemCount = 0;
  let dishesTotalVnd = 0;
  let hasMarketPrice = false;

  if (Array.isArray(chosenDishes)) {
    for (const d of chosenDishes) {
      const qty = Math.max(0, parseInt(String(d?.qty ?? 0), 10) || 0);
      if (qty <= 0) continue;
      itemCount += qty;
      const rawPrice = d?.price_vnd;
      const priceVnd = rawPrice !== null && rawPrice !== undefined && Number(rawPrice) > 0
        ? Number(rawPrice)
        : 0;
      if (priceVnd > 0) {
        dishesTotalVnd += priceVnd * qty;
      } else {
        hasMarketPrice = true;
      }
    }
  }

  const decorTotalVnd = decorEnabled ? FESTIVE_DECOR_PRICE_VND : 0;
  const grandTotalVnd = dishesTotalVnd + decorTotalVnd;

  return {
    itemCount,
    hasDishes: itemCount > 0,
    dishesTotalVnd,
    hasMarketPrice,
    decorTotalVnd,
    grandTotalVnd
  };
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
  chosenDishes = [],
  decorEnabled = false,
  lang = 'en',
  guestNote = '',
  maxLength = 1000
}) {
  const eveningName = FESTIVE_EVENING_VI_LABELS[date] || String(date || '');
  const safeAdults = Math.max(1, parseInt(String(adults ?? 1), 10) || 1);
  const safeKids = Math.max(0, parseInt(String(kids ?? 0), 10) || 0);
  const totals = calculateFestivePreorderTotals(chosenDishes, decorEnabled);

  const activeDishes = Array.isArray(chosenDishes)
    ? chosenDishes.filter((d) => (parseInt(String(d?.qty ?? 0), 10) || 0) > 0)
    : [];
  const dishesText = activeDishes
    .map((d) => {
      const title = String(d?.name_vi || d?.name || d?.id || '').trim();
      const qty = parseInt(String(d.qty), 10) || 0;
      return `${title} × ${qty}`;
    })
    .join('; ');

  const decorLine = decorEnabled
    ? `Trang trí bàn lãng mạn: CÓ – ${formatVndByLocale(FESTIVE_DECOR_PRICE_VND, 'vi')}`
    : 'Trang trí bàn lãng mạn: Không';

  const totalText = `${formatVndByLocale(totals.grandTotalVnd, 'vi')}${totals.hasMarketPrice ? ' (+ món thời giá)' : ''}`;

  const baseLines = [
    `[LỄ HỘI] Tối ${eveningName}`,
    `NL: ${safeAdults} · TE: ${safeKids}`,
    `Món đặt trước: ${dishesText}`,
    decorLine,
    `Tạm tính: ${totalText}`,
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
