import assert from 'node:assert/strict';
import fs from 'node:fs';
import test from 'node:test';
import { localizeMenuWithDict, computeMenuItemSrc } from '../src/lib/menu-i18n-core.mjs';

const menuDir = new URL('../src/i18n/menu/', import.meta.url);
const readDict = (lang) => JSON.parse(fs.readFileSync(new URL(`${lang}.json`, menuDir), 'utf8'));

const SAMPLE_MENU = [
  {
    id: 1,
    slug: 'appetizer-meat',
    name: 'Appetizer & Meat',
    name_vi: 'Khai Vị & Món Thịt',
    description: 'Delicious starters',
    items: [
      {
        id: 1,
        slug: 'fried-spring-roll',
        name: 'Fried Spring Roll Hanoi',
        name_vi: 'Chả giò Hà Nội',
        description: 'Crispy spring rolls',
        price_vnd: 120000,
        price_note: null,
        image_url: 'https://example.com/1.jpg',
        ingredients: 'Pork, shrimp',
        serving_size: '1 portion',
        tags: ['Starter'],
        available: true
      },
      {
        id: 80,
        slug: 'mon-test-tam',
        name: 'Món Test Tạm',
        name_vi: 'Món Test Tạm',
        description: '',
        price_vnd: 100000,
        price_note: null,
        image_url: null,
        ingredients: null,
        serving_size: null,
        tags: [],
        available: true
      }
    ]
  },
  {
    id: 12,
    slug: 'ice-cream',
    name: 'Kem Lạnh',
    name_vi: 'Kem Lạnh',
    description: '',
    items: [
      {
        id: 69,
        slug: 'ice-cream',
        name: 'ICE Cream',
        name_vi: 'Kem',
        description: '',
        price_vnd: 40000,
        price_note: null,
        image_url: null,
        ingredients: null,
        serving_size: null,
        tags: [],
        available: true
      }
    ]
  }
];

test('localizeMenu applies translated categories and item fields without mutating or altering price/id/name_vi', () => {
  const snapshot = JSON.stringify(SAMPLE_MENU);
  const frDict = readDict('fr');
  const out = localizeMenuWithDict(SAMPLE_MENU, 'fr', frDict);

  // Input menu must remain untouched
  assert.equal(JSON.stringify(SAMPLE_MENU), snapshot);

  // Localized category name & description
  assert.equal(out[0].name, frDict.categories['1'].name);
  assert.equal(out[0].description, frDict.categories['1'].description);

  // Localized item fields + preserved price, id, slug, image_url, name_vi
  const item1 = out[0].items[0];
  assert.equal(item1.name, frDict.items['1'].name);
  assert.equal(item1.description, frDict.items['1'].description);
  assert.equal(item1.ingredients, frDict.items['1'].ingredients);
  assert.equal(item1.serving_size, frDict.items['1'].serving_size);
  assert.equal(item1.id, 1);
  assert.equal(item1.slug, 'fried-spring-roll');
  assert.equal(item1.name_vi, 'Chả giò Hà Nội');
  assert.equal(item1.price_vnd, 120000);
  assert.equal(item1.image_url, 'https://example.com/1.jpg');

  // Untranslated item (id 80) falls back cleanly to API EN text
  const item80 = out[0].items[1];
  assert.equal(item80.name, 'Món Test Tạm');
});

test('localizeMenu applies EN category/item fixes cleanly and leaves VI unchanged', () => {
  const enDict = readDict('en');
  const enOut = localizeMenuWithDict(SAMPLE_MENU, 'en', enDict);
  assert.equal(enOut[1].name, 'Ice Cream');
  assert.equal(enOut[1].description, 'Ice cream');
  assert.equal(enOut[1].items[0].name, 'Ice Cream');

  // VI keeps original API fields untouched even if a dict is passed
  const viOut = localizeMenuWithDict(SAMPLE_MENU, 'vi', readDict('fr'));
  assert.equal(viOut[0].name, 'Appetizer & Meat');
  assert.equal(viOut[0].items[0].name, 'Fried Spring Roll Hanoi');
  assert.equal(viOut[0].items[0].name_vi, 'Chả giò Hà Nội');
});

