import { defineConfig } from 'astro/config';
import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';

function failOnOwnerMarkersInProduction() {
  return {
    name: 'fail-on-owner-markers',
    hooks: {
      'astro:build:start': async () => {
        if (process.env.PUBLIC_SITE_ENV === 'production') {
          const scanDir = (dir) => {
            const entries = fs.readdirSync(dir, { withFileTypes: true });
            for (const entry of entries) {
              const fullPath = path.join(dir, entry.name);
              if (entry.isDirectory()) {
                scanDir(fullPath);
              } else if (/\.(astro|html|js|ts|md|json)$/.test(entry.name)) {
                const content = fs.readFileSync(fullPath, 'utf8');
                if (content.includes('{{OWNER:')) {
                  throw new Error(`[CONTENT RULE] Unresolved {{OWNER: marker found in ${fullPath} during production build!`);
                }
              }
            }
          };
          scanDir(path.resolve('./src'));
          // Translations must come from the current en.json (see tests/i18n-check.mjs).
          execFileSync(process.execPath, ['tests/i18n-check.mjs'], { stdio: 'inherit' });
          // Verify real photo selection logic
          execFileSync(process.execPath, ['--experimental-strip-types', 'tests/is-real-photo.test.mjs'], { stdio: 'inherit' });
        }
      }
    }
  };
}

const siteUrl = process.env.PUBLIC_SITE_URL || 'https://preview.bamboorestaurant.vn';

// https://astro.build/config
export default defineConfig({
  site: siteUrl,
  output: 'static',
  build: {
    format: 'directory',
    // Inline page CSS: Lighthouse on CI flagged 4 render-blocking stylesheets on Home (perf 0.83).
    inlineStylesheets: 'always'
  },
  i18n: {
    defaultLocale: 'en',
    locales: ['en', 'vi', 'fr', 'de', 'ru', 'ko', 'ja', 'zh'],
    routing: {
      prefixDefaultLocale: false
    }
  },
  image: {
    domains: ['bamboorestaurant.vn', 'preview.bamboorestaurant.vn', 'staging.bamboorestaurant.vn']
  },
  integrations: [failOnOwnerMarkersInProduction()]
});
