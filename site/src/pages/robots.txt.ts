import type { APIRoute } from 'astro';

export const GET: APIRoute = () => {
  const isProduction = process.env.PUBLIC_SITE_ENV === 'production';

  const content = isProduction
    ? `User-agent: *
Allow: /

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
