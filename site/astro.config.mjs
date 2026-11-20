import { defineConfig } from 'astro/config';

// https://astro.build/config
export default defineConfig({
  site: 'https://preview.bamboorestaurant.vn',
  output: 'static',
  build: {
    format: 'directory'
  },
  image: {
    domains: ['bamboorestaurant.vn', 'staging.bamboorestaurant.vn']
  }
});
