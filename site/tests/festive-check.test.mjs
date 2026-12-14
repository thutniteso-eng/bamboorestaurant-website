import assert from 'node:assert/strict';
import fs from 'node:fs';
import test from 'node:test';
import {
  getFestivePeriod,
  parseVietnamTimestamp,
  isFestiveDate
} from '../src/lib/festive-date.mjs';
import {
  FESTIVE_DECOR_PRICE_VND,
  FESTIVE_BOOKING_SLOTS,
  calculateFestivePreorderTotals,
  buildFestivePosNote,
  isVietnamAfterHours,
  formatVndByLocale
} from '../src/lib/festive-booking.mjs';

const LOCALES = ['en', 'vi', 'fr', 'de', 'ru', 'ko', 'ja', 'zh'];

test('Festive date period boundaries (Asia/Ho_Chi_Minh UTC+7)', () => {
  assert.equal(getFestivePeriod(parseVietnamTimestamp('2026-12-10T10:00')), 'p1');
  assert.equal(getFestivePeriod(parseVietnamTimestamp('2026-12-25T23:59:59')), 'p1');

  assert.equal(getFestivePeriod(parseVietnamTimestamp('2026-12-26T00:00:00')), 'p2');
  assert.equal(getFestivePeriod(parseVietnamTimestamp('2026-12-27T10:00')), 'p2');
  assert.equal(getFestivePeriod(parseVietnamTimestamp('2027-01-01T23:59:59')), 'p2');

  assert.equal(getFestivePeriod(parseVietnamTimestamp('2027-01-02T00:00:00')), 'p3');
  assert.equal(getFestivePeriod(parseVietnamTimestamp('2027-01-02T10:00')), 'p3');

  assert.equal(getFestivePeriod(Date.parse('2026-12-25T23:59:59+07:00')), 'p1');
  assert.equal(getFestivePeriod(Date.parse('2026-12-26T00:00:00+07:00')), 'p2');
  assert.equal(getFestivePeriod(Date.parse('2027-01-01T23:59:59+07:00')), 'p2');
  assert.equal(getFestivePeriod(Date.parse('2027-01-02T00:00:00+07:00')), 'p3');
  assert.equal(getFestivePeriod(Date.parse('2026-12-25T17:00:00Z')), 'p2');

  for (const d of ['2026-12-24', '2026-12-25', '2026-12-31', '2027-01-01']) {
    assert.equal(isFestiveDate(d), true, `${d} must be flagged as festive`);
  }
  assert.equal(isFestiveDate('2026-12-26'), false, '2026-12-26 must remain normal');
});

