// Mobile-first layout QA for the static site (AG-009). Run after `npm run build`:
//   npx astro preview --port 4321 &   then   node tests/mobile-qa.mjs [baseUrl]
// Exit code 1 if any check fails. Screenshots + report in tests/qa-out/.
import { chromium, webkit, devices } from 'playwright';
import fs from 'node:fs';
import { createRequire } from 'node:module';
const AXE_SRC = fs.readFileSync(createRequire(import.meta.url).resolve('axe-core/axe.min.js'), 'utf8');
import { fileURLToPath } from 'node:url';

const BASE = process.argv[2] || 'http://localhost:4321';
const OUT = fileURLToPath(new URL('./qa-out/', import.meta.url));
fs.mkdirSync(OUT, { recursive: true });

// Phones first (most guests), then tablet, landscape phone and desktop.
const VIEWPORTS = [
  { name: 'iphone-se-320', width: 320, height: 568, mobile: true },
  { name: 'android-360', width: 360, height: 780, mobile: true },
  { name: 'iphone-375', width: 375, height: 667, mobile: true },
  { name: 'iphone-390', width: 390, height: 844, mobile: true },
  { name: 'pixel-412', width: 412, height: 915, mobile: true },
  { name: 'iphone-max-430', width: 430, height: 932, mobile: true },
  { name: 'landscape-844', width: 844, height: 390, mobile: true },
  { name: 'tablet-768', width: 768, height: 1024, mobile: true },
  { name: 'desktop-1280', width: 1280, height: 800, mobile: false },
  { name: 'desktop-1440', width: 1440, height: 900, mobile: false },
];

// Every page that exists in dist/ is checked. Add paths here as pages are built.
const basePages = (process.env.QA_PAGES || '/,/menu/').split(',').filter(Boolean);
const FESTIVE_QA_PAGES = [
  '/festive-2026/',
  '/vi/festive-2026/',
  '/fr/festive-2026/',
  '/de/festive-2026/',
  '/ru/festive-2026/',
  '/ko/festive-2026/',
  '/ja/festive-2026/',
  '/zh/festive-2026/'
];
const MENU_I18N_QA_PAGES = [
  '/fr/menu/',
  '/de/menu/',
  '/ko/menu/',
  '/zh/menu/'
];
const BOOK_QA_PAGES = [
  '/book/',
  '/vi/book/',
  '/fr/book/',
  '/de/book/',
  '/ru/book/',
  '/ko/book/',
  '/ja/book/',
  '/zh/book/'
];
const PAGES = [...new Set([...basePages, ...MENU_I18N_QA_PAGES, ...FESTIVE_QA_PAGES, ...BOOK_QA_PAGES])];

const failures = [];
const fail = (vp, page, msg) => failures.push(`[${vp}] ${page}: ${msg}`);
const urlCache = new Map();
async function checkUrl(request, url) {
  if (urlCache.has(url)) return urlCache.get(url);
  const res = await request.get(url, { maxRedirects: 0 });
  const data = { status: res.status(), text: await res.text() };
  urlCache.set(url, data);
  return data;
}

