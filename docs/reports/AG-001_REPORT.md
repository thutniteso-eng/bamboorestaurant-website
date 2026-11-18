# AG-001 REPORT: COMPREHENSIVE READ-ONLY CODE AUDIT OF bamboorestaurant.vn

- **Ticket:** AG-001 (`06_PROMPTS/AG-001_READ_ONLY_CODE_AUDIT.md`)
- **Approval:** BDM-20261117-014 (Approved by Bamboo owner, 17/11/2026 19:16)
- **Executor:** Antigravity · **Reviewer:** Claude
- **Audit Mode:** **STRICT READ-ONLY** (No production server connection; no database writes; clean snapshot clone `main` @ `8b5c3e6`)
- **Date:** 2026-11-18 20:15 (Asia/Ho_Chi_Minh)
- **Branch:** `docs/ag-001-report` (Pull Request opened to `main`)

---

## 1. Executive Summary

This audit examined the full production codebase snapshot of `bamboorestaurant.vn` (TastyIgniter 4.2.2 / Laravel 12 on PHP 8.3) and the Android POS APK (`/download/bamboo-pos.apk`). The core findings are:
1. **Architecture:** The application is heavily customized with custom controllers (`BambooSystemController`, `BambooMobilePosApiController`, `BambooManagementModulesController`) and views that bypass stock TastyIgniter front-end components.
2. **The Content Desynchronization Root Cause:** Public content updates in the CMS do not reflect on the live site because `resources/views/bamboo/storefront.blade.php` contains hardcoded JavaScript dictionaries (`BAMBOO_I18N`, `BAMBOO_DISHES_I18N`, `BAMBOO_CAT_DESCS_I18N`, `BAMBOO_GALLERY_I18N`, `BAMBOO_TAGS_I18N`) and an incomplete CMS key map (`cmsMap`) that client-side hydrates over Blade markup.
3. **Sunset Happy Hour & Deposit Modal:** The Sunset Happy Hour banner (line 804) and VIP Deposit reservation modal (line 1343) are unconditionally rendered in the HTML without any `@if($sunsetIsActive)` conditional check, causing them to display even when the CMS toggle is OFF.
4. **Reservation Privacy:** The reservation form tag defaults to `GET /` without method/action; any JS execution failure would dump customer names and phone numbers into public URLs and access logs.
5. **APK Analysis:** `bamboo-pos.apk` is a Trusted Web Activity (TWA) wrapper targeting `https://bamboorestaurant.vn/pos-app` with 0 embedded hardcoded secrets.

---

## 2. Deployment & Environment (Audit Section A)

### 2.1 Custom Codebase vs Stock TastyIgniter
The production application runs **TastyIgniter Core v4.2.2** on **Laravel 12.x / PHP 8.3.36**. All core restaurant, POS, and CMS workflows are custom implementations:
- **Custom Controllers:**
  - `app/Http/Controllers/Bamboo/BambooSystemController.php` (Storefront, reservations, CMS actions, TTS, webhooks, POS polling)
  - `app/Http/Controllers/Bamboo/BambooMobilePosApiController.php` (Mobile POS API v1, authentication, print job queue, staff directory)
  - `app/Http/Controllers/Bamboo/BambooManagementModulesController.php` (Voice expense tracking, receipt uploads, best-selling dishes analytics)
- **Custom Services:**
  - `app/Services/Bamboo/BambooPrintService.php` (ESC/POS thermal receipt formatting, VietQR generator)
  - `app/Services/Bamboo/VietnameseTtsService.php` (Text-to-speech audio streaming for kitchen announcements)
  - `app/Services/Bamboo/VoiceOrderParserService.php` (Voice recognition order parsing)
- **Custom Middleware:**
  - `app/Http/Middleware/BambooStaffAuth.php` (Session & token authentication for POS / CMS)
