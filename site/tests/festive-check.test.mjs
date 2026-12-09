import assert from 'node:assert/strict';
import fs from 'node:fs';
import test from 'node:test';
import {
  getFestivePeriod,
  parseVietnamTimestamp,
  isFestiveDate
} from '../src/lib/festive-date.mjs';
import {
  FESTIVE_BOOKING_SLOTS,
  calculateFestiveEstimates,
  buildFestivePosNote,
  buildBookPageFestiveNote,
  isVietnamAfterHours,
  formatVndByLocale
} from '../src/lib/festive-booking.mjs';

const LOCALES = ['en', 'vi', 'fr', 'de', 'ru', 'ko', 'ja', 'zh'];

test('Festive date period boundaries (Asia/Ho_Chi_Minh UTC+7)', () => {
  // Now -> 25/12/2026 23:59:59 +07:00 => p1
  assert.equal(getFestivePeriod(parseVietnamTimestamp('2026-12-10T10:00')), 'p1');
  assert.equal(getFestivePeriod(parseVietnamTimestamp('2026-12-25T23:59:59')), 'p1');

  // 26/12/2026 00:00:00 -> 01/01/2027 23:59:59 +07:00 => p2
  assert.equal(getFestivePeriod(parseVietnamTimestamp('2026-12-26T00:00:00')), 'p2');
  assert.equal(getFestivePeriod(parseVietnamTimestamp('2026-12-27T10:00')), 'p2');
  assert.equal(getFestivePeriod(parseVietnamTimestamp('2027-01-01T23:59:59')), 'p2');

  // From 02/01/2027 00:00:00 +07:00 => p3
  assert.equal(getFestivePeriod(parseVietnamTimestamp('2027-01-02T00:00:00')), 'p3');
  assert.equal(getFestivePeriod(parseVietnamTimestamp('2027-01-02T10:00')), 'p3');

  // Explicit UTC & timezone offset boundary checks (A2)
  assert.equal(getFestivePeriod(Date.parse('2026-12-25T23:59:59+07:00')), 'p1');
  assert.equal(getFestivePeriod(Date.parse('2026-12-26T00:00:00+07:00')), 'p2');
  assert.equal(getFestivePeriod(Date.parse('2027-01-01T23:59:59+07:00')), 'p2');
  assert.equal(getFestivePeriod(Date.parse('2027-01-02T00:00:00+07:00')), 'p3');
  assert.equal(getFestivePeriod(Date.parse('2026-12-25T17:00:00Z')), 'p2');

  // Booking form blocked dates
  for (const d of ['2026-12-24', '2026-12-25', '2026-12-31', '2027-01-01']) {
    assert.equal(isFestiveDate(d), true, `${d} must be flagged as festive`);
  }
  assert.equal(isFestiveDate('2026-12-26'), false, '2026-12-26 must remain normal');
});

