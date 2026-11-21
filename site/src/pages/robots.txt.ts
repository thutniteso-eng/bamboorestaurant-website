import type { APIRoute } from 'astro';

export const GET: APIRoute = () => {
  const isProduction = process.env.PUBLIC_SITE_ENV === 'production';

  const content = isProduction
    ? `User-agent: *
Allow: /
Disallow: /admin
Disallow: /pos
Disallow: /t/
Disallow: /api/
Disallow: /bamboo/
Disallow: /kds
Disallow: /site/

Sitemap: https://bamboorestaurant.vn/sitemap.xml
`
    : `User-agent: *
Disallow: /
`;

  return new Response(content, {
    headers: {
      'Content-Type': 'text/plain; charset=utf-8',
      'Cache-Control': 'public, max-age=3600'
    }
  });
};
