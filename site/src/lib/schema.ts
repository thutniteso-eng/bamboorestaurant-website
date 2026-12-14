import type { MenuCategory } from './api';
import { localizeMenu } from './menu-i18n';
import { getLocalizedPath, type Locale } from '@/i18n';

const siteOrigin = 'https://bamboorestaurant.vn';

export function getRestaurantSchema(lang: Locale) {
  const homeUrl = `${siteOrigin}${getLocalizedPath('/', lang)}`;
  const menuUrl = `${siteOrigin}${getLocalizedPath('/menu', lang)}`;

  return {
    '@context': 'https://schema.org',
    '@type': 'Restaurant',
    name: 'Bamboo Restaurant',
    telephone: '+84989259626',
    url: homeUrl,
    menu: menuUrl,
    acceptsReservations: true,
    servesCuisine: ['Vietnamese', 'Seafood'],
    priceRange: '₫₫',
    address: {
      '@type': 'PostalAddress',
      streetAddress: 'Tổ 5, Khu phố Ông Lang, Cửa Dương',
      addressLocality: 'Đặc khu Phú Quốc',
      addressRegion: 'Tỉnh An Giang',
      addressCountry: 'VN'
    },
    geo: {
      '@type': 'GeoCoordinates',
      latitude: 10.2485472,
      longitude: 103.9448954
    },
    openingHoursSpecification: [
      {
        '@type': 'OpeningHoursSpecification',
        dayOfWeek: [
          'Monday',
          'Tuesday',
          'Wednesday',
          'Thursday',
          'Friday',
          'Saturday',
          'Sunday'
        ],
        opens: '09:00',
        closes: '23:00'
      }
    ],
    hasMap: 'https://www.google.com/maps/search/?api=1&query=Bamboo+Restaurant+Ong+Lang&query_place_id=ChIJ_yUR8vKLpzERn2LSNdYecLs'
  };
}

export function getMenuSchema(categories: MenuCategory[], lang: Locale) {
  const localized = localizeMenu(categories, lang);
  const menuUrl = `${siteOrigin}${getLocalizedPath('/menu', lang)}`;

  return {
    '@context': 'https://schema.org',
    '@type': 'Menu',
    name: 'Bamboo Restaurant Menu',
    url: menuUrl,
    hasMenuSection: localized.map(cat => ({
      '@type': 'MenuSection',
      name: lang === 'vi' && cat.name_vi ? cat.name_vi : cat.name,
      description: cat.description || undefined,
      hasMenuItem: cat.items.map(item => {
        const itemObj: Record<string, any> = {
          '@type': 'MenuItem',
          name: lang === 'vi' && item.name_vi ? item.name_vi : item.name,
          description: item.description || undefined
        };

        // Skip market-price items (price_vnd === null or 0)
        if (item.price_vnd && item.price_vnd > 0) {
          itemObj.offers = {
            '@type': 'Offer',
            price: item.price_vnd,
            priceCurrency: 'VND'
          };
        }

        return itemObj;
      })
    }))
  };
}

export interface FestiveEventSchemaInput {
  lang: Locale;
  imageUrl: string;
  description: string;
  priceRange?: {
    lowPrice: number;
    highPrice: number;
  };
  events: Array<{
    name: string;
    startDate: string;
    endDate: string;
  }>;
}

/**
 * Schema.org JSON-LD graph containing the 4 Festive 2026-2027 Event entries (no aggregateRating).
 */
export function getFestiveEventsSchema(input: FestiveEventSchemaInput) {
  const pageUrl = `${siteOrigin}${getLocalizedPath('/festive-2026/', input.lang)}`;

  return {
    '@context': 'https://schema.org',
    '@graph': input.events.map((ev) => ({
      '@type': 'Event',
      name: ev.name,
      startDate: ev.startDate,
      endDate: ev.endDate,
      eventStatus: 'https://schema.org/EventScheduled',
      eventAttendanceMode: 'https://schema.org/OfflineEventAttendanceMode',
      location: {
        '@type': 'Place',
        name: 'Bamboo Restaurant',
        address: {
          '@type': 'PostalAddress',
          streetAddress: 'Tổ 5, Khu phố Ông Lang, Cửa Dương',
          addressLocality: 'Đặc khu Phú Quốc',
          addressRegion: 'Tỉnh An Giang',
          addressCountry: 'VN'
        },
        geo: {
          '@type': 'GeoCoordinates',
          latitude: 10.2485472,
          longitude: 103.9448954
        }
      },
      organizer: {
        '@type': 'Organization',
        name: 'Bamboo Restaurant',
        url: siteOrigin
      },
      image: [input.imageUrl],
      description: input.description,
      ...(input.priceRange
        ? {
            offers: {
              '@type': 'AggregateOffer',
              lowPrice: input.priceRange.lowPrice,
              highPrice: input.priceRange.highPrice,
              priceCurrency: 'VND',
              url: pageUrl
            }
          }
        : {})
    }))
  };
}