test('AG-029 i18n integrity: no set-menu/deposit copy in festive namespace, verbatim §6 & §9 strings, 8 locales synced', () => {
  const i18nDir = new URL('../src/i18n/', import.meta.url);
  const en = JSON.parse(fs.readFileSync(new URL('en.json', i18nDir), 'utf8')).festive;
  const vi = JSON.parse(fs.readFileSync(new URL('vi.json', i18nDir), 'utf8')).festive;

  // §6 & §9 verbatim EN checks
  assert.equal(en.preorderLine, 'Pre-order your dinner online');
  assert.equal(en.dishesTitle, 'Choose your dishes');
  assert.equal(en.dishRequired, 'Please choose at least one dish to send your request.');
  assert.equal(en.estEmpty, 'No dishes chosen yet — please choose at least one dish.');
  assert.equal(
    en.formMsgWeb,
    'Festive evening (17:00–22:00): please book on our festive page, where you choose your dishes in advance.'
  );
  assert.equal(en.formMsgLink, 'Book & choose your dishes');
  assert.equal(en.decorTitle, 'Romantic table décor');
  assert.equal(en.decorPrice, '+{price} per table');
  assert.equal(en.statusSending, 'Sending your request…');
  assert.equal(en.waEveningUnchosen, '(not chosen yet)');
  assert.equal(en.homeCardPrice, en.preorderLine);

  // §6 & §9 verbatim VI checks
  assert.equal(vi.preorderLine, 'Đặt món trước online');
  assert.equal(vi.dishesTitle, 'Chọn món trước');
  assert.equal(vi.dishRequired, 'Vui lòng chọn ít nhất 1 món để gửi yêu cầu.');
  assert.equal(vi.estEmpty, 'Chưa chọn món — vui lòng chọn ít nhất 1 món.');
  assert.equal(
    vi.formMsgWeb,
    'Tối lễ hội (17:00–22:00): quý khách vui lòng đặt bàn tại trang lễ hội để chọn món trước.'
  );
  assert.equal(vi.formMsgLink, 'Đặt bàn & chọn món');
  assert.equal(vi.decorPrice, '+{price}/bàn');
  assert.equal(vi.waEveningUnchosen, '(chưa chọn)');
  assert.equal(vi.waCartNone, '- chưa chọn món');
  assert.equal(vi.homeCardPrice, vi.preorderLine);

  const requiredPatterns = [
    ['countItems', /\{count\}/],
    ['decorPrice', /\{price\}/],
    ['estGuestsLine', /\{adults\}.*\{kids\}/],
    ['barNote', /2.*9[:h]00[–\-〜]21[:h]00/],
    ['successBody', /2.*9[:h]00[–\-〜]21[:h]00/],
    ['successAfterHours', /9[:h]00[–\-〜]21[:h]00/],
    ['formMsgWeb', /17[:h]00[–\-〜]22[:h]00/],
    ['homeCardDates1', /17[:h]00[–-]22[:h]00/],
    ['homeCardDates2', /17[:h]00[–-]22[:h]00/],
    ['optEvening24', /24/],
    ['optEvening25', /25/],
    ['optEvening31', /31/],
    ['optEvening01', /2027/]
  ];

  const forbiddenFestiveRegex =
    /set menu|set 1|set 2|set 3|set 4|set 5|550[.,\s]?000|500[.,\s]?000|deposit|đặt cọc|\bcọc\b|acompte|anzahlung|предоплат|예약금|デポジット|定金|vang sủi|sparkling|welcome drink|festive cake|small.*gift|quà nhỏ|đánh bắt|live lobster|\b0?8:00\b/i;

  for (const lang of LOCALES) {
    const full = JSON.parse(fs.readFileSync(new URL(`${lang}.json`, i18nDir), 'utf8'));
    const dict = full.festive;
    assert.ok(dict, `${lang}.json must contain festive namespace`);
    assert.equal(full.book.phonePlaceholder.includes('989 259 626'), false, `${lang}: phonePlaceholder must not use restaurant phone`);

    for (const [key, pattern] of requiredPatterns) {
      assert.match(dict[key], pattern, `${lang}.festive.${key} failed pattern check (${pattern})`);
    }

    for (const [k, v] of Object.entries(dict)) {
      assert.equal(forbiddenFestiveRegex.test(String(v)), false, `${lang}.festive.${k} contains forbidden string: ${v}`);
    }
  }
});

