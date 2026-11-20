import type { MenuCategory } from './api';
import { getLocalizedPath, type Locale } from '@/i18n';

const siteOrigin = 'https://bamboorestaurant.vn';

export function getRestaurantSchema(lang: Locale) {
  const homeUrl = `${siteOrigin}${getLocalizedPath('/', lang)}`;
  const menuUrl = `${siteOrigin}${getLocalizedPath('/menu', lang)}`;

  return {
    '@context': 'https://schema.org',
    '@type': 'Restaurant',
    name: 'Bamboo Restaurant',
    image: `${siteOrigin}/images/hero-sunset.jpg`,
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
      postalCode: '920000',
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
  const menuUrl = `${siteOrigin}${getLocalizedPath('/menu', lang)}`;

  return {
    '@context': 'https://schema.org',
    '@type': 'Menu',
    name: 'Bamboo Restaurant Menu',
    url: menuUrl,
    hasMenuSection: categories.map(cat => ({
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
