// Non-blocking menu translation coverage check (AG-023).
// Runs after `astro build`: warns on missing/stale menu items vs live POS API,
// writes dist/menu-i18n-report.json, and NEVER fails build (exit code always 0).
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { computeMenuItemSrc } from '../src/lib/menu-i18n-core.mjs';

const SITE_DIR = fileURLToPath(new URL('../', import.meta.url));
const MENU_I18N_DIR = path.join(SITE_DIR, 'src/i18n/menu');
const DIST_DIR = path.join(SITE_DIR, 'dist');
const API_BASE = process.env.PUBLIC_API_BASE || 'https://bamboorestaurant.vn/api/public/v1';
const TRANSLATED_LANGS = ['fr', 'de', 'ru', 'ko', 'ja', 'zh'];
const TAG_LANGS = ['vi', ...TRANSLATED_LANGS];

const report = {
  generated_at: new Date().toISOString(),
  api_base: API_BASE,
  api_categories: 0,
  api_items: 0,
  missing: [],
  stale: [],
  missing_categories: [],
  missing_tags: [],
  error: null
};

try {
  const url = `${API_BASE}/menu?lang=en`;
  const res = await fetch(url);
  if (!res.ok) {
    throw new Error(`HTTP ${res.status} ${res.statusText}`);
  }
  const categories = await res.json();
  if (!Array.isArray(categories)) {
    throw new Error('Unexpected API payload (expected array)');
  }

  report.api_categories = categories.length;
  const apiItems = [];
  for (const cat of categories) {
    for (const item of cat.items || []) {
      apiItems.push(item);
    }
  }
  report.api_items = apiItems.length;

  for (const lang of TRANSLATED_LANGS) {
    const dictPath = path.join(MENU_I18N_DIR, `${lang}.json`);
    if (!fs.existsSync(dictPath)) {
      console.warn(`WARNING: missing translation file for ${lang}`);
      continue;
    }
    const dict = JSON.parse(fs.readFileSync(dictPath, 'utf8'));

    for (const cat of categories) {
      const trCat = dict.categories?.[String(cat.id)];
      if (!trCat || !trCat.name) {
        console.warn(`WARNING: missing ${lang} cat ${cat.id} ${cat.name}`);
        report.missing_categories.push({ lang, id: cat.id, name: cat.name });
      }
    }

    for (const item of apiItems) {
      const trItem = dict.items?.[String(item.id)];
      const currentSha = computeMenuItemSrc(item);
      if (!trItem || !trItem.name) {
        console.warn(`WARNING: missing ${lang} ${item.id} ${item.name}`);
        report.missing.push({ lang, id: item.id, name: item.name });
      } else if (trItem._src !== currentSha) {
        console.warn(`WARNING: stale ${lang} ${item.id} (file=${trItem._src || 'none'}, api=${currentSha})`);
        report.stale.push({ lang, id: item.id, name: item.name, file_src: trItem._src || null, api_src: currentSha });
      }
    }
  }

  // Also check en.json item _src freshness
  const enPath = path.join(MENU_I18N_DIR, 'en.json');
  if (fs.existsSync(enPath)) {
    const enDict = JSON.parse(fs.readFileSync(enPath, 'utf8'));
    for (const item of apiItems) {
      const trItem = enDict.items?.[String(item.id)];
      if (trItem) {
        const currentSha = computeMenuItemSrc(item);
        if (trItem._src !== currentSha) {
          console.warn(`WARNING: stale en ${item.id} (file=${trItem._src || 'none'}, api=${currentSha})`);
          report.stale.push({ lang: 'en', id: item.id, name: item.name, file_src: trItem._src || null, api_src: currentSha });
        }
      }
    }
  }

  // Check tags.json coverage across vi + 6 languages
  const tagsPath = path.join(MENU_I18N_DIR, 'tags.json');
  const tagsMap = fs.existsSync(tagsPath)
    ? (JSON.parse(fs.readFileSync(tagsPath, 'utf8'))?.tags || {})
    : {};
  const uniqueTags = new Set();
  for (const item of apiItems) {
    for (const tag of item.tags || []) {
      if (tag) uniqueTags.add(tag);
    }
  }
  for (const tag of uniqueTags) {
    for (const lang of TAG_LANGS) {
      if (!tagsMap[tag]?.[lang]) {
        console.warn(`WARNING: missing tag ${lang} ${tag}`);
        report.missing_tags.push({ lang, tag });
      }
    }
  }

  console.log(
    `Menu i18n check: ${apiItems.length} API items x ${TRANSLATED_LANGS.length} langs -> ` +
    `${report.missing.length} missing item warning(s), ${report.stale.length} stale warning(s), ` +
    `${report.missing_categories.length} missing category warning(s), ${report.missing_tags.length} missing tag warning(s) (non-blocking).`
  );
} catch (err) {
  report.error = String(err?.message || err);
  console.warn(`WARNING: menu-i18n-check could not fetch API (${report.error}). Skipping non-blockingly.`);
}

try {
  fs.mkdirSync(DIST_DIR, { recursive: true });
  fs.writeFileSync(path.join(DIST_DIR, 'menu-i18n-report.json'), JSON.stringify(report, null, 2) + '\n', 'utf8');
} catch (err) {
  console.warn(`WARNING: could not write dist/menu-i18n-report.json: ${err?.message || err}`);
}

process.exit(0);
