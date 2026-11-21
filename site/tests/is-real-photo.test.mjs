import assert from 'node:assert/strict';
import { isRealPhoto, REAL_PHOTO_IDS } from '../src/lib/real-photo.mjs';

console.log('--- Running isRealPhoto unit tests ---');

// 1. Whitelisted dish IDs in REAL_PHOTO_IDS
for (const id of [1, 5, 16, 17, 50, 67]) {
  assert.equal(
    isRealPhoto({ id, image_url: 'https://bamboorestaurant.vn/images/bamboo/menus/some-dish.jpg' }),
    true,
    `Dish ID ${id} in REAL_PHOTO_IDS must return true`
  );
}

// 2. Dish not in REAL_PHOTO_IDS with legacy/external non-dated filename
assert.equal(
  isRealPhoto({ id: 99, image_url: 'https://bamboorestaurant.vn/images/bamboo/menus/grilled-pork.jpg' }),
  false,
  'Non-whitelisted dish with generic filename must return false'
);

// 3. Admin upload BEFORE 2026-11-20
assert.equal(
  isRealPhoto({ id: 99, image_url: 'https://bamboorestaurant.vn/images/bamboo/menus/uc-ga-chien-bo-20261028-152557-f61e.jpg' }),
  false,
  'Admin upload before 2026-11-20 must return false'
);

assert.equal(
  isRealPhoto({ id: 99, image_url: 'https://bamboorestaurant.vn/images/bamboo/menus/so-quat-nuong-20261023-111409-3uik.jpg' }),
  false,
  'Admin upload from 2026-10-23 must return false'
);

assert.equal(
  isRealPhoto({ id: 99, image_url: 'https://bamboorestaurant.vn/images/bamboo/menus/khoai-tay-chien-20261119-235959-cerw.png' }),
  false,
  'Admin upload from 2026-11-19 must return false'
);

// 4. Admin upload ON 2026-11-20
assert.equal(
  isRealPhoto({ id: 99, image_url: 'https://bamboorestaurant.vn/images/bamboo/menus/muc-nuong-20261120-000000-abcd.jpg' }),
  true,
  'Admin upload on 2026-11-20 00:00:00 must return true'
);

assert.equal(
  isRealPhoto({ id: 99, image_url: 'https://bamboorestaurant.vn/images/bamboo/menus/tom-hum-20261120-143000-xyz1.jpeg' }),
  true,
  'Admin upload on 2026-11-20 14:30:00 must return true'
);

// 5. Admin upload AFTER 2026-11-20
assert.equal(
  isRealPhoto({ id: 102, image_url: 'https://bamboorestaurant.vn/images/bamboo/menus/ca-chem-hap-20261121-101530-99aa.webp' }),
  true,
  'Admin upload after 2026-11-20 must return true'
);

assert.equal(
  isRealPhoto({ id: 200, image_url: 'https://bamboorestaurant.vn/images/bamboo/menus/cua-rang-me-20270115-180000-11bb.png' }),
  true,
  'Future admin upload must return true'
);

// 6. Query string handling
assert.equal(
  isRealPhoto({ id: 105, image_url: 'https://bamboorestaurant.vn/images/bamboo/menus/lau-hai-san-20261122-120000-abcd.jpg?v=2' }),
  true,
  'Admin upload with query parameter must return true'
);

// 7. Edge cases
assert.equal(isRealPhoto(null), false, 'null item must return false');
assert.equal(isRealPhoto(undefined), false, 'undefined item must return false');
assert.equal(isRealPhoto({ id: 99 }), false, 'item without image_url must return false');
assert.equal(isRealPhoto({ id: 99, image_url: null }), false, 'item with null image_url must return false');
assert.equal(isRealPhoto({ id: 99, image_url: '' }), false, 'item with empty image_url must return false');

console.log('ALL isRealPhoto unit tests PASSED successfully (14/14 checks)!');