test('AG-029 estimates, Market-price handling, Romantic Décor, and POS Vietnamese note §5', () => {
  assert.equal(FESTIVE_DECOR_PRICE_VND, 490000);

  // Regular dishes total (Tuna Tataki 350k x1 + Lobster 950k x2 = 2,250,000; + decor = 2,740,000)
  const dishes = [
    { id: 17, name_vi: 'Cá ngừ áp chảo (Tuna Tataki)', name: 'Tuna Tataki', price_vnd: 350000, qty: 1 },
    { id: 18, name_vi: 'Tôm hùm 500g', name: 'Lobster 500g', price_vnd: 950000, qty: 2 }
  ];
  const noDecor = calculateFestivePreorderTotals(dishes, false);
  assert.equal(noDecor.hasDishes, true);
  assert.equal(noDecor.itemCount, 3);
  assert.equal(noDecor.dishesTotalVnd, 2250000);
  assert.equal(noDecor.decorTotalVnd, 0);
  assert.equal(noDecor.grandTotalVnd, 2250000);
  assert.equal(noDecor.hasMarketPrice, false);

  const withDecor = calculateFestivePreorderTotals(dishes, true);
  assert.equal(withDecor.decorTotalVnd, 490000);
  assert.equal(withDecor.grandTotalVnd, 2740000);
  assert.equal(formatVndByLocale(withDecor.grandTotalVnd, 'vi'), '2.740.000đ');

  // Market-price dish counts as chosen dish, 0đ added to numeric total
  const marketOnly = calculateFestivePreorderTotals(
    [{ id: 18, name_vi: 'Tôm Hùm', price_vnd: 0, qty: 1 }],
    false
  );
  assert.equal(marketOnly.hasDishes, true);
  assert.equal(marketOnly.itemCount, 1);
  assert.equal(marketOnly.dishesTotalVnd, 0);
  assert.equal(marketOnly.grandTotalVnd, 0);
  assert.equal(marketOnly.hasMarketPrice, true);

  // Exact §5 Vietnamese POS note (no CHỜ CỌC)
  const noteFull = buildFestivePosNote({
    date: '2026-12-31',
    adults: 2,
    kids: 1,
    chosenDishes: dishes,
    decorEnabled: true,
    lang: 'ru',
    guestNote: 'Không ăn hành'
  });
  assert.equal(
    noteFull,
    '[LỄ HỘI] Tối Giao thừa 31/12\n' +
      'NL: 2 · TE: 1\n' +
      'Món đặt trước: Cá ngừ áp chảo (Tuna Tataki) × 1; Tôm hùm 500g × 2\n' +
      'Trang trí bàn lãng mạn: CÓ – 490.000đ\n' +
      'Tạm tính: 2.740.000đ\n' +
      'Ngôn ngữ khách: ru\n' +
      'Ghi chú khách: Không ăn hành'
  );
  assert.equal(noteFull.includes('CHỜ CỌC'), false, 'POS note must not mention CHỜ CỌC');

  // Truncation keeps dish list intact and trims guestNote only
  const longNote = buildFestivePosNote({
    date: '2026-12-24',
    adults: 2,
    kids: 0,
    chosenDishes: dishes,
    decorEnabled: false,
    lang: 'en',
    guestNote: 'A'.repeat(1200),
    maxLength: 260
  });
  assert.ok(longNote.length <= 260);
  assert.ok(longNote.includes('Tôm hùm 500g × 2'));
  assert.ok(longNote.includes('Trang trí bàn lãng mạn: Không'));

  // Vietnam UTC+7 business hours check (9:00-21:00)
  assert.equal(isVietnamAfterHours(Date.parse('2026-12-24T08:59:59+07:00')), true);
  assert.equal(isVietnamAfterHours(Date.parse('2026-12-24T09:00:00+07:00')), false);
  assert.equal(isVietnamAfterHours(Date.parse('2026-12-24T20:59:59+07:00')), false);
  assert.equal(isVietnamAfterHours(Date.parse('2026-12-24T21:00:00+07:00')), true);

  assert.deepEqual(FESTIVE_BOOKING_SLOTS, [
    '17:00',
    '17:30',
    '18:00',
    '18:30',
    '19:00',
    '19:30',
    '20:00',
    '20:30',
    '21:00'
  ]);
});

test('AG-029 structural checks: FestiveView / BookingForm free of sets/deposits/PDFs, og:image clean', () => {
  const festiveView = fs.readFileSync(new URL('../src/views/FestiveView.astro', import.meta.url), 'utf8');
  const bookingForm = fs.readFileSync(new URL('../src/components/BookingForm.astro', import.meta.url), 'utf8');

  assert.equal(festiveView.includes('is-disabled'), false);
  assert.equal(festiveView.includes('/festive-2026/menus/'), false, 'FestiveView must not link set PDFs');
  assert.equal(festiveView.includes('deposit_amount'), false, 'FestiveView must not display deposit_amount');
  assert.equal(festiveView.includes('FestiveDepositNote'), false);
  assert.equal(bookingForm.includes('FestiveDepositNote'), false);

  assert.match(festiveView, /data-booking-send-wa/);
  assert.match(festiveView, /data-festive-web-submit/);
  assert.match(festiveView, /data-festive-dishes-section/);
  assert.match(festiveView, /data-festive-decor-toggle/);
  assert.match(festiveView, /data-festive-err-dishes/);
  assert.match(festiveView, /DishDetailDialog/);
  assert.match(festiveView, /id="festive-email"/);

  const ogStat = fs.statSync(new URL('../public/festive-2026/festive-og.jpg', import.meta.url));
  assert.ok(ogStat.size > 10000, 'festive-og.jpg missing or too small');

  for (const lang of LOCALES) {
    const json = JSON.parse(fs.readFileSync(new URL(`../src/i18n/${lang}.json`, import.meta.url), 'utf8'));
    assert.ok(json.festive?.preorderLine?.trim());
    assert.ok(json.festive?.dishesTitle?.trim());
    assert.ok(json.festive?.dishRequired?.trim());
    assert.ok(json.festive?.decorTitle?.trim());
    assert.ok(json.festive?.estTotal?.trim());
    assert.ok(json.festive?.formMsgWeb?.trim());
    assert.ok(json.festive?.formMsgLink?.trim());
  }
});
