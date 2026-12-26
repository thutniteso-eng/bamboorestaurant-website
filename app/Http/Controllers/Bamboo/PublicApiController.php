<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bamboo;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PublicApiController extends Controller
{
    /**
     * Fallback configuration for facts not yet stored in bamboo_cms_settings table.
     * Documented in AG-008 report so Claude can migrate them to CMS in a future ticket.
     */
    protected array $fallbackFacts = [
        'name' => 'Bamboo Restaurant',
        // Official address per 00_CORE/FACTS_REGISTER.md (owner confirmed 2026-11-17).
        'address' => 'Group 5, Ong Lang Quarter, Cua Duong, Phu Quoc Special Zone, An Giang Province, Vietnam',
        'address_vi' => 'Tổ 5, Khu phố Ông Lang, Cửa Dương, Đặc khu Phú Quốc, tỉnh An Giang',
        'phone' => '+84 989 259 626',
        'whatsapp' => '+84 989 259 626',
        'zalo' => '0989 259 626',
        'zalo_link' => 'https://zalo.me/0989259626',
        'email' => 'bamboorestaurant.vn@gmail.com',
        'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=Bamboo+Restaurant+Ong+Lang&query_place_id=ChIJ_yUR8vKLpzERn2LSNdYecLs',
        'hours' => [
            'open' => '09:00',
            'close' => '23:00',
            'bookings_from' => '09:00',
            'bookings_to' => '21:00',
        ],
        'seasonal_closure' => [
            'from' => '06-01',
            'to' => '08-31',
        ],
        'sunbeds' => [
            [
                'duration' => 'under_1h',
                'label_en' => 'Under 1 hour',
                'label_vi' => 'Dưới 1 giờ',
                'price_vnd' => 50000,
                'note_en' => 'Includes cushion',
                'note_vi' => 'Bao gồm đệm nằm',
            ],
            [
                'duration' => 'day',
                'label_en' => '1 hour or more (full day)',
                'label_vi' => 'Từ 1 giờ trở lên (cả ngày)',
                'price_vnd' => 100000,
                'note_en' => 'Until end of day, includes cushion',
                'note_vi' => 'Sử dụng đến hết ngày, bao gồm đệm nằm',
            ],
        ],
        'massage' => [
            [
                'type' => 'body',
                'name_en' => 'Body massage',
                'name_vi' => 'Massage toàn thân',
                'duration_minutes' => 60,
                'price_vnd' => 400000,
            ],
            [
                'type' => 'foot',
                'name_en' => 'Foot massage',
                'name_vi' => 'Massage chân',
                'duration_minutes' => 60,
                'price_vnd' => 300000,
            ],
        ],
        'languages' => ['en', 'vi', 'fr', 'de', 'ru', 'ko', 'ja', 'zh'],
    ];

    /**
     * 25 continuous 30-minute reservation slots between 09:00 and 21:00.
     */
    protected array $bookableSlots = [
        '09:00', '09:30', '10:00', '10:30', '11:00', '11:30',
        '12:00', '12:30', '13:00', '13:30', '14:00', '14:30',
        '15:00', '15:30', '16:00', '16:30', '17:00', '17:30',
        '18:00', '18:30', '19:00', '19:30', '20:00', '20:30',
        '21:00',
    ];

    /**
     * Preflight OPTIONS handler for CORS.
     */
    public function options(Request $request): Response
    {
        $response = response('', 204);
        return $this->applyCors($response, $request);
    }

    /**
     * GET /api/public/v1/site
     * Read-only public metadata allow-list. Secrets and internal settings are strictly excluded.
     */
    public function site(Request $request): Response
    {
        $cms = [];
        $cmsUpdatedAt = null;
        try {
            $rows = DB::table('bamboo_cms_settings')->pluck('value', 'key')->toArray();
            $cms = is_array($rows) ? $rows : [];
            $maxUpdated = DB::table('bamboo_cms_settings')->max('updated_at');
            if ($maxUpdated) {
                $cmsUpdatedAt = Carbon::parse($maxUpdated)->toIso8601String();
            }
        } catch (\Throwable $e) {
            $cms = [];
        }

        $sitePhotos = app(BambooSystemController::class)->getSitePhotos($cms)['active'];

        $data = [
            'name' => $this->fallbackFacts['name'],
            'address' => $this->cmsValue($cms, 'restaurant_address_en', $this->fallbackFacts['address']),
            'address_vi' => $this->cmsValue($cms, 'restaurant_address_vi', $this->fallbackFacts['address_vi']),
            'phone' => $this->cmsValue($cms, 'restaurant_phone', $this->fallbackFacts['phone']),
            'whatsapp' => $this->cmsValue($cms, 'restaurant_whatsapp', $this->fallbackFacts['whatsapp']),
            'zalo' => $this->cmsValue($cms, 'restaurant_zalo', $this->fallbackFacts['zalo']),
            'zalo_link' => $this->cmsValue($cms, 'zalo_link', $this->fallbackFacts['zalo_link']),
            'email' => $this->cmsValue($cms, 'restaurant_email', $this->fallbackFacts['email']),
            'google_maps_url' => $this->cmsValue($cms, 'google_maps_directions_url', $this->fallbackFacts['google_maps_url']),
            'hours' => $this->fallbackFacts['hours'],
            'seasonal_closure' => $this->fallbackFacts['seasonal_closure'],
            'sunbeds' => $this->fallbackFacts['sunbeds'],
            'massage' => $this->fallbackFacts['massage'],
            'languages' => $this->fallbackFacts['languages'],
            'photos' => empty($sitePhotos) ? (object) [] : $sitePhotos,
            'updated_at' => $cmsUpdatedAt ?? '2026-11-19T20:40:00+07:00',
        ];

        return $this->cachedJsonResponse($data, $request);
    }

    /**
     * GET /api/public/v1/menu?lang=en
     * Returns categories in display order, each with public available items.
     * Supported lang: en, vi, fr, de, ru, ko, ja, zh (fallback en -> vi).
     */
    public function menu(Request $request): Response
    {
        $rawLang = strtolower(trim((string) $request->query('lang', 'en')));
        $lang = in_array($rawLang, $this->fallbackFacts['languages'], true) ? $rawLang : 'en';

        try {
            $categories = DB::table('categories')
                ->where('status', 1)
                ->orderBy('priority')
                ->get();

            $menus = DB::table('menus')
                ->join('menu_categories', 'menus.menu_id', '=', 'menu_categories.menu_id')
                ->select('menus.*', 'menu_categories.category_id')
                ->where('menus.menu_status', 1)
                ->orderBy('menus.menu_priority')
                ->get();
        } catch (\Throwable $e) {
            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => 'Unable to retrieve menu.',
            ], 500), $request);
        }

        $grouped = $menus->groupBy('category_id');
        $result = [];

        foreach ($categories as $cat) {
            $catMenus = $grouped->get($cat->category_id, collect());
            $items = [];

            foreach ($catMenus as $m) {
                $nameVi = !empty($m->menu_name_vi) ? $m->menu_name_vi : $m->menu_name;
                $descVi = !empty($m->menu_description_vi) ? $m->menu_description_vi : $m->menu_description;

                $nameEn = !empty($m->menu_name) ? $m->menu_name : $m->menu_name_vi;
                $descEn = !empty($m->menu_description) ? $m->menu_description : $m->menu_description_vi;

                // Language selection with fallback en -> vi
                $name = ($lang === 'vi') ? $nameVi : ($nameEn ?: $nameVi);
                $desc = ($lang === 'vi') ? $descVi : ($descEn ?: $descVi);

                $rawPrice = (float) $m->menu_price;
                $priceVnd = ($rawPrice > 0) ? (int) round($rawPrice) : null;
                $priceNote = ($priceVnd === null) ? 'Market price' : null;

                $tags = [];
                $tag = ($lang === 'vi')
                    ? ($m->highlight_tag_vi ?? $m->highlight_tag_en ?? null)
                    : ($m->highlight_tag_en ?? $m->highlight_tag_vi ?? null);
                if (!empty($tag)) {
                    $tags[] = trim((string) $tag);
                }

                $ingVi = trim((string) ($m->ingredients_vi ?? ''));
                $ingEn = trim((string) ($m->ingredients_en ?? ''));
                $servVi = trim((string) ($m->serving_size_vi ?? ''));
                $servEn = trim((string) ($m->serving_size_en ?? ''));

                $items[] = [
                    'id' => (int) $m->menu_id,
                    'slug' => Str::slug($m->menu_name ?: $m->menu_name_vi ?: ('dish-' . $m->menu_id)),
                    'name' => $name,
                    'name_vi' => $nameVi,
                    'description' => $desc ?: '',
                    'price_vnd' => $priceVnd,
                    'price_note' => $priceNote,
                    'image_url' => $this->publicImageUrl($m->image_url ?? null, $request),
                    'ingredients' => (($lang === 'vi') ? ($ingVi ?: $ingEn) : ($ingEn ?: $ingVi)) ?: null,
                    'serving_size' => (($lang === 'vi') ? ($servVi ?: $servEn) : ($servEn ?: $servVi)) ?: null,
                    'tags' => $tags,
                    'available' => empty($m->is_sold_out) && ((int) $m->menu_status === 1),
                ];
            }

            $catNameVi = !empty($cat->name_vi) ? $cat->name_vi : $cat->name;
            $catName = ($lang === 'vi') ? $catNameVi : ($cat->name ?: $catNameVi);

            $result[] = [
                'id' => (int) $cat->category_id,
                'slug' => Str::slug($cat->permalink_slug ?: $cat->name ?: ('cat-' . $cat->category_id)),
                'name' => $catName,
                'name_vi' => $catNameVi,
                'description' => ($lang === 'vi') ? ($cat->description_vi ?: $cat->description) : ($cat->description ?: $cat->description_vi),
                'items' => $items,
            ];
        }

        return $this->cachedJsonResponse($result, $request);
    }

    /**
     * POST /api/public/v1/reservation
     * Accepts table booking from the new website, reuses existing booking service without Laravel session/CSRF.
     * Rate limited to 5 requests per 10 minutes per IP.
     */
    public function reservation(Request $request): Response|JsonResponse
    {
        // 1. Honeypot check: website field must be empty
        $honeypot = $request->input('website');
        if (!empty($honeypot)) {
            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => 'Spam detected.',
            ], 422), $request);
        }

        // 2. Rate limit check: 5 requests / 10 minutes per IP
        $rateKey = 'public_reservation_api:' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $retryAfter = RateLimiter::availableIn($rateKey);
            $res = response()->json([
                'ok' => false,
                'message' => 'Too many reservation requests. Please try again later.',
                'retry_after' => $retryAfter,
            ], 429)->header('Retry-After', (string) $retryAfter);

            return $this->applyCors($res, $request);
        }
        RateLimiter::hit($rateKey, 600);

        // 3. Inputs extraction
        $name = trim((string) $request->input('name', ''));
        $phone = trim((string) $request->input('phone', ''));
        $email = trim((string) $request->input('email', ''));
        $date = trim((string) $request->input('date', ''));
        $time = trim((string) $request->input('time', ''));
        $guests = (int) $request->input('guests', 0);
        $area = strtolower(trim((string) $request->input('area', 'sand')));
        $note = trim((string) $request->input('note', ''));
        $rawGuestSummary = str_replace(["\r\n", "\r"], "\n", trim((string) $request->input('guest_summary', '')));
        if (mb_strlen($rawGuestSummary) > 1000) {
            $rawGuestSummary = mb_substr($rawGuestSummary, 0, 999) . '…';
        }
        $isFestiveFlag = filter_var($request->input('is_festive', false), FILTER_VALIDATE_BOOLEAN);
        $rawPreorder = $request->input('preorder', null);
        if (is_string($rawPreorder)) {
            $decodedPreorder = json_decode(trim($rawPreorder), true);
            $rawPreorder = is_array($decodedPreorder) ? $decodedPreorder : null;
        } elseif (!is_array($rawPreorder)) {
            $rawPreorder = null;
        }
        $rawLang = strtolower(trim((string) $request->input('lang', 'en')));
        $lang = in_array($rawLang, $this->fallbackFacts['languages'], true) ? $rawLang : 'en';

        // 4. Server-side validation
        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => 'Please provide a valid full name (2–120 characters).',
            ], 422), $request);
        }

        if ($phone === '' || strlen($phone) < 8 || strlen($phone) > 25) {
            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => 'Please provide a valid contact phone number.',
            ], 422), $request);
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => 'Please provide a valid email address or leave blank.',
            ], 422), $request);
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => 'Reservation date must be in YYYY-MM-DD format.',
            ], 422), $request);
        }

        // Date range and seasonal closure validation in Asia/Ho_Chi_Minh
        $nowVietnam = Carbon::now('Asia/Ho_Chi_Minh');
        $todayVietnam = $nowVietnam->copy()->startOfDay();
        $maxDate = $todayVietnam->copy()->addDays(60);

        try {
            $parsedDate = Carbon::createFromFormat('Y-m-d', $date, 'Asia/Ho_Chi_Minh')->startOfDay();
        } catch (\Throwable $e) {
            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => 'Invalid reservation date.',
            ], 422), $request);
        }

        if ($parsedDate->lt($todayVietnam)) {
            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => 'Reservation date cannot be in the past.',
            ], 422), $request);
        }

        if ($parsedDate->gt($maxDate)) {
            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => 'Reservations can only be made up to 60 days in advance.',
            ], 422), $request);
        }

        // Seasonal closure check: 01/06 to 31/08 (June 1 - August 31)
        $monthDay = $parsedDate->format('m-d');
        if ($monthDay >= '06-01' && $monthDay <= '08-31') {
            $closureMsg = ($lang === 'vi')
                ? 'Nhà hàng tạm đóng cửa nghỉ mùa mưa hàng năm từ ngày 01/06 đến hết ngày 31/08. Hân hạnh phục vụ Quý khách từ ngày 01/09.'
                : 'The restaurant is closed for the annual rainy season from June 1 to August 31. We look forward to welcoming you from September 1.';

            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => $closureMsg,
            ], 422), $request);
        }

        // Time slot validation: 25 static slots (09:00 - 21:00 every 30 mins)
        $cleanTime = substr($time, 0, 5);
        if (!in_array($cleanTime, $this->bookableSlots, true)) {
            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => 'Invalid reservation time. Available slots are every 30 minutes between 09:00 and 21:00.',
            ], 422), $request);
        }

        if ($parsedDate->isToday()) {
            try {
                $requestedDateTime = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$cleanTime}", 'Asia/Ho_Chi_Minh');
                if ($requestedDateTime->timestamp < ($nowVietnam->timestamp - 300)) {
                    return $this->applyCors(response()->json([
                        'ok' => false,
                        'message' => "The selected time slot ({$cleanTime} on {$date}) has already passed. Please select a future time slot.",
                    ], 422), $request);
                }
            } catch (\Throwable $e) {
                // Ignore parse error and proceed
            }
        }

        // Guests validation: 1 to 30
        if ($guests < 1 || $guests > 30) {
            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => 'Number of guests must be between 1 and 30.',
            ], 422), $request);
        }

        // Optional adults & kids breakdown (AG-025)
        $rawAdults = $request->input('adults', null);
        $rawKids = $request->input('kids', null);
        $hasAdults = $rawAdults !== null && $rawAdults !== '';
        $hasKids = $rawKids !== null && $rawKids !== '';

        if (!$hasAdults && !$hasKids) {
            $adults = $guests;
            $kids = 0;
        } else {
            if (!$hasAdults || filter_var($rawAdults, FILTER_VALIDATE_INT) === false) {
                return $this->applyCors(response()->json([
                    'ok' => false,
                    'message' => 'Number of adults must be an integer of at least 1.',
                ], 422), $request);
            }
            $adults = (int) $rawAdults;
            if ($adults < 1 || $adults > 30) {
                return $this->applyCors(response()->json([
                    'ok' => false,
                    'message' => 'Number of adults must be between 1 and 30.',
                ], 422), $request);
            }

            if ($hasKids && filter_var($rawKids, FILTER_VALIDATE_INT) === false) {
                return $this->applyCors(response()->json([
                    'ok' => false,
                    'message' => 'Number of kids must be an integer of 0 or more.',
                ], 422), $request);
            }
            $kids = $hasKids ? (int) $rawKids : 0;
            if ($kids < 0 || $kids > 30) {
                return $this->applyCors(response()->json([
                    'ok' => false,
                    'message' => 'Number of kids must be between 0 and 30.',
                ], 422), $request);
            }

            if (($adults + $kids) !== $guests) {
                return $this->applyCors(response()->json([
                    'ok' => false,
                    'message' => 'Total guests must equal adults + kids.',
                ], 422), $request);
            }
        }

        // Area mapping: 'hall' -> 'indoor', 'sand' -> 'beach'
        if (!in_array($area, ['hall', 'sand'], true)) {
            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => "Invalid area selected. Allowed values are 'hall' or 'sand'.",
            ], 422), $request);
        }
        $zone = ($area === 'hall') ? 'indoor' : 'beach';

        // 5. Delegate to existing reservation system (BambooSystemController::bookReservation)
        $internalRequest = Request::create('/bamboo/api/reservation/book', 'POST', [
            'customer_name' => $name,
            'customer_phone' => $phone,
            'customer_email' => $email,
            'reservation_date' => $date,
            'reservation_time' => $cleanTime,
            'guest_count' => $guests,
            'adults' => $adults,
            'kids' => $kids,
            'preferred_zone' => $zone,
            'special_request' => $note,
            'guest_summary' => $rawGuestSummary,
            'preorder' => $rawPreorder,
            'is_festive' => $isFestiveFlag,
            'locale' => $lang,
        ]);

        try {
            $systemController = app(BambooSystemController::class);
            $res = $systemController->bookReservation($internalRequest);

            if ($res->getStatusCode() === 200) {
                $payload = $res->getData(true);
                $code = $payload['reservation_code'] ?? ($payload['reservation']['code'] ?? 'BB-CONFIRMED');
                $depositRequired = !empty($payload['deposit_required']) || !empty($payload['deposit']['required']);
                $depositAmount = $depositRequired ? (int) round((float) ($payload['deposit_amount'] ?? ($payload['deposit']['amount'] ?? 0))) : 0;
                $depositUnitAmount = $depositRequired ? (int) round((float) ($payload['deposit_unit_amount'] ?? ($payload['deposit']['unit_amount'] ?? 0))) : 0;
                $depositReason = $depositRequired ? ($payload['deposit_reason'] ?? ($payload['deposit']['reason'] ?? null)) : null;
                $depositVietQrUrl = $depositRequired ? ($payload['deposit']['vietqr_url'] ?? ($payload['reservation']['deposit_vietqr_url'] ?? null)) : null;

                return $this->applyCors(response()->json([
                    'ok' => true,
                    'code' => $code,
                    'status' => 'pending',
                    'message' => $payload['message'] ?? 'Table reservation submitted successfully.',
                    'deposit_required' => $depositRequired,
                    'deposit_amount' => $depositAmount,
                    'deposit_unit_amount' => $depositUnitAmount,
                    'deposit_reason' => $depositReason,
                    'deposit_vietqr_url' => $depositVietQrUrl,
                    'reservation' => [
                        'code' => $code,
                        'name' => $name,
                        'phone' => $phone,
                        'date' => $date,
                        'time' => $cleanTime,
                        'guests' => $guests,
                        'adults' => $adults,
                        'kids' => $kids,
                        'area' => $area,
                        'deposit_required' => $depositRequired,
                        'deposit_amount' => $depositAmount,
                        'deposit_reason' => $depositReason,
                    ],
                ], 200), $request);
            }

            return $this->applyCors($res, $request);
        } catch (\Throwable $e) {
            return $this->applyCors(response()->json([
                'ok' => false,
                'message' => 'Failed to process reservation. Please contact the restaurant via phone or WhatsApp.',
            ], 500), $request);
        }
    }

    /**
     * CMS value only when it is a non-empty string; otherwise the FACTS fallback.
     */
    protected function cmsValue(array $cms, string $key, string $fallback): string
    {
        $v = isset($cms[$key]) ? trim((string) $cms[$key]) : '';
        return $v !== '' ? $v : $fallback;
    }

    /**
     * Absolute image URL for an external (static) site; null for the generic logo placeholder.
     */
    protected function publicImageUrl(?string $raw, Request $request): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '' || str_contains($raw, 'bamboo-logo')) {
            return null;
        }
        if (preg_match('#^https?://#i', $raw)) {
            return $raw;
        }
        // PUBLIC_ASSET_BASE lets staging point image URLs at the public production host,
        // because staging files sit behind basic auth (only /api/public/v1/ is exempt).
        $base = trim((string) env('PUBLIC_ASSET_BASE', ''));
        if ($base === '' || !preg_match('#^https://#i', $base)) {
            $base = $request->getSchemeAndHttpHost();
        }
        return rtrim($base, '/') . '/' . ltrim($raw, '/');
    }

    /**
     * Cache GET JSON response for 5 minutes (max-age=300) with ETag validation.
     */
    protected function cachedJsonResponse(array $data, Request $request): Response
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $etag = '"' . md5($json) . '"';

        if ($request->header('If-None-Match') === $etag) {
            $res = response('', 304);
            $res->headers->set('ETag', $etag);
            $res->headers->set('Cache-Control', 'public, max-age=300');
            return $this->applyCors($res, $request);
        }

        $res = response($json, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'ETag' => $etag,
            'Cache-Control' => 'public, max-age=300',
        ]);

        return $this->applyCors($res, $request);
    }

    /**
     * Apply CORS headers based on PUBLIC_SITE_ORIGINS (.env allow-list).
     */
    protected function applyCors(Response|JsonResponse $response, Request $request): Response|JsonResponse
    {
        $allowedRaw = (string) env('PUBLIC_SITE_ORIGINS', 'https://preview.bamboorestaurant.vn,https://bamboorestaurant.vn');
        $allowedOrigins = array_filter(array_map('trim', explode(',', $allowedRaw)));

        $origin = $request->header('Origin');
        // Exact-match allow-list only; a '*' entry is ignored on purpose.
        if ($origin && in_array($origin, $allowedOrigins, true)) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
            $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, X-Requested-With');
            $response->headers->set('Vary', 'Origin');
        }

        return $response;
    }
}