const browser = await chromium.launch(process.env.QA_CHROME ? { executablePath: process.env.QA_CHROME, args: ['--no-sandbox'] } : {});
for (const vp of VIEWPORTS) {
  const ctx = await browser.newContext({
    viewport: { width: vp.width, height: vp.height },
    isMobile: vp.mobile, hasTouch: vp.mobile, deviceScaleFactor: vp.mobile ? 2 : 1,
  });
  for (const path of PAGES) {
    const page = await ctx.newPage();
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    page.on('console', m => m.type() === 'error' && errors.push(m.text()));
    page.on('requestfailed', r => errors.push('request failed ' + r.url()));
    const res = await page.goto(BASE + path, { waitUntil: 'networkidle' });
    if (!res || res.status() >= 400) { fail(vp.name, path, `HTTP ${res && res.status()}`); continue; }

    // Scroll through so lazy images load, then back to top.
    const h = await page.evaluate(() => document.documentElement.scrollHeight);
    for (let y = 0; y < h; y += Math.round(vp.height * 0.8)) {
      await page.evaluate(y => window.scrollTo(0, y), y); await page.waitForTimeout(80);
    }
    await page.waitForTimeout(400);
    await page.evaluate(() => window.scrollTo(0, 0));

    if (path === '/') {
      const fontCheck = await page.evaluate(async () => {
        await document.fonts.ready;
        return [...document.fonts].some(f => f.family.includes('Bricolage') && f.status === 'loaded');
      });
      if (!fontCheck) fail(vp.name, path, 'heading font "Bricolage" failed to load');

      const anchorsCheck = await page.evaluate(() => {
        return Boolean(document.querySelector('#seafood') && document.querySelector('#sunset'));
      });
      if (!anchorsCheck) fail(vp.name, path, 'nav anchors #seafood or #sunset missing');
    }

    if (/^\/(?:(?:vi|fr|de|ru|ko|ja|zh)\/)?$/.test(path)) {
      const homeFestive = await page.evaluate(() => {
        const card = document.querySelector('[data-festive-hero-card]');
        const sec = document.querySelector('[data-festive-home-section]');
        const header = document.querySelector('header');
        const h1 = document.querySelector('h1');
        const qbar = document.querySelector('.quick-action-bar');
        const facts = document.querySelector('.facts-section');
        const seafood = document.querySelector('#seafood');
        const isVis = el => Boolean(el && !el.hidden && getComputedStyle(el).display !== 'none');
        const out = { cardVis: isVis(card), secVis: isVis(sec) };
        if (out.cardVis) {
          const cb = card.getBoundingClientRect();
          const hb = header ? header.getBoundingClientRect() : { bottom: 0 };
          const h1b = h1 ? h1.getBoundingClientRect() : null;
          const qb = isVis(qbar) ? qbar.getBoundingClientRect() : null;
          const btns = [...card.querySelectorAll('a')].map(a => {
            const b = a.getBoundingClientRect();
            return { top: b.top, bottom: b.bottom, width: b.width, height: b.height };
          });
          out.card = {
            top: cb.top, bottom: cb.bottom, left: cb.left, right: cb.right,
            width: cb.width, height: cb.height,
            headerBottom: hb.bottom,
            h1Top: h1b ? h1b.top : null,
            qbarTop: qb ? qb.top : null,
            vw: innerWidth, vh: innerHeight,
            btns
          };
        }
        if (out.secVis && facts && seafood) {
          const fb = facts.getBoundingClientRect();
          const sb = sec.getBoundingClientRect();
          const eb = seafood.getBoundingClientRect();
          out.secOrderOk = sb.top >= fb.bottom - 2 && eb.top >= sb.bottom - 2;
        }
        return out;
      });
      if (homeFestive.cardVis && homeFestive.card) {
        const c = homeFestive.card;
        if (vp.width === 390 && vp.height === 844) {
          if (c.top < c.headerBottom - 1) fail(vp.name, path, `FestiveHeroCard top (${Math.round(c.top)}) overlaps header (${Math.round(c.headerBottom)})`);
          if (c.h1Top !== null && c.bottom > c.h1Top + 2) fail(vp.name, path, `FestiveHeroCard bottom (${Math.round(c.bottom)}) should sit above H1 (${Math.round(c.h1Top)})`);
          if (c.bottom > c.vh) fail(vp.name, path, `FestiveHeroCard bottom (${Math.round(c.bottom)}) falls below 844px fold`);
          if (c.qbarTop !== null && c.bottom > c.qbarTop - 1) fail(vp.name, path, `FestiveHeroCard bottom (${Math.round(c.bottom)}) covered by QuickActionBar (${Math.round(c.qbarTop)})`);
          if (c.height > 205) fail(vp.name, path, `FestiveHeroCard height ${Math.round(c.height)}px too tall on 390px`);
          c.btns.forEach((b, idx) => {
            if (b.height < 44) fail(vp.name, path, `FestiveHeroCard button ${idx} height ${Math.round(b.height)} < 44px`);
            if (c.qbarTop !== null && b.bottom > c.qbarTop - 1) fail(vp.name, path, `FestiveHeroCard button ${idx} covered by QuickActionBar`);
          });
        }
        if (vp.width >= 900 && (c.width < 358 || c.width > 402)) {
          fail(vp.name, path, `FestiveHeroCard desktop width ${Math.round(c.width)}px outside 360-400px`);
        }
      }
      if (homeFestive.secVis && homeFestive.secOrderOk === false) {
        fail(vp.name, path, 'FestiveHomeSection must appear after facts strip and before #seafood');
      }
    }

    if ((path === '/festive-2026/' || path === '/vi/festive-2026/') && vp.width === 390 && vp.height === 844 && h > 5000) {
      fail(vp.name, path, `Mobile festive page height ${h}px exceeds 5000px target`);
    }

    if (/^\/(?:(?:vi|fr|de|ru|ko|ja|zh)\/)?festive-2026\/$/.test(path) && vp.width === 390 && vp.height === 844) {
      const heroFit = await page.evaluate(() => {
        const h1 = document.querySelector('.festive-hero h1');
        const actions = document.querySelector('[data-festive-hero-actions]');
        const qbar = document.querySelector('.quick-action-bar');
        const vis = el => Boolean(el && !el.hidden && getComputedStyle(el).display !== 'none');
        const hb = h1 ? h1.getBoundingClientRect() : null;
        const ab = vis(actions) ? actions.getBoundingClientRect() : null;
        const qb = vis(qbar) ? qbar.getBoundingClientRect() : null;
        return {
          h1Top: hb ? hb.top : null,
          actionsBottom: ab ? ab.bottom : null,
          qbarTop: qb ? qb.top : null,
          vh: innerHeight
        };
      });
      if (heroFit.h1Top === null || heroFit.h1Top < 0) fail(vp.name, path, 'Festive hero H1 missing');
      if (heroFit.actionsBottom !== null) {
        if (heroFit.actionsBottom > heroFit.vh) fail(vp.name, path, `Festive hero CTAs bottom (${Math.round(heroFit.actionsBottom)}) exceed 844px fold`);
        if (heroFit.qbarTop !== null && heroFit.actionsBottom > heroFit.qbarTop - 1) fail(vp.name, path, `Festive hero CTAs (${Math.round(heroFit.actionsBottom)}) covered by QuickActionBar (${Math.round(heroFit.qbarTop)})`);
      }
    }

    // Regression check: On every QA page, every internal <a href> in the header, drawer and footer
    // must return 200 without a redirect, and every #hash must exist on the target page.
    const navLinks = await page.evaluate(() => {
      const containers = document.querySelectorAll('header, #mobileMenu, footer, .site-header, .mobile-menu, .site-footer');
      const found = [];
      containers.forEach(c => {
        c.querySelectorAll('a[href]').forEach(a => {
          const h = a.getAttribute('href');
          if (h && !h.startsWith('http://') && !h.startsWith('https://') && !h.startsWith('mailto:') && !h.startsWith('tel:') && !h.startsWith('javascript:')) {
            found.push(h);
          }
        });
      });
      return [...new Set(found)];
    });

    for (const href of navLinks) {
      if (href.startsWith('#')) {
        const exists = await page.evaluate(h => Boolean(document.querySelector(h)), href);
        if (!exists) fail(vp.name, path, `anchor target "${href}" missing on ${path}`);
      } else {
        const [targetPath, hash] = href.split('#');
        if (!targetPath.endsWith('/') && !targetPath.includes('.')) {
          fail(vp.name, path, `internal link "${href}" missing trailing slash`);
        }
        try {
          const res = await checkUrl(ctx.request, BASE + targetPath);
          if (res.status !== 200) {
            fail(vp.name, path, `internal link "${href}" returned HTTP ${res.status}`);
          } else if (hash) {
            const idPattern = new RegExp(`id=["']${hash}["']`, 'i');
            if (!idPattern.test(res.text)) {
              fail(vp.name, path, `target anchor "#${hash}" not found on ${targetPath} (from link "${href}")`);
            }
          }
        } catch (err) {
          fail(vp.name, path, `internal link "${href}" request error: ${err.message}`);
        }
      }
    }

    const r = await page.evaluate(() => {
      const vw = document.documentElement.clientWidth;
      const out = {
        overflow: [],
        tap: [],
        smallText: [],
        inputFont: [],
        brokenImg: [],
        overlapHeader: null,
        fixedCover: null,
        largeRadius: [],
        selectCutText: [],
        textOverflow: [],
        scrollW: document.documentElement.scrollWidth,
        vw
      };
      const visible = el => { const s = getComputedStyle(el); const b = el.getBoundingClientRect(); return s.display !== 'none' && s.visibility !== 'hidden' && b.width > 0 && b.height > 0; };
      const label = el => (el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/).slice(0, 2).join('.') : '') + ' "' + (el.textContent || el.getAttribute('aria-label') || '').trim().slice(0, 30) + '"');
      // 1. Nothing sticks out to the right (horizontal scroll on phones).
      for (const el of document.body.querySelectorAll('*')) {
        if (!visible(el)) continue;
        const b = el.getBoundingClientRect();
        if (b.right > vw + 1 && getComputedStyle(el).position !== 'fixed') {
          let p = el.parentElement, clipped = false;
          while (p && p !== document.body) { const ox = getComputedStyle(p).overflowX; if (ox === 'auto' || ox === 'scroll' || ox === 'hidden') { clipped = true; break; } p = p.parentElement; }
          if (!clipped) out.overflow.push(label(el) + ` right=${Math.round(b.right)}`);
        }
      }
      // 2. Tap targets. Controls (buttons, fields, header/nav links, pills, anything styled as a button)
      //    must be at least 44x44. Other standalone links at least 24px tall (WCAG 2.2 AA 2.5.8).
      //    Links inside a sentence are exempt.
      for (const el of document.querySelectorAll('a, button, input, select, textarea, [role=button], summary')) {
        if (!visible(el) || el.type === 'hidden' || el.name === 'website') continue;
        const b = el.getBoundingClientRect();
        const cls = typeof el.className === 'string' ? el.className : '';
        const control = el.tagName !== 'A' || el.closest('header, nav, [role=dialog], dialog') || /btn|button|pill|action|cta/i.test(cls);
        const minTap = el.closest('.set-stepper, .dish-stepper') ? 40 : 44;
        if (control) {
          if (b.width < minTap || b.height < minTap) out.tap.push(label(el) + ` ${Math.round(b.width)}x${Math.round(b.height)} (needs ${minTap}x${minTap})`);
        } else {
          const inSentence = el.parentElement && el.parentElement.textContent.trim().length > el.textContent.trim().length + 15;
          if (!inSentence && b.height < 24) out.tap.push(label(el) + ` ${Math.round(b.width)}x${Math.round(b.height)} (needs 24px tall)`);
        }
      }
      // 3. Readable text: nothing under 12px; form fields 16px+ (iOS zooms below 16px).
      for (const el of document.body.querySelectorAll('p, li, span, a, button, label, td, th, dd, dt, small, h1, h2, h3, h4')) {
        if (!visible(el) || !el.textContent.trim()) continue;
        if (el.classList.contains('badge-illustrative') || el.classList.contains('dialog-photo-tag')) continue;
        const fs = parseFloat(getComputedStyle(el).fontSize);
        if (fs < 12) out.smallText.push(label(el) + ` ${fs}px`);
      }
      for (const el of document.querySelectorAll('input, select, textarea')) {
        if (!visible(el) || el.name === 'website') continue;
        const fs = parseFloat(getComputedStyle(el).fontSize);
        if (fs < 16) out.inputFont.push(label(el) + ` ${fs}px`);
      }
      // 4. Images actually loaded.
      for (const img of document.images) if (img.complete && img.naturalWidth === 0 && visible(img)) out.brokenImg.push(img.currentSrc || img.src);
      // 5. Fixed/sticky header must not cover the first heading.
      const header = document.querySelector('header');
      const h1 = document.querySelector('main h1, h1');
      if (header && h1) {
        const a = header.getBoundingClientRect(), b = h1.getBoundingClientRect();
        const pos = getComputedStyle(header).position;
        const overlaps = a.bottom > b.top + 2 && a.top < b.bottom && a.left < b.right && a.right > b.left;
        const heroOverlay = h1.closest('[data-hero]');
        if (overlaps && pos !== 'static' && !heroOverlay) out.overlapHeader = `header bottom ${Math.round(a.bottom)} > h1 top ${Math.round(b.top)}`;
      }
      // 6. Bottom action bar must not hide the end of the page.
      const bar = [...document.querySelectorAll('body *')].find(el => getComputedStyle(el).position === 'fixed' && el.getBoundingClientRect().bottom >= window.innerHeight - 1 && el.getBoundingClientRect().height < 140 && visible(el));
      if (bar) {
        // Force instant scrolling: with `scroll-behavior: smooth` the measurement would run mid-animation.
        document.documentElement.style.scrollBehavior = 'auto';
        window.scrollTo(0, document.documentElement.scrollHeight);
        const last = [...document.querySelectorAll('footer a, footer p')].filter(visible).pop();
        if (last) { const lb = last.getBoundingClientRect(), bb = bar.getBoundingClientRect(); if (lb.bottom > bb.top + 1) out.fixedCover = `action bar covers "${last.textContent.trim().slice(0, 30)}"`; }
        window.scrollTo(0, 0);
      }

      // 7. (a) Any element inside main or dialog with radius >= 32px and height > 64px, except .hero-*
      for (const el of document.querySelectorAll('main *, dialog *, [role=dialog] *')) {
        if (!visible(el)) continue;
        const b = el.getBoundingClientRect();
        if (b.height <= 64) continue;
        const cls = typeof el.className === 'string' ? el.className : '';
        if (el.closest('[class*="hero-"]') || /hero/i.test(cls)) continue;
        const s = getComputedStyle(el);
        const rTL = parseFloat(s.borderTopLeftRadius) || 0;
        const rTR = parseFloat(s.borderTopRightRadius) || 0;
        const rBL = parseFloat(s.borderBottomLeftRadius) || 0;
        const rBR = parseFloat(s.borderBottomRightRadius) || 0;
        const maxR = Math.max(rTL, rTR, rBL, rBR);
        if (maxR >= 32) {
          out.largeRadius.push(label(el) + ` radius=${Math.round(maxR)}px height=${Math.round(b.height)}px`);
        }
      }

      // 8. (b) Any select whose selected option text is wider than its content box.
      const canvas = document.createElement('canvas');
      const ctx = canvas.getContext('2d');
      for (const el of document.querySelectorAll('select')) {
        if (!visible(el) || el.selectedIndex < 0) continue;
        const opt = el.options[el.selectedIndex];
        if (!opt || !opt.text.trim()) continue;
        const s = getComputedStyle(el);
        ctx.font = `${s.fontWeight || '400'} ${s.fontSize} ${s.fontFamily}`;
        const textWidth = ctx.measureText(opt.text).width;
        const padL = parseFloat(s.paddingLeft) || 0;
        const padR = parseFloat(s.paddingRight) || 0;
        const contentWidth = el.clientWidth - padL - padR;
        if (textWidth > contentWidth + 1) {
          out.selectCutText.push(label(el) + ` text "${opt.text}" (${Math.round(textWidth)}px) > content box (${Math.round(contentWidth)}px)`);
        }
      }

      // 9. (c) Any element whose text overflows its box on cards, FAQ items and form fields.
      const cardSelectors = '.menu-card, .info-card, .not-found-card, .faq-item, .questions-cta, .privacy-article, .invite-section, .book-form-col, .field-input, .field-select, .field-textarea, .form-field, .strip-field';
      for (const el of document.querySelectorAll(cardSelectors)) {
        if (!visible(el) || el.clientHeight === 0 || el.clientWidth === 0) continue;
        if (el.tagName === 'DETAILS' && !el.open) continue; // Closed details naturally report greater scrollHeight
        if (el.scrollWidth > el.clientWidth + 1) {
          out.textOverflow.push(label(el) + ` scrollWidth ${el.scrollWidth} > clientWidth ${el.clientWidth}`);
        } else if (el.scrollHeight > el.clientHeight + 1) {
          const s = getComputedStyle(el);
          if (s.overflowY === 'hidden' || s.overflow === 'hidden') {
            out.textOverflow.push(label(el) + ` scrollHeight ${el.scrollHeight} > clientHeight ${el.clientHeight} (clipped)`);
          }
        }
      }

      // 10. PR B Checks for home page (#seafood):
      out.dishHeightDiff = [];
      out.dishNameLines = [];
      out.dishPriceAlign = [];
      out.hasCheckAvailability = false;

      const seafoodSection = document.querySelector('#seafood');
      if (seafoodSection) {
        // (1) No visible text says "Check availability" on home
        const allText = document.body.innerText || '';
        if (/check availability/i.test(allText)) {
          out.hasCheckAvailability = true;
        }

        // (2) Dish cards in one row differ in height by <= 10%
        const cards = [...seafoodSection.querySelectorAll('.dish-card')].filter(visible);
        if (cards.length > 0) {
          const rows = [];
          cards.forEach(card => {
            const rect = card.getBoundingClientRect();
            let row = rows.find(r => Math.abs(r.top - rect.top) < 15);
            if (!row) {
              row = { top: rect.top, cards: [] };
              rows.push(row);
            }
            row.cards.push({ card, height: rect.height, right: rect.right });
          });

          for (const row of rows) {
            if (row.cards.length > 1) {
              const heights = row.cards.map(c => c.height);
              const minH = Math.min(...heights);
              const maxH = Math.max(...heights);
              if (maxH - minH > minH * 0.10) {
                out.dishHeightDiff.push(`row at y=${Math.round(row.top)} height diff ${Math.round(maxH - minH)}px > 10% (min=${Math.round(minH)}px, max=${Math.round(maxH)}px)`);
              }
            }
          }

          // (3) Dish name renders <= 2 lines
          for (const card of cards) {
            const nameEl = card.querySelector('.dish-name');
            if (nameEl) {
              const lh = parseFloat(getComputedStyle(nameEl).lineHeight) || (parseFloat(getComputedStyle(nameEl).fontSize) * 1.3);
              const h = nameEl.clientHeight;
              const lines = Math.round(h / lh);
              if (lines > 2) {
                out.dishNameLines.push(`"${nameEl.textContent.trim().slice(0, 25)}" renders ${lines} lines > 2`);
              }
            }
          }

          // (4) Any price right-aligned within +-2px inside card content
          for (const card of cards) {
            const contentEl = card.querySelector('.dish-content');
            const priceRow = card.querySelector('.dish-price-row');
            if (contentEl && priceRow) {
              const cb = contentEl.getBoundingClientRect();
              const pb = priceRow.getBoundingClientRect();
              const padR = parseFloat(getComputedStyle(contentEl).paddingRight) || 0;
              const expectedRight = cb.right - padR;
              if (Math.abs(pb.right - expectedRight) > 2) {
                out.dishPriceAlign.push(`card price right ${Math.round(pb.right)}px differs from content right ${Math.round(expectedRight)}px`);
              }
            }
          }
        }
      }

      return out;
    });

    // 7. Colour contrast (WCAG AA) with axe-core on primary breakpoint viewports.
    if (vp.name === 'iphone-se-320' || vp.name === 'iphone-390' || vp.name === 'tablet-768' || vp.name === 'desktop-1440') {
      await page.addScriptTag({ content: AXE_SRC });
      const contrast = await page.evaluate(async () => {
        const res = await window.axe.run(document, { runOnly: { type: 'rule', values: ['color-contrast'] }, resultTypes: ['violations'] });
        return res.violations.flatMap(v => v.nodes.map(n => n.target.join(' ') + ' — ' + (n.any[0] && n.any[0].message || '').slice(0, 90)));
      });
      contrast.slice(0, 6).forEach(x => fail(vp.name, path, 'low contrast: ' + x));
    }

    if (r.scrollW > r.vw + 1) fail(vp.name, path, `horizontal scroll: page ${r.scrollW}px wide in ${r.vw}px viewport`);
    r.overflow.slice(0, 5).forEach(x => fail(vp.name, path, 'sticks out right: ' + x));
    if (vp.mobile) r.tap.slice(0, 8).forEach(x => fail(vp.name, path, 'tap target too small: ' + x));
    r.smallText.slice(0, 5).forEach(x => fail(vp.name, path, 'text < 12px: ' + x));
    r.inputFont.forEach(x => fail(vp.name, path, 'form field < 16px (iOS zoom): ' + x));
    r.brokenImg.forEach(x => fail(vp.name, path, 'broken image: ' + x));
    if (r.overlapHeader) fail(vp.name, path, 'header covers the page title: ' + r.overlapHeader);
    if (r.fixedCover) fail(vp.name, path, r.fixedCover);
    // New QA rules (a), (b), (c): must fail the build at 1440 and 390 px on every QA page.
    if (vp.width === 1440 || vp.width === 390) {
      r.largeRadius.forEach(x => fail(vp.name, path, 'large radius on non-hero element: ' + x));
    } else {
      r.largeRadius.filter(x => !/btn|button|pill/i.test(x)).forEach(x => fail(vp.name, path, 'large radius on non-hero element: ' + x));
    }
    r.selectCutText.forEach(x => fail(vp.name, path, 'select cuts off option text: ' + x));
    r.textOverflow.forEach(x => fail(vp.name, path, 'text overflows box: ' + x));
    if (r.hasCheckAvailability) fail(vp.name, path, 'visible text "Check availability" found on page');
    r.dishHeightDiff.forEach(x => fail(vp.name, path, 'dish cards height diff: ' + x));
    r.dishNameLines.forEach(x => fail(vp.name, path, 'dish name lines: ' + x));
    r.dishPriceAlign.forEach(x => fail(vp.name, path, 'dish price alignment: ' + x));
    errors.slice(0, 3).forEach(e => fail(vp.name, path, 'console: ' + e));

    const slug = path === '/' ? 'home' : path.replace(/\W+/g, '-').replace(/^-|-$/g, '');
    if (vp.name === 'iphone-se-320' || vp.name === 'iphone-390' || vp.name === 'tablet-768' || vp.name === 'desktop-1440') {
      await page.screenshot({ path: `${OUT}${slug}__${vp.name}.png`, fullPage: true });
    }

    // Dialog check on the menu page: opens, fits the screen, Esc closes.
    if (path.startsWith('/menu')) {
      const trigger = page.locator('[data-dish], .menu-item, [aria-haspopup="dialog"]').first();
      if (await trigger.count()) {
        await trigger.click();
        await page.waitForTimeout(300);
        const d = await page.evaluate(() => {
          const dlg = document.querySelector('dialog[open], [role=dialog]:not([hidden])');
          if (!dlg) return { open: false };
          const b = dlg.getBoundingClientRect();
          const close = dlg.querySelector('button[aria-label], .close, [data-close]');
          const cb = close && close.getBoundingClientRect();
          return { open: true, w: b.width, h: b.height, left: b.left, right: b.right, vw: innerWidth, vh: innerHeight, closeOk: !!cb && cb.width >= 44 && cb.height >= 44 && cb.top >= 0 };
        });
        if (!d.open) fail(vp.name, path, 'dish dialog did not open');
        else {
          if (d.left < -1 || d.right > d.vw + 1) fail(vp.name, path, 'dish dialog wider than screen');
          if (!d.closeOk) fail(vp.name, path, 'dialog close button missing, < 44px or off-screen');
          await page.screenshot({ path: `${OUT}${slug}-dialog__${vp.name}.png` });
          await page.keyboard.press('Escape'); await page.waitForTimeout(200);
          const still = await page.evaluate(() => !!document.querySelector('dialog[open], [role=dialog]:not([hidden])'));
          if (still) fail(vp.name, path, 'Esc does not close the dish dialog');
        }
      }
    }
    await page.close();
  }
  await ctx.close();
}

