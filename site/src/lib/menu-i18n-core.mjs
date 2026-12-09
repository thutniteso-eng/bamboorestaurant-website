import crypto from 'node:crypto';

/**
 * First 10 hex chars of SHA-1 over EN `name|description|ingredients|serving_size`.
 */
export function computeMenuItemSrc(item) {
  const payload = [
    item?.name || '',
    item?.description || '',
    item?.ingredients || '',
    item?.serving_size || ''
  ].join('|');
  return crypto.createHash('sha1').update(payload, 'utf8').digest('hex').slice(0, 10);
}

function localizeTags(tags, lang, tagsMap) {
  if (!Array.isArray(tags)) return [];
  if (!lang || lang === 'en' || !tagsMap || typeof tagsMap !== 'object') {
    return [...tags];
  }
  return tags.map((tag) => {
    const mapped = tagsMap[tag]?.[lang];
    return typeof mapped === 'string' && mapped.length > 0 ? mapped : tag;
  });
}

/**
 * Pure translation applier shared between SSG build (`menu-i18n.ts`) and Node 20+ unit tests.
 * Returns a new copied array without mutating `menu`.
 * Preserves `id`, `slug`, `name_vi`, `price_vnd`, `price_note`, `image_url`, `available`.
 * Translates `item.tags` across all non-EN locales (including `vi`) when `tagsMap` is supplied.
 */
export function localizeMenuWithDict(menu, lang, dict, tagsMap = null) {
  if (!Array.isArray(menu)) return [];
  const shouldApply = lang !== 'vi' && dict && typeof dict === 'object';
  const catMap = (shouldApply && dict.categories) || {};
  const itemMap = (shouldApply && dict.items) || {};

  return menu.map((cat) => {
    const trCat = shouldApply ? catMap[String(cat.id)] : null;
    const catName =
      trCat && typeof trCat.name === 'string' && trCat.name.length > 0
        ? trCat.name
        : cat.name;
    const catDescription =
      trCat && typeof trCat.description === 'string' && trCat.description.length > 0
        ? trCat.description
        : cat.description;

    const localizedItems = Array.isArray(cat.items)
      ? cat.items.map((item) => {
          const localizedTags = localizeTags(item.tags, lang, tagsMap);
          const trItem = shouldApply ? itemMap[String(item.id)] : null;
          if (!trItem) {
            return {
              ...item,
              tags: localizedTags
            };
          }
          return {
            ...item,
            tags: localizedTags,
            name:
              typeof trItem.name === 'string' && trItem.name.length > 0
                ? trItem.name
                : item.name,
            description:
              typeof trItem.description === 'string' && trItem.description.length > 0
                ? trItem.description
                : item.description,
            ingredients:
              typeof trItem.ingredients === 'string' && trItem.ingredients.length > 0
                ? trItem.ingredients
                : item.ingredients,
            serving_size:
              typeof trItem.serving_size === 'string' && trItem.serving_size.length > 0
                ? trItem.serving_size
                : item.serving_size
          };
        })
      : [];

    return {
      ...cat,
      name: catName,
      description: catDescription,
      items: localizedItems
    };
  });
}