test('All 7 site/src/i18n/menu JSON files load cleanly with 12 categories & 70 _src-stamped items (fr/de/ru/ko/ja/zh)', () => {
  for (const lang of ['fr', 'de', 'ru', 'ko', 'ja', 'zh']) {
    const dict = readDict(lang);
    assert.equal(Object.keys(dict.categories).length, 12, `${lang} categories count`);
    assert.equal(Object.keys(dict.items).length, 70, `${lang} items count`);
    for (const [id, item] of Object.entries(dict.items)) {
      assert.ok(typeof item.name === 'string' && item.name.length > 0, `${lang} item ${id} missing name`);
      assert.match(item._src || '', /^[0-9a-f]{10}$/, `${lang} item ${id} missing 10-hex _src`);
    }
    assert.equal(dict.items['80'], undefined, `${lang} must NOT translate item 80`);
  }
  const hash = computeMenuItemSrc({ name: 'A', description: 'B', ingredients: 'C', serving_size: 'D' });
  assert.match(hash, /^[0-9a-f]{10}$/);
});

test('DishDetailDialog uses localized menu.servingLabel and menu.vietnameseNameLabel across all 8 locales', () => {
  const uiDir = new URL('../src/i18n/', import.meta.url);
  for (const lang of ['en', 'vi', 'fr', 'de', 'ru', 'ko', 'ja', 'zh']) {
    const ui = JSON.parse(fs.readFileSync(new URL(`${lang}.json`, uiDir), 'utf8'));
    assert.ok(typeof ui.menu?.servingLabel === 'string' && ui.menu.servingLabel.trim().length > 0, `${lang} menu.servingLabel`);
    assert.ok(typeof ui.menu?.vietnameseNameLabel === 'string' && ui.menu.vietnameseNameLabel.trim().length > 0, `${lang} menu.vietnameseNameLabel`);
    assert.ok(typeof ui.menu?.categoriesNavLabel === 'string' && ui.menu.categoriesNavLabel.trim().length > 0, `${lang} menu.categoriesNavLabel`);
    assert.ok(ui.menu?.viewDetailsAria?.includes('{name}') && ui.menu?.viewDetailsAria?.includes('{price}'), `${lang} menu.viewDetailsAria placeholders`);
    assert.ok(typeof ui.menu?.dishPhotoAlt === 'string' && ui.menu.dishPhotoAlt.trim().length > 0, `${lang} menu.dishPhotoAlt`);
    assert.ok(typeof ui.menu?.waFallbackDish === 'string' && ui.menu.waFallbackDish.trim().length > 0, `${lang} menu.waFallbackDish`);
    assert.ok(ui.menu?.waAskDish?.includes('{dish}'), `${lang} menu.waAskDish {dish}`);
  }
  const dialogSrc = fs.readFileSync(new URL('../src/components/DishDetailDialog.astro', import.meta.url), 'utf8');
  assert.equal(dialogSrc.includes("'Serving: '"), false);
  assert.equal(dialogSrc.includes("'Vietnamese name: '"), false);
  assert.equal(dialogSrc.includes("'Market price'"), false);
  assert.equal(dialogSrc.includes("'Dish photo'"), false);
  assert.equal(dialogSrc.includes('Close dish details'), false);
  assert.equal(dialogSrc.includes('I%20would%20like%20to%20ask%20about'), false);
  assert.ok(dialogSrc.includes("data-serving-label={t('menu.servingLabel')}"));
  assert.ok(dialogSrc.includes("data-vi-name-label={t('menu.vietnameseNameLabel')}"));
});

test('localizeMenuWithDict translates item.tags across vi and 6 other locales while falling back unknown tags to EN', () => {
  const tagsJson = JSON.parse(fs.readFileSync(new URL('tags.json', menuDir), 'utf8'));
  assert.equal(Object.keys(tagsJson.tags).length, 68);
  const sampleWithTags = [
    {
      ...SAMPLE_MENU[0],
      items: [
        {
          ...SAMPLE_MENU[0].items[0],
          tags: ['⭐ Classic Starter', 'Bamboo Specialty', 'Brand New Tag']
        }
      ]
    }
  ];
  const viOut = localizeMenuWithDict(sampleWithTags, 'vi', null, tagsJson.tags);
  assert.equal(viOut[0].items[0].name, 'Fried Spring Roll Hanoi');
  assert.deepEqual(viOut[0].items[0].tags, [
    tagsJson.tags['⭐ Classic Starter'].vi,
    tagsJson.tags['Bamboo Specialty'].vi,
    'Brand New Tag'
  ]);

  const ruOut = localizeMenuWithDict(sampleWithTags, 'ru', readDict('ru'), tagsJson.tags);
  assert.deepEqual(ruOut[0].items[0].tags, [
    tagsJson.tags['⭐ Classic Starter'].ru,
    tagsJson.tags['Bamboo Specialty'].ru,
    'Brand New Tag'
  ]);

  const enOut = localizeMenuWithDict(sampleWithTags, 'en', readDict('en'), tagsJson.tags);
  assert.deepEqual(enOut[0].items[0].tags, ['⭐ Classic Starter', 'Bamboo Specialty', 'Brand New Tag']);
});
