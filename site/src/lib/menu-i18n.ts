import type { MenuCategory } from './api';
import { localizeMenuWithDict } from './menu-i18n-core.mjs';

import enMenu from '@/i18n/menu/en.json';
import frMenu from '@/i18n/menu/fr.json';
import deMenu from '@/i18n/menu/de.json';
import ruMenu from '@/i18n/menu/ru.json';
import koMenu from '@/i18n/menu/ko.json';
import jaMenu from '@/i18n/menu/ja.json';
import zhMenu from '@/i18n/menu/zh.json';
import menuTags from '@/i18n/menu/tags.json';

const MENU_TAGS: Record<string, Record<string, string>> = (menuTags as any)?.tags || {};

const MENU_DICTS: Record<string, Record<string, any>> = {
  en: enMenu,
  fr: frMenu,
  de: deMenu,
  ru: ruMenu,
  ko: koMenu,
  ja: jaMenu,
  zh: zhMenu
};

/**
 * Return a localized copy of the menu for `lang`.
 * For `vi`, leaves existing Vietnamese behavior (`name_vi`) intact while localizing tags.
 * Missing translations or absent fields fall back to the API values (English).
 */
export function localizeMenu(menu: MenuCategory[], lang: string): MenuCategory[] {
  const dict = lang === 'vi' ? null : MENU_DICTS[lang] || null;
  return localizeMenuWithDict(menu, lang, dict, MENU_TAGS) as MenuCategory[];
}