- **Custom Views (`resources/views/bamboo/`):**
  - `storefront.blade.php` (Single-page public storefront & reservation modals, 395 KB)
  - `page-wrapper.blade.php` (HTML shell)
  - `admin-cms.blade.php` (Custom administration portal, 381 KB)
  - `pos.blade.php` (Desktop POS terminal, 276 KB)
  - `pos-mobile-app.blade.php` (Mobile POS interface, 244 KB)
  - `kds.blade.php` (Kitchen Display System, 48 KB)
  - `management-portal.blade.php` (Financial/expense portal, 160 KB)
  - `thermal-print.blade.php`, `wifi-print.blade.php`, `qr-studio.blade.php`, `einvoice-view.blade.php`
- **Custom Theme:**
  - `themes/bamboo-phuquoc/` (Theme definition: `theme.json`, `_meta/fields.php`, `_layouts/default.blade.php`, `_pages/home.blade.php`, `screenshot.png`). Note: `_pages/home.blade.php` only renders stock TastyIgniter demo placeholders; the active homepage route `/` directly serves `resources/views/bamboo/page-wrapper.blade.php` via `BambooSystemController::publicHome`.
- **Custom Database Migrations:**
  - `database/migrations/2026_10_22_*`: Custom tables including `bamboo_cms_settings`, `bamboo_reservations`, `bamboo_tables`, `bamboo_staff`, `bamboo_printers`, `bamboo_print_jobs`, `bamboo_expenses`.
- **Version Control on Production Server:**
  - **None**. The production cPanel environment has no `.git` directory and no cPanel Git Version Control active.

### 2.2 Staging Environment Recommendation
- **Current State:** Zero staging environments exist. All historical changes were edited directly on cPanel production.
- **Recommended Setup:**
  - Create subdomain `staging.bamboorestaurant.vn` on cPanel pointing to `/home/bamboore/staging.bamboorestaurant.vn/`.
  - Create dedicated staging MySQL database `bamboore_staging` loaded with sanitized production backup.
  - Clone private GitHub repository `thutniteso-eng/bamboorestaurant-website` branch `staging`.
  - Automated deployment via GitHub Actions webhook or cPanel Git deployment upon merging PRs into `staging`.
  - **Estimated Effort:** 2–3 hours. **Risk:** Zero to production (isolated directory & database).

