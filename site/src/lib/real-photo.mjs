// Real-photo rule (AG-014 phase B). Plain JS so the unit test runs on Node 20 without TypeScript.
// Owner-confirmed real photos (FACTS_REGISTER, 2026-11-20) + packaged drinks where the maker's photo is fine.
export const REAL_PHOTO_IDS = [1, 5, 16, 17, 50, 51, 53, 54, 55, 56, 57, 61, 65, 66, 67];

// Bamboo admin menu uploads are named <slug>-YYYYMMDD-HHMMSS-xxxx.<ext>
// (BambooSystemController: $slugPrefix . '-' . date('Ymd-His') . '-' . Str::random(4)).
// Anything the owner uploads from 2026-11-20 on is treated as a real photo.
export const REAL_PHOTO_FROM = '20261120';

export function isRealPhoto(item) {
  if (!item || !item.image_url) return false;
  if (REAL_PHOTO_IDS.includes(item.id)) return true;
  const clean = String(item.image_url).split('?')[0];
  const file = clean.substring(clean.lastIndexOf('/') + 1);
  const m = file.match(/-(\d{8})-\d{6}-[a-z0-9]+\.[a-z0-9]+$/i);
  return !!m && m[1] >= REAL_PHOTO_FROM;
}

// Owner decision 2026-11-21: until he has photographed every dish, show the old website's
// photos too, marked as illustrative. Set to false to show real photos only.
export const SHOW_ILLUSTRATIVE_PHOTOS = true;

export function showPhoto(item) {
  if (!item || !item.image_url) return false;
  return isRealPhoto(item) || SHOW_ILLUSTRATIVE_PHOTOS;
}