// 8. AG-020 Festive functional, SEO, sitemap, booking-form & ?now= preview/production checks
{
  const fCtx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
  const fPage = await fCtx.newPage();

  // (a) Check sitemap includes all 8 festive pages
  const smRes = await fCtx.request.get(BASE + '/sitemap.xml');
  if (smRes.status() !== 200) {
    fail('festive-seo', '/sitemap.xml', `HTTP ${smRes.status()}`);
  } else {
    const smText = await smRes.text();
    for (const p of FESTIVE_QA_PAGES) {
      if (!smText.includes(`https://bamboorestaurant.vn${p}`)) {
        fail('festive-seo', '/sitemap.xml', `missing ${p}`);
      }
    }
  }

  // (b) Check hreflang + JSON-LD + A1 (no lblEnded/msgFinal in raw HTML text nodes) + A5 links
  const forbiddenPhrases = [
    'Ended', 'Đã kết thúc', 'Terminé', 'Beendet', 'Завершено', '종료', '終了', '已结束',
    'Thank you for celebrating with us. See you in 2027!',
    'Cảm ơn quý khách đã đón lễ cùng Bamboo. Hẹn gặp lại năm 2027!',
    "Merci d'avoir fêté avec nous. À bientôt en 2027 !",
    'Danke, dass Sie mit uns gefeiert haben. Bis 2027!',
    'Спасибо, что отметили праздники с нами. До встречи в 2027 году!',
    '함께 연말을 보내주셔서 감사합니다. 2027년에 다시 만나요!',
    '一緒に年末をお過ごしいただき、ありがとうございました。2027年もお待ちしております！',
    '感谢您与我们共度佳节，2027年再见！'
  ];
  for (const checkPath of ['/', '/vi/', ...FESTIVE_QA_PAGES]) {
    const rawRes = await fCtx.request.get(BASE + checkPath);
    const rawHtml = await rawRes.text();
    for (const match of rawHtml.matchAll(/<[^>]+data-xmas-ended[^>]*>([\s\S]*?)<\/[^>]+>/gi)) {
      if (match[1].trim() !== '') fail('festive-a1', checkPath, `data-xmas-ended not empty in raw HTML: ${match[1]}`);
    }
    for (const match of rawHtml.matchAll(/<[^>]+data-festive-final-text[^>]*>([\s\S]*?)<\/[^>]+>/gi)) {
      if (match[1].trim() !== '') fail('festive-a1', checkPath, `data-festive-final-text not empty in raw HTML: ${match[1]}`);
    }
    const visibleText = rawHtml
      .replace(/<script[\s\S]*?<\/script>/gi, ' ')
      .replace(/<style[\s\S]*?<\/style>/gi, ' ')
      .replace(/<[^>]+>/g, ' ')
      .replace(/22:00に終了/g, ' ')
      .replace(/\s+/g, ' ');
    for (const phrase of forbiddenPhrases) {
      const re = /^[A-Za-z]+$/.test(phrase) ? new RegExp(`\\b${phrase}\\b`) : null;
      const hit = re ? re.test(visibleText) : visibleText.includes(phrase);
      if (hit) fail('festive-a1', checkPath, `Raw HTML text node contains forbidden season-ended phrase "${phrase}"`);
    }
    if (checkPath.includes('festive-2026')) {
      for (const reqHref of ['https://wa.me/84989259626', 'https://zalo.me/0989259626', 'tel:+84989259626']) {
        if (!rawHtml.includes(`href="${reqHref}"`)) {
          fail('festive-a5', checkPath, `Missing contact href=${reqHref}`);
        }
      }
    }
  }

  await fPage.setViewportSize({ width: 1440, height: 900 });
  await fPage.goto(BASE + '/festive-2026/', { waitUntil: 'networkidle' });
  const seoInfo = await fPage.evaluate(() => {
    const robots = document.querySelector('meta[name="robots"]')?.getAttribute('content') || '';
    const hreflangs = [...document.querySelectorAll('link[rel="alternate"][hreflang]')].map(el => el.getAttribute('hreflang'));
    const ldScripts = [...document.querySelectorAll('script[type="application/ld+json"]')].map(s => JSON.parse(s.textContent || '{}'));
    const ogImage = document.querySelector('meta[property="og:image"]')?.getAttribute('content') || '';
    const ogW = document.querySelector('meta[property="og:image:width"]')?.getAttribute('content') || '';
    const ogH = document.querySelector('meta[property="og:image:height"]')?.getAttribute('content') || '';
    const viewportMeta = document.querySelector('meta[name="viewport"]')?.getAttribute('content') || '';
    const eveningChipTops = [...document.querySelectorAll('.evening-chip')]
      .filter(el => {
        const s = getComputedStyle(el);
        const b = el.getBoundingClientRect();
        return s.display !== 'none' && b.width > 0 && b.height > 0;
      })
      .map(el => Math.round(el.getBoundingClientRect().top));
    const deskSticky = (() => {
      const aside = document.querySelector('.booking-estimate-desktop');
      if (!aside) return null;
      const st = getComputedStyle(aside);
      let clippedAncestor = false;
      let p = aside.parentElement;
      while (p && p !== document.documentElement) {
        const ox = getComputedStyle(p).overflow;
        if (ox === 'hidden' || ox === 'clip') { clippedAncestor = true; break; }
        p = p.parentElement;
      }
      return { position: st.position, top: st.top, clippedAncestor };
    })();
    return { robots, hreflangs, ldScripts, ogImage, ogW, ogH, viewportMeta, deskSticky, eveningChipTops };
  });
  await fPage.goto(BASE + '/vi/festive-2026/', { waitUntil: 'networkidle' });
  const viChipTops = await fPage.evaluate(() =>
    [...document.querySelectorAll('.evening-chip')]
      .filter(el => {
        const s = getComputedStyle(el);
        const b = el.getBoundingClientRect();
        return s.display !== 'none' && b.width > 0 && b.height > 0;
      })
      .map(el => Math.round(el.getBoundingClientRect().top))
  );
  await fPage.setViewportSize({ width: 390, height: 844 });
  for (const [loc, tops] of [['/festive-2026/', seoInfo.eveningChipTops], ['/vi/festive-2026/', viChipTops]]) {
    if (tops.length >= 2 && (Math.max(...tops) - Math.min(...tops)) > 4) {
      fail('festive-desk-chips', loc, `Desktop evening chips wrapped onto multiple rows: tops=${JSON.stringify(tops)}`);
    }
  }
  if (!seoInfo.ogImage.endsWith('/festive-2026/festive-og.jpg') || seoInfo.ogW !== '1200' || seoInfo.ogH !== '900') {
    fail('festive-seo', '/festive-2026/', `Invalid og:image metadata: ${seoInfo.ogImage} (${seoInfo.ogW}x${seoInfo.ogH})`);
  }
  if (!seoInfo.viewportMeta.includes('viewport-fit=cover')) {
    fail('festive-seo', '/festive-2026/', `viewport meta missing viewport-fit=cover: ${seoInfo.viewportMeta}`);
  }
  if (!seoInfo.deskSticky || seoInfo.deskSticky.position !== 'sticky' || seoInfo.deskSticky.top !== '24px' || seoInfo.deskSticky.clippedAncestor) {
    fail('festive-seo', '/festive-2026/', `Desktop estimate sticky check failed: ${JSON.stringify(seoInfo.deskSticky)}`);
  }
  for (const hl of ['x-default', 'en', 'vi', 'fr', 'de', 'ru', 'ko', 'ja', 'zh']) {
    if (!seoInfo.hreflangs.includes(hl)) fail('festive-seo', '/festive-2026/', `missing hreflang=${hl}`);
  }
  const graph = seoInfo.ldScripts.flatMap(d => (Array.isArray(d['@graph']) ? d['@graph'] : [d])).filter(x => x['@type'] === 'Event');
  if (graph.length !== 4) {
    fail('festive-seo', '/festive-2026/', `expected 4 Event JSON-LD items, got ${graph.length}`);
  } else {
    const expectedStarts = ['2026-12-24T17:00:00+07:00', '2026-12-25T17:00:00+07:00', '2026-12-31T17:00:00+07:00', '2027-01-01T17:00:00+07:00'];
    expectedStarts.forEach((sd, i) => {
      if (graph[i].startDate !== sd) fail('festive-seo', '/festive-2026/', `Event ${i} startDate=${graph[i].startDate} != ${sd}`);
      if (graph[i].aggregateRating) fail('festive-seo', '/festive-2026/', `Event ${i} must not have aggregateRating`);
      if (graph[i].offers && (graph[i].offers.priceCurrency !== 'VND' || graph[i].offers.lowPrice <= 0 || graph[i].offers.highPrice < graph[i].offers.lowPrice)) {
        fail('festive-seo', '/festive-2026/', `Event ${i} offers prices invalid: ${JSON.stringify(graph[i].offers)}`);
      }
    });
  }

  // (c) Verify ?now= works ONLY on preview and is completely ignored on production
  const isPreviewEnv = seoInfo.robots.includes('noindex');
  if (isPreviewEnv) {
    await fPage.goto(BASE + '/festive-2026/?now=2026-12-10T10:00', { waitUntil: 'networkidle' });
    const p1 = await fPage.evaluate(() => ({
      period: document.querySelector('[data-festive-root]')?.getAttribute('data-period'),
      barVisible: !document.getElementById('festiveAnnouncementBar')?.hidden,
      bookingBarVisible: !document.querySelector('[data-festive-booking-bar]')?.hidden,
      endedHidden: !!document.querySelector('[data-xmas-ended]')?.hidden,
      endedText: document.querySelector('[data-xmas-ended]')?.textContent?.trim() || ''
    }));
    if (p1.period !== 'p1' || !p1.barVisible || !p1.bookingBarVisible || !p1.endedHidden || p1.endedText !== '') {
      fail('festive-now', 'preview p1', JSON.stringify(p1));
    }

    await fPage.goto(BASE + '/festive-2026/?now=2026-12-27T10:00', { waitUntil: 'networkidle' });
    const p2 = await fPage.evaluate(() => ({
      period: document.querySelector('[data-festive-root]')?.getAttribute('data-period'),
      barVisible: !document.getElementById('festiveAnnouncementBar')?.hidden,
      endedVisible: !document.querySelector('[data-xmas-ended]')?.hidden,
      endedText: document.querySelector('[data-xmas-ended]')?.textContent?.trim() || '',
      nyBeforeXmas: (document.querySelector('[data-card-ny]')?.getBoundingClientRect().top || 0) < (document.querySelector('[data-card-xmas]')?.getBoundingClientRect().top || 0) ||
        (document.querySelector('[data-card-ny]')?.getBoundingClientRect().left || 0) < (document.querySelector('[data-card-xmas]')?.getBoundingClientRect().left || 0)
    }));
    if (p2.period !== 'p2' || !p2.barVisible || !p2.endedVisible || !p2.endedText || !p2.nyBeforeXmas) {
      fail('festive-now', 'preview p2', JSON.stringify(p2));
    }

    await fPage.goto(BASE + '/festive-2026/?now=2027-01-02T10:00', { waitUntil: 'networkidle' });
    const p3 = await fPage.evaluate(() => ({
      period: document.querySelector('[data-festive-root]')?.getAttribute('data-period'),
      barHidden: !!document.getElementById('festiveAnnouncementBar')?.hidden,
      bookingBarHidden: !!document.querySelector('[data-festive-booking-bar]')?.hidden,
      heroPriceHidden: [...document.querySelectorAll('[data-festive-hero-price]')].every(el => el.hidden || getComputedStyle(el).display === 'none'),
      finalVisible: !document.querySelector('[data-festive-final-banner]')?.hidden,
      finalText: document.querySelector('[data-festive-final-text]')?.textContent?.trim() || '',
      allCtasHidden: [...document.querySelectorAll('[data-festive-cta]')].every(el => el.hidden || getComputedStyle(el).display === 'none')
    }));
    if (p3.period !== 'p3' || !p3.barHidden || !p3.bookingBarHidden || !p3.heroPriceHidden || !p3.finalVisible || !p3.finalText || !p3.allCtasHidden) {
      fail('festive-now', 'preview p3', JSON.stringify(p3));
    }

    // Home page period states (p1, p2, p3)
    await fPage.goto(BASE + '/?now=2026-12-10T10:00', { waitUntil: 'networkidle' });
    const hp1 = await fPage.evaluate(() => ({
      cardVis: !document.querySelector('[data-festive-hero-card]')?.hidden,
      secVis: !document.querySelector('[data-festive-home-section]')?.hidden,
      period: document.querySelector('[data-festive-hero-card]')?.getAttribute('data-period'),
      endedHidden: !!document.querySelector('[data-festive-home-section] [data-xmas-ended]')?.hidden
    }));
    if (!hp1.cardVis || !hp1.secVis || hp1.period !== 'p1' || !hp1.endedHidden) {
      fail('festive-home-now', 'preview p1', JSON.stringify(hp1));
    }

    await fPage.goto(BASE + '/?now=2026-12-27T10:00', { waitUntil: 'networkidle' });
    const hp2 = await fPage.evaluate(() => ({
      cardVis: !document.querySelector('[data-festive-hero-card]')?.hidden,
      secVis: !document.querySelector('[data-festive-home-section]')?.hidden,
      period: document.querySelector('[data-festive-hero-card]')?.getAttribute('data-period'),
      endedVis: !document.querySelector('[data-festive-home-section] [data-xmas-ended]')?.hidden,
      nyBeforeXmas: (document.querySelector('[data-festive-home-section] [data-card-ny]')?.getBoundingClientRect().top || 0) < (document.querySelector('[data-festive-home-section] [data-card-xmas]')?.getBoundingClientRect().top || 0)
    }));
    if (!hp2.cardVis || !hp2.secVis || hp2.period !== 'p2' || !hp2.endedVis || !hp2.nyBeforeXmas) {
      fail('festive-home-now', 'preview p2', JSON.stringify(hp2));
    }

    await fPage.goto(BASE + '/?now=2027-01-03T10:00', { waitUntil: 'networkidle' });
    const hp3 = await fPage.evaluate(() => ({
      cardHidden: !!document.querySelector('[data-festive-hero-card]')?.hidden,
      secHidden: !!document.querySelector('[data-festive-home-section]')?.hidden
    }));
    if (!hp3.cardHidden || !hp3.secHidden) {
      fail('festive-home-now', 'preview p3', JSON.stringify(hp3));
    }
  } else {
    // Production MUST ignore ?now= across both past and future simulated dates
    await fPage.goto(BASE + '/festive-2026/?now=2026-12-10T10:00', { waitUntil: 'networkidle' });
    const prodA = await fPage.evaluate(() => document.querySelector('[data-festive-root]')?.getAttribute('data-period'));
    await fPage.goto(BASE + '/festive-2026/?now=2027-01-02T10:00', { waitUntil: 'networkidle' });
    const prodB = await fPage.evaluate(() => document.querySelector('[data-festive-root]')?.getAttribute('data-period'));
    if (prodA !== prodB) {
      fail('festive-now', 'production', `Production failed to ignore ?now=: got pA=${prodA}, pB=${prodB}`);
    }
    await fPage.goto(BASE + '/?now=2027-01-03T10:00', { waitUntil: 'networkidle' });
    const prodHome = await fPage.evaluate(() => document.querySelector('[data-festive-hero-card]')?.getAttribute('data-period'));
    if (prodHome !== prodA) {
      fail('festive-home-now', 'production', `Production home failed to ignore ?now=: got ${prodHome} != ${prodA}`);
    }
    const hasSearchNow = await fPage.evaluate(() => document.documentElement.outerHTML.includes("search).get('now')"));
    if (hasSearchNow) {
      fail('festive-now', 'production', 'Production HTML must not contain ?now= query parsing code');
    }
  }

  // (d) Booking form festive-date behavior on /book/ & /vi/book/ (AG-029 §2 + §9: freeNoDeposit visible, submit locked, link to ?date=...#book)
  for (const bookCase of [
    { bookPath: '/book/', festivePrefix: '/festive-2026/' },
    { bookPath: '/vi/book/', festivePrefix: '/vi/festive-2026/' }
  ]) {
    await fPage.goto(BASE + bookCase.bookPath, { waitUntil: 'networkidle' });
    for (const fDate of ['2026-12-24', '2026-12-25', '2026-12-31', '2027-01-01']) {
      await fPage.locator('#booking-date').fill(fDate);
      await fPage.locator('#booking-date').dispatchEvent('change');
      const state = await fPage.evaluate(() => {
        const visibleSlots = [...document.querySelectorAll('#booking-time option')]
          .filter((o) => !o.hidden && !o.disabled)
          .map((o) => o.value);
        const submitBtn = document.querySelector('[data-submit-btn]');
        return {
          optionCount: document.querySelectorAll('#booking-time option').length,
          timeVisible: !document.querySelector('[data-field-group="time"]')?.hidden,
          areaVisible: !document.querySelector('[data-field-group="area"]')?.hidden,
          submitDisabled: !!submitBtn?.hasAttribute('disabled'),
          submitAriaDisabled: submitBtn?.getAttribute('aria-disabled'),
          emailVisible: !document.querySelector('[data-field-group="email"]')?.hidden,
          emailOptional: !document.querySelector('#booking-email')?.hasAttribute('required'),
          timeHintHidden: !!document.querySelector('[data-time-hint]')?.hidden,
          freeNoDepHidden: !!document.querySelector('[data-book-free-nodep]')?.hidden,
          noticeVisible: !document.querySelector('[data-festive-booking-notice]')?.hidden,
          noticeHref: document.querySelector('[data-festive-booking-link]')?.getAttribute('href') || '',
          visibleSlots
        };
      });
      const allEvening =
        state.optionCount <= 9 &&
        state.visibleSlots.length > 0 &&
        state.visibleSlots.every((s) => s >= '17:00' && s <= '21:00');
      const expectedHref = `${bookCase.festivePrefix}?date=${fDate}#book`;
      if (
        !state.timeVisible ||
        !state.areaVisible ||
        !state.submitDisabled ||
        state.submitAriaDisabled !== 'true' ||
        !state.emailVisible ||
        !state.emailOptional ||
        !state.timeHintHidden ||
        state.freeNoDepHidden ||
        !state.noticeVisible ||
        state.noticeHref !== expectedHref ||
        !allEvening
      ) {
        fail('festive-book', `${bookCase.bookPath} date=${fDate}`, JSON.stringify(state));
      }
    }
    await fPage.locator('#booking-date').fill('2026-12-26');
    await fPage.locator('#booking-date').dispatchEvent('change');
    const normalState = await fPage.evaluate(() => ({
      submitDisabled: !!document.querySelector('[data-submit-btn]')?.hasAttribute('disabled'),
      timeHintVisible: !document.querySelector('[data-time-hint]')?.hidden,
      freeNoDepVisible: !document.querySelector('[data-book-free-nodep]')?.hidden,
      noticeHidden: !!document.querySelector('[data-festive-booking-notice]')?.hidden,
      hasMorningSlot: ![...document.querySelectorAll('#booking-time option')].find((o) => o.value === '09:00')?.hidden
    }));
    if (
      normalState.submitDisabled ||
      !normalState.timeHintVisible ||
      !normalState.freeNoDepVisible ||
      !normalState.noticeHidden ||
      !normalState.hasMorningSlot
    ) {
      fail('festive-book', `${bookCase.bookPath} date=2026-12-26`, JSON.stringify(normalState));
    }
  }

  // (e) AG-029 dish selector + decor + Market price + 0-dish error + deposit-free mock submit (EN + VI)
  for (const cartCase of [
    { url: '/festive-2026/', lang: 'en', decorLabel: 'Romantic table décor: Yes' },
    { url: '/vi/festive-2026/', lang: 'vi', decorLabel: 'Trang trí bàn lãng mạn: Có' }
  ]) {
    const fJson = JSON.parse(fs.readFileSync(new URL(`../src/i18n/${cartCase.lang}.json`, import.meta.url), 'utf8')).festive;
    let apiCalls = 0;
    await fPage.route('**/reservation', async (route) => {
      apiCalls += 1;
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ ok: true, code: 'BB-AG029', deposit_amount: 1000000 })
      });
    });

    await fPage.goto(BASE + cartCase.url, { waitUntil: 'networkidle' });
    await fPage.locator('[data-evening-date="2026-12-31"]').click();
    await fPage.locator('#festive-name').fill('Guest Test');
    await fPage.locator('#festive-phone').fill('0912345678');

    // Submit with 0 dishes -> must show dishRequired, must NOT call API
    await fPage.locator('[data-festive-web-submit]').click();
    const zeroDishCheck = await fPage.evaluate(() => ({
      errHidden: document.querySelector('[data-festive-err-dishes]')?.hasAttribute('hidden'),
      errText: document.querySelector('[data-festive-err-dishes]')?.textContent?.trim() || '',
      formHidden: document.querySelector('#festiveWebForm')?.hasAttribute('hidden')
    }));
    if (apiCalls !== 0 || zeroDishCheck.errHidden || zeroDishCheck.errText !== fJson.dishRequired || zeroDishCheck.formHidden) {
      fail('ag029-zero-dish', cartCase.url, JSON.stringify({ apiCalls, zeroDishCheck }));
    }

    // Search + Add a regular priced dish + Market-price dish + toggle decor -> check totals & WA link
    const firstPriced = fPage.locator('[data-dish-row][data-dish-available="true"][data-dish-market="false"] [data-dish-add]').first();
    const firstPricedPrice = Number(await fPage.locator('[data-dish-row][data-dish-available="true"][data-dish-market="false"]').first().getAttribute('data-dish-price-vnd') || '0');
    await firstPriced.click();
    await fPage.locator('[data-dish-row][data-dish-available="true"][data-dish-market="false"] [data-dish-plus]').first().click();

    const marketBtn = fPage.locator('[data-dish-row][data-dish-available="true"][data-dish-market="true"] [data-dish-add]').first();
    if (await marketBtn.count()) {
      const mPanel = marketBtn.locator('xpath=ancestor::*[@data-cat-panel]');
      const mCatId = await mPanel.getAttribute('data-cat-panel');
      if (mCatId) {
        await fPage.locator(`[data-cat-pill="${mCatId}"]`).click();
      }
      await marketBtn.click();
      const marketNoteVis = await fPage.evaluate(() => !document.querySelector('[data-est-market-note]')?.hasAttribute('hidden'));
      if (!marketNoteVis) fail('ag029-market', cartCase.url, 'Market-price note stayed hidden');
    }

    await fPage.locator('[data-festive-decor-toggle]').check();
    const estState = await fPage.evaluate(() => ({
      dishesVal: document.querySelector('[data-est-dishes-val]')?.textContent?.trim() || '',
      decorVisible: !document.querySelector('[data-est-decor-row]')?.hasAttribute('hidden'),
      grandVal: document.querySelector('[data-est-grand-total]')?.textContent?.trim() || ''
    }));
    const expectedDigits = String(firstPricedPrice * 2 + 490000).replace(/\B(?=(\d{3})+(?!\d))/g, '[.,\\s]');
    if (!estState.decorVisible || !new RegExp(expectedDigits).test(estState.grandVal)) {
      fail('ag029-estimate', cartCase.url, JSON.stringify({ firstPricedPrice, estState }));
    }

    const waHrefVal = await fPage.locator('[data-booking-send-wa]').getAttribute('href');
    const decoded = decodeURIComponent((waHrefVal || '').split('text=')[1] || '');
    if (!decoded.includes(cartCase.decorLabel) || /deposit|đặt cọc|500[.,]000/i.test(decoded)) {
      fail('ag029-wa', cartCase.url, `WA message invalid:\n${decoded}`);
    }

    // Submit with chosen dishes -> mock API returns deposit_amount=1000000, UI MUST NOT display deposit
    await fPage.locator('[data-festive-web-submit]').click();
    await fPage.waitForSelector('[data-festive-web-success]:not([hidden])', { timeout: 5000 });
    const successText = await fPage.locator('[data-festive-web-success]').textContent();
    if (
      apiCalls !== 1 ||
      !successText?.includes('#BB-AG029') ||
      !successText?.includes(fJson.successBody) ||
      /1[.,\s]?000[.,\s]?000|deposit|đặt cọc/i.test(successText || '')
    ) {
      fail('ag029-success', cartCase.url, `Success check failed (apiCalls=${apiCalls}): ${successText}`);
    }
    await fPage.unroute('**/reservation');
  }

  // (f) AG-026a + AG-026c: all 8 languages — form visible by default, both buttons clickable, no disabled state
  for (const lang of ['en', 'vi', 'fr', 'de', 'ru', 'ko', 'ja', 'zh']) {
    const json = JSON.parse(fs.readFileSync(new URL(`../src/i18n/${lang}.json`, import.meta.url), 'utf8'));
    const fUrl = lang === 'en' ? '/festive-2026/' : `/${lang}/festive-2026/`;
    await fPage.goto(BASE + fUrl, { waitUntil: 'networkidle' });

    const initialBtns = await fPage.evaluate(() => {
      const wa = document.querySelector('[data-booking-send-wa]');
      const web = document.querySelector('[data-festive-web-submit]');
      const hint = document.querySelector('[data-pick-evening-hint]');
      const wrap = document.querySelector('[data-festive-web-form-wrap]');
      return {
        waDisabledClass: wa?.classList.contains('is-disabled'),
        waAriaDisabled: wa?.getAttribute('aria-disabled'),
        waHref: wa?.getAttribute('href') || '',
        webDisabled: web?.hasAttribute('disabled'),
        webDisabledClass: web?.classList.contains('is-disabled'),
        hintHidden: hint?.hasAttribute('hidden'),
        wrapHidden: wrap?.hasAttribute('hidden')
      };
    });
    const decodedInit = decodeURIComponent((initialBtns.waHref.split('text=')[1]) || '');
    if (
      initialBtns.waDisabledClass ||
      initialBtns.waAriaDisabled !== null ||
      !initialBtns.waHref.startsWith('https://wa.me/84989259626?text=') ||
      !decodedInit.includes(json.festive.waEveningUnchosen) ||
      !decodedInit.includes(json.festive.waCartNone) ||
      initialBtns.webDisabled ||
      initialBtns.webDisabledClass ||
      !initialBtns.hintHidden ||
      initialBtns.wrapHidden
    ) {
      fail('ag026a-init', fUrl, JSON.stringify({ initialBtns, decodedInit }));
    }

    // Click Web submit BEFORE picking an evening: hint appears, does not trigger name/phone error yet
    await fPage.locator('[data-festive-web-submit]').click();
    const afterPrompt = await fPage.evaluate(() => ({
      hintHidden: document.querySelector('[data-pick-evening-hint]')?.hasAttribute('hidden'),
      hintText: document.querySelector('[data-pick-evening-hint]')?.textContent?.trim(),
      wrapHidden: document.querySelector('[data-festive-web-form-wrap]')?.hasAttribute('hidden')
    }));
    if (afterPrompt.hintHidden || afterPrompt.hintText !== json.festive.pickEvening || afterPrompt.wrapHidden) {
      fail('ag026a-pick-evening', fUrl, JSON.stringify(afterPrompt));
    }

    // Select an evening + 1 dish -> hint hides -> empty submit triggers name/phone errors
    await fPage.locator('[data-evening-date="2026-12-31"]').click();
    await fPage.locator('[data-dish-row][data-dish-available="true"] [data-dish-add]').first().click();
    await fPage.locator('[data-festive-web-submit]').click();
    const afterEmptySubmit = await fPage.evaluate(() => ({
      hintHidden: document.querySelector('[data-pick-evening-hint]')?.hasAttribute('hidden'),
      wrapHidden: document.querySelector('[data-festive-web-form-wrap]')?.hasAttribute('hidden'),
      nameErrHidden: document.querySelector('[data-festive-err-name]')?.hasAttribute('hidden'),
      phoneErrHidden: document.querySelector('[data-festive-err-phone]')?.hasAttribute('hidden')
    }));
    if (!afterEmptySubmit.hintHidden || afterEmptySubmit.wrapHidden || afterEmptySubmit.nameErrHidden || afterEmptySubmit.phoneErrHidden) {
      fail('ag026a-validation', fUrl, JSON.stringify(afterEmptySubmit));
    }
  }

  await fCtx.close();

  // (g) AG-026 extra §4 viewports on festive + low-height home hero checks (390x664, 375x553)
  const extraSpecs = [
    { name: 'android-360x740', width: 360, height: 740, mobile: true, pages: ['/festive-2026/', '/vi/festive-2026/', '/ru/festive-2026/'] },
    { name: 'iphone-393x852', width: 393, height: 852, mobile: true, pages: ['/festive-2026/', '/vi/festive-2026/', '/ru/festive-2026/'] },
    { name: 'iphone-414x896', width: 414, height: 896, mobile: true, pages: ['/festive-2026/', '/vi/festive-2026/', '/ru/festive-2026/'] },
    { name: 'tablet-1024x768', width: 1024, height: 768, mobile: false, pages: ['/festive-2026/', '/vi/festive-2026/', '/ru/festive-2026/'] },
    { name: 'desktop-1920x1080', width: 1920, height: 1080, mobile: false, pages: ['/festive-2026/', '/vi/festive-2026/', '/ru/festive-2026/'] },
    { name: 'low-390x664', width: 390, height: 664, mobile: true, pages: ['/', '/vi/'] },
    { name: 'low-375x553', width: 375, height: 553, mobile: true, pages: ['/', '/vi/'] }
  ];
  for (const spec of extraSpecs) {
    const eCtx = await browser.newContext({ viewport: { width: spec.width, height: spec.height }, isMobile: spec.mobile, hasTouch: spec.mobile });
    const ePage = await eCtx.newPage();
    for (const pPath of spec.pages) {
      await ePage.goto(BASE + pPath, { waitUntil: 'networkidle' });
      const chk = await ePage.evaluate(() => {
        const sw = document.documentElement.scrollWidth;
        const vw = document.documentElement.clientWidth;
        const qbar = document.querySelector('.quick-action-bar');
        const qbarTop = qbar && getComputedStyle(qbar).display !== 'none' ? qbar.getBoundingClientRect().top : null;
        const h1 = document.querySelector('h1');
        const sub = document.querySelector('.hero-subtext');
        const card = document.querySelector('[data-festive-hero-card]');
        const primaryCardBtn = card?.querySelector('.hero-festive-btn:not([data-festive-cta])');
        const secCardBtn = card?.querySelector('[data-festive-cta]');
        return {
          overflowX: sw > vw,
          sw,
          vw,
          qbarTop,
          h1Bottom: h1 ? h1.getBoundingClientRect().bottom : null,
          subBottom: sub ? sub.getBoundingClientRect().bottom : null,
          cardBtnBottom: primaryCardBtn ? primaryCardBtn.getBoundingClientRect().bottom : null,
          secHidden: secCardBtn ? getComputedStyle(secCardBtn).display === 'none' : true
        };
      });
      if (chk.overflowX) fail(spec.name, pPath, `horizontal overflow ${chk.sw} > ${chk.vw}`);
      if (spec.name.startsWith('low-') && chk.qbarTop !== null) {
        if (!chk.secHidden) fail(spec.name, pPath, 'FestiveHeroCard secondary CTA must be hidden on <=700px height');
        if (chk.h1Bottom && chk.h1Bottom > chk.qbarTop - 1) fail(spec.name, pPath, `Hero H1 bottom (${Math.round(chk.h1Bottom)}) overlaps QuickActionBar (${Math.round(chk.qbarTop)})`);
        if (chk.subBottom && chk.subBottom > chk.qbarTop - 1) fail(spec.name, pPath, `Hero subtitle (${Math.round(chk.subBottom)}) overlaps QuickActionBar (${Math.round(chk.qbarTop)})`);
        if (chk.cardBtnBottom && chk.cardBtnBottom > chk.qbarTop - 1) fail(spec.name, pPath, `FestiveHeroCard CTA (${Math.round(chk.cardBtnBottom)}) overlaps QuickActionBar (${Math.round(chk.qbarTop)})`);
      }
    }
    await eCtx.close();
  }
}