### 2.3 Backups
- **Server:** No automated file or database backup dumps found on the web root (confirmed in AG-002C). cPanel retains raw access log archives in `/home/bamboore/logs/`.
- **External Verified Backups:**
  - File snapshot: `D:\project\bamboo-website-backup\2026-11-17\files\` (~106 MB)
  - Database export: `D:\project\bamboo-website-backup\2026-11-17\db\bamboore_bamboo.sql` (~1.8 MB)

---

## 3. Content Source Map (Audit Section B)

The table below maps every observed homepage section to its source, file location, and explains why CMS updates failed to reflect publicly:

| Section / Element | Source (CMS/DB, Hardcoded, Both) | Exact File : Line | Notes & Behavior |
|---|---|---|---|
| **Top bar opening hours** (`10:00 AM – 11:00 PM (Daily)`) | **Both (Hardcoded Wins)** | `resources/views/bamboo/storefront.blade.php`:730, 1848, 2325 | Rendered with `data-i18n="lbl_open_hours_val"`. In JS `cmsMap` (line 2325), only `open_daily_hours` is mapped to `open_hours_`. `lbl_open_hours_val` is **missing from `cmsMap`**, so JS hydration always replaces it with the hardcoded string from `BAMBOO_I18N`. |
| **Address & landmark directions** | **Both (Hardcoded Wins on foreign languages)** | `resources/views/bamboo/storefront.blade.php`:32–40, 540, 1255, 2322–2323<br>`BambooSystemController.php`:41–43 | Blade initializes from `$cms['restaurant_address_vi']` and `$cms['landmark_directions_vi']`. However, for non-VI/EN languages, `BAMBOO_I18N` overrides them with hardcoded static translations on page load. |
| **Hero subtitle & Story content** | **Both (Hardcoded Wins on foreign languages)** | `resources/views/bamboo/storefront.blade.php`:11–17, 703, 715, 2314–2316<br>`BambooSystemController.php`:34–36 | Controller default fallback array (`BambooSystemController.php`:34) holds historical text. Client JS applies `BAMBOO_CMS['hero_subtitle_' + lang]`, but fallbacks in `BAMBOO_I18N` override if key lookup fails. |
| **Seafood category description** | **Hardcoded in JS** | `resources/views/bamboo/storefront.blade.php`:1852 | Defined inside `const BAMBOO_CAT_DESCS_I18N` for Category ID 2 (`"Hải sản tươi sống đánh bắt trong ngày tại vùng biển Phú Quốc"`). Does **not** read from `categories` DB table description. |
| **Grill banner text** | **Hardcoded in Blade & JS** | `resources/views/bamboo/storefront.blade.php`:700–710, 1848 (`hero_title`) | Hardcoded in template markup and duplicated in `BAMBOO_I18N[lang].hero_title`. CMS updates to `hero_title` do not propagate to the secondary banner text. |
| **Gallery captions** (e.g. snapper "đánh bắt trong ngày") | **Hardcoded in JS** | `resources/views/bamboo/storefront.blade.php`:1856 | Stored entirely in static JS object `const BAMBOO_GALLERY_I18N` (`gal-1` through `gal-8`). Zero database queries or CMS bindings exist for gallery captions. |
| **Menu item names & descriptions** (RU, DE, JA, KO, FR, ZH) | **Hardcoded in JS** | `resources/views/bamboo/storefront.blade.php`:1854 | Stored in static JSON `const BAMBOO_DISHES_I18N`. Lines 2380–2410 check `if (BAMBOO_DISHES_I18N[id][currentLang])` and inject the hardcoded translation. CMS/database changes to dishes only affect VI and EN. |
| **Badge label translation map** (e.g. "🦞 Live Lobster") | **Hardcoded in JS** | `resources/views/bamboo/storefront.blade.php`:1858 | Stored in `const BAMBOO_TAGS_I18N`. Keyed by static English strings (e.g., `"⭐ Classic Starter"`, `"🦞 Live Lobster"`). If the English dish badge changes, the lookup fails and falls back to raw string. |
| **Rating badge** (`4.9/5 Phu Quoc`) | **Hardcoded in Blade** | `resources/views/bamboo/storefront.blade.php`:722 | Hardcoded HTML: `<span class="text-warning small fw-semibold"><i class="fa-solid fa-star"></i> 4.9/5 Phu Quoc</span>`. Not bound to CMS or Google review API. |
| **"SUNSET SPECIAL / Giờ Vàng −10%" Card** | **Hardcoded in Blade (Always Displayed)** | `resources/views/bamboo/storefront.blade.php`:804–858 | **CRITICAL BUG:** Div `#bambooHappyHourCard` has **no `@if` wrapper**. It renders unconditionally regardless of whether CMS toggle `sunset_is_active` is enabled or disabled. Line 820 `@if($hhActive)` only changes the badge from "DAILY" to "ACTIVE". |
| **"Deposit" reservation popup** (`modalSunsetReservation`) | **Both (CMS amount + Hardcoded reasons)** | `resources/views/bamboo/storefront.blade.php`:849–854, 1343–1425<br>`BambooSystemController.php`:563–590 | Modal markup is always present. Deposit calculation in controller lines 565–584 checks `$depositEnabled`, but storefront button (line 849) unconditionally opens the deposit modal when clicked. |

---

## 4. Proposed Single-Source-of-Truth Architecture (Audit B.6)

### 4.1 Root Cause Summary
The architecture suffers from a dual-rendering conflict: Blade renders server-side HTML from `$cms` settings, but on page load, `setBambooLang()` immediately executes (`currentLang` defaults to `localStorage` or `'en'`), querying static JavaScript dictionaries (`BAMBOO_I18N`, `BAMBOO_DISHES_I18N`, etc.) and wiping out the server-rendered CMS values. Furthermore, `cmsMap` has incomplete key coverage.

