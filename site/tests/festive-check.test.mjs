import assert from 'node:assert/strict';
import fs from 'node:fs';
import test from 'node:test';
import {
  getFestivePeriod,
  parseVietnamTimestamp,
  isFestiveDate
} from '../src/lib/festive-date.mjs';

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
  assert.equal(en.depositL1, 'Deducted from your final bill.');
  assert.equal(en.depositL1.includes('Kids'), false);

  const vi = JSON.parse(fs.readFileSync(new URL('vi.json', i18nDir), 'utf8')).festive;
  assert.equal(vi.homeCardTitle1, '🎄 Giáng Sinh & Năm mới bên biển');
  assert.equal(vi.homeCardTitle2, '🥂 Đón năm mới bên biển');
  assert.equal(vi.homeCardDates1, '24, 25, 31/12 & 01/01 · 17:00–22:00');
  assert.equal(vi.homeCardDates2, '31/12 & 01/01 · 17:00–22:00');
  assert.equal(vi.homeCardPrice, 'Set menu lễ hội từ 550.000đ/khách');
  assert.equal(vi.homeCardCta, 'Xem chương trình');
  assert.equal(vi.ctaChooseSets, 'Chọn set & đặt bàn');
  assert.equal(vi.depositTitle, 'Đặt cọc: 500.000đ/người lớn');
  assert.equal(vi.depositL1, 'Trừ thẳng vào hóa đơn.');
  assert.equal(vi.depositL1.includes('Trẻ em'), false);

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
    ['cancelRow4NonRefund', /30/]
  ];

  for (const lang of LOCALES) {
    const dict = JSON.parse(fs.readFileSync(new URL(`${lang}.json`, i18nDir), 'utf8')).festive;
    assert.ok(dict, `${lang}.json must contain festive namespace`);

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
