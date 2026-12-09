/**
 * Bamboo Restaurant API Client for Astro build-time static generation.
 * Fetches from the AG-008 public data endpoints.
 */

export interface MenuItem {
  id: number;
  slug: string;
  name: string;
  name_vi: string;
  description: string;
  price_vnd: number | null;
  price_note: string | null;
  image_url: string | null;
  ingredients?: string | null;
  serving_size?: string | null;
  tags?: string[];
  available: boolean;
}

export interface MenuCategory {
  id: number;
  slug: string;
  name: string;
  name_vi: string;
  description: string;
  items: MenuItem[];
}

export interface SiteFacts {
  name: string;
  address: string;
  address_vi: string;
  phone: string;
  whatsapp: string;
  zalo: string;
  hours: {
    open: string;
    close: string;
    bookings_from: string;
    bookings_to: string;
    slots: string[];
  };
  seasonal_closure: {
    start: string;
    end: string;
    description_en: string;
    description_vi: string;
  };
  capacity: {
    hall_tables: number;
    sand_tables: number;
  };
  sunbeds: Array<{
    duration: string;
    price: number;
    description: string;
  }>;
  massage: Array<{
    service: string;
    duration: string;
    price: number;
  }>;
}

// Category 11: "Dịch vụ khác" (sunbed item 68, already represented in beach & massage section)
export const HIDDEN_CATEGORY_IDS = [11];

// Menu dish IDs that have confirmed real restaurant photos (empty by default per owner instruction: "some are real, some are from internet")
// Owner-confirmed real photos (FACTS_REGISTER, 2026-11-20) + packaged drinks where the maker's
// photo is acceptable. Any other dish shows the sand tile. Claude maintains this list.
// Photo rule lives in a plain JS module so tests/is-real-photo.test.mjs runs on Node 20.
export { REAL_PHOTO_IDS, isRealPhoto, showPhoto } from './real-photo.mjs';

// API base URL must be explicitly provided via PUBLIC_API_BASE in both CI and TLB builds
const rawApiBase = (typeof import.meta !== 'undefined' && import.meta.env && import.meta.env.PUBLIC_API_BASE)
  ? import.meta.env.PUBLIC_API_BASE
  : process.env.PUBLIC_API_BASE;

if (!rawApiBase) {
  throw new Error('[Build Error] PUBLIC_API_BASE environment variable is required and missing.');
}
export const API_BASE = rawApiBase;

export async function getMenu(lang: string = 'en'): Promise<MenuCategory[]> {
  const url = `${API_BASE}/menu?lang=${lang}`;
  try {
    const res = await fetch(url);
    if (!res.ok) {
      throw new Error(`[API Error] Failed to fetch menu from ${url}: HTTP ${res.status} ${res.statusText}`);
    }
    const data: MenuCategory[] = await res.json();
    if (!Array.isArray(data) || data.length === 0) {
      throw new Error(`[API Error] Empty or invalid menu data returned from ${url}`);
    }
    // Filter hidden categories
    return data.filter(cat => !HIDDEN_CATEGORY_IDS.includes(cat.id));
  } catch (err: any) {
    console.error(`CRITICAL BUILD ERROR: Unable to load Bamboo Restaurant menu from API:`, err);
    throw new Error(`Build failed: Menu API is unreachable (${err?.message || err}). Never publish empty prices.`);
  }
}

export async function getSite(lang: string = 'en'): Promise<SiteFacts> {
  const url = `${API_BASE}/site`;
  try {
    const res = await fetch(url);
    if (!res.ok) {
      throw new Error(`[API Error] Failed to fetch site facts from ${url}: HTTP ${res.status} ${res.statusText}`);
    }
    const data: SiteFacts = await res.json();
    if (!data || !data.name || !data.hours) {
      throw new Error(`[API Error] Invalid site facts returned from ${url}`);
    }
    return data;
  } catch (err: any) {
    console.error(`CRITICAL BUILD ERROR: Unable to load Bamboo Restaurant site facts:`, err);
    throw new Error(`Build failed: Site API is unreachable (${err?.message || err}).`);
  }
}

export function formatPrice(
  priceVnd: number | null | undefined,
  priceNote: string | null | undefined,
  marketPriceLabel: string = 'Market price'
): string {
  const hasVnd = typeof priceVnd === 'number' && priceVnd > 0;
  if (priceNote && priceNote.trim().length > 0) {
    const trimmed = priceNote.trim();
    if (!hasVnd && trimmed.toLowerCase() === 'market price') {
      return marketPriceLabel;
    }
    return trimmed;
  }
  if (hasVnd) {
    return (priceVnd as number).toLocaleString('en-US') + ' ₫';
  }
  return marketPriceLabel;
}

/**
 * Strips leading emojis and whitespace from tag strings (e.g. "🔥 Charcoal Grilled" -> "Charcoal Grilled")
 */
export function stripLeadingEmoji(text: string): string {
  if (!text) return '';
  return text.replace(/^[\p{Emoji}\p{Symbol}\s]+/u, '').trim();
}
