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
export const REAL_PHOTO_IDS: number[] = [1, 5, 16, 17, 50, 51, 53, 54, 55, 56, 57, 61, 65, 66, 67];

/**
 * Determines whether a dish has a confirmed real photo.
 * Returns true if:
 * 1. The dish ID is explicitly in REAL_PHOTO_IDS; OR
 * 2. The dish image URL filename carries an admin-upload date on or after 2026-11-20 (YYYYMMDD >= 20261120).
 *    Admin uploads in Bamboo CMS follow the pattern: <slug>-YYYYMMDD-HHMMSS-xxxx.<ext>
 * This allows the restaurant owner to upload new dish photos in CMS and have them appear automatically.
 */
export function isRealPhoto(item: MenuItem | { id: number; image_url?: string | null } | null | undefined): boolean {
  if (!item || !item.image_url) {
    return false;
  }

  if (REAL_PHOTO_IDS.includes(item.id)) {
    return true;
  }

  // Extract filename from URL (stripping query string if present)
  const cleanUrl = item.image_url.split('?')[0];
  const filename = cleanUrl.substring(cleanUrl.lastIndexOf('/') + 1);

  // Match pattern: -YYYYMMDD-HHMMSS-xxxx.ext
  const match = filename.match(/-(\d{4})(\d{2})(\d{2})-\d{6}-[a-z0-9]+\.[a-z0-9]+$/i);
  if (match) {
    const [_, year, month, day] = match;
    const ymd = `${year}${month}${day}`;
    if (ymd >= '20261120') {
      return true;
    }
  }

  return false;
}

// Default to staging API URL; can be overridden via PUBLIC_API_BASE env var
export const API_BASE = (typeof import.meta !== 'undefined' && import.meta.env && import.meta.env.PUBLIC_API_BASE)
  ? import.meta.env.PUBLIC_API_BASE
  : (process.env.PUBLIC_API_BASE || 'https://staging.bamboorestaurant.vn/api/public/v1');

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

export function formatPrice(priceVnd: number | null | undefined, priceNote: string | null | undefined): string {
  if (priceNote && priceNote.trim().length > 0) {
    return priceNote.trim();
  }
  if (typeof priceVnd === 'number' && priceVnd > 0) {
    return priceVnd.toLocaleString('en-US') + ' ₫';
  }
  return 'Market price';
}

/**
 * Strips leading emojis and whitespace from tag strings (e.g. "🔥 Charcoal Grilled" -> "Charcoal Grilled")
 */
export function stripLeadingEmoji(text: string): string {
  if (!text) return '';
  return text.replace(/^[\p{Emoji}\p{Symbol}\s]+/u, '').trim();
}