test('Festive i18n integrity: set names in English, prices/times/dates exact, no caught-fish claims', () => {
  const i18nDir = new URL('../src/i18n/', import.meta.url);
  const en = JSON.parse(fs.readFileSync(new URL('en.json', i18nDir), 'utf8')).festive;

  assert.equal(
    en.bar1,
    '🎄 Christmas 24–25 Dec & 🥂 New Year 31 Dec–1 Jan by the sea · Set menus from 550,000₫ · Book now →'
  );
  assert.equal(
    en.bar2,
    '🥂 New Year by the sea · 31 Dec & 1 Jan · Set menus from 550,000₫ · Book now →'
  );
  assert.equal(en.homeCardTitle1, '🎄 Christmas & New Year by the sea');
  assert.equal(en.homeCardTitle2, '🥂 New Year by the sea');
  assert.equal(en.homeCardDates1, '24, 25 & 31 Dec, 1 Jan · 17:00–22:00');
  assert.equal(en.homeCardDates2, '31 Dec & 1 Jan · 17:00–22:00');
  assert.equal(en.homeCardPrice, 'Festive set menus from 550,000₫ per guest');
  assert.equal(en.homeCardCta, 'See the festive programme');
  assert.equal(en.ctaChooseSets, 'Choose your set menu');
  assert.equal(en.depositTitle, 'Deposit: 500,000₫ per adult');
  assert.equal(en.depositL1, 'Deducted from your final bill. Kids under 12: no deposit.');

  const vi = JSON.parse(fs.readFileSync(new URL('vi.json', i18nDir), 'utf8')).festive;
  assert.equal(vi.homeCardTitle1, '🎄 Giáng Sinh & Năm mới bên biển');
  assert.equal(vi.homeCardTitle2, '🥂 Đón năm mới bên biển');
  assert.equal(vi.homeCardDates1, '24, 25, 31/12 & 01/01 · 17:00–22:00');
  assert.equal(vi.homeCardDates2, '31/12 & 01/01 · 17:00–22:00');
  assert.equal(vi.homeCardPrice, 'Set menu lễ hội từ 550.000đ/khách');
  assert.equal(vi.homeCardCta, 'Xem chương trình');
  assert.equal(vi.ctaChooseSets, 'Chọn set & đặt bàn');
  assert.equal(vi.depositTitle, 'Đặt cọc: 500.000đ/người lớn');
  assert.equal(vi.depositL1, 'Trừ thẳng vào hóa đơn. Trẻ em dưới 12 tuổi không cần cọc.');

  const requiredSetNames = [
    'Ong Lang Classic',
    'Island Seafood',
    'Lobster Sharing',
    'Royal Solo Lobster',
    'Green Festive'
  ];

  const requiredDigitsPriceChecks = [
    ['bar1', /550[.,\s]?000/],
    ['bar2', /550[.,\s]?000/],
    ['homeCardPrice', /550[.,\s]?000/],
    ['homeCardDates1', /17[:h]00[–-]22[:h]00/],
    ['homeCardDates2', /17[:h]00[–-]22[:h]00/],
    ['set3Portion', /500g/],
    ['set3Portion', /2/],
    ['set4Portion', /500g/],
    ['depositTitle', /500[.,\s]?000/],
    ['optEvening24', /24/],
    ['optEvening25', /25/],
    ['optEvening31', /31/],
    ['optEvening01', /2027/],
    ['progSlot1', /17[:h]00\s*[–-]\s*18[:h]00.*17[:h]45[–-]17[:h]50/],
    ['dep1', /500[.,\s]?000/],
    ['dep2', /500[.,\s]?000/],
    ['seoDesc', /550[.,\s]?000/],
    ['set1Price', /690[.,\s]?000/],
    ['set2Price', /890[.,\s]?000/],
    ['set3Price', /1[.,\s]?350[.,\s]?000/],
    ['set4Price', /1[.,\s]?790[.,\s]?000/],
    ['set5Price', /550[.,\s]?000/],
    ['depositText', /500[.,\s]?000/],
    ['datesXmas', /17[:h]00[–-]22[:h]00/],
    ['datesNy', /17[:h]00[–-]22[:h]00/],
    ['card1Slot1', /17[:h]00\s*[–-]\s*18[:h]00.*17[:h]45/],
    ['card1Slot2', /18[:h]00\s*[–-]\s*20[:h]30/],
    ['card1Slot3', /20[:h]30\s*[–-]\s*22[:h]00/],
    ['card2Slot1', /17[:h]00\s*[–-]\s*18[:h]00.*17[:h]50/],
    ['card2Slot2', /18[:h]00\s*[–-]\s*20[:h]30/],
    ['card2Slot3', /20[:h]30\s*[–-]\s*22[:h]00/],
    ['cancelRow1FullRefund', /21/],
    ['cancelRow1NonRefund', /22/],
    ['cancelRow2FullRefund', /22/],
    ['cancelRow2NonRefund', /23/],
    ['cancelRow3FullRefund', /28/],
    ['cancelRow3NonRefund', /29/],
    ['cancelRow4FullRefund', /29/],
    ['cancelRow4NonRefund', /30/],
    ['depositL1', /12/],
    ['lblKids', /12/],
    ['barNote', /2.*9[:h]00[–-]21[:h]00/],
    ['estDeposit', /500[.,\s]?000/],
    ['successBody', /2.*9[:h]00[–-]21[:h]00/],
    ['successAfterHours', /9[:h]00[–-]21[:h]00/],
    ['formMsgWeb', /17[:h]00[–-]22[:h]00.*2.*9[:h]00[–-]21[:h]00.*500[.,\s]?000.*12/]
  ];

  for (const lang of LOCALES) {
    const full = JSON.parse(fs.readFileSync(new URL(`${lang}.json`, i18nDir), 'utf8'));
    const dict = full.festive;
    assert.ok(dict, `${lang}.json must contain festive namespace`);
    assert.equal(full.book.phonePlaceholder.includes('989 259 626'), false, `${lang}: phonePlaceholder must not use restaurant phone`);
    assert.equal(dict.dep1.toLowerCase().includes('whatsapp'), false, `${lang}: dep1 must not mention WhatsApp`);
    assert.equal(dict.dep2.toLowerCase().includes('whatsapp'), false, `${lang}: dep2 must not mention WhatsApp`);
    assert.match(dict.dep1, /12/, `${lang}: dep1 must mention under 12`);
    assert.match(dict.dep2, /12/, `${lang}: dep2 must mention under 12`);

    const allSets = [dict.set1Title, dict.set2Title, dict.set3Title, dict.set4Title, dict.set5Title].join(' | ');
    for (const setName of requiredSetNames) {
      assert.ok(allSets.includes(setName), `${lang}: set name "${setName}" must remain in English`);
    }

    for (const [key, pattern] of requiredDigitsPriceChecks) {
      assert.match(dict[key], pattern, `${lang}.festive.${key} failed pattern check (${pattern})`);
    }

    const combinedText = Object.values(dict).join(' ').toLowerCase();
    assert.equal(combinedText.includes('đánh bắt'), false, `${lang}: must not contain "đánh bắt"`);
    assert.equal(combinedText.includes('live lobster'), false, `${lang}: must not contain "live lobster"`);
    assert.equal(/\b0?8:00\b/.test(combinedText), false, `${lang}: must not contain 8:00 opening hours`);
  }
});