### 4.2 Smallest Safe Change Implementation Plan
1. **Extend `cmsMap` in `resources/views/bamboo/storefront.blade.php`:**
   Add missing keys to `cmsMap` (lines 2311–2334) so CMS settings override all `data-i18n` elements:
   ```javascript
   lbl_open_hours_val: 'open_hours_',
   cat_desc_seafood: 'cat_desc_seafood_',
   rating_badge_text: 'rating_badge_text_',
   ```
2. **Dynamic Menu Item & Category Translations:**
   In `BambooSystemController::getStorefrontData()` (lines ~100–300), query translations directly from the database or serialize the multi-language fields into JSON passed via Blade (`window.BAMBOO_DISH_DATA`), replacing the static `const BAMBOO_DISHES_I18N` array.
3. **Wrap Sunset Card & Deposit Popup in CMS Feature Flag:**
   Wrap `#bambooHappyHourCard` (line 804) and the deposit modal trigger (line 849) in:
   ```blade
   @if(!empty($cms['sunset_is_active']) && $cms['sunset_is_active'] == '1')
       ...
   @endif
   ```
4. **Files Touched:**
   - `resources/views/bamboo/storefront.blade.php` (lines ~804, ~849, ~1848–1860, ~2311–2355)
   - `app/Http/Controllers/Bamboo/BambooSystemController.php` (method `getStorefrontData`)
5. **Effort & Risk:**
   - **Effort:** 3–4 hours on staging.
   - **Risk:** Low-Medium (visual layout check across 8 languages required).
   - **Rollback:** `git revert` on staging branch.

---

## 5. Reservation Flow & Email Findings (Audit Section C)

### 5.1 Reservation Lifecycle & Privacy Risk
- **Form Markup (`resources/views/bamboo/storefront.blade.php`:1161):**
  `<form id="bambooReservationForm" onsubmit="submitTableReservation(event)">`
  > [!WARNING]
  > Because the `<form>` tag omits `action` and `method` attributes, standard browser behavior defaults to `GET` requesting the current URL (`/`). If a user presses Enter before JavaScript loads, or if a client-side script exception occurs before `e.preventDefault()`, the browser submits form inputs as URL query parameters:
  > `https://bamboorestaurant.vn/?customer_name=...&customer_phone=...`
  > **This exposes customer personal data (PII) directly in web server access logs, browser history, and proxy logs.**
  > *Fix:* Explicitly set `method="POST" action="javascript:void(0);"`.

- **Client JS Handler:** `storefront.blade.php`:2690 (`submitTableReservation`).
- **Endpoint:** `POST /bamboo/api/reservation/book` (`routes/web.php`:73).
- **Backend Controller:** `BambooSystemController::bookReservation` (lines 500–760).
- **Storage Tables:**
  1. `bamboo_reservations` (Primary custom table: `customer_name`, `customer_phone`, `customer_email`, `reservation_date`, `reservation_time`, `guest_count`, `preferred_zone`, `status`, `deposit_status`).
  2. `reservations` (TastyIgniter stock table: mirrored at line 620 for backward compatibility with native modules).

### 5.2 Booking Time Slots
- **Location:** `resources/views/bamboo/storefront.blade.php`:3316 (`const BAMBOO_RESERVATION_TIME_SLOTS`).
- **Observed Slots:** Hardcoded from `11:00` to `21:00` (in 30-minute increments, skipping 14:30–16:30).
- **Discrepancy:** Owner-confirmed opening hours are **09:00–23:00**, with booking hours **09:00–21:00**. Slots between 09:00 and 10:30 are currently missing from the array.

### 5.3 Test Bookings & Safe Removal
- Test reservations (`BB-TEST99`, `"Khách Test VIP"`) are stored in `bamboo_reservations` and `reservations`.
- **Safe Removal Procedure (via SQL):**
  ```sql
  DELETE FROM bamboo_reservations WHERE reservation_code LIKE 'BB-TEST%' OR customer_name LIKE '%Test%';
  DELETE FROM reservations WHERE comment LIKE '%BB-TEST%' OR first_name LIKE '%Test%';
  ```

