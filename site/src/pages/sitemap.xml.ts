import type { APIRoute } from 'astro';
import { LOCALES } from '@/i18n';

const siteOrigin = 'https://bamboorestaurant.vn';

// Public pages (excluding 404)
const pages = [
  '',
  'menu',
  'book',
  'festive-2026/',
  'beach',
  'family',
  'getting-here',
  'questions',
  'privacy'
];

function getUrl(page: string, lang: string): string {
  if (lang === 'en') {
    return page ? `${siteOrigin}/${page}` : `${siteOrigin}/`;
  }
  return page ? `${siteOrigin}/${lang}/${page}` : `${siteOrigin}/${lang}/`;
}

export const GET: APIRoute = () => {
  const dateStr = new Date().toISOString().split('T')[0];

  const urlsXml: string[] = [];

  for (const page of pages) {
    for (const lang of LOCALES) {
      const loc = getUrl(page, lang);
      const alternates = [
        `      <xhtml:link rel="alternate" hreflang="x-default" href="${getUrl(page, 'en')}" />`,
        ...LOCALES.map(l => `      <xhtml:link rel="alternate" hreflang="${l}" href="${getUrl(page, l)}" />`)
      ].join('\n');

      urlsXml.push(`  <url>
    <loc>${loc}</loc>
    <lastmod>${dateStr}</lastmod>
    <changefreq>daily</changefreq>
    <priority>${page === '' ? '1.0' : page === 'menu' || page === 'book' || page === 'festive-2026/' ? '0.9' : '0.8'}</priority>
${alternates}
  </url>`);
    }
  }

  const sitemap = `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">
${urlsXml.join('\n')}
</urlset>`;

  return new Response(sitemap, {
    headers: {
      'Content-Type': 'application/xml; charset=utf-8',
      'Cache-Control': 'public, max-age=3600'
    }
  });
};