test('AG-024 estimates, Vietnamese POS note §3, book page prefix §4, and API slot validation', () => {
  const est = calculateFestiveEstimates(
    [
      { id: 'set1', qty: 1 },
      { id: 'set3', qty: 2 }
    ],
    3
  );
  assert.equal(est.hasSets, true);
  assert.equal(est.foodTotalVnd, 3390000);
  assert.equal(est.depositTotalVnd, 1500000);
  assert.equal(formatVndByLocale(est.foodTotalVnd, 'vi'), '3.390.000đ');
  assert.equal(formatVndByLocale(est.depositTotalVnd, 'en'), '1,500,000₫');

  const noSetsEst = calculateFestiveEstimates([], 2);
  assert.equal(noSetsEst.hasSets, false);
  assert.equal(noSetsEst.foodTotalVnd, 0);
  assert.equal(noSetsEst.depositTotalVnd, 1000000);

  const noteWithSets = buildFestivePosNote({
    date: '2026-12-31',
    adults: 3,
    kids: 1,
    chosenSets: [
      { id: 'set1', enTitle: 'Set 1 – Ong Lang Classic', qty: 1 },
      { id: 'set3', enTitle: 'Set 3 – Lobster Sharing', qty: 2 }
    ],
    lang: 'ru',
    guestNote: 'Không ăn hành'
  });
  assert.equal(
    noteWithSets,
    '[LỄ HỘI – CHỜ CỌC] Tối Giao thừa 31/12\n' +
      'NL: 3 · TE (<12t): 1 · Cọc: 1.500.000đ\n' +
      'Set: Set 1 – Ong Lang Classic × 1; Set 3 – Lobster Sharing × 2\n' +
      'Ngôn ngữ khách: ru\n' +
      'Ghi chú khách: Không ăn hành'
  );

  const noteNoSets = buildFestivePosNote({
    date: '2026-12-24',
    adults: 2,
    kids: 0,
    chosenSets: [],
    lang: 'en',
    guestNote: ''
  });
  assert.ok(noteNoSets.includes('Set: chưa chọn'));
  assert.ok(noteNoSets.includes('Tối Giáng Sinh 24/12'));

  assert.equal(
    buildBookPageFestiveNote('Near sea'),
    '[LỄ HỘI – CHỜ CỌC] (chưa chọn set — đặt từ trang Đặt bàn)\nNear sea'
  );

  // Vietnam UTC+7 business hours check (9:00-21:00)
  assert.equal(isVietnamAfterHours(Date.parse('2026-12-24T08:59:59+07:00')), true);
  assert.equal(isVietnamAfterHours(Date.parse('2026-12-24T09:00:00+07:00')), false);
  assert.equal(isVietnamAfterHours(Date.parse('2026-12-24T20:59:59+07:00')), false);
  assert.equal(isVietnamAfterHours(Date.parse('2026-12-24T21:00:00+07:00')), true);

  // API only accepts 30-min intervals 17:00-21:00 (no 17:15 / 17:45)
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

test('AG-026a & AG-026: festive booking buttons never disabled, PDFs <= 1.5 MiB, and 8-locale keys exist', () => {
  const festiveView = fs.readFileSync(new URL('../src/views/FestiveView.astro', import.meta.url), 'utf8');
  assert.equal(festiveView.includes('is-disabled'), false, 'FestiveView must not contain is-disabled');
  assert.match(festiveView, /data-booking-send-wa/);
  assert.match(festiveView, /data-festive-web-submit/);
  assert.match(festiveView, /id="festive-email"/);

  // Verify the 6 festive PDFs exist and are <= 1.5 MiB (and all-sets.pdf <= 1.2 MB per AG-026b)
  const maxPdfBytes = Math.floor(1.5 * 1024 * 1024);
  for (const fname of [
    'bamboo-festive-2026-set1.pdf',
    'bamboo-festive-2026-set2.pdf',
    'bamboo-festive-2026-set3.pdf',
    'bamboo-festive-2026-set4.pdf',
    'bamboo-festive-2026-set5.pdf',
    'bamboo-festive-2026-all-sets.pdf'
  ]) {
    const stat = fs.statSync(new URL(`../public/festive-2026/menus/${fname}`, import.meta.url));
    const limit = fname === 'bamboo-festive-2026-all-sets.pdf' ? 1_200_000 : maxPdfBytes;
    assert.ok(stat.size > 0 && stat.size <= limit, `${fname} size ${stat.size} exceeds limit (${limit})`);
  }
  const ogStat = fs.statSync(new URL('../public/festive-2026/festive-og.jpg', import.meta.url));
  assert.ok(ogStat.size > 10000, 'festive-og.jpg missing or too small');

  for (const lang of ['en', 'vi', 'fr', 'de', 'ru', 'ko', 'ja', 'zh']) {
    const json = JSON.parse(fs.readFileSync(new URL(`../src/i18n/${lang}.json`, import.meta.url), 'utf8'));
    assert.ok(json.festive?.waEveningUnchosen?.trim(), `${lang} missing festive.waEveningUnchosen`);
    assert.ok(json.festive?.pickEvening?.trim(), `${lang} missing festive.pickEvening`);
    assert.ok(json.festive?.chooseEveningBtn?.trim(), `${lang} missing festive.chooseEveningBtn`);
    assert.ok(json.festive?.estTitle?.trim(), `${lang} missing festive.estTitle`);
    assert.ok(json.festive?.stickyCta?.trim(), `${lang} missing festive.stickyCta`);
    assert.ok(json.festive?.setsHeading?.trim(), `${lang} missing festive.setsHeading`);
  }
  const en = JSON.parse(fs.readFileSync(new URL('../src/i18n/en.json', import.meta.url), 'utf8'));
  const vi = JSON.parse(fs.readFileSync(new URL('../src/i18n/vi.json', import.meta.url), 'utf8'));
  assert.equal(en.festive.waEveningUnchosen, '(not chosen yet)');
  assert.equal(vi.festive.waEveningUnchosen, '(chưa chọn)');
  assert.equal(en.festive.setsHeading, 'Five set menus');
  assert.equal(vi.festive.setsHeading, 'Năm set menu');
});