### 5.4 Notification Emails & Subject Line
- **Staff Notification Method:** `BambooSystemController::sendStaffReservationNotification` (line 870).
- **Subject Generation (line 872):**
  ```php
  $subject = "Bamboo Phú Quốc - Đặt bàn mới #{$data['reservation_code']}: {$data['customer_name']} ({$data['customer_phone']})";
  ```
  Customer name and phone are embedded directly into the cleartext email subject line.
- **Recipient:** Stored in CMS key `reservation_notify_email` (defaulting to `bamboorestaurant.vn@gmail.com`).

---

## 6. Security Observations (Audit Section D)

### 6.1 Gmail SMTP Password Exposure
- **Vulnerability Identified in Original Code:**
  In `D:\project\bamboo-website-audit\resources\views\bamboo\admin-cms.blade.php` (lines 1352, 4263, 4282), the Google App Password was hardcoded in plain text and rendered directly into the HTML value attribute of `<input type="password" id="smtpPassInput">`. Anyone viewing page source in the admin portal could view the plaintext App Password.
- **Sanitization Applied in Local Git Repo (AG-002B):**
  Value replaced with empty string `""` and placeholder `"Để trống nếu không đổi"`. Backend fallback bound to `env('MAIL_PASSWORD', '')`.
- **Password Value:** `[REDACTED]`.

### 6.2 Missing Security Headers & Server Identification
- **Observed HTTP Headers:**
  - `X-Powered-By: PHP/8.3.36` is broadcasted on every response, advertising exact PHP version to attackers.
  - Missing `Strict-Transport-Security` (HSTS).
  - Missing `Content-Security-Policy` (CSP).
  - Missing `X-Content-Type-Options: nosniff`.
  - Missing `X-Frame-Options: SAMEORIGIN`.
- **Configuration Points:**
  - **Apache/LiteSpeed:** Add directives to `public/.htaccess`:
    ```apache
    Header always unset X-Powered-By
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
    ```
  - **PHP Configuration:** Set `expose_php = Off` in cPanel MultiPHP INI Editor.

### 6.3 Repository Secret Audit
- Clean repository on branch `main` @ `8b5c3e6`: Zero credentials, zero `.env` files tracked.
- All secrets are properly isolated to production-only environment configs.

---

## 7. Mobile APK Audit (`/download/bamboo-pos.apk`)

An in-depth decompilation and binary analysis was performed on `/download/bamboo-pos.apk`:
- **File Metadata:** 1,539,545 bytes (1.46 MB), SHA256: `2751a8c726bf75c485618bcf2e827c4e5c158a3e68152267ebb5d11868e97e0e`.
- **Application ID / Package:** `vn.bamboorestaurant.pos`
- **Application Architecture:** **Trusted Web Activity (TWA)** wrapper built with Android Gradle Plugin 8.9.1 using `com.google.androidbrowserhelper:androidbrowserhelper` and `androidx.browser:browser:1.8.0`.
- **Target URL:** `https://bamboorestaurant.vn/pos-app`
- **Web Manifest Target:** `https://bamboorestaurant.vn/manifest.json`
- **Embedded Secrets / Credentials Analysis:**
  - Decompiled `classes.dex`, `resources.arsc`, and assets.
  - **Zero hardcoded API keys, database passwords, or static admin tokens exist in the APK.**
  - Because the app operates purely as a secure Chrome Custom Tab / TWA container, all POS logic, orders, printing queues, and user authentication are rendered directly from the server at `https://bamboorestaurant.vn/pos-app` with HTTP cookie session tokens.

---

## 8. SEO Architecture & Insertion Points (Audit Section E)

Currently, the website has serious SEO deficiencies:
1. **Missing Meta Tags (`resources/views/bamboo/page-wrapper.blade.php`:3–16):**
   - No `<meta name="description">`.
   - No `<link rel="canonical">`.
   - No Open Graph (`og:title`, `og:description`, `og:image`, `og:url`, `og:type`).
   - No Twitter Card tags.