await browser.close();

// (h) Playwright WebKit devices['iPhone 12'] project (§4 + 08/12 20:30)
const webkitExe = webkit.executablePath();
if (!fs.existsSync(webkitExe)) {
  if (process.env.CI && !process.env.REQUIRE_WEBKIT) {
    console.warn('SKIP WebKit iPhone 12 suite in CI (Playwright WebKit binary not installed by workflow).');
  } else {
    fail('webkit-iphone-12', '/', `Playwright WebKit executable missing at ${webkitExe}`);
  }
} else {
  const wkBrowser = await webkit.launch();
  const iPhone12 = devices['iPhone 12'];
  const wkPages = ['/festive-2026/', '/vi/festive-2026/', '/ru/festive-2026/', '/', '/vi/', '/book/', '/vi/book/'];

  for (const vh of [844, 664]) {
    const wkCtx = await wkBrowser.newContext({
      ...iPhone12,
      viewport: { width: 390, height: vh }
    });
    const wkPage = await wkCtx.newPage();
    for (const pPath of wkPages) {
      await wkPage.goto(BASE + pPath, { waitUntil: 'networkidle' });
      const wkAudit = await wkPage.evaluate(() => {
        const vw = document.documentElement.clientWidth;
        const sw = document.documentElement.scrollWidth;
        const visible = el => {
          const s = getComputedStyle(el);
          const b = el.getBoundingClientRect();
          return s.display !== 'none' && s.visibility !== 'hidden' && b.width > 0 && b.height > 0;
        };
        const brokenImgs = [...document.images]
          .filter(img => visible(img) && img.complete && img.naturalWidth === 0)
          .map(img => img.src);
        const hiddenDialogImgVisible = (() => {
          const di = document.getElementById('dialogImg');
          return di ? visible(di) : false;
        })();
        const selectBad = [...document.querySelectorAll('select')]
          .filter(visible)
          .filter(el => {
            const st = getComputedStyle(el);
            const ap = st.webkitAppearance || st.appearance || '';
            return ap !== 'none' || parseFloat(st.fontSize) < 16;
          })
          .map(el => el.id || el.name);
        const qbar = document.querySelector('.quick-action-bar');
        const qbarTop = qbar && visible(qbar) ? qbar.getBoundingClientRect().top : null;
        const h1 = document.querySelector('h1');
        const h1Bottom = h1 ? h1.getBoundingClientRect().bottom : null;
        const heroPrimary = document.querySelector('.festive-hero-primary, [data-festive-hero-card] .hero-festive-btn:not([data-festive-cta])');
        const heroPrimaryBottom = heroPrimary && visible(heroPrimary) ? heroPrimary.getBoundingClientRect().bottom : null;

        // Scroll to bottom and verify last interactive elements are not covered by QuickActionBar using elementFromPoint
        document.documentElement.style.scrollBehavior = 'auto';
        window.scrollTo(0, document.body.scrollHeight);
        let qbarCoverMsg = null;
        if (qbar && visible(qbar)) {
          const targets = [...document.querySelectorAll('.sec-contact-line a, [data-submit-btn], footer a')]
            .filter(el => visible(el) && !el.closest('.quick-action-bar'));
          const last = targets[targets.length - 1];
          if (last) {
            const r = last.getBoundingClientRect();
            if (r.top >= 0 && r.bottom <= window.innerHeight) {
              const hit = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2);
              if (hit && hit.closest('.quick-action-bar')) {
                qbarCoverMsg = `QuickActionBar intercepts elementFromPoint on "${last.textContent?.trim().slice(0, 30)}"`;
              }
            }
          }
        }
        window.scrollTo(0, 0);

        return { vw, sw, brokenImgs, hiddenDialogImgVisible, selectBad, qbarTop, h1Bottom, heroPrimaryBottom, qbarCoverMsg };
      });
      const label = `webkit-iphone12-390x${vh}`;
      if (wkAudit.sw > wkAudit.vw) fail(label, pPath, `horizontal overflow ${wkAudit.sw} > ${wkAudit.vw}`);
      if (wkAudit.brokenImgs.length || wkAudit.hiddenDialogImgVisible) fail(label, pPath, `broken/empty img: ${JSON.stringify(wkAudit.brokenImgs)}`);
      if (wkAudit.selectBad.length) fail(label, pPath, `select WebKit appearance/font check failed: ${wkAudit.selectBad.join(',')}`);
      if (wkAudit.qbarCoverMsg) fail(label, pPath, wkAudit.qbarCoverMsg);
      if (vh === 664 && wkAudit.qbarTop !== null) {
        if (wkAudit.h1Bottom && wkAudit.h1Bottom > wkAudit.qbarTop - 1) {
          fail(label, pPath, `H1 (${Math.round(wkAudit.h1Bottom)}) overlaps QuickActionBar (${Math.round(wkAudit.qbarTop)})`);
        }
        if (wkAudit.heroPrimaryBottom && wkAudit.heroPrimaryBottom > wkAudit.qbarTop - 1) {
          fail(label, pPath, `Primary hero CTA (${Math.round(wkAudit.heroPrimaryBottom)}) overlaps QuickActionBar (${Math.round(wkAudit.qbarTop)})`);
        }
      }
    }

    // WebKit festive sticky bar + IntersectionObserver + QuickActionBar exclusion check
    if (vh === 844) {
      await wkPage.goto(BASE + '/vi/festive-2026/', { waitUntil: 'networkidle' });
      await wkPage.locator('[data-dish-row][data-dish-available="true"] [data-dish-add]').first().click();
      await wkPage.evaluate(() => window.scrollTo(0, 0));
      await wkPage.waitForTimeout(300);
      const stickyTopState = await wkPage.evaluate(() => {
        const sb = document.getElementById('festiveMobileStickyBar');
        const qb = document.querySelector('.quick-action-bar');
        const sbr = sb ? sb.getBoundingClientRect() : null;
        return {
          stickyHidden: sb?.hasAttribute('hidden'),
          qbarHidden: qb ? getComputedStyle(qb).display === 'none' : true,
          padBottom: sb ? parseFloat(getComputedStyle(sb).paddingBottom) : 0,
          bottom: sbr ? sbr.bottom : 0
        };
      });
      if (stickyTopState.stickyHidden || !stickyTopState.qbarHidden || stickyTopState.padBottom < 12) {
        fail('webkit-sticky-bar', '/vi/festive-2026/', `Sticky bar state invalid at top: ${JSON.stringify(stickyTopState)}`);
      }
      await wkPage.locator('#festiveBookingBar').scrollIntoViewIfNeeded();
      await wkPage.waitForTimeout(300);
      const stickyAtBar = await wkPage.evaluate(() => ({
        stickyHidden: document.getElementById('festiveMobileStickyBar')?.hasAttribute('hidden'),
        qbarVisible: getComputedStyle(document.querySelector('.quick-action-bar')).display !== 'none'
      }));
      if (!stickyAtBar.stickyHidden || !stickyAtBar.qbarVisible) {
        fail('webkit-sticky-bar', '/vi/festive-2026/', `Sticky bar failed to hide when booking bar visible: ${JSON.stringify(stickyAtBar)}`);
      }
    }
    await wkCtx.close();
  }

  // AG-029: WebKit dish-row Add & stepper (+/-) containment across 390, 360 and 320 widths
  for (const wkSpec of [
    { name: 'webkit-390', width: 390, height: 844 },
    { name: 'webkit-360', width: 360, height: 740 },
    { name: 'webkit-320', width: 320, height: 568 }
  ]) {
    const wkCardCtx = await wkBrowser.newContext({
      ...iPhone12,
      viewport: { width: wkSpec.width, height: wkSpec.height }
    });
    const wkCardPage = await wkCardCtx.newPage();
    for (const pPath of ['/festive-2026/', '/vi/festive-2026/']) {
      await wkCardPage.goto(BASE + pPath, { waitUntil: 'networkidle' });
      const firstAvailAdd = wkCardPage.locator('[data-dish-row][data-dish-available="true"] [data-dish-add]').first();
      if (await firstAvailAdd.count()) await firstAvailAdd.click();
      const cardIssues = await wkCardPage.evaluate(() => {
        const vw = document.documentElement.clientWidth;
        const problems = [];
        const visible = el => {
          const s = getComputedStyle(el);
          const b = el.getBoundingClientRect();
          return s.display !== 'none' && s.visibility !== 'hidden' && b.width > 0 && b.height > 0;
        };
        document.querySelectorAll('[data-cat-panel]:not([hidden]) [data-dish-row]').forEach(row => {
          const id = row.getAttribute('data-dish-id') || '?';
          const cr = row.getBoundingClientRect();
          if (cr.right > vw + 0.5) problems.push(`dish-${id}: row right ${Math.round(cr.right)} > vw ${vw}`);
          row.querySelectorAll('button').forEach(btn => {
            if (!visible(btn)) return;
            const br = btn.getBoundingClientRect();
            const txt = (btn.textContent || btn.getAttribute('aria-label') || btn.className).trim().slice(0, 18);
            if (br.left < cr.left - 0.5 || br.right > cr.right + 0.5 || br.top < cr.top - 0.5 || br.bottom > cr.bottom + 0.5) {
              problems.push(`dish-${id} "${txt}": btn [${Math.round(br.left)}..${Math.round(br.right)}] outside row [${Math.round(cr.left)}..${Math.round(cr.right)}]`);
            }
            if (br.right > vw + 0.5) {
              problems.push(`dish-${id} "${txt}": btn right ${Math.round(br.right)} > vw ${vw}`);
            }
            if (btn.classList.contains('qty-btn') && (br.width < 40 || br.height < 40)) {
              problems.push(`dish-${id} "${txt}": qty-btn ${Math.round(br.width)}x${Math.round(br.height)} < 40x40`);
            }
          });
        });
        return problems;
      });
      if (cardIssues.length) {
        fail(wkSpec.name, pPath, `Dish row button containment failed: ${cardIssues.join('; ')}`);
      }
    }
    await wkCardCtx.close();
  }

  await wkBrowser.close();
}

fs.writeFileSync(OUT + 'report.txt', failures.length ? failures.join('\n') + '\n' : 'ALL CHECKS PASSED\n');
console.log(failures.length ? `FAILED: ${failures.length} problem(s)\n` + failures.join('\n') : `ALL CHECKS PASSED (${VIEWPORTS.length} viewports + WebKit iPhone 12 x ${PAGES.length} pages)`);
process.exit(failures.length ? 1 : 0);
