import en from './en.json';
import vi from './vi.json';
import fr from './fr.json';
import de from './de.json';
import ru from './ru.json';
import ko from './ko.json';
import ja from './ja.json';
import zh from './zh.json';

export const LOCALES = ['en', 'vi', 'fr', 'de', 'ru', 'ko', 'ja', 'zh'] as const;
export type Locale = typeof LOCALES[number];

export const DEFAULT_LOCALE: Locale = 'en';

export const LOCALE_NAMES: Record<Locale, string> = {
  en: 'English',
  vi: 'Tiếng Việt',
  fr: 'Français',
  de: 'Deutsch',
  ru: 'Русский',
  ko: '한국어',
  ja: '日本語',
  zh: '中文',
};

export const OG_LOCALES: Record<Locale, string> = {
  en: 'en_US',
  vi: 'vi_VN',
  fr: 'fr_FR',
  de: 'de_DE',
  ru: 'ru_RU',
  ko: 'ko_KR',
  ja: 'ja_JP',
  zh: 'zh_CN',
};

const dictionaries: Record<Locale, Record<string, any>> = {
  en,
  vi,
  fr,
  de,
  ru,
  ko,
  ja,
  zh,
};

export function isValidLocale(lang: string): lang is Locale {
  return LOCALES.includes(lang as Locale);
}

export function useTranslations(lang: string = DEFAULT_LOCALE) {
  const currentLocale: Locale = isValidLocale(lang) ? lang : DEFAULT_LOCALE;
  const dict = dictionaries[currentLocale] || dictionaries.en;
  const fallbackDict = dictionaries.en;

  return function t(path: string): string {
    const keys = path.split('.');
    
    // Attempt lookup in current dictionary
    let value: any = dict;
    for (const key of keys) {
      if (value && typeof value === 'object' && key in value) {
        value = value[key];
      } else {
        value = undefined;
        break;
      }
    }

    if (value !== undefined && typeof value === 'string') {
      return value;
    }

    // Fallback to English dictionary
    let fallbackVal: any = fallbackDict;
    for (const key of keys) {
      if (fallbackVal && typeof fallbackVal === 'object' && key in fallbackVal) {
        fallbackVal = fallbackVal[key];
      } else {
        fallbackVal = undefined;
        break;
      }
    }

    if (fallbackVal !== undefined && typeof fallbackVal === 'string') {
      return fallbackVal;
    }

    return path;
  };
}

/**
 * Returns the localized URL path for a given target language based on the current path.
 * e.g. current = '/menu', target = 'vi' -> '/vi/menu'
 *      current = '/vi/menu', target = 'en' -> '/menu'
 *      current = '/fr/beach', target = 'de' -> '/de/beach'
 *      current = '/', target = 'vi' -> '/vi'
 */
export function getLocalizedPath(currentPath: string, targetLang: Locale): string {
  // Normalize path
  let path = currentPath.split('?')[0].split('#')[0];
  if (!path.startsWith('/')) path = '/' + path;

  // Extract path without existing locale prefix
  const segments = path.split('/').filter(Boolean);
  if (segments.length > 0 && LOCALES.includes(segments[0] as Locale)) {
    segments.shift(); // remove existing locale segment
  }

  // 404 pages don't exist per-locale; language switcher on 404 should take user to locale root
  if (segments.length === 1 && (segments[0] === '404' || segments[0] === '404.html')) {
    return targetLang === DEFAULT_LOCALE ? '/' : `/${targetLang}/`;
  }

  // Check if the last segment is a file (e.g. 404.html)
  const lastSegment = segments[segments.length - 1] || '';
  const isFile = lastSegment.includes('.');

  const subPath = segments.length > 0 ? segments.join('/') + (isFile ? '' : '/') : '';

  if (targetLang === DEFAULT_LOCALE) {
    return subPath ? `/${subPath}` : '/';
  }

  return subPath ? `/${targetLang}/${subPath}` : `/${targetLang}/`;
}