2. **Missing Structured Data (JSON-LD):**
   - No Schema.org `Restaurant` or `FoodEstablishment` JSON-LD block.
   - *Insertion Point:* `resources/views/bamboo/page-wrapper.blade.php` before `</head>`. Should include name, address, geo coordinates, openingHoursSpecification, telephone, servesCuisine.
3. **Missing Sitemap:**
   - `https://bamboorestaurant.vn/sitemap.xml` returns **HTTP 404**. Needs a static file in `public/sitemap.xml` or a dynamic controller route.
4. **Multilingual Indexing Defect (Single URL vs 8 Languages):**
   - All 8 language versions share the single URL `https://bamboorestaurant.vn/` and rely exclusively on JavaScript (`localStorage` + `setBambooLang()`).
   - Search engine crawlers (Googlebot) cannot index the English, Russian, German, French, Korean, Japanese, or Chinese versions because there are no distinct URLs or `hreflang` tags.
   - *Recommendation:* Implement path-based language routing (`/en`, `/ru`, `/de`, etc.) with `<link rel="alternate" hreflang="..." href="...">`.

---

## 9. Automated Tests & Critical Manual Test Checklist (Audit Section F)

### 9.1 Automated Test Suite
- Scanned `tests/`: Only default Laravel scaffold (`TestCase.php`, `ExampleTest.php` asserting `true`).
- **Zero automated tests exist** for Bamboo custom controllers, reservations, POS, or thermal printing.

### 9.2 Top 5 Critical Manual Test Checklist (Pre-deployment Verification)
Before any future deployment or code modification to production or staging, the following 5 flows must be verified:

1. **Public Storefront & Multilingual Rendering:**
   - Load `https://bamboorestaurant.vn/` in an incognito window.
   - Switch between all 8 language options in the top-right selector; verify menus, dish detail modal, category pills, and gallery switch text without console errors.
2. **Table Reservation Submission & Email Delivery:**
   - Submit a test reservation with valid name, phone, date, time, and guest count.
   - Verify modal shows booking code `#BB-XXXXX`.
   - Verify record appears in `/admin/bamboo-cms?tab=reservations`.
   - Verify confirmation email reaches customer and reception notification email reaches `bamboorestaurant.vn@gmail.com`.
3. **Admin CMS Settings Update (`/admin/bamboo-cms`):**
   - Log into `/admin/bamboo-cms` using valid staff credentials.
   - Update a test string (e.g. story content or Wi-Fi note) and save.
   - Verify changes persist to `bamboo_cms_settings` table without blanking SMTP or Wi-Fi settings.
4. **POS Order Placement & Live Polling (`/pos` and `/t/{tableCode}`):**
   - Scan a table QR code (`/t/B11`); add dishes to cart; click submit order.
   - Verify order immediately appears on `/pos` terminal dashboard via `/bamboo/api/pos/poll`.
   - Test table billing and cash/transfer payment status toggle.
5. **Thermal Receipt & Wi-Fi QR Print Generation:**
   - Open `/pos/print/bill/{orderId}` and verify printable thermal layout renders.
   - Open `/wifi-qr-print` and verify SVG/Canvas Wi-Fi QR code generates for guest login.

---

## 10. Work Not Done & Why

1. **Production Database Live Querying (`SELECT`):** Not executed. The audit relied entirely on the codebase snapshot, migrations, and exported database dump `bamboore_bamboo.sql` to maintain strict read-only isolation and avoid server load.
2. **Code Modifications or Bug Fixes:** Not executed. In strict accordance with AG-001 hard rules, no bug fixes (including the Sunset card `@if` fix or SEO tag insertions) were implemented. These must be scheduled under future approval tickets (AG-003 through AG-008).

---

## 11. Confirmation Line

No files, database records, configuration or deployments were modified during AG-001.
