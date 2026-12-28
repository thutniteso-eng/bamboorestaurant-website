<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bamboo;

use App\Http\Controllers\Controller;
use App\Services\Bamboo\AdminReservationService;
use App\Services\Bamboo\BambooPrintService;
use App\Services\Bamboo\EventDepositService;
use App\Services\Bamboo\OwnerDashboardService;
use App\Services\Bamboo\RevenueAccess;
use Carbon\Carbon;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BambooSystemController extends Controller
{
    public function __construct(
        protected BambooPrintService $printService
    ) {}

    /**
     * Resolve the requesting authenticated staff member's own api_token (never a hardcoded fallback).
     */
    protected function resolveRequestingStaffToken(Request $request): string
    {
        $candidate = (string) (
            $request->header('X-Bamboo-Token')
            ?: $request->bearerToken()
            ?: $request->input('token')
            ?: $request->query('token')
            ?: $request->cookie('bamboo_pos_token')
            ?: ''
        );

        if ($candidate !== '' && Schema::hasColumn('admin_users', 'api_token')) {
            $staffRow = DB::table('admin_users')
                ->where('api_token', $candidate)
                ->where('status', 1)
                ->first();
            if ($staffRow && BambooMobilePosApiController::hasValidStaffTokenExpiry($staffRow)) {
                return (string) $staffRow->api_token;
            }
        }

        if (AdminAuth::check() && Schema::hasColumn('admin_users', 'api_token')) {
            $adminToken = DB::table('admin_users')
                ->where('user_id', AdminAuth::getId())
                ->where('status', 1)
                ->value('api_token');
            if (!empty($adminToken)) {
                return (string) $adminToken;
            }
        }

        return '';
    }

    /**
     * Normalize payment method values across desktop, mobile POS, and legacy records.
     */
    public static function normalizePosPaymentMethod(?string $method): ?string
    {
        $norm = strtolower(trim((string) $method));
        if ($norm === '') {
            return null;
        }
        return match ($norm) {
            'cod', 'cash' => 'cod',
            'card', 'bamboo_card' => 'card',
            'bank_qr', 'bamboo_bank', 'vietqr', 'bank' => 'bank_qr',
            default => 'cod',
        };
    }

    /**
     * Resolve customer bill language, linked reservation code, and printed timestamp (HH:i) for UI state.
     *
     * @return array{lang: string, reservation_code: ?string, printed_at_hm: ?string}
     */
    public static function resolveSessionBillContext(?object $session): array
    {
        $validLangs = ['vi', 'en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh'];
        $saved = strtolower(trim((string) ($session->bill_lang ?? '')));
        $lang = ($saved !== '' && in_array($saved, $validLangs, true)) ? $saved : null;
        $reservationCode = null;

        $tableId = (int) ($session->dining_table_id ?? 0);
        if ($tableId > 0 && Schema::hasTable('bamboo_reservations')) {
            try {
                $today = now()->timezone('Asia/Ho_Chi_Minh')->toDateString();
                $res = DB::table('bamboo_reservations')
                    ->where('assigned_table_id', $tableId)
                    ->whereIn('status', ['seated', 'confirmed', 'pending'])
                    ->where('reservation_date', '<=', $today)
                    ->whereNotNull('locale')
                    ->where('locale', '!=', '')
                    ->orderByRaw("CASE WHEN reservation_date = ? THEN 0 ELSE 1 END", [$today])
                    ->orderByDesc('reservation_date')
                    ->orderByDesc('id')
                    ->first();

                if ($res) {
                    $resCode = trim((string) ($res->reservation_code ?? ''));
                    if ($resCode !== '') {
                        $reservationCode = $resCode;
                    }
                    if ($lang === null) {
                        $resLoc = strtolower(trim((string) ($res->locale ?? '')));
                        if ($resLoc !== '' && in_array($resLoc, $validLangs, true)) {
                            $lang = $resLoc;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $printedAtHm = null;
        $hasMethod = self::normalizePosPaymentMethod($session->payment_method ?? null) !== null;
        if ($session && $hasMethod) {
            try {
                if (Schema::hasTable('bamboo_print_jobs')) {
                    $q = DB::table('bamboo_print_jobs')
                        ->where('dining_table_id', $tableId)
                        ->where('job_type', 'customer_receipt')
                        ->orderByDesc('id');
                    if (!empty($session->opened_at)) {
                        $q->where('created_at', '>=', $session->opened_at);
                    }
                    $job = $q->first();
                    if ($job && !empty($job->created_at)) {
                        $printedAtHm = \Carbon\Carbon::parse((string) $job->created_at)
                            ->timezone('Asia/Ho_Chi_Minh')
                            ->format('H:i');
                    }
                }
                if ($printedAtHm === null && !empty($session->updated_at)) {
                    $printedAtHm = \Carbon\Carbon::parse((string) $session->updated_at)
                        ->timezone('Asia/Ho_Chi_Minh')
                        ->format('H:i');
                }
            } catch (\Throwable $e) {
            }
        }

        return [
            'lang' => $lang ?? 'vi',
            'reservation_code' => $reservationCode,
            'printed_at_hm' => $printedAtHm,
        ];
    }

    /**
     * Resolve customer bill language: session bill_lang -> seated reservation locale -> 'vi'.
     */
    public static function resolveSessionBillLang(?object $session): string
    {
        return self::resolveSessionBillContext($session)['lang'];
    }

    /**
     * Load CMS Settings as key-value array.
     */
    public function getCmsSettings(): array
    {
        $rows = DB::table('bamboo_cms_settings')->pluck('value', 'key')->toArray();

        $merged = array_merge([
            // VIETNAMESE (VI)
            'hero_badge_vi' => 'DINH BÀ, BÃI BIỂN ÔNG LANG • ĐẢO PHÚ QUỐC',
            'hero_title_vi' => 'HẢI SẢN NƯỚNG CỦI & NGẮM HOÀNG HÔN BÃI BIỂN ÔNG LANG',
            'hero_subtitle_vi' => 'Thưởng thức hải sản tươi sống đánh bắt trong ngày nướng than củi tự nhiên, cocktail nhiệt đới & bia mát lạnh dưới dàn đèn lồng tre và gió biển lộng mát.',
            'story_title_vi' => 'Câu Chuyện Ẩm Thực Bamboo Restaurant Phú Quốc',
            'story_content_vi' => 'Tọa lạc ngay lối xuống bãi biển Ông Lang tuyệt đẹp, Bamboo Restaurant gây ấn tượng với kiến trúc tre mộc mạc, dàn đèn lồng ấm cúng, nguồn hải sản tươi ngon đánh bắt mỗi ngày cùng 30 bàn phục vụ cả không gian bãi cát biển và trong nhà.',
            'zone_indoor_title_vi' => 'Khu Nhà Tre & Đèn Lồng Ấm Cúng (10 Bàn)',
            'zone_indoor_desc_vi' => 'Không gian trong nhà thoáng mát với mái tre truyền thống, ánh đèn lồng ấm cúng và làn gió biển mát lành. Lựa chọn lý tưởng cho bữa tối gia đình, nhóm bạn và những ngày trời mưa.',
            'zone_beach_title_vi' => 'Khu Bàn Ăn Bãi Cát Hoàng Hôn Biển Ông Lang (20 Bàn)',
            'zone_beach_desc_vi' => 'Các bàn tiệc đặt trực tiếp trên bãi cát mềm dưới ánh đèn dây lung linh và gió biển du dương. Không gian tuyệt vời nhất để ngắm hoàng hôn rực rỡ, thưởng thức cocktail và hải sản nướng củi.',
            'address_vi' => 'Tổ 5, Khu phố Ông Lang, Cửa Dương, Đặc khu Phú Quốc, tỉnh An Giang',
            'restaurant_address_vi' => 'Tổ 5, Khu phố Ông Lang, Cửa Dương, Đặc khu Phú Quốc, tỉnh An Giang (khu vực Dinh Bà – Bãi biển Ông Lang)',
            'landmark_directions_vi' => 'Tọa lạc tại khu vực Dinh Bà, bãi biển Ông Lang, Cửa Dương, Đặc khu Phú Quốc, tỉnh An Giang. Xe taxi, ô tô và xe máy đi thẳng tới tận cổng, bãi đỗ xe rộng rãi.',
            'reservation_note_vi' => 'Đặt bàn hoàn toàn miễn phí (không cần đặt cọc hay thanh toán trước). Nhà hàng giữ bàn ưu tiên cho quý khách trong 20 phút so với giờ hẹn.',
            'open_hours_vi' => '09:00 – 23:00 (Mở cửa hàng ngày)',

            // ENGLISH (EN)
            'hero_badge_en' => 'DINH BA, ONG LANG BEACH • PHU QUOC ISLAND',
            'hero_title_en' => 'FRESH SEAFOOD WOODFIRE & SUNSET BEACH DINING',
            'hero_subtitle_en' => 'Savor daily island seafood grilled over natural woodfire, craft cocktails & cold beers with glowing lanterns and gentle ocean breezes at Ong Lang Beach.',
            'story_title_en' => 'The Bamboo Restaurant Phu Quoc Culinary Story',
            'story_content_en' => 'Located on the scenic pathway leading down to Ong Lang Beach, Bamboo Restaurant welcomes you with authentic bamboo architecture, cozy lantern lights, daily fresh catch seafood, and open-air seating for both beach sunset lovers and family gatherings.',
            'zone_indoor_title_en' => 'Indoor Bamboo Architecture & Lantern Hall (10 Tables)',
            'zone_indoor_desc_en' => 'Spacious dining hall with traditional bamboo roof, warm ambient lanterns, and cool tropical airflow. Perfect for intimate dinners, family reunions, and rainy-day comfort.',
            'zone_beach_title_en' => 'Sunset Beachside & Sand Dining Area (20 Tables)',
            'zone_beach_desc_en' => 'Tables set directly by the sandy shoreline under glowing fairy lights, kissed by refreshing ocean breezes. The ideal spot for sunset cocktails, cold beers, and woodfire barbecue.',
            'address_en' => 'Group 5, Ong Lang Quarter, Cua Duong, Phu Quoc Special Zone, An Giang Province, Vietnam',
            'restaurant_address_en' => 'Group 5, Ong Lang Quarter, Cua Duong, Phu Quoc Special Zone, An Giang Province, Vietnam (Dinh Ba – Ong Lang Beach area)',
            'landmark_directions_en' => 'Located on Dinh Ba road, Ong Lang Beach, Cua Duong, Phu Quoc Special Zone, An Giang. Directly accessible by car, taxi, and scooter with ample parking space.',
            'reservation_note_en' => 'Table reservation is 100% free (no prepayment or deposit required). We hold your table with priority for up to 20 minutes from your selected time.',
            'open_hours_en' => '9:00 AM – 11:00 PM (Open Daily)',

            // RUSSIAN (RU) - Tiếng Nga
            'hero_badge_ru' => 'ДИНЬ БА, ПЛЯЖ ОНГ ЛАНГ • ОСТРОВ ФУКУОК',
            'hero_title_ru' => 'Морепродукты на дровяном гриле Фукуока и уютная атмосфера под мягким светом фонариков',
            'hero_subtitle_ru' => 'Насладитесь свежими морепродуктами на гриле, традиционными вьетнамскими блюдами и тропическими напитками в бамбуковом зале или на пляжном песке.',
            'story_title_ru' => 'Кулинарная история Bamboo Restaurant Phu Quoc',
            'story_content_ru' => 'Расположенный прямо у дороги к живописному пляжу Онг Ланг, Bamboo Restaurant предлагает теплую и аутентичную атмосферу острова с традиционной бамбуковой архитектурой, мягким светом фонариков и свежайшими морепродуктами дневного улова Фукуока.',
            'zone_indoor_title_ru' => 'Уютный крытый зал из бамбука с фонарями (10 столов)',
            'zone_indoor_desc_ru' => 'Просторный зал под бамбуковой крышей, теплое освещение фонарей и свежий морской воздух. Идеально для семейных обедов и комфортного отдыха в любую погоду.',
            'zone_beach_title_ru' => 'Столики на песчаном берегу с видом на закат (20 столов)',
            'zone_beach_desc_ru' => 'Столы прямо на мягком песке под гирляндами огней под шум прибоя. Лучшее место на острове для коктейлей на закате и морепродуктов на дровах.',
            'restaurant_address_ru' => 'Группа 5, квартал Онг Ланг, Куа Зыонг, особая зона Фукуок, провинция Анзянг, Вьетнам (район Динь Ба – пляж Онг Ланг)',
            'landmark_directions_ru' => 'Расположен на дороге Динь Ба, пляж Онг Ланг, Куазыонг, Фукуок. Удобный подъезд на такси, авто и скутере, просторная парковка.',
            'reservation_note_ru' => 'Бронирование стола на 100% бесплатно (без предоплаты и депозита). Мы держим бронь до 20 минут от выбранного времени.',
            'open_hours_ru' => '09:00 – 23:00 (Ежедневно)',

            // GERMAN (DE) - Tiếng Đức
            'hero_badge_de' => 'DINH BA, ONG LANG STRAND • INSEL PHU QUOC',
            'hero_title_de' => 'Authentische Meeresfrüchte vom Holzfeuer & Gemütliches Speisen unter Lampions',
            'hero_subtitle_de' => 'Genießen Sie frische Meeresfrüchte vom Holzfeuergrill, traditionelle vietnamesische Spezialitäten und tropische Getränke in unserem Bambussaal oder direkt am Sandstrand.',
            'story_title_de' => 'Die kulinarische Geschichte von Bamboo Phu Quoc',
            'story_content_de' => 'Direkt am malerischen Weg zum Strand von Ong Lang gelegen, bietet das Bamboo Restaurant ein herzliches, authentisches Inselerlebnis mit traditioneller Bambusarchitektur, stimmungsvollem Laternenlicht und tagesfrischen Meeresfrüchten aus Phu Quoc.',
            'zone_indoor_title_de' => 'Gemütlicher Bambussaal mit traditionellen Laternen (10 Tische)',
            'zone_indoor_desc_de' => 'Geräumiger Speisesaal unter natürlichem Bambusdach mit warmer Laternenbeleuchtung und tropischer Brise. Ideal für Familien und entspannte Abende.',
            'zone_beach_title_de' => 'Strandtische im Sand mit Sonnenuntergangsblick (20 Tische)',
            'zone_beach_desc_de' => 'Tische direkt im weichen Sand unter romantischen Lichterketten und Meeresrauschen. Der perfekte Ort für Sundowner-Cocktails und Meeresfrüchte vom Holzfeuer.',
            'restaurant_address_de' => 'Gruppe 5, Viertel Ong Lang, Cua Duong, Sonderzone Phu Quoc, Provinz An Giang, Vietnam (Bereich Dinh Ba – Ong Lang Beach)',
            'landmark_directions_de' => 'An der Dinh Ba Straße, Ong Lang Beach, Cua Duong, Phu Quoc. Bequem mit Taxi, Pkw oder Roller erreichbar, mit großem Parkplatz.',
            'reservation_note_de' => 'Tischreservierung ist 100% kostenlos (keine Vorauszahlung oder Kaution erforderlich). Wir halten Ihren Tisch bis zu 20 Minuten ab der gewählten Zeit frei.',
            'open_hours_de' => '09:00 – 23:00 Uhr (Täglich geöffnet)',

            // JAPANESE (JA) - Tiếng Nhật
            'hero_badge_ja' => 'ディンバ、オンランビーチ • フーコック島',
            'hero_title_ja' => '本格フーコック薪火焼きシーフードと温もりあるランタンの空間',
            'hero_subtitle_ja' => '新鮮な島獲れ薪火焼きシーフード、伝統的なベトナム料理、トロピカルドリンクを、屋内竹ランタンホールと海辺の砂浜席でお楽しみいただけます。',
            'story_title_ja' => 'バンブーレストラン・フーコックの料理物語',
            'story_content_ja' => '風光明媚なオンランビーチへの小道沿いに佇むバンブーレストランは、伝統的な竹建築と温かなランタンの灯り、そしてフーコック島でその日に獲れた新鮮な海の幸による心温まる本格的な島料理をご提供します。',
            'zone_indoor_title_ja' => '竹造り建築と情緒ある提灯の屋内ダイニング（10卓）',
            'zone_indoor_desc_ja' => '伝統的な竹葺き屋根と温かい提灯の灯り、涼やかな海風が通る心地よい空間。ご家族のディナーや雨天時にも安心してお寛ぎいただけます。',
            'zone_beach_title_ja' => '夕日を望むオンランビーチの砂浜ダイニング（20卓）',
            'zone_beach_desc_ja' => '柔らかな砂浜に直接並ぶテーブル席。波の音とライトアップ、美しいサンセットと共に味わうカクテルや薪火焼きシーフードは格別です。',
            'restaurant_address_ja' => 'ベトナム・アンザン省フーコック特区 クアズオン オンラン地区 第5組（ディンバ・オンランビーチ周辺）',
            'landmark_directions_ja' => 'フーコック島クアドゥオン、オンランビーチ・ディンバ通り沿い。タクシー・車・バイクで直接お越しいただけ、広い駐車場もございます。',
            'reservation_note_ja' => 'お席の予約は完全無料です（前払い・デポジット不要）。ご予約時間から20分間優先的にお席を確保いたします。',
            'open_hours_ja' => '09:00 – 23:00（毎日営業）',

            // KOREAN (KO) - Tiếng Hàn
            'hero_badge_ko' => '딘바, 옹랑 해변 • 푸꾸옥 섬',
            'hero_title_ko' => '푸꾸옥 정통 장작구이 해산물 & 따뜻한 대나무 갓등 다이닝',
            'hero_subtitle_ko' => '실내 대나무 갓등 홀과 옹랑 해변 모래사장에서 당일 직송 장작구이 해산물, 정통 베트남 요리, 시원한 음료를 즐겨보세요.',
            'story_title_ko' => '밤부 레스토랑 푸꾸옥의 요리 이야기',
            'story_content_ko' => '아름다운 옹랑 해변 길목에 위치한 밤부 레스토랑은 전통 대나무 건축, 따뜻한 갓등 불빛, 그리고 푸꾸옥 당일 어획 신선한 해산물로 정통 섬 다이닝을 선사합니다.',
            'zone_indoor_title_ko' => '아늑한 대나무 건축 & 랜턴 실내 다이닝 홀 (10석)',
            'zone_indoor_desc_ko' => '전통 대나무 지붕과 은은한 랜턴 조명, 시원한 바닷바람이 통하는 쾌적한 실내 홀입니다. 가족 모임이나 날씨에 구애받지 않는 편안한 식사에 제격입니다.',
            'zone_beach_title_ko' => '옹랑 비치 노을을 감상하는 해변 모래사장 야외석 (20석)',
            'zone_beach_desc_ko' => '고운 모래사장 위 로맨틱한 조명과 파도 소리를 즐길 수 있는 야외 테이블. 푸꾸옥 환상적인 선셋과 함께 즐기는 칵테일과 참나무 바비큐를 추천합니다.',
            'restaurant_address_ko' => '베트남 안장성 푸꾸옥 특구 끄어즈엉 옹랑 구역 5조 (딘바 – 옹랑 비치 인근)',
            'landmark_directions_ko' => '푸꾸옥 쿠아즈엉, 옹랑 비치 딘바(Dinh Ba) 길목에 위치해 있습니다. 택시, 승용차, 오토바이로 바로 진입 가능하며 전용 주차장이 완비되어 있습니다.',
            'reservation_note_ko' => '테이블 예약은 100% 무료입니다 (선결제 및 예약금 없음). 예약 시간으로부터 최대 20분간 좌석이 유지됩니다.',
            'open_hours_ko' => '09:00 - 23:00 (매일 영업)',

            // FRENCH (FR) - Tiếng Pháp
            'hero_badge_fr' => 'DINH BA, PLAGE D’ONG LANG • ÎLE DE PHU QUOC',
            'hero_title_fr' => 'Fruits de mer au feu de bois & Dîner aux lampions à Ong Lang',
            'hero_subtitle_fr' => 'Savourez nos fruits de mer frais pêchés du jour grillés au feu de bois, cocktails maison et bières fraîches sous les lampions de bambou face à la mer d’Ong Lang.',
            'story_title_fr' => 'L’Histoire Culinaire du Bamboo Restaurant Phu Quoc',
            'story_content_fr' => 'Idéalement situé le long du chemin menant à la magnifique plage d’Ong Lang, le Bamboo Restaurant vous accueille dans un cadre chaleureux en bambou naturel illuminé de lampions, avec des fruits de mer d’une fraîcheur absolue pêchés le jour même.',
            'zone_indoor_title_fr' => 'Salle Intérieure en Bambou & Lampions Chaleureux (10 Tables)',
            'zone_indoor_desc_fr' => 'Grande salle aérée avec toiture traditionnelle en bambou, éclairage tamisé aux lampions et brise marine. Parfait pour les dîners de famille et les soirées conviviales.',
            'zone_beach_title_fr' => 'Espace Dîner sur le Sable & Coucher de Soleil (20 Tables)',
            'zone_beach_desc_fr' => 'Tables installées directement sur le sable doux sous des guirlandes lumineuses au son des vagues. L’endroit idéal pour admirer le coucher de soleil avec un cocktail et des grillades.',
            'restaurant_address_fr' => 'Groupe 5, Quartier d’Ong Lang, Cua Duong, Zone spéciale de Phu Quoc, Province d’An Giang, Vietnam (secteur Dinh Ba – plage d’Ong Lang)',
            'landmark_directions_fr' => 'Situé sur la route de Dinh Ba, plage d’Ong Lang, Cua Duong, Phu Quoc. Facilement accessible en taxi, voiture et scooter avec un grand parking.',
            'reservation_note_fr' => 'La réservation de table est 100% gratuite (aucun prépaiement ni acompte requis). Nous gardons votre table en priorité jusqu\'à 20 minutes après l\'heure choisie.',
            'open_hours_fr' => '09h00 – 23h00 (Ouvert tous les jours)',

            // CHINESE (ZH) - Tiếng Trung
            'restaurant_address_zh' => '越南安江省富国特区 Cua Duong 翁郎区 第5组（Dinh Ba – 翁郎海滩一带）',
            'open_hours_zh' => '09:00 – 23:00（每日营业）',

            // SUNSET MODAL & DEPOSIT MULTILINGUAL CONTENT (7 LANGUAGES)
            // VI
            'sunset_modal_title_vi' => 'Đặt Bàn Bãi Cát Ven Biển — Ngắm Hoàng Hôn & Ưu Đãi Giờ Vàng',
            'sunset_modal_badge_vi' => '🌅 PHÚ QUỐC SUNSET BEACH VIP • ĐẶT BÀN GIỜ VÀNG HOÀNG HÔN',
            'sunset_reason_title_vi' => 'Vì sao khung giờ Hoàng Hôn Bãi Biển cần đặt cọc giữ chỗ?',
            'sunset_reason_1_vi' => '🌊 Vị trí ngắm hoàng hôn đắc địa có hạn: Khu vực bàn tiệc đặt trực tiếp trên bãi cát mềm sát mép sóng biển Ông Lang chỉ có duy nhất 20 bàn view trực diện biển, trong khi khung giờ chiều tà 16:30 – 19:30 là thời điểm cao điểm và đông khách nhất đảo Phú Quốc.',
            'sunset_reason_2_vi' => '🛡️ Cam kết chắc chắn 100% có bàn đẹp: Khoản đặt cọc giữ chỗ nhằm đảm bảo nhà hàng chuẩn bị sẵn sàng vị trí bàn đẹp nhất cho quý khách đúng giờ hẹn, tránh tình trạng đặt chỗ ảo khiến thực khách đến trực tiếp không có bàn ngồi.',
            'sunset_reason_deduct_vi' => 'CẤN TRỪ 100% VÀO HÓA ĐƠN: Toàn bộ số tiền cọc sẽ được hoàn trừ trực tiếp vào hóa đơn khi Quý khách dùng bữa tại nhà hàng!',
            'sunset_reason_free_note_vi' => '* Lưu ý: Khách đặt bàn vào các khung giờ khác hoặc dùng bữa tại Khu Nhà Tre Đèn Lồng trong nhà vẫn hoàn toàn miễn phí không yêu cầu đặt cọc.',
            'sunset_btn_submit_vi' => 'XÁC NHẬN ĐẶT BÀN HOÀNG HÔN & NHẬN MÃ CHUYỂN CỌC',

            // EN
            'sunset_modal_title_en' => 'Beachside Sunset Table Booking — Golden Hour Special',
            'sunset_modal_badge_en' => '🌅 PHU QUOC SUNSET BEACH VIP • GOLDEN HOUR RESERVATION',
            'sunset_reason_title_en' => 'Why is a table deposit required for Beachside Sunset hours?',
            'sunset_reason_1_en' => '🌊 Limited prime beachfront tables: There are only 20 beachfront tables placed directly on the soft sand facing the ocean waves at Ong Lang, while 16:30 – 19:30 is the peak sunset demand in Phu Quoc.',
            'sunset_reason_2_en' => '🛡️ 100% guaranteed premium seating: The reservation deposit guarantees our team holds the best sunset table prepared for your arrival on time, preventing no-shows and ensuring real guests are welcomed.',
            'sunset_reason_deduct_en' => '100% DEDUCTED FROM DINING BILL: Your entire deposit will be directly credited to your meal bill when dining with us!',
            'sunset_reason_free_note_en' => '* Note: Reservations for indoor bamboo dining or other hours of the day remain 100% free with no deposit required.',
            'sunset_btn_submit_en' => 'CONFIRM SUNSET RESERVATION & GET DEPOSIT QR',

            // RU
            'sunset_modal_title_ru' => 'Бронь столика на пляже — Закат и Счастливые часы',
            'sunset_modal_badge_ru' => '🌅 VIP СТОЛ НА ЗАКАТЕ ФУКУОК • БРОНЬ СЧАСТЛИВЫЕ ЧАСЫ',
            'sunset_reason_title_ru' => 'Почему требуется предоплата за столик на пляже на закате?',
            'sunset_reason_1_ru' => '🌊 Ограниченное число столиков у воды: На песке прямо у моря в Онг Ланг всего 20 столиков с прямым видом на закат, а время с 16:30 до 19:30 — самый пиковый спрос на Фукуоке.',
            'sunset_reason_2_ru' => '🛡️ 100% гарантия лучшего столика: Депозит гарантирует, что лучший столик будет подготовлен к вашему приходу, исключая ложные бронирования.',
            'sunset_reason_deduct_ru' => '100% ЗАЧИТЫВАЕТСЯ В СЧЕТ: Вся сумма депозита вычитается из вашего чека за ужин в ресторане!',
            'sunset_reason_free_note_ru' => '* Примечание: Бронь столиков в бамбуковом зале или в другие часы дня бесплатна и не требует депозита.',
            'sunset_btn_submit_ru' => 'ПОДТВЕРДИТЬ БРОНЬ И ПОЛУЧИТЬ QR НА ОПЛАТУ',

            // DE
            'sunset_modal_title_de' => 'Strandtisch zum Sonnenuntergang — Golden Hour Special',
            'sunset_modal_badge_de' => '🌅 PHU QUOC SUNSET BEACH VIP • GOLDEN HOUR RESERVIERUNG',
            'sunset_reason_title_de' => 'Warum ist für Strandtische zum Sonnenuntergang eine Anzahlung nötig?',
            'sunset_reason_1_de' => '🌊 Begrenzte Strandtische in erster Reihe: Direkt am weichen Sandstrand von Ong Lang stehen nur 20 Tische zur Verfügung, während 16:30 – 19:30 die begehrteste Sonnenuntergangszeit auf Phu Quoc ist.',
            'sunset_reason_2_de' => '🛡️ 100% Tischgarantie für den besten Platz: Die Anzahlung stellt sicher, dass Ihr bester Tisch pünktlich bereitsteht und Scheinstornierungen vermieden werden.',
            'sunset_reason_deduct_de' => '100% VERRECHNUNG AUF DER RECHNUNG: Die volle Anzahlung wird direkt mit Ihrer Restaurantrechnung verrechnet!',
            'sunset_reason_free_note_de' => '* Hinweis: Reservierungen für den überdachten Bambussaal oder zu anderen Uhrzeiten sind 100% kostenfrei ohne Anzahlung.',
            'sunset_btn_submit_de' => 'RESERVIERUNG BESTÄTIGEN & ANZAHLUNGS-QR ERHALTEN',

            // JA
            'sunset_modal_title_ja' => 'ビーチサイド サンセット席の予約 — ゴールデンアワー特典',
            'sunset_modal_badge_ja' => '🌅 フーコック サンセット ビーチVIP • ゴールデンアワー予約',
            'sunset_reason_title_ja' => 'なぜサンセット時のビーチ席にはデポジット（予約金）が必要なのですか？',
            'sunset_reason_1_ja' => '🌊 特等席の数は限定20席: オンランビーチの波打ち際の砂浜席はわずか20席限定です。16:30〜19:30はフーコック島で最も予約が集中する夕暮れ時です。',
            'sunset_reason_2_ja' => '🛡️ 100% 確実な良席確保: デポジットにより、ご来店時に最前列の素晴らしいお席を確実にご用意いたします（ノーショー防止のため）。',
            'sunset_reason_deduct_ja' => 'お会計時に100%全額相殺: お預かりしたデポジットは、ご飲食代金から全額そのまま差し引かれます！',
            'sunset_reason_free_note_ja' => '※ 屋内の竹細工・ランタン席やその他の時間帯のご予約は、デポジット不要（完全無料）です。',
            'sunset_btn_submit_ja' => 'サンセット席を予約して送金QRを取得',

            // KO
            'sunset_modal_title_ko' => '해변 모래사장 선셋 테이블 예약 — 골든아워 혜택',
            'sunset_modal_badge_ko' => '🌅 푸꾸옥 선셋 비치 VIP • 골든아워 일몰 예약',
            'sunset_reason_title_ko' => '왜 일몰 시간대 해변 테이블은 예약 보증금이 필요한가요?',
            'sunset_reason_1_ko' => '🌊 한정된 20개 비치프론트 명당: 옹랑 해변 파도 앞 모래사장 테이블은 단 20개뿐이며, 16:30 – 19:30 시간대는 푸꾸옥에서 가장 인기가 많은 일몰 피크 타임입니다.',
            'sunset_reason_2_ko' => '🛡️ 100% 확실한 명당 예약 보장: 예약 보증금으로 제시간에 맞춰 가장 멋진 자리를 완벽히 준비해 드립니다 (노쇼 방지).',
            'sunset_reason_deduct_ko' => '식사 결제 시 100% 전액 차감: 입금하신 예약금 전액은 매장 식사 계산서에서 그대로 차감됩니다!',
            'sunset_reason_free_note_ko' => '* 참고: 실내 대나무 랜턴 홀 또는 다른 시간대 예약은 보증금 없이 100% 무료 예약이 가능합니다.',
            'sunset_btn_submit_ko' => '선셋 예약 확인 및 입금 QR 받기',

            // FR
            'sunset_modal_title_fr' => 'Table Plage Coucher de Soleil — Offre Heure Dorée',
            'sunset_modal_badge_fr' => '🌅 PHU QUOC SUNSET BEACH VIP • RÉSERVATION HEURE DORÉE',
            'sunset_reason_title_fr' => 'Pourquoi un acompte est-il requis pour le coucher de soleil sur la plage ?',
            'sunset_reason_1_fr' => '🌊 Nombre de tables en bord de mer limité : Il n\'y a que 20 tables directement sur le sable face aux vagues d\'Ong Lang, et 16h30 – 19h30 est le moment le plus prisé de Phu Quoc.',
            'sunset_reason_2_fr' => '🛡️ Garantie à 100% de la meilleure table : L\'acompte garantit que la plus belle table vous attendra à l\'heure, évitant ainsi les faux désistements.',
            'sunset_reason_deduct_fr' => 'DÉDUIT À 100% DE L\'ADDITION : La totalité de votre acompte sera directement déduite de votre note de repas !',
            'sunset_reason_free_note_fr' => '* Remarque : Les réservations en salle bambou ou à d\'autres heures de la journée sont 100% gratuites sans acompte.',
            'sunset_btn_submit_fr' => 'CONFIRMER LA RÉSERVATION & OBTENIR LE QR',

            // GENERAL & SYSTEM SETTINGS
            'phone' => '+84 989 259 626',
            'restaurant_phone' => '+84 989 259 626',
            'whatsapp' => '+84 989 259 626',
            'restaurant_whatsapp' => '+84 989 259 626',
            'zalo' => '+84 989 259 626',
            'restaurant_zalo' => '+84 989 259 626',
            'zalo_link' => 'https://zalo.me/0989259626',
            'email' => 'bamboorestaurant.vn@gmail.com',
            'restaurant_email' => 'bamboorestaurant.vn@gmail.com',
            'opening_hours' => '09:00 AM – 11:00 PM (Open Daily / Mở cửa mỗi ngày)',
            'google_maps_embed' => 'https://maps.google.com/maps?q=10.2485472,103.9448954+(Bamboo+Restaurant)&hl=en&z=17&output=embed',
            'google_maps_embed_url' => 'https://maps.google.com/maps?q=10.2485472,103.9448954+(Bamboo+Restaurant)&hl=en&z=17&output=embed',
            'google_maps_direction_url' => 'https://maps.app.goo.gl/RZxp8UF62TWE6ovq9',
            'google_maps_directions_url' => 'https://maps.app.goo.gl/RZxp8UF62TWE6ovq9',
            'wifi_ssid' => 'Bamboo Restaurant Guest',
            'wifi_pass' => '',
            'wifi_password' => '',
            'reservation_notify_email' => 'bamboorestaurant.vn@gmail.com',
            'smtp_mode' => 'gmail',
            'smtp_host' => 'smtp.gmail.com',
            'smtp_port' => '587',
            'smtp_username' => 'bamboorestaurant.vn@gmail.com',
            'smtp_password' => '',
            'smtp_encryption' => 'tls',
            'bank_short_name' => 'ICB',
            'bank_account' => '106877259008',
            'bank_holder' => 'TA NGOC THU',
            'happy_hour_enabled' => '0',
            'happy_hour_discount_rate' => '15',
            'happy_hour_start' => '16:30',
            'happy_hour_end' => '18:00',
            'happy_hour_target_scope' => 'all',
            'deposit_enabled' => '0',
            'deposit_amount' => '0',
            'deposit_policy_mode' => 'event_only',
            'deposit_events_json' => EventDepositService::defaultEventsJson(),
            'deposit_sunset_start' => '16:30',
            'deposit_sunset_end' => '19:30',
            'printer_font_family' => 'arial',
            'printer_font_size' => 'standard',
            'printer_paper_width' => '80mm',
            'printer_default_lang' => 'vi',
            'quick_modifiers_kitchen' => 'Ít cay, Không cay, Không hành, Không tỏi, Nướng kỹ, Chín kỹ, Làm gấp / Ra trước, Để sốt riêng',
            'quick_modifiers_bar' => 'Ướp lạnh sâu, Ít đá, Không đá, Đá để riêng, Ít ngọt, Không đường, Thêm chanh',
            'wait_warning_minutes' => '15',
            'wait_overdue_minutes' => '25',
        ], $rows);

        if (!empty($merged['bank_short_name'])) {
            $merged['bank_short_name'] = BambooPrintService::normalizeBankCode((string) $merged['bank_short_name']);
        }
        if (!empty($merged['bank_account'])) {
            $merged['bank_account'] = preg_replace('/[^a-zA-Z0-9]/', '', (string) $merged['bank_account']);
        }

        $exactMapLink = 'https://maps.app.goo.gl/RZxp8UF62TWE6ovq9';
        $exactMapEmbed = 'https://maps.google.com/maps?q=10.2485472,103.9448954+(Bamboo+Restaurant)&hl=en&z=17&output=embed';

        foreach (['google_maps_directions_url', 'google_maps_direction_url'] as $mapKey) {
            if (empty($merged[$mapKey]) || str_contains((string) $merged[$mapKey], 'maps/search')) {
                $merged[$mapKey] = $exactMapLink;
                DB::table('bamboo_cms_settings')->updateOrInsert(
                    ['key' => $mapKey],
                    ['value' => $exactMapLink, 'group' => 'website', 'updated_at' => now()]
                );
            }
        }

        foreach (['google_maps_embed_url', 'google_maps_embed'] as $embedKey) {
            if (empty($merged[$embedKey]) || !str_contains((string) $merged[$embedKey], '10.2485472')) {
                $merged[$embedKey] = $exactMapEmbed;
                DB::table('bamboo_cms_settings')->updateOrInsert(
                    ['key' => $embedKey],
                    ['value' => $exactMapEmbed, 'group' => 'website', 'updated_at' => now()]
                );
            }
        }

        return $merged;
    }

    /**
     * 14 fixed photo places on the public Astro website (AG-WQ04).
     */
    public static function sitePhotoPlaces(): array
    {
        return [
            [
                'key' => 'hero_mobile',
                'title_vi' => 'Đầu trang, điện thoại',
                'pages_vi' => 'Trang chủ',
                'aspect_label' => 'khung dọc 3:4',
                'aspect_w' => 3,
                'aspect_h' => 4,
                'default_url' => '/images/bamboo/site-defaults/hero_m.jpg',
                'default_alt_en' => 'Bamboo Restaurant Ong Lang Beach sunset view on mobile',
            ],
            [
                'key' => 'hero_desktop',
                'title_vi' => 'Đầu trang, máy tính',
                'pages_vi' => 'Trang chủ, Bãi biển',
                'aspect_label' => 'khung ngang 16:9',
                'aspect_w' => 16,
                'aspect_h' => 9,
                'default_url' => '/images/bamboo/site-defaults/sunset-string-lights-swing.jpg',
                'default_alt_en' => 'Sunset over Ong Lang Beach seen from Bamboo Restaurant with string lights in the trees and a swing',
            ],
            [
                'key' => 'hall_sea_view',
                'title_vi' => 'Nhà tre nhìn ra biển',
                'pages_vi' => 'Trang chủ',
                'aspect_label' => 'khung ngang 4:3',
                'aspect_w' => 4,
                'aspect_h' => 3,
                'default_url' => '/images/bamboo/site-defaults/hall-sea-view.jpg',
                'default_alt_en' => 'Open-air bamboo dining hall looking out to Ong Lang Beach',
            ],
            [
                'key' => 'beach_tables',
                'title_vi' => 'Bàn trên cát',
                'pages_vi' => 'Trang chủ',
                'aspect_label' => 'khung ngang 4:3',
                'aspect_w' => 4,
                'aspect_h' => 3,
                'default_url' => '/images/bamboo/site-defaults/beach-tables.jpg',
                'default_alt_en' => 'Wooden dining tables set directly on the sand under the trees by the sea',
            ],
            [
                'key' => 'sunbeds',
                'title_vi' => 'Ghế nằm',
                'pages_vi' => 'Trang chủ',
                'aspect_label' => 'khung ngang 4:3',
                'aspect_w' => 4,
                'aspect_h' => 3,
                'default_url' => '/images/bamboo/site-defaults/sunbeds.jpg',
                'default_alt_en' => 'Cushioned wooden sunbeds under a parasol and trees on Ong Lang Beach',
            ],
            [
                'key' => 'path_to_beach',
                'title_vi' => 'Đường xuống biển',
                'pages_vi' => 'Trang chủ, Chỉ đường',
                'aspect_label' => 'khung dọc 3:4',
                'aspect_w' => 3,
                'aspect_h' => 4,
                'default_url' => '/images/bamboo/site-defaults/path-to-beach.jpg',
                'default_alt_en' => 'Stone steps and shaded path leading down to Ong Lang Beach',
            ],
            [
                'key' => 'tuna_sunset',
                'title_vi' => 'Cá ngừ tươi mỗi ngày',
                'pages_vi' => 'Trang chủ, Gia đình',
                'aspect_label' => 'khung ngang 4:3',
                'aspect_w' => 4,
                'aspect_h' => 3,
                'default_url' => '/images/bamboo/site-defaults/tuna-sunset.jpg',
                'default_alt_en' => 'Fresh tuna caught in Phu Quoc served by the sea at sunset',
            ],
            [
                'key' => 'beach_panorama_1',
                'title_vi' => 'Toàn cảnh bãi biển 1',
                'pages_vi' => 'Bãi biển',
                'aspect_label' => 'khung ngang 16:9',
                'aspect_w' => 16,
                'aspect_h' => 9,
                'default_url' => '/images/bamboo/site-defaults/beach-panorama-1.jpg',
                'default_alt_en' => 'Wide view of Ong Lang Beach and clear turquoise water in front of Bamboo Restaurant',
            ],
            [
                'key' => 'beach_panorama_2',
                'title_vi' => 'Toàn cảnh bãi biển 2',
                'pages_vi' => 'Bãi biển',
                'aspect_label' => 'khung ngang 16:9',
                'aspect_w' => 16,
                'aspect_h' => 9,
                'default_url' => '/images/bamboo/site-defaults/beach-panorama-2.jpg',
                'default_alt_en' => 'Panoramic shoreline view of Ong Lang Beach with gentle waves',
            ],
            [
                'key' => 'sea_clear_water',
                'title_vi' => 'Nước biển trong xanh',
                'pages_vi' => 'Bãi biển',
                'aspect_label' => 'khung ngang 4:3',
                'aspect_w' => 4,
                'aspect_h' => 3,
                'default_url' => '/images/bamboo/site-defaults/sea-clear-water.jpg',
                'default_alt_en' => 'Clear shallow sea water at Ong Lang Beach steps from the restaurant',
            ],
            [
                'key' => 'sea_calm',
                'title_vi' => 'Biển êm buổi sáng',
                'pages_vi' => 'Bãi biển',
                'aspect_label' => 'khung ngang 4:3',
                'aspect_w' => 4,
                'aspect_h' => 3,
                'default_url' => '/images/bamboo/site-defaults/sea-calm.jpg',
                'default_alt_en' => 'Calm morning sea at Ong Lang Beach, Phu Quoc',
            ],
            [
                'key' => 'swing_sea',
                'title_vi' => 'Xích đu sát biển',
                'pages_vi' => 'Bãi biển',
                'aspect_label' => 'khung ngang 4:3',
                'aspect_w' => 4,
                'aspect_h' => 3,
                'default_url' => '/images/bamboo/site-defaults/swing-sea.jpg',
                'default_alt_en' => 'Wooden swing hanging over the water at Ong Lang Beach',
            ],
            [
                'key' => 'hall_sign',
                'title_vi' => 'Biển hiệu nhà tre',
                'pages_vi' => 'Gia đình',
                'aspect_label' => 'khung ngang 4:3',
                'aspect_w' => 4,
                'aspect_h' => 3,
                'default_url' => '/images/bamboo/site-defaults/hall-sign.jpg',
                'default_alt_en' => 'Bamboo Restaurant sign and thatched dining hall entrance',
            ],
            [
                'key' => 'sign_night',
                'title_vi' => 'Biển hiệu buổi tối',
                'pages_vi' => 'Chỉ đường',
                'aspect_label' => 'khung ngang 4:3',
                'aspect_w' => 4,
                'aspect_h' => 3,
                'default_url' => '/images/bamboo/site-defaults/sign-night.jpg',
                'default_alt_en' => 'Illuminated Bamboo Restaurant sign at night guiding guests to the beach',
            ],
        ];
    }

    /**
     * Load active & previous website photo overrides (allow-listed to the 14 places).
     */
    public function getSitePhotos(?array $cms = null): array
    {
        $cms = $cms ?? $this->getCmsSettings();
        $allowedKeys = array_column(self::sitePhotoPlaces(), 'key');
        $activeRaw = !empty($cms['site_photos_json']) ? json_decode((string) $cms['site_photos_json'], true) : [];
        $historyRaw = !empty($cms['site_photos_history_json']) ? json_decode((string) $cms['site_photos_history_json'], true) : [];

        $active = [];
        if (is_array($activeRaw)) {
            foreach ($allowedKeys as $key) {
                if (isset($activeRaw[$key]) && is_array($activeRaw[$key])) {
                    $entry = $activeRaw[$key];
                    if (!empty($entry['w640']) && !empty($entry['w1280']) && !empty($entry['w1920'])) {
                        $active[$key] = [
                            'alt_en' => trim((string) ($entry['alt_en'] ?? '')),
                            'w640' => (string) $entry['w640'],
                            'w1280' => (string) $entry['w1280'],
                            'w1920' => (string) $entry['w1920'],
                            'updated_at' => (string) ($entry['updated_at'] ?? ''),
                        ];
                    }
                }
            }
        }

        $history = [];
        if (is_array($historyRaw)) {
            foreach ($allowedKeys as $key) {
                if (isset($historyRaw[$key]) && is_array($historyRaw[$key])) {
                    $history[$key] = array_values(array_filter($historyRaw[$key], 'is_string'));
                }
            }
        }

        return ['active' => $active, 'history' => $history];
    }

    /**
     * Decode and validate a base64 image data URL (JPG/PNG/WebP, <= 3 MB) using real image header.
     */
    private function decodeValidatedImageBase64(string $dataUrl): array
    {
        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,/i', $dataUrl)) {
            return ['ok' => false, 'message' => 'Chỉ chấp nhận ảnh JPG, PNG hoặc WebP!'];
        }
        $rawBase64 = substr($dataUrl, strpos($dataUrl, ',') + 1);
        $binary = base64_decode($rawBase64, true);
        if ($binary === false || strlen($binary) < 64) {
            return ['ok' => false, 'message' => 'Dữ liệu ảnh không hợp lệ!'];
        }
        if (strlen($binary) > 3 * 1024 * 1024) {
            return ['ok' => false, 'message' => 'Dung lượng ảnh vượt quá 3 MB!'];
        }
        $imgInfo = @getimagesizefromstring($binary);
        $extMap = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
        ];
        $detectedType = is_array($imgInfo) ? ($imgInfo[2] ?? 0) : 0;
        if (!isset($extMap[$detectedType])) {
            return ['ok' => false, 'message' => 'Tệp tải lên không phải ảnh hợp lệ (JPG/PNG/WebP)!'];
        }

        return ['ok' => true, 'binary' => $binary, 'ext' => $extMap[$detectedType]];
    }

    /**
     * Write binary file and verify exact byte count was written (guards against full disk).
     */
    public function writeBinaryFileChecked(string $path, string $binary): bool
    {
        $written = @file_put_contents($path, $binary);
        return $written !== false && $written === strlen($binary);
    }

    /**
     * Delete public/images/bamboo/site/* files outside the kept URL list for a place.
     */
    private function pruneSitePhotoFiles(array $urlsToDelete): void
    {
        $siteDir = public_path('images/bamboo/site');
        foreach ($urlsToDelete as $url) {
            if (!is_string($url) || !str_starts_with($url, '/images/bamboo/site/')) {
                continue;
            }
            $fileName = basename($url);
            if ($fileName === '' || $fileName === '.' || $fileName === '..') {
                continue;
            }
            $fullPath = $siteDir . '/' . $fileName;
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }

    /**
     * Load Restaurant Space & Atmosphere Gallery items (customizable in Admin CMS).
     */
    public function getGalleryItems(?array $cms = null): array
    {
        $cms = $cms ?? $this->getCmsSettings();
        if (!empty($cms['gallery_items_json'])) {
            $decoded = json_decode((string) $cms['gallery_items_json'], true);
            if (is_array($decoded) && count($decoded) > 0) {
                return array_values($decoded);
            }
        }

        return [
            [
                'id' => 'gal-1',
                'image_url' => '/images/bamboo/hero-bg.jpg',
                'tag_en' => ' Bamboo Architecture & Facade',
                'tag_vi' => '🎋 Mặt Tiền & Kiến Trúc Tre Bamboo',
                'title_en' => 'Official Bamboo Restaurant Facade at Dinh Ba, Ong Lang',
                'title_vi' => 'Mặt tiền & Không gian kiến trúc tre đặc trưng tại Dinh Bà, Ông Lang',
                'desc_en' => 'Look for our warm natural bamboo architecture and glowing lanterns on Dinh Ba – Ong Lang Beach road.',
                'desc_vi' => 'Nhận diện đúng nhà hàng Bamboo với mái tre tự nhiên và dàn đèn lồng ấm áp ngay đường xuống biển Dinh Bà – Ông Lang.',
            ],
            [
                'id' => 'gal-2',
                'image_url' => '/images/bamboo/space-1.jpg',
                'tag_en' => '🏮 Indoor Bamboo & Lantern Hall',
                'tag_vi' => '🏮 Khu Nhà Tre & Đèn Lồng (Bàn 01 – 10)',
                'title_en' => 'Cozy Indoor Bamboo Dining Hall (Tables 01 – 10)',
                'title_vi' => 'Không gian Nhà Tre & Đèn Lồng ấm cúng (Bàn 01 – 10)',
                'desc_en' => 'Spacious, airy bamboo-roofed dining room with warm lantern lighting—ideal for families and groups.',
                'desc_vi' => 'Không gian trong nhà thoáng mát dưới mái tre truyền thống, phù hợp cho gia đình và những bữa tối thân mật.',
            ],
            [
                'id' => 'gal-3',
                'image_url' => '/images/bamboo/space-2.jpg',
                'tag_en' => '🏖️ Beachside Sand Dining Area',
                'tag_vi' => '🏖️ Khu Bãi Cát Ngoài Trời (Bàn 11 – 30)',
                'title_en' => 'Open-Air Ong Lang Beachside Area (Tables 11 – 30)',
                'title_vi' => 'Khu bàn ăn ngoài trời bên gió biển Ông Lang (Bàn 11 – 30)',
                'desc_en' => 'Enjoy sunset cocktails, ice-cold beer, and woodfire grilled seafood under string lights in the ocean breeze.',
                'desc_vi' => 'Thưởng thức hải sản nướng củi và bia lạnh dưới ánh đèn dây lung linh cùng gió biển Ông Lang.',
            ],
            [
                'id' => 'gal-4',
                'image_url' => '/images/bamboo/menus/woodfire-grilled-snapper.jpg',
                'tag_en' => '🔥 Woodfire Seafood Grill',
                'tag_vi' => '🔥 Bếp Nướng Củi Hải Sản Tươi Sống',
                'title_en' => 'Signature Woodfire Grilled Red Snapper',
                'title_vi' => 'Cá Hồng Biển Phú Quốc Nướng Củi Thơm Lừng',
                'desc_en' => 'Fresh daily-caught Phu Quoc sea snapper grilled over natural woodfire for smoky, juicy perfection.',
                'desc_vi' => 'Cá hồng đánh bắt trong ngày tại vùng biển Phú Quốc, nướng trực tiếp trên bếp củi giữ trọn vị ngọt tự nhiên.',
            ],
            [
                'id' => 'gal-5',
                'image_url' => '/images/bamboo/menus/grilled-shrimp-garlic-butter.jpg',
                'tag_en' => '🦞 Daily Island Catch',
                'tag_vi' => '🦞 Hải Sản Đảo Ngọc Tuyển Chọn',
                'title_en' => 'Phu Quoc Sea Prawns Grilled with Garlic Butter',
                'title_vi' => 'Tôm Sú Biển Nướng Bơ Tỏi & Muối Tiêu Chanh',
                'desc_en' => 'Jumbo island prawns grilled with aromatic garlic herb butter, served with Phu Quoc green chili salt.',
                'desc_vi' => 'Tôm sú biển tươi chắc thịt nướng bơ tỏi thơm ngậy, chấm muối ớt xanh Phú Quốc.',
            ],
            [
                'id' => 'gal-6',
                'image_url' => '/images/bamboo/menus/mixed-stir-fried-squid.jpg',
                'tag_en' => '🥢 Authentic Vietnamese Kitchen',
                'tag_vi' => '🥢 Hương Vị Việt Truyền Thống',
                'title_en' => 'Wok-Tossed Phu Quoc Squid & Island Vegetables',
                'title_vi' => 'Mực Ống Phú Quốc Xào Thập Cẩm Nóng Hổi',
                'desc_en' => 'Crispy fresh squid stir-fried over high flame with seasonal vegetables and house oyster sauce.',
                'desc_vi' => 'Mực ống tươi giòn xào lửa lớn cùng rau củ tươi tạo nên hương vị đậm đà khó quên.',
            ],
        ];
    }

    /**
     * Load shared storefront data for Public Homepage (mode=public) or Table QR Menu (mode=qr_table).
     */
    public function getStorefrontData(string $mode = 'public', ?object $verifiedTable = null): array
    {
        $cms = $this->getCmsSettings();
        $isStaffLoggedIn = AdminAuth::check();

        $activeTable = ($mode === 'qr_table') ? $verifiedTable : null;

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

        $activeSession = null;
        $sessionOrders = collect();

        if ($activeTable) {
            $activeSession = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $activeTable->id)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();

            if ($activeSession) {
                $orders = DB::table('orders')
                    ->where('table_session_id', $activeSession->id)
                    ->orderBy('order_id')
                    ->get();

                $orderIds = $orders->pluck('order_id')->all();
                $orderMenus = !empty($orderIds)
                    ? DB::table('order_menus')->whereIn('order_id', $orderIds)->get()->groupBy('order_id')
                    : collect();

                $sessionOrders = $orders->map(function ($o) use ($orderMenus) {
                    $o->items = $orderMenus->get($o->order_id, collect())->values();
                    return $o;
                });
            }
        }

        $diningTables = DB::table('dining_tables')
            ->where('is_enabled', 1)
            ->orderBy('priority')
            ->get();

        return [
            'mode' => $mode, // 'public' or 'qr_table'
            'isStaffLoggedIn' => $isStaffLoggedIn,
            'activeTable' => $activeTable,
            'activeSession' => $activeSession,
            'sessionOrders' => $sessionOrders,
            'categories' => $categories,
            'menus' => $menus,
            'cms' => $cms,
            'galleryItems' => $this->getGalleryItems($cms),
            'diningTables' => $diningTables,
            'totalTablesCount' => $diningTables->count(),
            'indoorTablesCount' => $diningTables->where('zone_code', 'indoor')->count(),
            'beachTablesCount' => $diningTables->where('zone_code', 'beach')->count(),
        ];
    }

    /**
     * Public Visitor Homepage: GET /
     * Visitors from outside can view menu + dish details, restaurant info, Google Map directions, and book a table reservation.
     */
    public function publicHome(Request $request)
    {
        $data = $this->getStorefrontData('public', null);

        return view('bamboo.page-wrapper', $data);
    }

    /**
     * Handle scanning QR code at table: /t/{tableCode}?token={qr_token}
     * Strictly requires valid qr_token (or logged-in Staff/Admin) so outside visitors cannot spoof table orders.
     */
    public function enterTableQr(Request $request, string $tableCode)
    {
        $normalized = strtolower(trim($tableCode));
        $table = DB::table('dining_tables')
            ->where('table_code', $normalized)
            ->where('is_enabled', 1)
            ->first();

        if (!$table) {
            return redirect('/')->with('bamboo_notice', 'Không tìm thấy bàn này.');
        }

        $providedToken = (string) $request->query('token', '');
        $sessionVerifiedTableId = (int) session('bamboo_qr_verified_table_id', 0);
        $sessionVerifiedToken = (string) session('bamboo_qr_verified_token', '');
        $isStaff = AdminAuth::check();

        $tokenMatches = !empty($providedToken) && hash_equals((string) $table->qr_token, $providedToken);
        $sessionMatches = ($sessionVerifiedTableId === (int) $table->id) && hash_equals((string) $table->qr_token, $sessionVerifiedToken);

        if (!$tokenMatches && !$sessionMatches && !$isStaff) {
            return redirect('/')->with(
                'bamboo_notice',
                'Để đặt món tại bàn, quý khách vui lòng quét trực tiếp mã QR được dán trên bàn tại nhà hàng.'
            );
        }

        // Persist verified QR table session
        session([
            'bamboo_qr_verified_table_id' => $table->id,
            'bamboo_qr_verified_token' => $table->qr_token,
        ]);

        // If staff clicked without ?token= in URL, redirect cleanly with token so URL is canonical
        if ($isStaff && empty($providedToken)) {
            return redirect('/t/' . $table->table_code . '?token=' . $table->qr_token);
        }

        $data = $this->getStorefrontData('qr_table', $table);

        return view('bamboo.page-wrapper', $data);
    }

    /**
     * Book a Table Reservation (No payment required — for public visitors on homepage).
     */
    public function bookReservation(Request $request): JsonResponse
    {
        $name = trim((string) $request->input('customer_name', ''));
        $phone = trim((string) $request->input('customer_phone', ''));
        $email = trim((string) $request->input('customer_email', ''));
        $date = trim((string) $request->input('reservation_date', ''));
        $time = trim((string) $request->input('reservation_time', '18:30'));
        $guests = max(1, min(100, (int) $request->input('guest_count', 2)));
        $rawAdults = $request->input('adults', null);
        $rawKids = $request->input('kids', null);
        $hasAdults = $rawAdults !== null && $rawAdults !== '';
        $hasKids = $rawKids !== null && $rawKids !== '';
        if (!$hasAdults && !$hasKids) {
            $adults = $guests;
            $kids = 0;
        } else {
            if (!$hasAdults || filter_var($rawAdults, FILTER_VALIDATE_INT) === false || (int) $rawAdults < 1) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Number of adults must be an integer of at least 1.',
                ], 422);
            }
            if ($hasKids && (filter_var($rawKids, FILTER_VALIDATE_INT) === false || (int) $rawKids < 0)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Number of kids must be an integer of 0 or more.',
                ], 422);
            }
            $adults = (int) $rawAdults;
            $kids = $hasKids ? (int) $rawKids : 0;
            if (($adults + $kids) !== $guests) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Total guests must equal adults + kids.',
                ], 422);
            }
        }
        $zone = in_array($request->input('preferred_zone'), ['indoor', 'beach'], true)
            ? $request->input('preferred_zone')
            : 'beach';
        $notes = trim((string) ($request->input('special_request') ?: $request->input('notes', '')));
        $guestSummary = str_replace(["\r\n", "\r"], "\n", trim((string) $request->input('guest_summary', '')));
        if (mb_strlen($guestSummary) > 1000) {
            $guestSummary = mb_substr($guestSummary, 0, 999) . '…';
        }
        $preorder = $this->normalizePreorderPayload($request->input('preorder', null));
        if ($preorder !== null) {
            if (!$hasAdults && isset($preorder['adults'])) {
                $adults = max(1, (int) $preorder['adults']);
            }
            if (!$hasKids && isset($preorder['kids'])) {
                $kids = max(0, (int) $preorder['kids']);
            }
        }
        $isFestive = filter_var($request->input('is_festive', false), FILTER_VALIDATE_BOOLEAN);
        $supportedLocales = ['en', 'vi', 'ru', 'de', 'ja', 'ko', 'fr', 'zh'];
        $locale = strtolower(trim((string) $request->input('locale', 'en')));
        if (!in_array($locale, $supportedLocales, true)) {
            $locale = 'en';
        }

        if ($name === '' || $phone === '' || $date === '') {
            $errMsgs = [
                'en' => 'Please enter your full name, phone number, and reservation date!',
                'vi' => 'Vui lòng nhập đầy đủ Họ tên, Số điện thoại và Ngày đặt bàn!',
                'ru' => 'Пожалуйста, укажите ваше имя, номер телефона и дату бронирования!',
                'de' => 'Bitte geben Sie Ihren vollständigen Namen, Telefonnummer und das Reservierungsdatum an!',
                'ja' => 'お名前、お電話番号、ご来店日をすべて入力してください。',
                'ko' => '성함, 연락처, 예약 날짜를 모두 입력해 주세요!',
                'fr' => 'Veuillez renseigner votre nom complet, numéro de téléphone et date de réservation !',
                'zh' => '请填写完整姓名、联系电话和预订日期！',
            ];
            return response()->json([
                'ok' => false,
                'message' => $errMsgs[$locale] ?? $errMsgs['en'],
            ], 422);
        }

        // Chặn đặt bàn trong quá khứ so với giờ Việt Nam hiện tại
        $nowVietnam = now()->timezone('Asia/Ho_Chi_Minh');
        try {
            $cleanTime = substr(trim($time), 0, 5);
            $requestedDateTime = \Carbon\Carbon::createFromFormat('Y-m-d H:i', "{$date} {$cleanTime}", 'Asia/Ho_Chi_Minh');
            // Nếu giờ yêu cầu trước thời điểm hiện tại quá 5 phút
            if ($requestedDateTime->timestamp < ($nowVietnam->timestamp - 300)) {
                $pastTimeMsgs = [
                    'vi' => "Giờ đặt bàn ({$cleanTime} ngày " . date('d/m/Y', strtotime($date)) . ") không hợp lệ vì đã trôi qua so với giờ hiện tại (" . $nowVietnam->format('H:i') . ")! Vui lòng chọn khung giờ trong tương lai.",
                    'en' => "The selected reservation time ({$cleanTime} on " . date('M d, Y', strtotime($date)) . ") has already passed compared to current time (" . $nowVietnam->format('H:i') . ")! Please select a future time slot.",
                    'ru' => "Выбранное время бронирования уже прошло! Пожалуйста, выберите будущее время.",
                    'de' => "Die ausgewählte Reservierungszeit ist bereits vergangen! Bitte wählen Sie eine spätere Uhrzeit.",
                    'ja' => "ご指定の来店時間はすでに過ぎています。現在時刻以降の時間をお選びください。",
                    'ko' => "선택하신 예약 시간은 이미 지났습니다! 현재 시간 이후의 시간을 선택해 주세요.",
                    'fr' => "L'heure de réservation sélectionnée est déjà passée ! Veuillez choisir un créneau horaire futur.",
                    'zh' => "所选预订时间已过！请选择未来的时间段。",
                ];
                return response()->json([
                    'ok' => false,
                    'message' => $pastTimeMsgs[$locale] ?? $pastTimeMsgs['en'],
                ], 422);
            }
        } catch (\Throwable $e) {
            // Không parse được định dạng ngày giờ -> bỏ qua để validation tiếp tục
        }

        $resCode = 'BB-' . strtoupper(Str::random(5));

        // AG-025: Event-based deposit policy (regular days NEVER require deposit; legacy beach_sunset removed)
        $cms = $this->getCmsSettings();
        $cleanTimeForDeposit = substr(trim($time), 0, 5);
        $depositEval = EventDepositService::evaluate($date, $cleanTimeForDeposit, $adults, $cms);
        $isDepositRequired = (bool) $depositEval['deposit_required'];
        $depositAmount = (float) $depositEval['deposit_amount'];
        $depositUnitAmount = (float) $depositEval['deposit_unit_amount'];
        $depositReason = $depositEval['deposit_reason'];
        $freeKidsUnderAge = (int) ($depositEval['free_kids_under_age'] ?? 12);

        $depositVietQrUrl = null;
        if ($isDepositRequired && $depositAmount > 0) {
            $depositMemo = "BAMBOO COC {$resCode}";
            $depositVietQrUrl = BambooPrintService::generateVietQrUrl($depositAmount, $depositMemo, $cms);
        }

        $insertData = [
            'reservation_code' => $resCode,
            'customer_name' => $name,
            'customer_phone' => $phone,
            'customer_email' => $email ?: null,
            'guest_count' => $guests,
            'reservation_date' => $date,
            'reservation_time' => $time,
            'preferred_zone' => $zone,
            'assigned_table_id' => null,
            'notes' => $notes ?: null,
            'status' => 'pending',
            'deposit_required' => $isDepositRequired ? 1 : 0,
            'deposit_amount' => $isDepositRequired ? $depositAmount : 0,
            'deposit_status' => $isDepositRequired ? 'pending' : 'exempt',
            'deposit_vietqr_url' => $depositVietQrUrl,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('bamboo_reservations', 'adults')) {
            $insertData['adults'] = $adults;
        }
        if (Schema::hasColumn('bamboo_reservations', 'kids')) {
            $insertData['kids'] = $kids;
        }
        if (Schema::hasColumn('bamboo_reservations', 'deposit_reason')) {
            $insertData['deposit_reason'] = $depositReason;
        }
        if (Schema::hasColumn('bamboo_reservations', 'deposit_unit_amount')) {
            $insertData['deposit_unit_amount'] = $isDepositRequired ? $depositUnitAmount : 0;
        }
        if (Schema::hasColumn('bamboo_reservations', 'locale')) {
            $insertData['locale'] = $locale;
        }
        if (Schema::hasColumn('bamboo_reservations', 'source')) {
            $insertData['source'] = 'website';
        }
        if ($preorder !== null && Schema::hasColumn('bamboo_reservations', 'preorder_json')) {
            $encodedPreorder = json_encode($preorder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (is_string($encodedPreorder) && strlen($encodedPreorder) <= 32768) {
                $insertData['preorder_json'] = $encodedPreorder;
            }
        }

        $resId = DB::table('bamboo_reservations')->insertGetId($insertData);

        // Also mirror into TastyIgniter's native reservations table if present
        if (DB::getSchemaBuilder()->hasTable('reservations')) {
            try {
                DB::table('reservations')->insert([
                    'location_id' => 1,
                    'table_id' => $zone === 'beach' ? 11 : 1,
                    'guest_num' => $guests,
                    'first_name' => $name,
                    'last_name' => $zone === 'beach' ? '(Beach Sand Area: Tables 11-30)' : '(Indoor Bamboo Area: Tables 01-10)',
                    'email' => $email ?: 'bamboorestaurant.vn@gmail.com',
                    'telephone' => $phone,
                    'comment' => "[Code: {$resCode}] " . $notes,
                    'reserve_time' => strlen($time) === 5 ? $time . ':00' : '18:30:00',
                    'reserve_date' => $date,
                    'status_id' => 1,
                    'hash' => md5($resCode . microtime()),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (\Throwable $e) {
                // Ignore if native table has custom constraints
            }
        }

        $zoneLabels = [
            'en' => $zone === 'beach' ? 'Sunset Beach Sand Area (Tables 11 – 30)' : 'Cozy Indoor Bamboo Hall (Tables 01 – 10)',
            'vi' => $zone === 'beach' ? 'Khu Bãi Cát Ngoài Trời (Bàn 11 – 30)' : 'Khu Nhà Tre & Đèn Lồng (Bàn 01 – 10)',
            'ru' => $zone === 'beach' ? 'Песчаный пляж на закате (Столы 11 – 30)' : 'Уютный бамбуковый зал (Столы 01 – 10)',
            'de' => $zone === 'beach' ? 'Strandbereich im Sand (Tische 11 – 30)' : 'Gemütlicher Bambussaal (Tische 01 – 10)',
            'ja' => $zone === 'beach' ? '夕日を望む砂浜ビーチ席（テーブル 11 – 30）' : '温もりある屋内竹ランタン席（テーブル 01 – 10）',
            'ko' => $zone === 'beach' ? '석양 비치 모래사장 (테이블 11 – 30)' : '아늑한 실내 대나무 갓등 홀 (테이블 01 – 10)',
            'fr' => $zone === 'beach' ? 'Espace Plage au Coucher du Soleil (Tables 11 – 30)' : 'Salle Intérieure en Bambou (Tables 01 – 10)',
            'zh' => $zone === 'beach' ? '沙滩日落区（11 – 30 号桌）' : '竹林灯笼室内厅（01 – 10 号桌）',
        ];
        $zoneLabel = $zoneLabels[$locale] ?? $zoneLabels['en'];

        $cms = $this->getCmsSettings();
        $notifyEmail = trim((string) ($cms['reservation_notify_email'] ?? 'bamboorestaurant.vn@gmail.com')) ?: 'bamboorestaurant.vn@gmail.com';

        $resData = [
            'reservation_code' => $resCode,
            'customer_name' => $name,
            'customer_phone' => $phone,
            'customer_email' => $email,
            'reservation_date' => $date,
            'reservation_time' => $time,
            'guest_count' => $guests,
            'adults' => $adults,
            'kids' => $kids,
            'preferred_zone' => $zone,
            'preferred_zone_label' => $zoneLabel,
            'special_request' => $notes,
            'guest_summary' => $guestSummary,
            'preorder' => $preorder,
            'adults_explicit' => ($hasAdults || $hasKids || ($preorder !== null && (isset($preorder['adults']) || isset($preorder['kids'])))),
            'is_festive' => $isFestive,
            'locale' => $locale,
            'source' => 'website',
            'deposit_required' => $isDepositRequired ? 1 : 0,
            'deposit_amount' => $isDepositRequired ? $depositAmount : 0,
            'deposit_unit_amount' => $isDepositRequired ? $depositUnitAmount : 0,
            'deposit_reason' => $depositReason,
            'free_kids_under_age' => $freeKidsUnderAge,
            'deposit_status' => $isDepositRequired ? 'pending' : 'exempt',
            'deposit_vietqr_url' => $depositVietQrUrl,
            'bank_short_name' => $cms['bank_short_name'] ?? 'ICB',
            'bank_account' => $cms['bank_account'] ?? '106877259008',
            'bank_holder' => $cms['bank_holder'] ?? 'TA NGOC THU',
        ];

        // 1. Send Customer Confirmation Email (English or Vietnamese according to user selection)
        $customerEmailResult = null;
        if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $customerEmailResult = $this->sendCustomerReservationConfirmation($email, $resData, $locale);
        }

        // 2. Send Staff / Reception Alert Email
        $staffEmailResult = $this->sendStaffReservationNotification($notifyEmail, $resData);

        // 3. Optional Telegram notification if bot configured (never blocks booking)
        $this->sendReservationTelegramNotification($resData, $cms);

        // Summarize email notification status
        $statusParts = [];
        if (!empty($email)) {
            $statusParts[] = "Khách: {$email} (" . (($customerEmailResult['ok'] ?? false) ? 'Thành công' : 'Lỗi') . ")";
        }
        $statusParts[] = "Lễ tân: {$notifyEmail} (" . (($staffEmailResult['ok'] ?? false) ? 'Thành công' : 'Lỗi') . ")";

        if (Schema::hasColumn('bamboo_reservations', 'email_notified_to')) {
            DB::table('bamboo_reservations')->where('id', $resId)->update([
                'email_notified_to' => !empty($email) ? "Khách: {$email} | Lễ tân: {$notifyEmail}" : "Lễ tân: {$notifyEmail}",
                'email_notified_at' => now(),
                'email_status' => implode(' | ', $statusParts),
            ]);
        }

        $successMsgs = [
            'en' => "Table reservation confirmed! Your booking code is #{$resCode} ({$guests} guests • {$time} on {$date} • {$zoneLabel})." . (!empty($email) ? " A detailed confirmation email has been sent to {$email}." : ''),
            'vi' => "Đặt bàn giữ chỗ thành công! Mã giữ chỗ của Quý khách là #{$resCode} ({$guests} khách • {$time} ngày {$date} • {$zoneLabel})." . (!empty($email) ? " Thư xác nhận đặt bàn chi tiết đã được gửi đến email {$email}." : ''),
            'ru' => "Бронирование стола подтверждено! Ваш код бронирования: #{$resCode} ({$guests} гостей • {$time}, {$date} • {$zoneLabel})." . (!empty($email) ? " Письмо с подтверждением отправлено на {$email}." : ''),
            'de' => "Tischreservierung erfolgreich bestätigt! Ihr Reservierungscode: #{$resCode} ({$guests} Personen • {$time} Uhr am {$date} • {$zoneLabel})." . (!empty($email) ? " Eine Bestätigung wurde an {$email} gesendet." : ''),
            'ja' => "テーブルの予約が完了しました！予約番号：#{$resCode}（{$guests} 名様 • {$date} {$time} • {$zoneLabel}）。" . (!empty($email) ? " 確認メールを {$email} 宛てに送信いたしました。" : ''),
            'ko' => "테이블 예약이 확정되었습니다! 예약 번호: #{$resCode} ({$guests}명 • {$date} {$time} • {$zoneLabel})." . (!empty($email) ? " 확인 이메일이 {$email}(으)로 발송되었습니다." : ''),
            'fr' => "Réservation confirmée ! Votre code de réservation est #{$resCode} ({$guests} personnes • {$date} à {$time} • {$zoneLabel})." . (!empty($email) ? " Un e-mail de confirmation a été envoyé à {$email}." : ''),
            'zh' => "订座已确认！预订代码：#{$resCode}（{$guests} 位 • {$date} {$time} • {$zoneLabel}）。" . (!empty($email) ? " 详细确认邮件已发送至 {$email}。" : ''),
        ];
        if ($isDepositRequired) {
            $fmtDep = EventDepositService::formatVnd($depositAmount);
            $successMsg = ($locale === 'vi')
                ? "Yêu cầu đặt bàn #{$resCode} đã nhận — CHƯA xác nhận cho tới khi nhận cọc {$fmtDep} ({$depositReason})."
                : "Reservation request #{$resCode} received — NOT confirmed until deposit of {$fmtDep} ({$depositReason}) is received.";
        } else {
            $successMsg = $successMsgs[$locale] ?? $successMsgs['en'];
        }

        return response()->json([
            'ok' => true,
            'reservation_id' => $resId,
            'reservation_code' => $resCode,
            'locale' => $locale,
            'adults' => $adults,
            'kids' => $kids,
            'deposit_required' => $isDepositRequired,
            'deposit_amount' => $isDepositRequired ? (int) round($depositAmount) : 0,
            'deposit_unit_amount' => $isDepositRequired ? (int) round($depositUnitAmount) : 0,
            'deposit_reason' => $depositReason,
            'email_notified_to' => $notifyEmail,
            'customer_email' => $email,
            'customer_email_status' => $customerEmailResult['status'] ?? null,
            'staff_email_status' => $staffEmailResult['status'] ?? null,
            'reservation' => [
                'reservation_code' => $resCode,
                'customer_name' => $name,
                'customer_phone' => $phone,
                'customer_email' => $email,
                'preferred_zone' => $zone,
                'preferred_zone_label' => $zoneLabel,
                'reservation_time' => $time,
                'reservation_date' => $date,
                'guest_count' => $guests,
                'adults' => $adults,
                'kids' => $kids,
                'special_request' => $notes,
                'deposit_required' => $isDepositRequired ? 1 : 0,
                'deposit_amount' => $isDepositRequired ? $depositAmount : 0,
                'deposit_unit_amount' => $isDepositRequired ? $depositUnitAmount : 0,
                'deposit_reason' => $depositReason,
                'deposit_status' => $isDepositRequired ? 'pending' : 'exempt',
                'deposit_vietqr_url' => $depositVietQrUrl,
                'bank_short_name' => $cms['bank_short_name'] ?? 'ICB',
                'bank_account' => $cms['bank_account'] ?? '106877259008',
                'bank_holder' => $cms['bank_holder'] ?? 'TA NGOC THU',
            ],
            'deposit' => [
                'required' => $isDepositRequired,
                'amount' => $isDepositRequired ? $depositAmount : 0,
                'unit_amount' => $isDepositRequired ? $depositUnitAmount : 0,
                'reason' => $depositReason,
                'status' => $isDepositRequired ? 'pending' : 'exempt',
                'vietqr_url' => $depositVietQrUrl,
                'bank_short_name' => $cms['bank_short_name'] ?? 'ICB',
                'bank_account' => $cms['bank_account'] ?? '106877259008',
                'bank_holder' => $cms['bank_holder'] ?? 'TA NGOC THU',
                'memo' => "BAMBOO COC {$resCode}",
            ],
            'contact_channels' => [
                'phone' => $phone,
                'digits_only' => preg_replace('/[^0-9]/', '', $phone),
                'confirmation_text' => "Xin chào {$name}! Bamboo Restaurant Phú Quốc xin xác nhận thông tin đặt bàn của Quý khách:\n• Mã đặt bàn: #{$resCode}\n• Số khách: {$guests} khách\n• Giờ đến: {$time}, ngày {$date}\n• Khu vực: {$zoneLabel}\n• Định vị Google Maps dẫn đường: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9\n• Địa chỉ: Dinh Bà, Bãi biển Ông Lang, Phú Quốc. Hotline: 0989 259 626\nBamboo Restaurant rất hân hạnh được đón tiếp Quý khách!",
                'whatsapp_url' => "https://wa.me/" . (str_starts_with(preg_replace('/[^0-9]/', '', $phone), '0') ? ('84' . substr(preg_replace('/[^0-9]/', '', $phone), 1)) : preg_replace('/[^0-9]/', '', $phone)) . "?text=" . rawurlencode("Xin chào {$name}! Bamboo Restaurant Phú Quốc xin xác nhận thông tin đặt bàn của Quý khách:\n• Mã đặt bàn: #{$resCode}\n• Số khách: {$guests} khách\n• Giờ đến: {$time}, ngày {$date}\n• Khu vực: {$zoneLabel}\n• Định vị Google Maps dẫn đường: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9\n• Địa chỉ: Dinh Bà, Bãi biển Ông Lang, Phú Quốc. Hotline: 0989 259 626\nBamboo Restaurant rất hân hạnh được đón tiếp Quý khách!"),
                'zalo_url' => "https://zalo.me/" . preg_replace('/[^0-9]/', '', $phone),
                'sms_url' => "sms:" . preg_replace('/[^0-9]/', '', $phone) . "?body=" . rawurlencode("Xin chào {$name}! Bamboo Restaurant Phú Quốc xin xác nhận thông tin đặt bàn: Mã #{$resCode}, {$guests} khách lúc {$time} ngày {$date} ({$zoneLabel}). Chỉ đường Google Maps: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9 - Hotline: 0989 259 626"),
                'maps_url' => "https://maps.app.goo.gl/RZxp8UF62TWE6ovq9",
            ],
            'message' => $successMsg,
        ]);
    }

    /**
     * Send professional HTML Confirmation Email to the Guest who placed a reservation.
     * Supports both English (Default) and Vietnamese based on user's active language.
     */
    public function sendCustomerReservationConfirmation(string $customerEmail, array $data, string $locale = 'en'): array
    {
        $resCode = $data['reservation_code'] ?? '';
        $supportedLocales = ['en', 'vi', 'ru', 'de', 'ja', 'ko', 'fr', 'zh'];
        $locale = in_array(strtolower(trim($locale)), $supportedLocales, true) ? strtolower(trim($locale)) : 'en';

        $isDepositRequired = !empty($data['deposit_required']) && (float) ($data['deposit_amount'] ?? 0) > 0;
        if ($isDepositRequired) {
            $locale = ($locale === 'vi') ? 'vi' : 'en';
        }
        $subject = $this->buildCustomerReservationEmailSubject($data, $locale);
        $fromName = ($locale === 'vi') ? 'Bamboo Restaurant Phú Quốc' : 'Bamboo Restaurant Phu Quoc';

        $html = $this->buildCustomerReservationEmailHtml($data, $locale);
        $plainText = $this->buildCustomerReservationEmailPlainText($data, $locale);

        return $this->executeSendEmail(
            $customerEmail,
            $subject,
            $html,
            'bamboorestaurant.vn@gmail.com',
            $fromName,
            $plainText,
            $resCode
        );
    }

    /**
     * Build email subject for "TABLE CONFIRMED" notification strictly matching AG-P032 spec (8 locales).
     */
    public function buildCustomerTableConfirmedEmailSubject(array $data, string $locale = 'en'): string
    {
        $resCode = $data['reservation_code'] ?? 'BB-00000';
        $resDate = (string) ($data['reservation_date'] ?? date('Y-m-d'));
        $resTime = substr(trim((string) ($data['reservation_time'] ?? '18:30')), 0, 5);
        $supportedLocales = ['en', 'vi', 'ru', 'de', 'ja', 'ko', 'fr', 'zh'];
        $locale = in_array(strtolower(trim($locale)), $supportedLocales, true) ? strtolower(trim($locale)) : 'en';
        $shortDate = $this->formatReservationDateByLocale($resDate, $locale, true);

        $subjects = [
            'vi' => "Bamboo Restaurant – Đã xác nhận bàn #{$resCode} ({$resTime}, {$shortDate})",
            'en' => "Bamboo Restaurant – Table confirmed #{$resCode} ({$resTime}, {$shortDate})",
            'fr' => "Bamboo Restaurant – Table confirmée #{$resCode} ({$resTime}, {$shortDate})",
            'de' => "Bamboo Restaurant – Tisch bestätigt #{$resCode} ({$resTime}, {$shortDate})",
            'ru' => "Bamboo Restaurant – Столик подтверждён #{$resCode} ({$resTime}, {$shortDate})",
            'ko' => "Bamboo Restaurant – 예약 확정 #{$resCode} ({$shortDate} {$resTime})",
            'ja' => "Bamboo Restaurant – ご予約確定 #{$resCode}（{$shortDate} {$resTime}）",
            'zh' => "Bamboo Restaurant – 订座已确认 #{$resCode}（{$shortDate} {$resTime}）",
        ];

        return $subjects[$locale] ?? $subjects['en'];
    }

    /**
     * Send "TABLE CONFIRMED" HTML + Plain-Text email to guest when staff confirms reservation.
     */
    public function sendCustomerTableConfirmedEmail(string $customerEmail, array $data, string $locale = 'en'): array
    {
        $resCode = $data['reservation_code'] ?? '';
        $supportedLocales = ['en', 'vi', 'ru', 'de', 'ja', 'ko', 'fr', 'zh'];
        $locale = in_array(strtolower(trim($locale)), $supportedLocales, true) ? strtolower(trim($locale)) : 'en';

        $data['email_mode'] = 'confirmed';
        $subject = $this->buildCustomerTableConfirmedEmailSubject($data, $locale);
        $fromName = ($locale === 'vi') ? 'Bamboo Restaurant Phú Quốc' : 'Bamboo Restaurant Phu Quoc';

        $html = $this->buildCustomerReservationEmailHtml($data, $locale);
        $plainText = $this->buildCustomerReservationEmailPlainText($data, $locale);

        return $this->executeSendEmail(
            $customerEmail,
            $subject,
            $html,
            'bamboorestaurant.vn@gmail.com',
            $fromName,
            $plainText,
            $resCode
        );
    }

    /**
     * Normalize phone number into E.164 digits (without '+') for wa.me links.
     * Rules: strip whitespace/punctuation; 0xxxxxxxxx (VN) -> 84xxxxxxxxx; +cc... -> cc...
     */
    public function normalizePhoneForWhatsApp(?string $rawPhone): ?string
    {
        $raw = trim((string) $rawPhone);
        if ($raw === '' || preg_match('/[a-zA-Z]/', $raw)) {
            return null;
        }
        $hasPlus = str_starts_with($raw, '+');
        $digits = preg_replace('/[^0-9]/', '', $raw) ?? '';
        if ($digits === '') {
            return null;
        }
        if ($hasPlus) {
            $normalized = $digits;
        } elseif (str_starts_with($digits, '00')) {
            $normalized = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $normalized = '84' . substr($digits, 1);
        } else {
            $normalized = $digits;
        }

        if (!preg_match('/^[1-9][0-9]{7,14}$/', $normalized)) {
            return null;
        }

        return $normalized;
    }

    /**
     * Format assigned dining table label cleanly in guest's locale.
     */
    protected function formatAssignedTableByLocale(?int $assignedTableId, string $locale = 'en', ?string $rawTableName = null): string
    {
        if ($assignedTableId === null || $assignedTableId <= 0) {
            return '';
        }

        $num = str_pad((string) $assignedTableId, 2, '0', STR_PAD_LEFT);
        if ($rawTableName === null) {
            try {
                if (Schema::hasTable('dining_tables')) {
                    $row = DB::table('dining_tables')->where('id', $assignedTableId)->select('name')->first();
                    if ($row && !empty($row->name)) {
                        $rawTableName = (string) $row->name;
                    }
                }
            } catch (\Throwable $e) {
                $rawTableName = null;
            }
        }

        if ($rawTableName !== null && preg_match('/(?:bàn|table)\s*0*(\d+)/iu', $rawTableName, $m)) {
            $num = str_pad($m[1], 2, '0', STR_PAD_LEFT);
        } elseif ($rawTableName !== null && $locale === 'vi') {
            return $rawTableName;
        }

        return match ($locale) {
            'vi' => "Bàn {$num}",
            'fr' => "Table {$num}",
            'de' => "Tisch {$num}",
            'ru' => "Столик {$num}",
            'ko' => "테이블 {$num}",
            'ja' => "テーブル {$num}",
            'zh' => "{$num}号桌",
            default => "Table {$num}",
        };
    }

    /**
     * Build 1 concise pre-order summary line for WhatsApp confirmation message in guest's locale.
     */
    protected function buildReservationPreorderWhatsAppLine(?array $preorder, string $locale = 'en'): string
    {
        if ($preorder === null) {
            return '';
        }
        $items = is_array($preorder['items'] ?? null) ? $preorder['items'] : [];
        $decorEnabled = !empty($preorder['decor']['enabled']);
        if ($items === [] && !$decorEnabled) {
            return '';
        }

        $itemParts = [];
        foreach ($items as $it) {
            $qty = max(1, (int) ($it['qty'] ?? 1));
            $name = ($locale === 'vi')
                ? (string) ($it['name_vi'] ?: ($it['name'] ?? ''))
                : (string) (($it['name'] ?? '') !== '' ? $it['name'] : ($it['name_en'] ?? ($it['name_vi'] ?? '')));
            $name = trim($name);
            if ($name !== '') {
                $itemParts[] = "{$name} × {$qty}";
            }
        }
        if ($itemParts === [] && !$decorEnabled) {
            return '';
        }

        $labels = [
            'vi' => ['pre' => 'Món đặt trước', 'decor' => 'Trang trí bàn lãng mạn (nến, khăn trải bàn, hoa hồng tươi)', 'total' => 'Tổng tạm tính'],
            'en' => ['pre' => 'Pre-order Items', 'decor' => 'Romantic table decoration (candles, tablecloth, fresh roses)', 'total' => 'Estimated total'],
            'fr' => ['pre' => 'Plats précommandés', 'decor' => 'Décoration romantique de table (bougies, nappe, roses fraîches)', 'total' => 'Total estimatif'],
            'de' => ['pre' => 'Vorbestellte Speisen', 'decor' => 'Romantische Tischdekoration (Kerzen, Tischdecke, frische Rosen)', 'total' => 'Geschätzte Gesamtsumme'],
            'ru' => ['pre' => 'Предзаказ блюд', 'decor' => 'Романтическое оформление стола (свечи, скатерть, свежие розы)', 'total' => 'Предварительный итог'],
            'ko' => ['pre' => '사전 주문 내역', 'decor' => '로맨틱 테이블 데코레이션 (캔들, 테이블보, 생화 장미)', 'total' => '예상 합계'],
            'ja' => ['pre' => '事前ご注文内容', 'decor' => 'ロマンチックテーブル装飾（キャンドル・テーブルクロス・生花のバラ）', 'total' => '概算合計'],
            'zh' => ['pre' => '预订菜品', 'decor' => '浪漫餐桌布置（蜡烛、桌布、鲜玫瑰）', 'total' => '预估总额'],
        ];
        $l = $labels[$locale] ?? $labels['en'];

        $segments = [];
        if ($itemParts !== []) {
            $segments[] = "{$l['pre']}: " . implode(', ', $itemParts);
        }
        if ($decorEnabled) {
            $segments[] = $l['decor'];
        }
        $total = (int) ($preorder['total'] ?? 0);
        if ($total > 0) {
            $segments[] = "{$l['total']}: " . $this->formatVndByLocale($total, $locale);
        }

        return $segments !== [] ? ('• ' . implode('. ', $segments)) : '';
    }

    /**
     * Build normalized 1-tap WhatsApp confirmation URL and localized multi-line message (AG-P032 §2b).
     *
     * @return array<string, mixed>
     */
    public function buildReservationWhatsAppConfirmPayload(object|array $reservation, ?int $overrideTableId = null): array
    {
        $r = is_array($reservation) ? (object) $reservation : $reservation;
        $supportedLocales = ['en', 'vi', 'ru', 'de', 'ja', 'ko', 'fr', 'zh'];
        $rawLoc = strtolower(trim((string) ($r->locale ?? '')));
        if (!in_array($rawLoc, $supportedLocales, true)) {
            $rawLoc = $this->detectCustomerLocale((string) ($r->customer_phone ?? ''), (string) ($r->notes ?? ''));
        }
        $locale = in_array($rawLoc, $supportedLocales, true) ? $rawLoc : 'en';

        $phone = (string) ($r->customer_phone ?? '');
        $digits = $this->normalizePhoneForWhatsApp($phone);

        $name = trim((string) ($r->customer_name ?? ($locale === 'vi' ? 'Quý Khách' : 'Guest')));
        $code = trim((string) ($r->reservation_code ?? 'BB-00000'));
        $rawDate = (string) ($r->reservation_date ?? date('Y-m-d'));
        $date = $this->formatReservationDateByLocale($rawDate, $locale, false);
        $time = substr(trim((string) ($r->reservation_time ?? '18:30')), 0, 5);
        $maps = 'https://maps.app.goo.gl/RZxp8UF62TWE6ovq9';

        $rawPre = $r->preorder ?? ($r->preorder_json ?? null);
        $preorder = $this->normalizePreorderPayload($rawPre);

        $guestCount = max(1, (int) ($r->guest_count ?? 2));
        $adults = (isset($r->adults) && $r->adults !== null)
            ? max(1, (int) $r->adults)
            : ($preorder['adults'] ?? null);
        $kids = (isset($r->kids) && $r->kids !== null)
            ? max(0, (int) $r->kids)
            : ($preorder['kids'] ?? 0);
        $showBreakdown = ($adults !== null && ($adults + $kids) === $guestCount) || ($kids > 0);
        $guests = $this->formatGuestCountByLocale($guestCount, $adults, $kids, $locale, $showBreakdown);

        $rawZone = strtolower(trim((string) ($r->preferred_zone ?? 'beach')));
        $isHall = in_array($rawZone, ['indoor', 'hall'], true);
        $shortAreas = [
            'vi' => $isHall ? 'Trong nhà' : 'Bãi cát',
            'en' => $isHall ? 'Indoor (bamboo hall)' : 'On the beach (sand)',
            'fr' => $isHall ? 'En salle (bambou)' : 'Sur la plage (sable)',
            'de' => $isHall ? 'Innen (Bambushalle)' : 'Am Strand (im Sand)',
            'ru' => $isHall ? 'В зале' : 'На песке у моря',
            'ko' => $isHall ? '실내 (대나무 홀)' : '해변 모래사장',
            'ja' => $isHall ? '店内（竹のホール）' : 'ビーチ（砂浜席）',
            'zh' => $isHall ? '室内（竹厅）' : '沙滩区',
        ];
        $area = $shortAreas[$locale] ?? $shortAreas['en'];

        $effectiveTableId = $overrideTableId ?? (!empty($r->assigned_table_id) ? (int) $r->assigned_table_id : null);
        $tableCode = '';
        if ($effectiveTableId !== null && $effectiveTableId > 0) {
            $rawTableName = isset($r->assigned_table_name) ? trim((string) $r->assigned_table_name) : '';
            if ($rawTableName === '') {
                try {
                    if (Schema::hasTable('dining_tables')) {
                        $tRow = DB::table('dining_tables')->where('id', $effectiveTableId)->select('name')->first();
                        if ($tRow && !empty($tRow->name)) {
                            $rawTableName = trim((string) $tRow->name);
                        }
                    }
                } catch (\Throwable $e) {
                    $rawTableName = '';
                }
            }
            if ($rawTableName !== '') {
                if (preg_match('/^(?:bàn|table)\s+(.+)$/iu', $rawTableName, $tm)) {
                    $tableCode = trim($tm[1]);
                } else {
                    $tableCode = $rawTableName;
                }
            } else {
                $tableCode = str_pad((string) $effectiveTableId, 2, '0', STR_PAD_LEFT);
            }
        }

        $tableSuffix = '';
        if ($tableCode !== '') {
            $tableSuffix = match ($locale) {
                'vi' => " – Bàn {$tableCode}",
                'fr' => " – Table {$tableCode}",
                'de' => " – Tisch {$tableCode}",
                'ru' => " – столик {$tableCode}",
                'ko' => " – {$tableCode}번 테이블",
                'ja' => " – {$tableCode}番テーブル",
                'zh' => " – {$tableCode}号桌",
                default => " – Table {$tableCode}",
            };
        }

        $preorderLine = $this->buildReservationPreorderWhatsAppLine($preorder, $locale);
        $preLine = $preorderLine !== '' ? "\n{$preorderLine}" : '';

        $templates = [
            'vi' => "Kính chào Quý khách {$name},\n"
                . "Bamboo Restaurant Phú Quốc xin xác nhận bàn của Quý khách:\n"
                . "• Mã đặt bàn: #{$code}\n"
                . "• Thời gian: {$time}, {$date}\n"
                . "• Số khách: {$guests}\n"
                . "• Khu vực: {$area}{$tableSuffix}{$preLine}\n"
                . "Nếu có thay đổi, Quý khách vui lòng trả lời tin nhắn này. Rất hân hạnh được đón tiếp!\n"
                . "Chỉ đường: {$maps}",
            'en' => "Dear {$name},\n"
                . "This is Bamboo Restaurant Phu Quoc. Your table is confirmed:\n"
                . "• Booking code: #{$code}\n"
                . "• Time: {$time}, {$date}\n"
                . "• Guests: {$guests}\n"
                . "• Area: {$area}{$tableSuffix}{$preLine}\n"
                . "If anything changes, just reply to this message. We look forward to welcoming you!\n"
                . "Directions: {$maps}",
            'fr' => "Bonjour {$name},\n"
                . "Ici Bamboo Restaurant Phu Quoc. Votre table est confirmée :\n"
                . "• Code de réservation : #{$code}\n"
                . "• Heure : {$time}, {$date}\n"
                . "• Personnes : {$guests}\n"
                . "• Espace : {$area}{$tableSuffix}{$preLine}\n"
                . "En cas de changement, répondez simplement à ce message. Au plaisir de vous accueillir !\n"
                . "Itinéraire : {$maps}",
            'de' => "Hallo {$name},\n"
                . "hier ist das Bamboo Restaurant Phu Quoc. Ihr Tisch ist bestätigt:\n"
                . "• Buchungscode: #{$code}\n"
                . "• Zeit: {$time}, {$date}\n"
                . "• Personen: {$guests}\n"
                . "• Bereich: {$area}{$tableSuffix}{$preLine}\n"
                . "Falls sich etwas ändert, antworten Sie einfach auf diese Nachricht. Wir freuen uns auf Sie!\n"
                . "Anfahrt: {$maps}",
            'ru' => "Здравствуйте, {$name}!\n"
                . "Это Bamboo Restaurant Phu Quoc. Ваш столик подтверждён:\n"
                . "• Код брони: #{$code}\n"
                . "• Время: {$time}, {$date}\n"
                . "• Гостей: {$guests}\n"
                . "• Зона: {$area}{$tableSuffix}{$preLine}\n"
                . "Если планы изменятся, просто ответьте на это сообщение. Ждём вас!\n"
                . "Как добраться: {$maps}",
            'ko' => "{$name}님, 안녕하세요.\n"
                . "Bamboo Restaurant Phu Quoc입니다. 예약이 확정되었습니다.\n"
                . "• 예약 번호: #{$code}\n"
                . "• 시간: {$date} {$time}\n"
                . "• 인원: {$guests}\n"
                . "• 좌석: {$area}{$tableSuffix}{$preLine}\n"
                . "변경 사항이 있으시면 이 메시지에 답장해 주세요. 방문을 기다리겠습니다!\n"
                . "길안내: {$maps}",
            'ja' => "{$name}様\n"
                . "Bamboo Restaurant Phu Quocです。ご予約が確定しました。\n"
                . "• 予約番号：#{$code}\n"
                . "• 日時：{$date} {$time}\n"
                . "• 人数：{$guests}\n"
                . "• お席：{$area}{$tableSuffix}{$preLine}\n"
                . "ご変更がある場合は、このメッセージにご返信ください。ご来店をお待ちしております！\n"
                . "道順：{$maps}",
            'zh' => "{$name}您好，\n"
                . "这里是Bamboo Restaurant Phu Quoc，您的座位已确认：\n"
                . "• 预订编号：#{$code}\n"
                . "• 时间：{$date} {$time}\n"
                . "• 人数：{$guests}\n"
                . "• 区域：{$area}{$tableSuffix}{$preLine}\n"
                . "如有变动，请直接回复此消息。期待您的光临！\n"
                . "路线：{$maps}",
        ];

        $message = $templates[$locale] ?? $templates['en'];
        $openedAt = !empty($r->whatsapp_opened_at) ? (string) $r->whatsapp_opened_at : null;
        $openedLabel = $openedAt ? ('Đã mở WhatsApp lúc ' . date('H:i d/m', strtotime($openedAt))) : null;

        return [
            'valid' => ($digits !== null),
            'phone_digits' => $digits,
            'url' => $digits !== null ? ('https://wa.me/' . $digits . '?text=' . rawurlencode($message)) : null,
            'message' => $message,
            'error' => $digits !== null ? null : 'Số điện thoại không hợp lệ cho WhatsApp',
            'locale' => $locale,
            'opened_at' => $openedAt,
            'opened_label' => $openedLabel,
        ];
    }

    /**
     * Record timestamp when Admin or POS Mobile taps 1-click WhatsApp button (never marks guaranteed delivery).
     *
     * @return array<string, mixed>|null
     */
    public function markReservationWhatsAppOpened(int $resId): ?array
    {
        $this->ensureReservationSchema();
        $r = DB::table('bamboo_reservations')->where('id', $resId)->first();
        if (!$r) {
            return null;
        }
        $now = now('Asia/Ho_Chi_Minh');
        if (Schema::hasColumn('bamboo_reservations', 'whatsapp_opened_at')) {
            DB::table('bamboo_reservations')->where('id', $resId)->update([
                'whatsapp_opened_at' => $now,
                'updated_at' => now(),
            ]);
        }
        $label = 'Đã mở WhatsApp lúc ' . $now->format('H:i d/m');
        return [
            'ok' => true,
            'reservation_id' => $resId,
            'whatsapp_opened_at' => $now->toDateTimeString(),
            'whatsapp_opened_label' => $label,
            'message' => $label,
        ];
    }

    /**
     * Save reservation status/table update and trigger one-time automated TABLE CONFIRMED email when first moving to confirmed.
     *
     * @return array<string, mixed>
     */
    public function processReservationStatusUpdate(
        int $resId,
        string $newStatus,
        ?int $assignedTableId = null,
        bool $forceSendEmail = false
    ): array {
        $this->ensureReservationSchema();
        $r = DB::table('bamboo_reservations')->where('id', $resId)->first();
        if (!$r) {
            return ['ok' => false, 'status_code' => 404, 'message' => 'Không tìm thấy phiếu đặt bàn!'];
        }

        $oldStatus = (string) ($r->status ?? 'pending');
        $effectiveTableId = ($assignedTableId !== null && $assignedTableId > 0)
            ? $assignedTableId
            : ($forceSendEmail && !empty($r->assigned_table_id) ? (int) $r->assigned_table_id : null);

        $email = trim((string) ($r->customer_email ?? ''));
        $hasValidEmail = ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL));

        if ($forceSendEmail && !$hasValidEmail) {
            return [
                'ok' => false,
                'status_code' => 422,
                'message' => 'Phiếu đặt bàn này chưa có email hợp lệ của khách hàng!',
            ];
        }

        // Always persist status/table first so email failure never blocks status update.
        $upd = [
            'status' => $newStatus,
            'assigned_table_id' => $effectiveTableId,
            'updated_at' => now(),
        ];
        if ($newStatus === 'confirmed' && $oldStatus !== 'confirmed') {
            if (Schema::hasColumn('bamboo_reservations', 'confirmed_at')) {
                $upd['confirmed_at'] = now();
            }
            if (Schema::hasColumn('bamboo_reservations', 'confirmed_by')) {
                $upd['confirmed_by'] = AdminAuth::check() ? (int) AdminAuth::getId() : null;
            }
        }
        if ($newStatus === 'no_show' && Schema::hasColumn('bamboo_reservations', 'no_show_at')) {
            $upd['no_show_at'] = now();
        }
        DB::table('bamboo_reservations')->where('id', $resId)->update($upd);

        if (Schema::hasTable('reservations') && !empty($r->reservation_code)) {
            try {
                $statusIdMap = [
                    'pending' => 1,
                    'confirmed' => 2,
                    'seated' => 3,
                    'completed' => 4,
                    'cancelled' => 5,
                    'no_show' => 5,
                ];
                if (isset($statusIdMap[$newStatus])) {
                    DB::table('reservations')
                        ->where('comment', 'like', "%[Code: {$r->reservation_code}]%")
                        ->update(['status_id' => $statusIdMap[$newStatus], 'updated_at' => now()]);
                }
            } catch (\Throwable $e) {
                // Non-fatal mirror sync
            }
        }

        $shouldSend = $forceSendEmail || ($oldStatus !== 'confirmed' && $newStatus === 'confirmed');
        $emailAttempted = false;
        $emailOk = false;
        $emailNotice = null;
        $emailStatusText = (string) ($r->email_status ?? '');

        $locale = trim((string) ($r->locale ?? ''));
        if (!in_array($locale, ['vi', 'en', 'ru', 'de', 'ja', 'ko', 'fr', 'zh'], true)) {
            $locale = $this->detectCustomerLocale((string) ($r->customer_phone ?? ''), (string) ($r->notes ?? ''));
        }

        if ($shouldSend && $hasValidEmail) {
            $emailAttempted = true;
            $decodedPreorder = null;
            if (!empty($r->preorder_json) && is_string($r->preorder_json)) {
                $decoded = json_decode($r->preorder_json, true);
                if (is_array($decoded)) {
                    $decodedPreorder = $this->normalizePreorderPayload($decoded);
                }
            }

            $resData = [
                'reservation_code' => $r->reservation_code,
                'customer_name' => $r->customer_name,
                'customer_phone' => $r->customer_phone,
                'customer_email' => $email,
                'reservation_date' => $r->reservation_date,
                'reservation_time' => substr((string) $r->reservation_time, 0, 5),
                'guest_count' => (int) ($r->guest_count ?? 2),
                'adults' => $r->adults ?? $r->guest_count,
                'kids' => $r->kids ?? 0,
                'adults_explicit' => true,
                'preferred_zone' => $r->preferred_zone ?? 'beach',
                'assigned_table_id' => $effectiveTableId,
                'special_request' => $r->notes ?? '',
                'preorder' => $decodedPreorder,
                'locale' => $locale,
                'email_mode' => 'confirmed',
            ];

            $sendRes = $this->sendCustomerTableConfirmedEmail($email, $resData, $locale);
            $tsStr = now('Asia/Ho_Chi_Minh')->format('H:i d/m');
            $updateEmailCols = [];

            if (!empty($sendRes['ok'])) {
                $emailOk = true;
                $emailStatusText = "Xác nhận bàn [{$locale}]: Đã gửi {$email} lúc {$tsStr} (Thành công)";
                $emailNotice = "Đã gửi email xác nhận tới {$email}";
                if (Schema::hasColumn('bamboo_reservations', 'confirmation_email_sent_at')) {
                    $updateEmailCols['confirmation_email_sent_at'] = now();
                }
            } else {
                $errMsg = trim((string) ($sendRes['error'] ?? 'Lỗi máy chủ gửi email'));
                $emailStatusText = "Xác nhận bàn [{$locale}]: Lỗi gửi {$email} lúc {$tsStr} ({$errMsg})";
                $emailNotice = "Không gửi được email: {$errMsg}";
            }

            if (Schema::hasColumn('bamboo_reservations', 'email_status')) {
                $updateEmailCols['email_status'] = $emailStatusText;
                $updateEmailCols['email_notified_at'] = now();
                if (empty($r->email_notified_to) && Schema::hasColumn('bamboo_reservations', 'email_notified_to')) {
                    $updateEmailCols['email_notified_to'] = "Khách: {$email}";
                }
            }
            if ($updateEmailCols !== []) {
                DB::table('bamboo_reservations')->where('id', $resId)->update($updateEmailCols);
            }
        }

        $freshRow = DB::table('bamboo_reservations')->where('id', $resId)->first() ?: $r;
        $waPayload = $this->buildReservationWhatsAppConfirmPayload($freshRow, $effectiveTableId);

        $msg = $forceSendEmail
            ? ($emailOk ? $emailNotice : ($emailNotice ?: 'Không gửi được email xác nhận'))
            : ($emailAttempted
                ? "Đã lưu trạng thái giữ bàn! {$emailNotice}"
                : 'Đã cập nhật trạng thái đặt bàn giữ chỗ!');

        return [
            'ok' => true,
            'status_code' => 200,
            'message' => $msg,
            'reservation_id' => $resId,
            'reservation_code' => $r->reservation_code,
            'status' => $newStatus,
            'assigned_table_id' => $effectiveTableId,
            'customer_email' => $hasValidEmail ? $email : null,
            'email_attempted' => $emailAttempted,
            'email_ok' => $emailOk,
            'email_notice' => $emailNotice,
            'email_status' => $emailStatusText,
            'whatsapp' => $waPayload,
        ];
    }

    /**
     * Build localized subject line for guest booking request / deposit email.
     */
    public function buildCustomerReservationEmailSubject(array $data, string $locale = 'en'): string
    {
        $resCode = $data['reservation_code'] ?? '';
        $resTime = $data['reservation_time'] ?? '';
        $resDate = $data['reservation_date'] ?? '';
        $supportedLocales = ['en', 'vi', 'ru', 'de', 'ja', 'ko', 'fr', 'zh'];
        $locale = in_array(strtolower(trim($locale)), $supportedLocales, true) ? strtolower(trim($locale)) : 'en';

        $isDepositRequired = !empty($data['deposit_required']) && (float) ($data['deposit_amount'] ?? 0) > 0;
        if ($isDepositRequired) {
            $effectiveLocale = ($locale === 'vi') ? 'vi' : 'en';
            $shortDate = $this->formatReservationDateByLocale((string) $resDate, $effectiveLocale, true);
            $fmtDep = EventDepositService::formatVnd((float) $data['deposit_amount']);
            return ($effectiveLocale === 'vi')
                ? "Bamboo Restaurant Phú Quốc: Yêu cầu đặt bàn #{$resCode} — Chờ cọc {$fmtDep} ({$resTime}, {$shortDate})"
                : "Bamboo Restaurant Phu Quoc: Reservation Request #{$resCode} — Deposit Required {$fmtDep} ({$resTime}, {$shortDate})";
        }

        $shortDate = $this->formatReservationDateByLocale((string) $resDate, $locale, true);
        $subjects = [
            'en' => "Bamboo Restaurant – Booking request received #{$resCode} ({$resTime}, {$shortDate})",
            'vi' => "Bamboo Restaurant – Đã nhận yêu cầu đặt bàn #{$resCode} ({$resTime}, {$shortDate})",
            'ru' => "Bamboo Restaurant – Запрос на бронирование получен #{$resCode} ({$resTime}, {$shortDate})",
            'de' => "Bamboo Restaurant – Reservierungsanfrage erhalten #{$resCode} ({$resTime}, {$shortDate})",
            'ja' => "Bamboo Restaurant – ご予約リクエストを受け付けました #{$resCode} ({$shortDate} {$resTime})",
            'ko' => "Bamboo Restaurant – 예약 요청이 접수되었습니다 #{$resCode} ({$shortDate} {$resTime})",
            'fr' => "Bamboo Restaurant – Demande de réservation reçue #{$resCode} ({$resTime}, {$shortDate})",
            'zh' => "Bamboo Restaurant – 已收到订座申请 #{$resCode} ({$shortDate} {$resTime})",
        ];

        return $subjects[$locale] ?? $subjects['en'];
    }

    /**
     * Intelligently detect customer language from phone prefix or notes.
     * Supported: vi, en, ru, de, ja, ko, fr.
     */
    public function detectCustomerLocale(string $phone, string $notes = ''): string
    {
        $cleanPhone = preg_replace('/[^\d\+]/', '', $phone);
        if (str_starts_with($cleanPhone, '+7') || str_starts_with($cleanPhone, '89') || str_starts_with($cleanPhone, '007')) {
            return 'ru';
        }
        if (str_starts_with($cleanPhone, '+49') || str_starts_with($cleanPhone, '0049')) {
            return 'de';
        }
        if (str_starts_with($cleanPhone, '+81') || str_starts_with($cleanPhone, '0081')) {
            return 'ja';
        }
        if (str_starts_with($cleanPhone, '+82') || str_starts_with($cleanPhone, '0082')) {
            return 'ko';
        }
        if (str_starts_with($cleanPhone, '+33') || str_starts_with($cleanPhone, '0033')) {
            return 'fr';
        }
        if (str_starts_with($cleanPhone, '+84') || (str_starts_with($cleanPhone, '0') && strlen($cleanPhone) === 10)) {
            return 'vi';
        }
        return 'en';
    }

    /**
     * Send Warm HTML Thank-You & Google Maps Review Email to a Guest after dining at Bamboo Restaurant.
     * Automatically adapts content, subject and greetings to the customer's native language.
     * Supported locales: vi, en, ru, de, ja, ko, fr.
     */
    public function sendCustomerThankYouEmail(string $customerEmail, array $data, string $locale = 'en'): array
    {
        $resCode = $data['reservation_code'] ?? '';
        $resTime = $data['reservation_time'] ?? '';
        $resDate = $data['reservation_date'] ?? '';

        $subjects = [
            'vi' => "🎋 Lời Cảm Ơn Chân Thành từ Bamboo Restaurant Phú Quốc - Rất Hân Hạnh Được Phục Vụ Quý Khách!",
            'en' => "🎋 Warm Thanks from Bamboo Restaurant Phu Quoc - It Was a Pleasure Hosting You!",
            'ru' => "🎋 Искренняя благодарность от Bamboo Restaurant Phu Quoc - Рады были видеть вас!",
            'de' => "🎋 Herzlichen Dank vom Bamboo Restaurant Phu Quoc - Schön, dass Sie unser Gast waren!",
            'ja' => "🎋 Bamboo Restaurant Phu Quoc より心よりの感謝を込めて - ご来店誠にありがとうございました",
            'ko' => "🎋 푸꾸옥 밤부 레스토랑에서 드리는 감사의 인사 - 찾아주셔서 진심으로 감사드립니다!",
            'fr' => "🎋 Remerciements chaleureux de Bamboo Restaurant Phu Quoc - Ce fut un plaisir de vous accueillir !",
            'zh' => "🎋 富国岛 Bamboo 餐厅感谢您的光临与惠顾！",
        ];
        $subject = $subjects[$locale] ?? $subjects['en'];
        $fromName = ($locale === 'vi') ? 'Bamboo Restaurant Phú Quốc' : 'Bamboo Restaurant Phu Quoc';

        $html = $this->buildCustomerThankYouEmailHtml($data, $locale);
        $plainText = $this->buildCustomerThankYouEmailPlainText($data, $locale);

        return $this->executeSendEmail(
            $customerEmail,
            $subject,
            $html,
            'bamboorestaurant.vn@gmail.com',
            $fromName,
            $plainText,
            $resCode
        );
    }

    /**
     * Build Vietnamese subject line for staff reservation notification.
     */
    public function buildStaffReservationEmailSubject(array $data): string
    {
        $ctx = $this->prepareStaffReservationEmailContext($data);
        $depositPrefix = (!empty($data['deposit_required']) && (float) ($data['deposit_amount'] ?? 0) > 0)
            ? '[CHỜ CỌC ' . EventDepositService::formatVnd((float) $data['deposit_amount']) . '] '
            : '';

        $festiveTag = $ctx['isFestive'] ? 'LỄ HỘI · ' : '';
        $shortDateTime = trim($ctx['resTime'] . ' ' . $ctx['shortDayMonthVi']);
        $foodTag = $ctx['hasPreorderItems'] ? ' – CÓ ĐẶT MÓN' : '';
        $decorTag = $ctx['hasDecor'] ? ' – CÓ TRANG TRÍ' : '';

        return "{$depositPrefix}[ĐẶT BÀN MỚI] {$festiveTag}#{$ctx['resCode']} – {$shortDateTime} – {$ctx['guests']} khách – {$ctx['zoneShort']}{$foodTag}{$decorTag}";
    }

    /**
     * Send HTML Alert Email to restaurant staff / reception when a new reservation is received.
     */
    public function sendStaffReservationNotification(string $recipientEmail, array $data): array
    {
        $subject = $this->buildStaffReservationEmailSubject($data);
        $html = $this->buildStaffReservationEmailHtml($data);
        return $this->executeSendEmail(
            $recipientEmail,
            $subject,
            $html,
            !empty($data['customer_email']) ? $data['customer_email'] : 'bamboorestaurant.vn@gmail.com',
            $data['customer_name'] ?? 'Khách Hàng',
            null,
            $data['reservation_code'] ?? null
        );
    }

    /**
     * Backward-compatible alias for staff notification.
     */
    protected function sendReservationEmailNotification(string $recipientEmail, array $data): array
    {
        return $this->sendStaffReservationNotification($recipientEmail, $data);
    }

    /**
     * Core SMTP dispatcher with Gmail SMTP, multipart/alternative MIME, anti-spam headers, and automatic multi-tier fallback.
     */
    protected function executeSendEmail(
        string $recipientEmail,
        string $subject,
        string $html,
        ?string $replyToEmail = null,
        ?string $replyToName = null,
        ?string $plainText = null,
        ?string $resCode = null
    ): array {
        $cms = $this->getCmsSettings();
        $smtpHost = trim((string) ($cms['smtp_host'] ?? 'smtp.gmail.com'));
        $smtpPort = (int) ($cms['smtp_port'] ?? 587);
        $smtpUser = trim((string) ($cms['smtp_username'] ?? 'bamboorestaurant.vn@gmail.com'));
        $smtpPass = trim((string) ($cms['smtp_password'] ?? env('MAIL_PASSWORD', '')));
        $smtpEnc  = trim((string) ($cms['smtp_encryption'] ?? 'tls'));

        $fromAddress = filter_var($smtpUser, FILTER_VALIDATE_EMAIL) ? $smtpUser : 'bamboorestaurant.vn@gmail.com';
        $fromName = 'Bamboo Restaurant Phu Quoc';

        $status = 'sent_smtp';
        $errorDetail = null;

        $buildMessageCallback = function ($message) use ($recipientEmail, $subject, $fromAddress, $fromName, $replyToEmail, $replyToName, $html, $plainText, $resCode) {
            $message->from($fromAddress, $fromName)
                ->to($recipientEmail)
                ->subject($subject)
                ->html($html);

            if (!empty($plainText)) {
                $message->text($plainText);
            }

            if (!empty($replyToEmail) && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
                $message->replyTo($replyToEmail, $replyToName ?: $replyToEmail);
            }

            // High deliverability transactional anti-spam headers:
            try {
                $headers = $message->getHeaders();
                $headers->addTextHeader('Auto-Submitted', 'auto-generated');
                $headers->addTextHeader('X-Auto-Response-Suppress', 'All');
                $headers->addTextHeader('Precedence', 'bulk');
                $headers->addTextHeader('X-Mailer', 'BambooRestaurantMailer/2.0');
                if (!empty($resCode)) {
                    $headers->addTextHeader('X-Entity-Ref-ID', $resCode);
                }
            } catch (\Throwable $th) {
                // Ignore if header manipulation fails
            }
        };

        // Tier 1: Try configured SMTP (e.g. smtp.gmail.com:587 with TLS)
        try {
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.transport' => 'smtp',
                'mail.mailers.smtp.host' => $smtpHost,
                'mail.mailers.smtp.port' => $smtpPort ?: 587,
                'mail.mailers.smtp.encryption' => ($smtpEnc === 'none' || $smtpEnc === '') ? null : $smtpEnc,
                'mail.mailers.smtp.username' => $smtpUser,
                'mail.mailers.smtp.password' => $smtpPass,
                'mail.mailers.smtp.timeout' => 15,
                'mail.from.address' => $fromAddress,
                'mail.from.name' => $fromName,
            ]);
            app('mail.manager')->purge('smtp');

            Mail::send([], [], $buildMessageCallback);
            $status = 'sent_smtp (' . $fromAddress . ':' . $smtpPort . ')';
        } catch (\Throwable $e) {
            $errorDetail = $e->getMessage();

            // Tier 2: If port 587 failed, try port 465 SSL
            if ($smtpPort != 465) {
                try {
                    config([
                        'mail.mailers.smtp.port' => 465,
                        'mail.mailers.smtp.encryption' => 'ssl',
                    ]);
                    app('mail.manager')->purge('smtp');

                    Mail::send([], [], $buildMessageCallback);
                    $status = 'sent_smtp_ssl_465 (' . $fromAddress . ')';
                    $errorDetail = null;
                } catch (\Throwable $e2) {
                    $errorDetail = $e2->getMessage();
                }
            }

            // Tier 3: Local hosting port 25 relay if on Linux/cPanel
            if ($errorDetail !== null && PHP_OS_FAMILY !== 'Windows') {
                try {
                    config([
                        'mail.mailers.smtp.host' => '127.0.0.1',
                        'mail.mailers.smtp.port' => 25,
                        'mail.mailers.smtp.encryption' => null,
                        'mail.mailers.smtp.username' => 'booking@bamboorestaurant.vn',
                        'mail.mailers.smtp.password' => env('MAIL_RELAY_PASSWORD', ''),
                        'mail.from.address' => 'booking@bamboorestaurant.vn',
                        'mail.from.name' => $fromName,
                    ]);
                    app('mail.manager')->purge('smtp');

                    Mail::send([], [], $buildMessageCallback);
                    $status = 'sent_local_smtp_relay';
                    $errorDetail = null;
                } catch (\Throwable $e3) {
                    $errorDetail = $e3->getMessage();
                }
            }
        }

        return [
            'ok' => $errorDetail === null,
            'recipient' => $recipientEmail,
            'from' => $fromAddress,
            'status' => $status,
            'error' => $errorDetail,
        ];
    }

    /**
     * Build luxurious, mobile-responsive HTML Email template for Guest Confirmation.
     * Full language support: English (Default) or Vietnamese based on guest selection.
     */
    /**
     * Format YYYY-MM-DD reservation date cleanly in the guest's language.
     */
    protected function formatReservationDateByLocale(string $dateYmd, string $locale = 'en', bool $short = false): string
    {
        $clean = trim($dateYmd);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $clean)) {
            return $clean;
        }

        try {
            $c = \Carbon\Carbon::createFromFormat('Y-m-d', $clean, 'Asia/Ho_Chi_Minh');
        } catch (\Throwable $e) {
            return $clean;
        }

        $w = (int) $c->dayOfWeek; // 0 (Sun) .. 6 (Sat)
        $m = (int) $c->month;     // 1 .. 12
        $d = (int) $c->day;
        $y = $c->format('Y');

        if ($short) {
            return match ($locale) {
                'vi' => $c->format('d/m/Y'),
                'ru', 'de' => $c->format('d.m.Y'),
                'fr' => $d . ' ' . (['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][$m] ?? $c->format('m')) . ' ' . $y,
                'ja', 'zh' => "{$y}年{$m}月{$d}日",
                'ko' => "{$y}년 {$m}월 {$d}일",
                default => $c->format('j M Y'),
            };
        }

        return match ($locale) {
            'vi' => (['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'][$w] ?? '') . ', ' . $c->format('d/m/Y'),
            'ru' => (['Воскресенье', 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота'][$w] ?? '') . ', ' . $c->format('d.m.Y'),
            'de' => (['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'][$w] ?? '') . ', ' . $c->format('d.m.Y'),
            'fr' => (['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'][$w] ?? '') . ', ' . $d . ' ' . (['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][$m] ?? $c->format('m')) . ' ' . $y,
            'ja' => "{$y}年{$m}月{$d}日（" . (['日', '月', '火', '水', '木', '金', '土'][$w] ?? '') . '）',
            'ko' => "{$y}년 {$m}월 {$d}일 (" . (['일', '월', '화', '수', '목', '금', '토'][$w] ?? '') . ')',
            'zh' => "{$y}年{$m}月{$d}日（" . (['周日', '周一', '周二', '周三', '周四', '周五', '周六'][$w] ?? '') . '）',
            default => $c->format('l, j M Y'),
        };
    }

    /**
     * Extract only the guest-authored note from special_request, stripping internal POS/staff lines.
     */
    protected function extractGuestSpecialRequest(string $rawNote, bool $hasGuestSummary): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($rawNote));
        if ($normalized === '') {
            return '';
        }

        if ($hasGuestSummary) {
            // When guest_summary is present (AG-029d), never display raw internal POS note;
            // only keep the explicit "Ghi chú khách:" section if provided.
            if (preg_match('/(?:^|\n)\s*Ghi chú khách\s*:\s*(.*)$/uis', $normalized, $matches)) {
                $candidate = trim((string) ($matches[1] ?? ''));
                $lines = preg_split("/\n/", $candidate) ?: [];
                $kept = [];
                foreach ($lines as $line) {
                    $t = trim($line);
                    if ($t === '') {
                        continue;
                    }
                    if (preg_match('/^(?:\[LỄ HỘI|NL\s*:|TE[\s:(]|Ngôn ngữ(\s+khách)?\s*:|Set\s*:|Món\s*:|Trang trí\s*:|Tạm tính\s*:|Cọc\s*:)/ui', $t)) {
                        break;
                    }
                    $kept[] = $t;
                }
                return implode("\n", $kept);
            }

            // If no internal markers appear at all, treat short plain text as a direct guest note.
            if (!preg_match('/(?:\[LỄ HỘI|^\s*(?:NL|TE|Set|Món|Trang trí|Tạm tính|Cọc|Ngôn ngữ(?:\s+khách)?)\b)/imu', $normalized)) {
                return $normalized;
            }

            return '';
        }

        // Legacy / non-summary path: keep guest note but strip all internal POS metadata & dish lines.
        $lines = preg_split("/\n/", $normalized) ?: [];
        $kept = [];
        foreach ($lines as $line) {
            $t = trim($line);
            if ($t === '') {
                continue;
            }
            if (preg_match('/^(?:\[LỄ HỘI|NL\s*:|TE[\s:(]|Ngôn ngữ(\s+khách)?\s*:|Set\s*:|Món(?:\s+đặt trước)?\s*:|Trang trí(?:\s+bàn)?\s*:|Tạm tính\s*:|Tổng tạm tính\s*:|Cọc\s*:)/ui', $t)) {
                continue;
            }
            if (preg_match('/^Ghi chú khách\s*:\s*(.*)$/ui', $t, $m)) {
                $t = trim((string) ($m[1] ?? ''));
                if ($t === '') {
                    continue;
                }
            }
            $kept[] = $t;
        }

        return implode("\n", $kept);
    }

    /**
     * Determine whether a reservation is for a festive evening (even when event deposits are disabled).
     */
    protected function isFestiveReservationEmail(array $data, array $cms): bool
    {
        $date = trim((string) ($data['reservation_date'] ?? ''));
        $time = substr(trim((string) ($data['reservation_time'] ?? '')), 0, 5);
        if ($date === '' || !preg_match('/^\d{2}:\d{2}$/', $time)) {
            return false;
        }
        try {
            $mmDd = \Carbon\Carbon::parse($date, 'Asia/Ho_Chi_Minh')->format('m-d');
        } catch (\Throwable $e) {
            return false;
        }
        if (!in_array($mmDd, ['12-24', '12-25', '12-31', '01-01'], true)) {
            return false;
        }

        return $time >= '17:00' && $time <= '22:00';
    }

    /**
     * Resolve localized address, opening hours, contact links from CMS settings with FACTS fallbacks.
     *
     * @return array<string, string>
     */
    protected function resolveCustomerEmailCmsInfo(string $locale, array $cms): array
    {
        $addressFallbacks = [
            'vi' => 'Tổ 5, Khu phố Ông Lang, Cửa Dương, Đặc khu Phú Quốc, tỉnh An Giang (khu vực Dinh Bà – Bãi biển Ông Lang)',
            'en' => 'Group 5, Ong Lang Quarter, Cua Duong, Phu Quoc Special Zone, An Giang Province, Vietnam (Dinh Ba – Ong Lang Beach area)',
            'ru' => 'Группа 5, квартал Онг Ланг, Куа Зыонг, особая зона Фукуок, провинция Анзянг, Вьетнам (район Динь Ба – пляж Онг Ланг)',
            'de' => 'Gruppe 5, Viertel Ong Lang, Cua Duong, Sonderzone Phu Quoc, Provinz An Giang, Vietnam (Bereich Dinh Ba – Ong Lang Beach)',
            'ja' => 'ベトナム・アンザン省フーコック特区 クアズオン オンラン地区 第5組（ディンバ・オンランビーチ周辺）',
            'ko' => '베트남 안장성 푸꾸옥 특구 끄어즈엉 옹랑 구역 5조 (딘바 – 옹랑 비치 인근)',
            'fr' => 'Groupe 5, Quartier d’Ong Lang, Cua Duong, Zone spéciale de Phu Quoc, Province d’An Giang, Vietnam (secteur Dinh Ba – plage d’Ong Lang)',
            'zh' => '越南安江省富国特区 Cua Duong 翁郎区 第5组（Dinh Ba – 翁郎海滩一带）',
        ];
        $hoursFallbacks = [
            'vi' => '09:00 – 23:00 (Mở cửa hàng ngày)',
            'en' => '9:00 AM – 11:00 PM (Open Daily)',
            'ru' => '09:00 – 23:00 (Ежедневно)',
            'de' => '09:00 – 23:00 Uhr (Täglich geöffnet)',
            'ja' => '09:00 – 23:00（毎日営業）',
            'ko' => '09:00 - 23:00 (매일 영업)',
            'fr' => '09h00 – 23h00 (Ouvert tous les jours)',
            'zh' => '09:00 – 23:00（每日营业）',
        ];

        $rawAddress = trim((string) ($cms["restaurant_address_{$locale}"] ?? ''));
        if ($rawAddress === '' || str_contains($rawAddress, 'Kiên Giang') || str_contains($rawAddress, 'Kien Giang') || str_contains($rawAddress, 'Кьензянг') || str_contains($rawAddress, 'キエンザン') || str_contains($rawAddress, '끼엔장')) {
            $address = $addressFallbacks[$locale] ?? $addressFallbacks['en'];
        } else {
            $address = $rawAddress;
        }

        $rawHours = trim((string) ($cms["open_hours_{$locale}"] ?? ''));
        if ($rawHours === '' || str_contains($rawHours, '10:00') || str_contains($rawHours, '10h00')) {
            $hours = $hoursFallbacks[$locale] ?? $hoursFallbacks['en'];
        } else {
            $hours = $rawHours;
        }

        $phone = trim((string) ($cms['restaurant_phone'] ?? '')) ?: '+84 989 259 626';
        $whatsapp = trim((string) ($cms['restaurant_whatsapp'] ?? '')) ?: '+84 989 259 626';
        $zaloRaw = trim((string) ($cms['restaurant_zalo'] ?? '')) ?: '0989 259 626';
        $zaloDigits = preg_replace('/[^0-9]/', '', $zaloRaw) ?: '0989259626';
        if (str_starts_with($zaloDigits, '84') && strlen($zaloDigits) === 11) {
            $zaloDigits = '0' . substr($zaloDigits, 2);
        }
        $zaloDisplay = ($zaloDigits === '0989259626') ? '0989 259 626' : $zaloRaw;
        $waDigits = preg_replace('/[^0-9]/', '', $whatsapp) ?: '84989259626';
        if (str_starts_with($waDigits, '0')) {
            $waDigits = '84' . substr($waDigits, 1);
        }
        $telHref = '+' . ltrim((string) (preg_replace('/[^0-9]/', '', $phone) ?: '84989259626'), '+');
        if (str_starts_with($telHref, '+0')) {
            $telHref = '+84' . substr($telHref, 2);
        }
        $email = trim((string) ($cms['restaurant_email'] ?? '')) ?: 'bamboorestaurant.vn@gmail.com';
        $mapsUrl = trim((string) ($cms['google_maps_directions_url'] ?? '')) ?: 'https://maps.app.goo.gl/RZxp8UF62TWE6ovq9';
        $zaloUrl = trim((string) ($cms['zalo_link'] ?? '')) ?: "https://zalo.me/{$zaloDigits}";

        return [
            'address' => $address,
            'hours' => $hours,
            'phone' => $phone,
            'tel_href' => $telHref,
            'whatsapp' => $whatsapp,
            'whatsapp_url' => "https://wa.me/{$waDigits}",
            'zalo_display' => $zaloDisplay,
            'zalo_url' => $zaloUrl,
            'email' => $email,
            'maps_url' => $mapsUrl,
        ];
    }

    /**
     * Normalize optional structured preorder JSON payload from website (AG-029d).
     * Handles missing/malformed inputs safely by returning null.
     *
     * @return ?array<string, mixed>
     */
    protected function normalizePreorderPayload(mixed $raw): ?array
    {
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return null;
            }
            $decoded = json_decode($trimmed, true);
            $arr = is_array($decoded) ? $decoded : null;
        } elseif (is_array($raw)) {
            $arr = $raw;
        } else {
            return null;
        }

        if ($arr === null || $arr === []) {
            return null;
        }

        $evening = mb_substr(trim((string) ($arr['evening'] ?? '')), 0, 120);
        $adults = isset($arr['adults']) && is_numeric($arr['adults']) ? max(1, min(100, (int) $arr['adults'])) : null;
        $kids = isset($arr['kids']) && is_numeric($arr['kids']) ? max(0, min(100, (int) $arr['kids'])) : null;

        $menuLookup = [];
        $rawItems = is_array($arr['items'] ?? null) ? $arr['items'] : [];
        $ids = [];
        foreach ($rawItems as $it) {
            if (is_array($it) && isset($it['id']) && is_numeric($it['id'])) {
                $ids[] = (int) $it['id'];
            }
        }
        $ids = array_values(array_unique(array_filter($ids, fn ($id) => $id > 0)));
        if ($ids !== []) {
            try {
                if (Schema::hasTable('menus')) {
                    $rows = DB::table('menus')
                        ->whereIn('menu_id', $ids)
                        ->select('menu_id', 'menu_name', 'menu_name_vi', 'menu_price')
                        ->get();
                    foreach ($rows as $row) {
                        $menuLookup[(int) $row->menu_id] = $row;
                    }
                }
            } catch (\Throwable $e) {
                $menuLookup = [];
            }
        }

        $items = [];
        $computedSum = 0;
        foreach (array_slice($rawItems, 0, 50) as $it) {
            if (!is_array($it)) {
                continue;
            }
            $id = isset($it['id']) && is_numeric($it['id']) ? (int) $it['id'] : null;
            $dbMenu = ($id !== null && isset($menuLookup[$id])) ? $menuLookup[$id] : null;
            $clientName = mb_substr(trim((string) ($it['name'] ?? '')), 0, 160);

            if ($dbMenu !== null) {
                // Server DB is authoritative for Vietnamese dish name, English fallback name, and unit price.
                $dbNameVi = mb_substr(trim((string) ($dbMenu->menu_name_vi ?: ($dbMenu->menu_name ?? ''))), 0, 160);
                $dbNameEn = mb_substr(trim((string) ($dbMenu->menu_name ?? '')), 0, 160);
                $nameVi = $dbNameVi !== '' ? $dbNameVi : ($dbNameEn !== '' ? $dbNameEn : $clientName);
                $nameEn = $dbNameEn;
                $rawPrice = $dbMenu->menu_price ?? 0;
            } else {
                $nameVi = mb_substr(trim((string) ($it['name_vi'] ?? '')), 0, 160);
                $nameEn = '';
                // Never trust browser-submitted unit_price when dish is missing from DB menus.
                $rawPrice = null;
            }

            if ($nameVi === '' && $clientName === '' && $nameEn === '') {
                continue;
            }
            $qty = max(1, min(99, (int) ($it['qty'] ?? 1)));
            $unitPrice = (is_numeric($rawPrice) && (float) $rawPrice > 0) ? (int) round((float) $rawPrice) : null;
            if ($unitPrice !== null) {
                $computedSum += ($unitPrice * $qty);
            }
            $items[] = [
                'id' => $id,
                'name_vi' => $nameVi !== '' ? $nameVi : ($nameEn !== '' ? $nameEn : $clientName),
                'name_en' => $nameEn,
                'name' => $clientName,
                'qty' => $qty,
                'unit_price' => $unitPrice,
            ];
        }

        $rawDecor = $arr['decor'] ?? false;
        $decorEnabled = false;
        $decorPrice = 490000;
        $decorLabel = '';
        if (is_bool($rawDecor)) {
            $decorEnabled = $rawDecor;
        } elseif (is_numeric($rawDecor) && (float) $rawDecor > 0) {
            $decorEnabled = true;
        } elseif (is_array($rawDecor)) {
            $decorEnabled = array_key_exists('enabled', $rawDecor) ? (bool) $rawDecor['enabled'] : true;
            $decorLabel = mb_substr(trim((string) ($rawDecor['label'] ?? ($rawDecor['name'] ?? ''))), 0, 160);
        } elseif (is_string($rawDecor) && trim($rawDecor) !== '' && !in_array(strtolower(trim($rawDecor)), ['0', 'false', 'no', 'none'], true)) {
            $decorEnabled = true;
            $decorLabel = mb_substr(trim($rawDecor), 0, 160);
        }

        if ($decorEnabled) {
            $computedSum += $decorPrice;
        }

        $total = $computedSum;

        if ($evening === '' && $adults === null && $kids === null && $items === [] && !$decorEnabled && $total === 0) {
            return null;
        }

        return [
            'evening' => $evening !== '' ? $evening : null,
            'adults' => $adults,
            'kids' => $kids,
            'items' => $items,
            'decor' => [
                'enabled' => $decorEnabled,
                'price' => $decorEnabled ? $decorPrice : 0,
                'label' => $decorLabel !== '' ? $decorLabel : null,
            ],
            'total' => $total,
        ];
    }

    /**
     * Format VND integer amount cleanly according to locale conventions.
     */
    protected function formatVndByLocale(int|float $amount, string $locale = 'en'): string
    {
        $rounded = max(0, (int) round((float) $amount));
        $fmt = match ($locale) {
            'vi' => ['sep' => '.', 'suffix' => ' đ'],
            'fr' => ['sep' => ' ', 'suffix' => ' ₫'],
            'de' => ['sep' => '.', 'suffix' => ' ₫'],
            'ru' => ['sep' => ' ', 'suffix' => ' ₫'],
            'ko' => ['sep' => ',', 'suffix' => '동'],
            'ja' => ['sep' => ',', 'suffix' => 'ドン'],
            'zh' => ['sep' => ',', 'suffix' => '越南盾'],
            default => ['sep' => ',', 'suffix' => '₫'],
        };

        return number_format($rounded, 0, '.', $fmt['sep']) . $fmt['suffix'];
    }

    /**
     * Format total guest count with optional adults/kids breakdown strictly in target language.
     */
    protected function formatGuestCountByLocale(int $guests, ?int $adults, ?int $kids, string $locale, bool $showBreakdown): string
    {
        $g = max(1, $guests);
        if (!$showBreakdown || $adults === null) {
            return match ($locale) {
                'vi' => "{$g} khách",
                'ru' => $this->pluralRu($g, 'гость', 'гостя', 'гостей'),
                'de' => $g === 1 ? '1 Person' : "{$g} Personen",
                'fr' => $g === 1 ? '1 personne' : "{$g} personnes",
                'ja' => "{$g}名",
                'ko' => "{$g}명",
                'zh' => "{$g}位",
                default => $g === 1 ? '1 guest' : "{$g} guests",
            };
        }

        $a = max(1, $adults);
        $k = max(0, (int) ($kids ?? 0));

        return match ($locale) {
            'vi' => $k > 0 ? "{$g} khách ({$a} người lớn, {$k} trẻ em)" : "{$g} khách ({$a} người lớn)",
            'ru' => $this->pluralRu($g, 'гость', 'гостя', 'гостей')
                . ($k > 0 ? " ({$a} взр., {$k} дет.)" : " ({$a} взр.)"),
            'de' => ($g === 1 ? '1 Person' : "{$g} Personen")
                . ($k > 0
                    ? " ({$a} " . ($a === 1 ? 'Erwachsener' : 'Erwachsene') . ", {$k} " . ($k === 1 ? 'Kind' : 'Kinder') . ')'
                    : " ({$a} " . ($a === 1 ? 'Erwachsener' : 'Erwachsene') . ')'),
            'fr' => ($g === 1 ? '1 personne' : "{$g} personnes")
                . ($k > 0
                    ? " ({$a} " . ($a === 1 ? 'adulte' : 'adultes') . ", {$k} " . ($k === 1 ? 'enfant' : 'enfants') . ')'
                    : " ({$a} " . ($a === 1 ? 'adulte' : 'adultes') . ')'),
            'ja' => $k > 0 ? "{$g}名（大人{$a}名・お子様{$k}名）" : "{$g}名（大人{$a}名）",
            'ko' => $k > 0 ? "{$g}명 (성인 {$a}, 어린이 {$k})" : "{$g}명 (성인 {$a})",
            'zh' => $k > 0 ? "{$g}位（成人{$a}位，儿童{$k}位）" : "{$g}位（成人{$a}位）",
            default => ($g === 1 ? '1 guest' : "{$g} guests")
                . ($k > 0
                    ? " ({$a} " . ($a === 1 ? 'adult' : 'adults') . ", {$k} " . ($k === 1 ? 'child' : 'children') . ')'
                    : " ({$a} " . ($a === 1 ? 'adult' : 'adults') . ')'),
        };
    }

    protected function pluralRu(int $n, string $one, string $few, string $many): string
    {
        $m100 = $n % 100;
        $m10 = $n % 10;
        $word = ($m100 >= 11 && $m100 <= 14) ? $many : match ($m10) {
            1 => $one,
            2, 3, 4 => $few,
            default => $many,
        };
        return "{$n} {$word}";
    }

    /**
     * Resolve localized seating zone label cleanly (never leaking another language).
     */
    protected function resolveZoneLabelByLocale(array $data, string $locale): string
    {
        $rawZone = strtolower(trim((string) ($data['preferred_zone'] ?? '')));
        if ($rawZone === '') {
            $rawLbl = mb_strtolower((string) ($data['preferred_zone_label'] ?? ''), 'UTF-8');
            if ($rawLbl !== '') {
                $rawZone = (str_contains($rawLbl, 'indoor') || str_contains($rawLbl, 'nhà') || str_contains($rawLbl, 'зал') || str_contains($rawLbl, 'salle') || str_contains($rawLbl, 'bambus') || str_contains($rawLbl, '실내') || str_contains($rawLbl, '屋内') || str_contains($rawLbl, '室内'))
                    ? 'indoor'
                    : 'beach';
            }
        }

        if (in_array($rawZone, ['beach', 'indoor'], true)) {
            $map = [
                'vi' => ['beach' => 'Khu Bãi Cát Ngoài Trời (Bàn 11 – 30)', 'indoor' => 'Khu Nhà Tre & Đèn Lồng (Bàn 01 – 10)'],
                'en' => ['beach' => 'Sunset Beach Sand Area (Tables 11 – 30)', 'indoor' => 'Cozy Indoor Bamboo Hall (Tables 01 – 10)'],
                'ru' => ['beach' => 'Песчаный пляж на закате (Столы 11 – 30)', 'indoor' => 'Уютный бамбуковый зал (Столы 01 – 10)'],
                'de' => ['beach' => 'Strandbereich im Sand (Tische 11 – 30)', 'indoor' => 'Gemütlicher Bambussaal (Tische 01 – 10)'],
                'ja' => ['beach' => '砂浜ビーチ席（テーブル 11 – 30）', 'indoor' => '屋内竹ランタン席（テーブル 01 – 10）'],
                'ko' => ['beach' => '해변 모래사장 구역 (테이블 11 – 30)', 'indoor' => '실내 대나무 홀 (테이블 01 – 10)'],
                'fr' => ['beach' => 'Espace Plage sur le Sable (Tables 11 – 30)', 'indoor' => 'Salle Intérieure en Bambou (Tables 01 – 10)'],
                'zh' => ['beach' => '沙滩海景用餐区（11 – 30 号桌）', 'indoor' => '竹林灯笼室内厅（01 – 10 号桌）'],
            ];
            return $map[$locale][$rawZone] ?? $map['en'][$rawZone];
        }

        return (string) ($data['preferred_zone_label'] ?? 'Sunset Beach Sand Area (Tables 11 – 30)');
    }

    /**
     * Resolve localized festive evening name + 17:00-22:00 window.
     */
    protected function resolveFestiveEveningLabel(string $dateYmd, ?string $rawEvening, string $locale): string
    {
        $known = [
            '2026-12-24' => [
                'vi' => 'Đêm Giáng Sinh 24/12 (17:00–22:00)',
                'en' => 'Christmas Eve, 24 Dec (17:00–22:00)',
                'ru' => 'Сочельник, 24 дек (17:00–22:00)',
                'de' => 'Heiligabend, 24. Dez (17:00–22:00)',
                'fr' => 'Réveillon de Noël, 24 déc (17:00–22:00)',
                'ja' => 'クリスマスイブ 12/24（17:00–22:00）',
                'ko' => '크리스마스 이브 12/24 (17:00–22:00)',
                'zh' => '平安夜 12/24（17:00–22:00）',
            ],
            '2026-12-25' => [
                'vi' => 'Lễ Giáng Sinh 25/12 (17:00–22:00)',
                'en' => 'Christmas Day, 25 Dec (17:00–22:00)',
                'ru' => 'Рождество, 25 дек (17:00–22:00)',
                'de' => '1. Weihnachtstag, 25. Dez (17:00–22:00)',
                'fr' => 'Jour de Noël, 25 déc (17:00–22:00)',
                'ja' => 'クリスマス 12/25（17:00–22:00）',
                'ko' => '크리스마스 12/25 (17:00–22:00)',
                'zh' => '圣诞夜 12/25（17:00–22:00）',
            ],
            '2026-12-31' => [
                'vi' => 'Đêm Giao Thừa 31/12 (17:00–22:00)',
                'en' => "New Year's Eve, 31 Dec (17:00–22:00)",
                'ru' => 'Новогодний вечер, 31 дек (17:00–22:00)',
                'de' => 'Silvester, 31. Dez (17:00–22:00)',
                'fr' => 'Réveillon du Nouvel An, 31 déc (17:00–22:00)',
                'ja' => '大晦日 12/31（17:00–22:00）',
                'ko' => '새해 전야 12/31 (17:00–22:00)',
                'zh' => '跨年夜 12/31（17:00–22:00）',
            ],
            '2027-01-01' => [
                'vi' => 'Tết Dương Lịch 01/01 (17:00–22:00)',
                'en' => "New Year's Day, 1 Jan (17:00–22:00)",
                'ru' => 'Новый год, 1 янв (17:00–22:00)',
                'de' => 'Neujahr, 1. Jan (17:00–22:00)',
                'fr' => 'Jour de l’An, 1er jan (17:00–22:00)',
                'ja' => '元日 1/1（17:00–22:00）',
                'ko' => '새해 첫날 01/01 (17:00–22:00)',
                'zh' => '元旦夜 01/01（17:00–22:00）',
            ],
        ];

        $cleanDate = trim($dateYmd);
        if (isset($known[$cleanDate])) {
            return $known[$cleanDate][$locale] ?? $known[$cleanDate]['en'];
        }

        if ($rawEvening !== null && trim($rawEvening) !== '' && $locale === 'vi') {
            $t = trim($rawEvening);
            return str_contains($t, '17:00') ? $t : "{$t} (17:00–22:00)";
        }

        $short = $this->formatReservationDateByLocale($cleanDate, $locale, true);
        return match ($locale) {
            'vi' => "Tối lễ hội {$short} (17:00–22:00)",
            'ru' => "Праздничный вечер {$short} (17:00–22:00)",
            'de' => "Festabend {$short} (17:00–22:00)",
            'fr' => "Soirée festive {$short} (17:00–22:00)",
            'ja' => "特別ディナー {$short}（17:00–22:00）",
            'ko' => "특별 디너 {$short} (17:00–22:00)",
            'zh' => "节日夜晚 {$short}（17:00–22:00）",
            default => "Festive Evening {$short} (17:00–22:00)",
        };
    }

    /**
     * Return the festive late/cancel note for 24/12, 25/12, 31/12, or 01/01 (Asia/Ho_Chi_Minh), else empty string.
     */
    protected function getFestiveLateCancelNote(string $dateYmd, string $locale): string
    {
        $cleanDate = trim($dateYmd);
        if ($cleanDate === '') {
            return '';
        }
        try {
            $mmDd = \Carbon\Carbon::parse($cleanDate, 'Asia/Ho_Chi_Minh')->format('m-d');
        } catch (\Throwable $e) {
            return '';
        }
        if (!in_array($mmDd, ['12-24', '12-25', '12-31', '01-01'], true)) {
            return '';
        }

        return match ($locale) {
            'vi' => 'Nếu Quý khách đến trễ hoặc cần hủy bàn, vui lòng nhắn WhatsApp hoặc Zalo cho nhà hàng càng sớm càng tốt để chúng tôi giữ hoặc sắp xếp lại bàn. Tối lễ hội nhà hàng rất đông khách, xin cảm ơn Quý khách đã thông cảm.',
            'fr' => 'Si vous êtes en retard ou devez annuler, merci de nous écrire sur WhatsApp ou Zalo le plus tôt possible afin que nous puissions garder votre table ou ajuster votre réservation. Les soirées festives sont très chargées, merci de votre compréhension.',
            'de' => 'Falls Sie sich verspäten oder absagen müssen, schreiben Sie uns bitte so früh wie möglich per WhatsApp oder Zalo, damit wir Ihren Tisch freihalten oder Ihre Reservierung anpassen können. An den Festabenden ist das Restaurant sehr gut besucht. Vielen Dank für Ihr Verständnis.',
            'ru' => 'Если вы опаздываете или хотите отменить бронь, пожалуйста, как можно скорее напишите нам в WhatsApp или Zalo, чтобы мы могли придержать столик или изменить бронь. В праздничные вечера у нас очень много гостей, спасибо за понимание.',
            'ko' => '늦으시거나 예약을 취소하셔야 하는 경우, 테이블을 유지하거나 예약을 조정해 드릴 수 있도록 가능한 한 빨리 WhatsApp 또는 Zalo로 알려 주세요. 특별 디너 기간에는 손님이 많으니 양해 부탁드립니다.',
            'ja' => 'ご到着が遅れる場合やご予約をキャンセルされる場合は、お席の確保またはご予約の調整のため、できるだけ早くWhatsAppまたはZaloでご連絡ください。特別ディナーの夜は大変混み合いますので、ご理解のほどよろしくお願いいたします。',
            'zh' => '如您将迟到或需要取消预订，请尽早通过WhatsApp或Zalo告知我们，以便为您保留座位或调整预订。节日晚宴期间客人较多，感谢您的理解。',
            default => 'If you are running late or need to cancel, please message us on WhatsApp or Zalo as early as possible so we can hold or rearrange your table. Festive evenings are very busy, so thank you for your understanding.',
        };
    }

    /**
     * Parse structured guest_summary text into tabular rows, decor row, and estimated total.
     *
     * @return array{rows: array<int, array<string, mixed>>, raw_fallback: array<int, string>, decor_price: ?int, total: ?int, has_market_price: bool}
     */
    protected function parseGuestSummaryLines(string $guestSummary): array
    {
        $rows = [];
        $rawFallback = [];
        $decorPrice = null;
        $total = null;
        $hasMarketPrice = false;

        $lines = preg_split("/\n/", str_replace(["\r\n", "\r"], "\n", trim($guestSummary))) ?: [];
        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                continue;
            }
            $cleanLine = ltrim($line, "•-*· \t");
            $cleanLine = trim($cleanLine);
            if ($cleanLine === '') {
                continue;
            }

            // Detect summary total line so it's rendered in bold footer row rather than duplicated as an item row
            if (preg_match('/^(?:Tổng tạm tính|Estimated total|Total estimatif|Vorläufige Summe|Предварительный итог|예상 합계|概算合計|预估总额)\s*[:：]\s*(.+)$/ui', $cleanLine, $tm)) {
                $digits = preg_replace('/[^0-9]/', '', (string) $tm[1]);
                if ($digits !== '') {
                    $total = (int) $digits;
                }
                continue;
            }

            // Pattern A: "Name × qty — amount" or "Name x qty - Thời giá"
            if (preg_match('/^(.+?)\s*[×xX]\s*(\d+)\s*(?:[—–\-:]\s*(.+))?$/u', $cleanLine, $m)) {
                $itemName = trim($m[1]);
                $qty = max(1, (int) $m[2]);
                $pricePart = trim((string) ($m[3] ?? ''));
                $isMarket = $pricePart !== '' && (bool) preg_match('/thời giá|market price|рыноч|tagespreis|marché|時価|시가|时价/ui', $pricePart);
                $isDecorLine = (bool) preg_match('/trang trí|romantic table|table decor|оформлен|декор|tischdekoration|décoration|テーブル装飾|테이블 데코|餐桌布置/ui', $itemName);
                $priceDigits = (!$isMarket && $pricePart !== '') ? preg_replace('/[^0-9]/', '', $pricePart) : '';
                $linePrice = ($priceDigits !== '') ? (int) $priceDigits : null;

                if ($isDecorLine) {
                    $decorPrice = $linePrice ?? 490000;
                    continue;
                }
                if ($isMarket || $linePrice === null) {
                    $hasMarketPrice = true;
                }
                $rows[] = [
                    'name' => $itemName,
                    'qty' => $qty,
                    'line_total' => $linePrice,
                    'is_market_price' => $isMarket || $linePrice === null,
                    'is_decor' => false,
                ];
                continue;
            }

            // Pattern B: "Name — amount" (no qty, e.g. decor row)
            if (preg_match('/^(.+?)\s*[—–]\s*(.+)$/u', $cleanLine, $m2)) {
                $itemName = trim($m2[1]);
                $pricePart = trim($m2[2]);
                $isMarket = (bool) preg_match('/thời giá|market price|рыноч|tagespreis|marché|時価|시가|时价/ui', $pricePart);
                $isDecorLine = (bool) preg_match('/trang trí|romantic table|table decor|оформлен|декор|tischdekoration|décoration|テーブル装飾|테이블 데코|餐桌布置/ui', $itemName);
                $priceDigits = !$isMarket ? preg_replace('/[^0-9]/', '', $pricePart) : '';
                $linePrice = ($priceDigits !== '') ? (int) $priceDigits : null;

                if ($isDecorLine) {
                    $decorPrice = $linePrice ?? 490000;
                    continue;
                }
                if ($isMarket || $linePrice === null) {
                    $hasMarketPrice = true;
                }
                $rows[] = [
                    'name' => $itemName,
                    'qty' => 1,
                    'line_total' => $linePrice,
                    'is_market_price' => $isMarket || $linePrice === null,
                    'is_decor' => false,
                ];
                continue;
            }

            $rawFallback[] = $cleanLine;
        }

        return [
            'rows' => $rows,
            'raw_fallback' => $rawFallback,
            'decor_price' => $decorPrice,
            'total' => $total,
            'has_market_price' => $hasMarketPrice,
        ];
    }

    /**
     * Build unified localized context for both HTML and plain-text guest booking emails (Round 2).
     *
     * @return array<string, mixed>
     */
    protected function prepareCustomerReservationEmailContext(array $data, string $locale = 'en'): array
    {
        $supportedLocales = ['en', 'vi', 'ru', 'de', 'ja', 'ko', 'fr', 'zh'];
        $locale = in_array(strtolower(trim($locale)), $supportedLocales, true) ? strtolower(trim($locale)) : 'en';

        $cms = [];
        if (isset($data['cms']) && is_array($data['cms'])) {
            $cms = $data['cms'];
        } else {
            try {
                $cms = $this->getCmsSettings();
            } catch (\Throwable $e) {
                $cms = [];
            }
        }

        $isDepositRequired = !empty($data['deposit_required']) && (float) ($data['deposit_amount'] ?? 0) > 0;
        $isConfirmedEmail = (($data['email_mode'] ?? '') === 'confirmed');
        if ($isConfirmedEmail) {
            $isDepositRequired = false;
            $effectiveLocale = $locale;
        } else {
            $effectiveLocale = $isDepositRequired ? (($locale === 'vi') ? 'vi' : 'en') : $locale;
        }

        $resCode = (string) ($data['reservation_code'] ?? 'BB-00000');
        $custName = (string) ($data['customer_name'] ?? ($effectiveLocale === 'vi' ? 'Quý Khách' : 'Guest'));
        $custPhone = (string) ($data['customer_phone'] ?? '');
        $rawDate = (string) ($data['reservation_date'] ?? date('Y-m-d'));
        $resTime = (string) ($data['reservation_time'] ?? '18:30');
        $guests = max(1, (int) ($data['guest_count'] ?? 2));

        $preorder = $this->normalizePreorderPayload($data['preorder'] ?? null);
        $adultsExplicit = !empty($data['adults_explicit'])
            || array_key_exists('adults', $data)
            || ($preorder !== null && ($preorder['adults'] !== null || $preorder['kids'] !== null));
        $adults = array_key_exists('adults', $data) && $data['adults'] !== null
            ? max(1, (int) $data['adults'])
            : ($preorder['adults'] ?? null);
        $kids = array_key_exists('kids', $data) && $data['kids'] !== null
            ? max(0, (int) $data['kids'])
            : ($preorder['kids'] ?? 0);

        $zoneLabel = $this->resolveZoneLabelByLocale($data, $effectiveLocale);
        $resDateFormatted = $this->formatReservationDateByLocale($rawDate, $effectiveLocale, false);

        $guestSummary = str_replace(["\r\n", "\r"], "\n", trim((string) ($data['guest_summary'] ?? '')));
        if (mb_strlen($guestSummary) > 1000) {
            $guestSummary = mb_substr($guestSummary, 0, 999) . '…';
        }
        $hasGuestSummary = ($guestSummary !== '');
        $sanitizedSpecialReq = $this->extractGuestSpecialRequest((string) ($data['special_request'] ?? ''), $hasGuestSummary || $preorder !== null);
        $isFestive = $this->isFestiveReservationEmail($data, $cms);
        $festiveEveningLabel = $isFestive
            ? $this->resolveFestiveEveningLabel($rawDate, $preorder['evening'] ?? null, $effectiveLocale)
            : '';

        $cmsInfo = $this->resolveCustomerEmailCmsInfo($effectiveLocale, $cms);
        $custNameHtml = htmlspecialchars($custName, ENT_QUOTES, 'UTF-8');

        $partyValue = $this->formatGuestCountByLocale(
            $guests,
            $adults,
            $kids,
            $effectiveLocale,
            $adultsExplicit || ($kids > 0)
        );

        $dict = [
            'en' => [
                'emailTitle' => 'BOOKING REQUEST RECEIVED',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • PHU QUOC ISLAND',
                'subtitle' => 'WOODFIRE SEAFOOD & SUNSET DINING • ONG LANG BEACH',
                'greetingHtml' => "Dear <strong style='color: #132A1C; font-size: 16px;'>{$custNameHtml}</strong>,",
                'greetingPlain' => "Dear {$custName},",
                'introHtml' => 'Thank you for choosing <strong>Bamboo Restaurant Phu Quoc</strong>. We have received your booking request below. Our staff will contact you on WhatsApp or by phone within 2 hours (9:00–21:00) to confirm your table.',
                'introPlain' => 'Thank you for choosing Bamboo Restaurant Phu Quoc. We have received your booking request below. Our staff will contact you on WhatsApp or by phone within 2 hours (9:00–21:00) to confirm your table.',
                'codeLabel' => 'BOOKING REQUEST CODE',
                'statusBadge' => "REQUEST RECEIVED – WE'LL CONFIRM WITHIN 2 HOURS",
                'sectionDetailsTitle' => 'Reservation Details',
                'lblCode' => 'Booking Code:',
                'lblDate' => 'Dining Date:',
                'lblTime' => 'Arrival Time:',
                'lblEvening' => 'Festive Evening:',
                'lblParty' => 'Party Size:',
                'lblZone' => 'Seating Area:',
                'lblPhone' => 'Phone Number:',
                'lblPreOrder' => 'Pre-order Items',
                'colItem' => 'Item',
                'colQty' => 'Qty',
                'colSubtotal' => 'Subtotal',
                'decorLabel' => 'Romantic table decoration (candles, tablecloth, fresh roses)',
                'marketPrice' => 'Market price',
                'totalLabel' => 'Estimated total',
                'lblNotes' => 'Your Special Requests',
                'noneNotes' => 'None',
                'estNote' => 'Estimated total is for reference only; extra food or drinks ordered at the restaurant will be added to your final bill. No online payment.',
                'noticeTitle' => 'Important Notes for Your Visit',
                'notice2Html' => '<strong>Best Sunset Timing:</strong> For our Beach Sand dining area, the most breathtaking sunset over Ong Lang Beach takes place between <strong>17:15 and 18:30</strong>.',
                'notice2Plain' => 'Best Sunset Timing: For our Beach Sand dining area, sunset over Ong Lang Beach is 17:15 – 18:30.',
                'contactBoxTitle' => 'DIRECT CONTACT & LOCATION',
                'lblHotline' => 'Hotline / Phone:',
                'lblZalo' => 'Zalo:',
                'lblWhatsapp' => 'WhatsApp:',
                'lblEmail' => 'Email:',
                'lblAddress' => 'Address:',
                'lblHours' => 'Opening Hours:',
                'btnZaloText' => 'Message on Zalo',
                'btnWhatsappText' => 'Message on WhatsApp',
                'btnMaps' => 'Google Maps Directions',
                'closing' => 'We warmly look forward to welcoming you at Bamboo Restaurant Phu Quoc.',
                'disclaimer' => 'This email acknowledges receipt of your booking request at Bamboo Restaurant Phu Quoc. If you did not make this request, please disregard it.',
                'footerBrand' => 'Bamboo Restaurant Phu Quoc',
                'footerWebsite' => 'Website',
                'footerMaps' => 'Google Maps',
            ],
            'vi' => [
                'emailTitle' => 'ĐÃ NHẬN YÊU CẦU ĐẶT BÀN',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • PHÚ QUỐC',
                'subtitle' => 'HẢI SẢN NƯỚNG CỦI & NGẮM HOÀNG HÔN BÃI BIỂN ÔNG LANG',
                'greetingHtml' => "Kính gửi Quý khách <strong style='color: #132A1C; font-size: 16px;'>{$custNameHtml}</strong>,",
                'greetingPlain' => "Kính gửi Quý khách {$custName},",
                'introHtml' => '<strong>Bamboo Restaurant Phú Quốc</strong> xin cảm ơn Quý khách. Chúng tôi đã nhận yêu cầu đặt bàn dưới đây. Nhân viên sẽ liên hệ qua WhatsApp hoặc điện thoại trong 2 giờ (9:00–21:00) để xác nhận bàn.',
                'introPlain' => 'Bamboo Restaurant Phú Quốc xin cảm ơn Quý khách. Chúng tôi đã nhận yêu cầu đặt bàn dưới đây. Nhân viên sẽ liên hệ qua WhatsApp hoặc điện thoại trong 2 giờ (9:00–21:00) để xác nhận bàn.',
                'codeLabel' => 'MÃ YÊU CẦU ĐẶT BÀN',
                'statusBadge' => 'ĐÃ NHẬN YÊU CẦU – NHÂN VIÊN SẼ XÁC NHẬN TRONG 2 GIỜ',
                'sectionDetailsTitle' => 'Thông tin đặt bàn',
                'lblCode' => 'Mã đặt bàn:',
                'lblDate' => 'Ngày dùng bữa:',
                'lblTime' => 'Giờ đến:',
                'lblEvening' => 'Tối lễ hội:',
                'lblParty' => 'Số khách:',
                'lblZone' => 'Khu vực:',
                'lblPhone' => 'Số điện thoại:',
                'lblPreOrder' => 'Món đặt trước',
                'colItem' => 'Món',
                'colQty' => 'SL',
                'colSubtotal' => 'Thành tiền',
                'decorLabel' => 'Trang trí bàn lãng mạn (nến, khăn trải bàn, hoa hồng tươi)',
                'marketPrice' => 'Thời giá',
                'totalLabel' => 'Tổng tạm tính',
                'lblNotes' => 'Yêu cầu của quý khách',
                'noneNotes' => 'Không có',
                'estNote' => 'Tổng tạm tính chỉ để tham khảo; món/đồ uống gọi thêm tính vào hóa đơn; không thanh toán online.',
                'noticeTitle' => 'Lưu ý dành cho Quý khách',
                'notice2Html' => '<strong>Ngắm hoàng hôn bãi biển:</strong> Nếu Quý khách chọn khu vực bãi cát, thời điểm hoàng hôn đẹp nhất tại biển Ông Lang là từ <strong>17:15 đến 18:30</strong>.',
                'notice2Plain' => 'Ngắm hoàng hôn bãi biển: Thời điểm hoàng hôn đẹp nhất tại bãi biển Ông Lang từ 17:15 đến 18:30.',
                'contactBoxTitle' => 'THÔNG TIN LIÊN HỆ & CHỈ ĐƯỜNG',
                'lblHotline' => 'Hotline / Điện thoại:',
                'lblZalo' => 'Zalo:',
                'lblWhatsapp' => 'WhatsApp:',
                'lblEmail' => 'Email:',
                'lblAddress' => 'Địa chỉ:',
                'lblHours' => 'Giờ mở cửa:',
                'btnZaloText' => 'Nhắn Zalo',
                'btnWhatsappText' => 'Nhắn WhatsApp',
                'btnMaps' => 'Chỉ đường Google Maps',
                'closing' => 'Bamboo Restaurant Phú Quốc rất hân hạnh được đón tiếp Quý khách.',
                'disclaimer' => 'Thư điện tử thông báo đã tiếp nhận yêu cầu đặt bàn từ hệ thống Bamboo Restaurant Phú Quốc. Nếu Quý khách không thực hiện yêu cầu này, vui lòng bỏ qua thư.',
                'footerBrand' => 'Bamboo Restaurant Phú Quốc',
                'footerWebsite' => 'Trang chủ',
                'footerMaps' => 'Bản đồ',
            ],
            'ru' => [
                'emailTitle' => 'ЗАПРОС НА БРОНИРОВАНИЕ ПОЛУЧЕН',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • ОСТРОВ ФУКУОК',
                'subtitle' => 'МОРЕПРОДУКТЫ НА ДРОВЯНОМ ГРИЛЕ И УЖИН НА ЗАКАТЕ • ПЛЯЖ ОНГ ЛАНГ',
                'greetingHtml' => "Уважаемый(ая) <strong style='color: #132A1C; font-size: 16px;'>{$custNameHtml}</strong>,",
                'greetingPlain' => "Уважаемый(ая) {$custName},",
                'introHtml' => 'Благодарим вас за выбор <strong>Bamboo Restaurant Phu Quoc</strong>. Мы получили ваш запрос на бронирование ниже. Наш сотрудник свяжется с вами в WhatsApp или по телефону в течение 2 часов (9:00–21:00) для подтверждения столика.',
                'introPlain' => 'Благодарим вас за выбор Bamboo Restaurant Phu Quoc. Мы получили ваш запрос на бронирование ниже. Наш сотрудник свяжется с вами в WhatsApp или по телефону в течение 2 часов (9:00–21:00) для подтверждения столика.',
                'codeLabel' => 'КОД ЗАПРОСА',
                'statusBadge' => 'ЗАПРОС ПОЛУЧЕН – ПОДТВЕРДИМ В ТЕЧЕНИЕ 2 ЧАСОВ',
                'sectionDetailsTitle' => 'Детали бронирования',
                'lblCode' => 'Код бронирования:',
                'lblDate' => 'Дата визита:',
                'lblTime' => 'Время прибытия:',
                'lblEvening' => 'Праздничный вечер:',
                'lblParty' => 'Количество гостей:',
                'lblZone' => 'Зона столика:',
                'lblPhone' => 'Телефон:',
                'lblPreOrder' => 'Предзаказ блюд',
                'colItem' => 'Блюдо',
                'colQty' => 'Кол-во',
                'colSubtotal' => 'Сумма',
                'decorLabel' => 'Романтическое оформление стола (свечи, скатерть, свежие розы)',
                'marketPrice' => 'По рыночной цене',
                'totalLabel' => 'Предварительный итог',
                'lblNotes' => 'Ваши пожелания',
                'noneNotes' => 'Нет',
                'estNote' => 'Предварительная сумма указана только для справки; дополнительно заказанные блюда и напитки включаются в итоговый счёт в ресторане; онлайн-оплата не требуется.',
                'noticeTitle' => 'Полезная информация для визита',
                'notice2Html' => '<strong>Закат на пляже:</strong> Самый красивый закат на пляже Онг Ланг проходит с <strong>17:15 до 18:30</strong>.',
                'notice2Plain' => 'Закат на пляже: Самый красивый закат на пляже Онг Ланг проходит с 17:15 до 18:30.',
                'contactBoxTitle' => 'КОНТАКТЫ И МАРШРУТ',
                'lblHotline' => 'Телефон:',
                'lblZalo' => 'Zalo:',
                'lblWhatsapp' => 'WhatsApp:',
                'lblEmail' => 'Эл. почта:',
                'lblAddress' => 'Адрес:',
                'lblHours' => 'Часы работы:',
                'btnZaloText' => 'Написать в Zalo',
                'btnWhatsappText' => 'Написать в WhatsApp',
                'btnMaps' => 'Маршрут на Google Картах',
                'closing' => 'Команда Bamboo Restaurant с нетерпением ждёт встречи с вами на острове Фукуок.',
                'disclaimer' => 'Это автоматическое уведомление о получении запроса на бронирование в Bamboo Restaurant Phu Quoc.',
                'footerBrand' => 'Bamboo Restaurant Phu Quoc',
                'footerWebsite' => 'Сайт',
                'footerMaps' => 'Google Карты',
            ],
            'de' => [
                'emailTitle' => 'RESERVIERUNGSANFRAGE ERHALTEN',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • INSEL PHU QUOC',
                'subtitle' => 'HOLZFEUER-MEERESFRÜCHTE & SONNENUNTERGANG • ONG LANG STRAND',
                'greetingHtml' => "Sehr geehrte(r) <strong style='color: #132A1C; font-size: 16px;'>{$custNameHtml}</strong>,",
                'greetingPlain' => "Sehr geehrte(r) {$custName},",
                'introHtml' => 'Herzlichen Dank, dass Sie sich für das <strong>Bamboo Restaurant Phu Quoc</strong> entschieden haben. Wir haben Ihre folgende Reservierungsanfrage erhalten. Unser Team kontaktiert Sie innerhalb von 2 Stunden (9:00–21:00 Uhr) per WhatsApp oder Telefon zur Bestätigung.',
                'introPlain' => 'Herzlichen Dank, dass Sie sich für das Bamboo Restaurant Phu Quoc entschieden haben. Wir haben Ihre folgende Reservierungsanfrage erhalten. Unser Team kontaktiert Sie innerhalb von 2 Stunden (9:00–21:00 Uhr) per WhatsApp oder Telefon zur Bestätigung.',
                'codeLabel' => 'ANFRAGENUMMER',
                'statusBadge' => 'ANFRAGE ERHALTEN – BESTÄTIGUNG INNERHALB VON 2 STUNDEN',
                'sectionDetailsTitle' => 'Reservierungsdetails',
                'lblCode' => 'Anfragencode:',
                'lblDate' => 'Datum:',
                'lblTime' => 'Ankunftszeit:',
                'lblEvening' => 'Festabend:',
                'lblParty' => 'Personenanzahl:',
                'lblZone' => 'Sitzbereich:',
                'lblPhone' => 'Telefon:',
                'lblPreOrder' => 'Vorbestellte Speisen',
                'colItem' => 'Gericht / Artikel',
                'colQty' => 'Menge',
                'colSubtotal' => 'Betrag',
                'decorLabel' => 'Romantische Tischdekoration (Kerzen, Tischdecke, frische Rosen)',
                'marketPrice' => 'Tagespreis',
                'totalLabel' => 'Vorläufige Gesamtsumme',
                'lblNotes' => 'Ihre Wünsche',
                'noneNotes' => 'Keine',
                'estNote' => 'Die geschätzte Gesamtsumme dient nur zur Orientierung; zusätzlich bestellte Speisen und Getränke werden der Rechnung im Restaurant hinzugefügt; keine Online-Zahlung.',
                'noticeTitle' => 'Hinweise für Ihren Besuch',
                'notice2Html' => '<strong>Sonnenuntergang am Strand:</strong> Der schönste Sonnenuntergang am Strand von Ong Lang findet zwischen <strong>17:15 und 18:30 Uhr</strong> statt.',
                'notice2Plain' => 'Sonnenuntergang am Strand: Der schönste Sonnenuntergang am Strand von Ong Lang findet zwischen 17:15 und 18:30 Uhr statt.',
                'contactBoxTitle' => 'KONTAKT & ANFAHRT',
                'lblHotline' => 'Telefon:',
                'lblZalo' => 'Zalo:',
                'lblWhatsapp' => 'WhatsApp:',
                'lblEmail' => 'E-Mail:',
                'lblAddress' => 'Adresse:',
                'lblHours' => 'Öffnungszeiten:',
                'btnZaloText' => 'Nachricht über Zalo',
                'btnWhatsappText' => 'Nachricht über WhatsApp',
                'btnMaps' => 'Google Maps Route',
                'closing' => 'Wir freuen uns darauf, Sie im Bamboo Restaurant Phu Quoc begrüßen zu dürfen.',
                'disclaimer' => 'Dies ist eine automatische Eingangsbestätigung Ihrer Reservierungsanfrage im Bamboo Restaurant Phu Quoc.',
                'footerBrand' => 'Bamboo Restaurant Phu Quoc',
                'footerWebsite' => 'Webseite',
                'footerMaps' => 'Google Maps',
            ],
            'ja' => [
                'emailTitle' => 'ご予約リクエスト受付',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • フーコック島',
                'subtitle' => '薪火焼きシーフード＆サンセットダイニング • オンランビーチ',
                'greetingHtml' => "<strong style='color: #132A1C; font-size: 16px;'>{$custNameHtml}</strong> 様",
                'greetingPlain' => "{$custName} 様",
                'introHtml' => 'この度は<strong>Bamboo Restaurant Phu Quoc</strong>をお選びいただきありがとうございます。下記のご予約リクエストを受付いたしました。2時間以内（9:00–21:00）にスタッフよりWhatsAppまたはお電話にてお席のご確認をご連絡いたします。',
                'introPlain' => 'この度はBamboo Restaurant Phu Quocをお選びいただきありがとうございます。下記のご予約リクエストを受付いたしました。2時間以内（9:00–21:00）にスタッフよりWhatsAppまたはお電話にてお席のご確認をご連絡いたします。',
                'codeLabel' => 'ご予約リクエスト番号',
                'statusBadge' => 'リクエスト受付済み – 2時間以内に確認のご連絡をいたします',
                'sectionDetailsTitle' => 'ご予約情報',
                'lblCode' => '予約番号:',
                'lblDate' => 'ご来店日:',
                'lblTime' => 'ご来店時間:',
                'lblEvening' => '特別ディナー:',
                'lblParty' => 'ご利用人数:',
                'lblZone' => 'お席のエリア:',
                'lblPhone' => 'お電話番号:',
                'lblPreOrder' => '事前ご注文内容',
                'colItem' => 'メニュー',
                'colQty' => '数量',
                'colSubtotal' => '小計',
                'decorLabel' => 'ロマンチックテーブル装飾（キャンドル・テーブルクロス・生花のバラ）',
                'marketPrice' => '時価',
                'totalLabel' => '概算合計',
                'lblNotes' => 'お客様のご要望',
                'noneNotes' => '特になし',
                'estNote' => '概算合計は参考金額です。追加でご注文されたお料理・お飲み物は現地のお会計に加算されます（オンライン決済不要）。',
                'noticeTitle' => 'ご来店時のご案内',
                'notice2Html' => '<strong>オンランビーチの夕日：</strong>砂浜エリアでの最も美しいサンセットタイムは<strong>17:15〜18:30</strong>です。',
                'notice2Plain' => 'オンランビーチの夕日：砂浜エリアでの最も美しいサンセットタイムは17:15〜18:30です。',
                'contactBoxTitle' => '店舗連絡先・アクセス',
                'lblHotline' => 'お電話:',
                'lblZalo' => 'Zalo:',
                'lblWhatsapp' => 'WhatsApp:',
                'lblEmail' => 'メール:',
                'lblAddress' => '住所:',
                'lblHours' => '営業時間:',
                'btnZaloText' => 'Zaloで連絡',
                'btnWhatsappText' => 'WhatsAppで連絡',
                'btnMaps' => 'Googleマップ案内',
                'closing' => 'Bamboo Restaurant Phu Quoc 一同、ご来店を心よりお待ち申し上げております。',
                'disclaimer' => '本メールは Bamboo Restaurant Phu Quoc の予約リクエスト自動受付メールです。',
                'footerBrand' => 'Bamboo Restaurant Phu Quoc',
                'footerWebsite' => '公式サイト',
                'footerMaps' => 'Googleマップ',
            ],
            'ko' => [
                'emailTitle' => '예약 요청 접수',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • 푸꾸옥 섬',
                'subtitle' => '장작구이 해산물 & 선셋 다이닝 • 옹랑 비치',
                'greetingHtml' => "<strong style='color: #132A1C; font-size: 16px;'>{$custNameHtml}</strong> 고객님께,",
                'greetingPlain' => "{$custName} 고객님께,",
                'introHtml' => '<strong>Bamboo Restaurant Phu Quoc</strong>을 선택해 주셔서 감사합니다. 아래 예약 요청이 접수되었습니다. 직원이 2시간 이내(9:00–21:00)에 WhatsApp 또는 전화로 테이블 확정을 안내해 드립니다.',
                'introPlain' => 'Bamboo Restaurant Phu Quoc을 선택해 주셔서 감사합니다. 아래 예약 요청이 접수되었습니다. 직원이 2시간 이내(9:00–21:00)에 WhatsApp 또는 전화로 테이블 확정을 안내해 드립니다.',
                'codeLabel' => '예약 요청 번호',
                'statusBadge' => '요청 접수 완료 – 2시간 이내에 확정 안내드리겠습니다',
                'sectionDetailsTitle' => '예약 정보',
                'lblCode' => '예약 번호:',
                'lblDate' => '방문 날짜:',
                'lblTime' => '도착 시간:',
                'lblEvening' => '특별 디너:',
                'lblParty' => '방문 인원:',
                'lblZone' => '좌석 구역:',
                'lblPhone' => '연락처:',
                'lblPreOrder' => '사전 주문 내역',
                'colItem' => '메뉴',
                'colQty' => '수량',
                'colSubtotal' => '금액',
                'decorLabel' => '로맨틱 테이블 데코레이션 (캔들, 테이블보, 생화 장미)',
                'marketPrice' => '시가',
                'totalLabel' => '예상 합계',
                'lblNotes' => '고객 요청 사항',
                'noneNotes' => '없음',
                'estNote' => '예상 합계는 참고용이며, 현장에서 추가 주문하신 음식 및 음료는 최종 계산서에 합산됩니다 (온라인 결제 없음).',
                'noticeTitle' => '방문 안내',
                'notice2Html' => '<strong>옹랑 해변 석양 감상:</strong> 모래사장 야외 구역의 가장 아름다운 노을 시간은 <strong>17:15~18:30</strong>입니다.',
                'notice2Plain' => '옹랑 해변 석양 감상: 모래사장 야외 구역의 가장 아름다운 노을 시간은 17:15~18:30입니다.',
                'contactBoxTitle' => '매장 연락처 및 오시는 길',
                'lblHotline' => '전화번호:',
                'lblZalo' => 'Zalo:',
                'lblWhatsapp' => 'WhatsApp:',
                'lblEmail' => '이메일:',
                'lblAddress' => '주소:',
                'lblHours' => '영업시간:',
                'btnZaloText' => 'Zalo 문의하기',
                'btnWhatsappText' => 'WhatsApp 문의하기',
                'btnMaps' => 'Google 지도 길찾기',
                'closing' => 'Bamboo Restaurant Phu Quoc에서 특별한 시간을 보내시길 바랍니다.',
                'disclaimer' => '본 메일은 Bamboo Restaurant Phu Quoc에서 자동 발송된 예약 요청 접수 안내 메일입니다.',
                'footerBrand' => 'Bamboo Restaurant Phu Quoc',
                'footerWebsite' => '웹사이트',
                'footerMaps' => 'Google 지도',
            ],
            'fr' => [
                'emailTitle' => 'DEMANDE DE RÉSERVATION REÇUE',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • ÎLE DE PHU QUOC',
                'subtitle' => 'FRUITS DE MER AU FEU DE BOIS & COUCHER DE SOLEIL • PLAGE D’ONG LANG',
                'greetingHtml' => "Bonjour <strong style='color: #132A1C; font-size: 16px;'>{$custNameHtml}</strong>,",
                'greetingPlain' => "Bonjour {$custName},",
                'introHtml' => "Nous vous remercions d'avoir choisi le <strong>Bamboo Restaurant Phu Quoc</strong>. Nous avons bien reçu votre demande de réservation ci-dessous. Notre équipe vous contactera sur WhatsApp ou par téléphone sous 2 heures (9:00–21:00) pour confirmer votre table.",
                'introPlain' => "Nous vous remercions d'avoir choisi le Bamboo Restaurant Phu Quoc. Nous avons bien reçu votre demande de réservation ci-dessous. Notre équipe vous contactera sur WhatsApp ou par téléphone sous 2 heures (9:00–21:00) pour confirmer votre table.",
                'codeLabel' => 'CODE DE DEMANDE',
                'statusBadge' => 'DEMANDE REÇUE – CONFIRMATION SOUS 2 HEURES',
                'sectionDetailsTitle' => 'Informations de réservation',
                'lblCode' => "Code de réservation\u{00A0}:",
                'lblDate' => "Date du repas\u{00A0}:",
                'lblTime' => "Heure d’arrivée\u{00A0}:",
                'lblEvening' => "Soirée festive\u{00A0}:",
                'lblParty' => "Nombre de couverts\u{00A0}:",
                'lblZone' => "Espace choisi\u{00A0}:",
                'lblPhone' => "Téléphone\u{00A0}:",
                'lblPreOrder' => 'Plats précommandés',
                'colItem' => 'Plat / Article',
                'colQty' => 'Qté',
                'colSubtotal' => 'Montant',
                'decorLabel' => 'Décoration romantique de table (bougies, nappe, roses fraîches)',
                'marketPrice' => 'Prix du marché',
                'totalLabel' => 'Total estimatif',
                'lblNotes' => 'Vos demandes particulières',
                'noneNotes' => 'Aucune',
                'estNote' => "Le total estimatif est donné à titre indicatif\u{00A0}; les plats ou boissons commandés en plus seront ajoutés à l'addition finale\u{00A0}; aucun paiement en ligne.",
                'noticeTitle' => 'Informations pour votre visite',
                'notice2Html' => '<strong>Coucher de soleil sur la plage :</strong> Le soleil se couche magnifiquement sur la plage d’Ong Lang entre <strong>17h15 et 18h30</strong>.',
                'notice2Plain' => "Coucher de soleil sur la plage\u{00A0}: Le soleil se couche magnifiquement sur la plage d’Ong Lang entre 17h15 et 18h30.",
                'contactBoxTitle' => 'CONTACT & ACCÈS',
                'lblHotline' => "Téléphone\u{00A0}:",
                'lblZalo' => "Zalo\u{00A0}:",
                'lblWhatsapp' => "WhatsApp\u{00A0}:",
                'lblEmail' => "E-mail\u{00A0}:",
                'lblAddress' => "Adresse\u{00A0}:",
                'lblHours' => "Horaires\u{00A0}:",
                'btnZaloText' => 'Contacter sur Zalo',
                'btnWhatsappText' => 'Contacter sur WhatsApp',
                'btnMaps' => 'Itinéraire Google Maps',
                'closing' => 'Toute l’équipe de Bamboo Restaurant Phu Quoc se réjouit de vous accueillir.',
                'disclaimer' => 'Ceci est un accusé de réception automatique de votre demande de réservation au Bamboo Restaurant Phu Quoc.',
                'footerBrand' => 'Bamboo Restaurant Phu Quoc',
                'footerWebsite' => 'Site web',
                'footerMaps' => 'Google Maps',
            ],
            'zh' => [
                'emailTitle' => '已收到订座申请',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • 越南富国岛',
                'subtitle' => '柴火烤海鲜与海滩日落晚餐 • 翁郎海滩',
                'greetingHtml' => "尊敬的 <strong style='color: #132A1C; font-size: 16px;'>{$custNameHtml}</strong> 贵宾：",
                'greetingPlain' => "尊敬的 {$custName} 贵宾：",
                'introHtml' => '感谢您选择<strong>富国岛 Bamboo 餐厅</strong>。我们已收到您的以下订座申请。工作人员将在2小时内（9:00–21:00）通过 WhatsApp 或电话联系您确认桌位。',
                'introPlain' => '感谢您选择富国岛 Bamboo 餐厅。我们已收到您的以下订座申请。工作人员将在2小时内（9:00–21:00）通过 WhatsApp 或电话联系您确认桌位。',
                'codeLabel' => '订座申请编号',
                'statusBadge' => '已收到申请 – 我们将在2小时内联系确认',
                'sectionDetailsTitle' => '预订信息',
                'lblCode' => '预订编号：',
                'lblDate' => '用餐日期：',
                'lblTime' => '到店时间：',
                'lblEvening' => '节日场次：',
                'lblParty' => '用餐人数：',
                'lblZone' => '用餐区域：',
                'lblPhone' => '联系电话：',
                'lblPreOrder' => '预订菜品',
                'colItem' => '菜品',
                'colQty' => '数量',
                'colSubtotal' => '小计',
                'decorLabel' => '浪漫餐桌布置（蜡烛、桌布、鲜玫瑰）',
                'marketPrice' => '按时价',
                'totalLabel' => '预估总额',
                'lblNotes' => '您的特别要求',
                'noneNotes' => '无',
                'estNote' => '预估总额仅供参考；额外加点的菜品与饮品将计入最终账单；无需在线支付。',
                'noticeTitle' => '到店温馨提示',
                'notice2Html' => '<strong>海滩日落最佳时间：</strong>翁郎沙滩区观赏日落最佳时段为 <strong>17:15 至 18:30</strong>。',
                'notice2Plain' => '海滩日落最佳时间：翁郎沙滩区观赏日落最佳时段为 17:15 至 18:30。',
                'contactBoxTitle' => '联系方式与导航',
                'lblHotline' => '联系电话：',
                'lblZalo' => 'Zalo：',
                'lblWhatsapp' => 'WhatsApp：',
                'lblEmail' => '电子邮箱：',
                'lblAddress' => '餐厅地址：',
                'lblHours' => '营业时间：',
                'btnZaloText' => '通过 Zalo 联系',
                'btnWhatsappText' => '通过 WhatsApp 联系',
                'btnMaps' => 'Google 地图导航',
                'closing' => '富国岛 Bamboo 餐厅全体团队恭候您的光临。',
                'disclaimer' => '此邮件为富国岛 Bamboo 餐厅系统自动发出的订座申请受理通知。',
                'footerBrand' => 'Bamboo Restaurant Phu Quoc',
                'footerWebsite' => '官方网站',
                'footerMaps' => 'Google 地图',
            ],
        ];

        $v = $dict[$effectiveLocale] ?? $dict['en'];
        $v['changeNotice'] = '';
        $v['lblAssignedTable'] = '';

        $assignedTableId = !empty($data['assigned_table_id']) ? (int) $data['assigned_table_id'] : null;
        $assignedTableLabel = $this->formatAssignedTableByLocale(
            $assignedTableId,
            $effectiveLocale,
            isset($data['assigned_table_name']) ? (string) $data['assigned_table_name'] : null
        );
        $assignedTableLblMap = [
            'vi' => 'Bàn đã xếp:',
            'en' => 'Assigned Table:',
            'fr' => 'Table attribuée :',
            'de' => 'Zugewiesener Tisch:',
            'ru' => 'Назначенный столик:',
            'ko' => '배정 테이블:',
            'ja' => 'ご案内テーブル:',
            'zh' => '安排餐桌：',
        ];
        $v['lblAssignedTable'] = $assignedTableLblMap[$effectiveLocale] ?? 'Assigned Table:';

        if ($isConfirmedEmail) {
            $confirmedOverrides = [
                'vi' => [
                    'emailTitle' => 'ĐÃ XÁC NHẬN ĐẶT BÀN',
                    'codeLabel' => 'MÃ ĐẶT BÀN ĐÃ XÁC NHẬN',
                    'statusBadge' => '✅ ĐÃ XÁC NHẬN BÀN',
                    'intro' => 'Bamboo Restaurant Phú Quốc xin xác nhận bàn của Quý khách. Rất hân hạnh được đón tiếp Quý khách.',
                    'changeNotice' => 'Nếu có thay đổi, Quý khách vui lòng nhắn WhatsApp hoặc Zalo để nhà hàng hỗ trợ điều chỉnh.',
                    'disclaimer' => 'Thư điện tử xác nhận đặt bàn chính thức từ hệ thống Bamboo Restaurant Phú Quốc.',
                ],
                'en' => [
                    'emailTitle' => 'TABLE CONFIRMED',
                    'codeLabel' => 'CONFIRMED BOOKING CODE',
                    'statusBadge' => '✅ TABLE CONFIRMED',
                    'intro' => 'Good news — your table at Bamboo Restaurant Phu Quoc is confirmed. We look forward to welcoming you.',
                    'changeNotice' => 'If your plans change, please message us on WhatsApp or Zalo so we can adjust your booking.',
                    'disclaimer' => 'This email is your official table confirmation from Bamboo Restaurant Phu Quoc.',
                ],
                'fr' => [
                    'emailTitle' => 'TABLE CONFIRMÉE',
                    'codeLabel' => 'CODE DE RÉSERVATION CONFIRMÉ',
                    'statusBadge' => '✅ TABLE CONFIRMÉE',
                    'intro' => 'Bonne nouvelle : votre table au Bamboo Restaurant Phu Quoc est confirmée. Nous avons hâte de vous accueillir.',
                    'changeNotice' => 'En cas de changement, écrivez-nous sur WhatsApp ou Zalo afin que nous ajustions votre réservation.',
                    'disclaimer' => 'Cet e-mail est votre confirmation officielle de réservation au Bamboo Restaurant Phu Quoc.',
                ],
                'de' => [
                    'emailTitle' => 'TISCH BESTÄTIGT',
                    'codeLabel' => 'BESTÄTIGTER RESERVIERUNGSCODE',
                    'statusBadge' => '✅ TISCH BESTÄTIGT',
                    'intro' => 'Gute Nachricht: Ihr Tisch im Bamboo Restaurant Phu Quoc ist bestätigt. Wir freuen uns auf Ihren Besuch.',
                    'changeNotice' => 'Falls sich Ihre Pläne ändern, schreiben Sie uns bitte per WhatsApp oder Zalo, damit wir Ihre Reservierung anpassen können.',
                    'disclaimer' => 'Diese E-Mail ist Ihre offizielle Tischbestätigung von Bamboo Restaurant Phu Quoc.',
                ],
                'ru' => [
                    'emailTitle' => 'СТОЛИК ПОДТВЕРЖДЁН',
                    'codeLabel' => 'КОД ПОДТВЕРЖДЁННОЙ БРОНИ',
                    'statusBadge' => '✅ СТОЛИК ПОДТВЕРЖДЁН',
                    'intro' => 'Отличная новость: ваш столик в Bamboo Restaurant Phu Quoc подтверждён. Будем рады видеть вас!',
                    'changeNotice' => 'Если планы изменятся, напишите нам в WhatsApp или Zalo, и мы скорректируем бронь.',
                    'disclaimer' => 'Это официальное подтверждение бронирования от Bamboo Restaurant Phu Quoc.',
                ],
                'ko' => [
                    'emailTitle' => '예약 확정',
                    'codeLabel' => '확정된 예약 번호',
                    'statusBadge' => '✅ 예약 확정',
                    'intro' => 'Bamboo Restaurant Phu Quoc 예약이 확정되었습니다. 곧 뵙기를 기대합니다.',
                    'changeNotice' => '일정이 변경되면 WhatsApp 또는 Zalo로 알려 주시면 예약을 조정해 드리겠습니다.',
                    'disclaimer' => '본 메일은 Bamboo Restaurant Phu Quoc의 공식 예약 확정 안내 메일입니다.',
                ],
                'ja' => [
                    'emailTitle' => 'ご予約確定',
                    'codeLabel' => '確定済み予約番号',
                    'statusBadge' => '✅ ご予約確定',
                    'intro' => 'Bamboo Restaurant Phu Quocのお席のご予約が確定しました。ご来店を心よりお待ちしております。',
                    'changeNotice' => 'ご予定が変わった場合は、WhatsAppまたはZaloでご連絡ください。ご予約を調整いたします。',
                    'disclaimer' => '本メールはBamboo Restaurant Phu Quocからの正式なご予約確定案内です。',
                ],
                'zh' => [
                    'emailTitle' => '订座已确认',
                    'codeLabel' => '已确认预订编号',
                    'statusBadge' => '✅ 订座已确认',
                    'intro' => '好消息：您在Bamboo Restaurant Phu Quoc的座位已确认，我们期待您的光临。',
                    'changeNotice' => '如行程有变，请通过WhatsApp或Zalo联系我们，以便调整您的预订。',
                    'disclaimer' => '此邮件为富国岛 Bamboo 餐厅官方订座确认通知。',
                ],
            ];
            $co = $confirmedOverrides[$effectiveLocale] ?? $confirmedOverrides['en'];
            $v['emailTitle'] = $co['emailTitle'];
            $v['codeLabel'] = $co['codeLabel'];
            $v['statusBadge'] = $co['statusBadge'];
            $v['introPlain'] = $co['intro'];
            $v['introHtml'] = htmlspecialchars($co['intro'], ENT_QUOTES, 'UTF-8');
            $v['changeNotice'] = $co['changeNotice'];
            $v['disclaimer'] = $co['disclaimer'];
        }

        // Build structured pre-order table data for guest email (never from Vietnamese staff internal note)
        $summaryParsed = $hasGuestSummary ? $this->parseGuestSummaryLines($guestSummary) : [
            'rows' => [], 'raw_fallback' => [], 'decor_price' => null, 'total' => null, 'has_market_price' => false,
        ];
        $guestPreorderRows = [];
        $guestRawLines = [];
        $guestDecorRow = null;
        $guestPreorderTotal = null;
        $guestHasMarketPrice = false;

        if ($preorder !== null) {
            foreach ($preorder['items'] as $idx => $item) {
                $qty = max(1, (int) ($item['qty'] ?? 1));
                $unitPrice = $item['unit_price'] ?? null;
                if ($effectiveLocale === 'vi') {
                    $displayName = (string) ($item['name_vi'] ?: ($item['name'] ?? ''));
                } else {
                    $displayName = (string) ($item['name'] ?? '');
                    if ($displayName === '') {
                        $displayName = (string) ($item['name_en'] ?? '');
                    }
                    if ($displayName === '' && isset($summaryParsed['rows'][$idx]['name'])) {
                        $displayName = (string) $summaryParsed['rows'][$idx]['name'];
                    }
                    if ($displayName === '') {
                        $displayName = (string) ($item['name_vi'] ?? '');
                    }
                }
                $isMarket = ($unitPrice === null || $unitPrice <= 0);
                if ($isMarket) {
                    $guestHasMarketPrice = true;
                    $subtotalText = $v['marketPrice'];
                } else {
                    $subtotalText = $this->formatVndByLocale($unitPrice * $qty, $effectiveLocale);
                }
                $guestPreorderRows[] = [
                    'name' => $displayName,
                    'qty' => $qty,
                    'subtotal_text' => $subtotalText,
                    'is_market_price' => $isMarket,
                ];
            }

            if (!empty($preorder['decor']['enabled'])) {
                $dPrice = max(0, (int) ($preorder['decor']['price'] ?? 490000));
                $guestDecorRow = [
                    'name' => $v['decorLabel'],
                    'qty' => 1,
                    'subtotal_text' => $this->formatVndByLocale($dPrice, $effectiveLocale),
                ];
            }

            $guestPreorderTotal = ($preorder['total'] ?? 0) > 0
                ? $this->formatVndByLocale((int) $preorder['total'], $effectiveLocale)
                : ($guestHasMarketPrice ? $v['marketPrice'] : null);
        } elseif ($hasGuestSummary) {
            if ($summaryParsed['rows'] !== [] || $summaryParsed['decor_price'] !== null) {
                $runningSum = 0;
                foreach ($summaryParsed['rows'] as $row) {
                    if (!empty($row['is_market_price']) || $row['line_total'] === null) {
                        $guestHasMarketPrice = true;
                        $subTxt = $v['marketPrice'];
                    } else {
                        $runningSum += (int) $row['line_total'];
                        $subTxt = $this->formatVndByLocale((int) $row['line_total'], $effectiveLocale);
                    }
                    $guestPreorderRows[] = [
                        'name' => (string) $row['name'],
                        'qty' => (int) $row['qty'],
                        'subtotal_text' => $subTxt,
                        'is_market_price' => !empty($row['is_market_price']),
                    ];
                }
                if ($summaryParsed['decor_price'] !== null) {
                    $runningSum += (int) $summaryParsed['decor_price'];
                    $guestDecorRow = [
                        'name' => $v['decorLabel'],
                        'qty' => 1,
                        'subtotal_text' => $this->formatVndByLocale((int) $summaryParsed['decor_price'], $effectiveLocale),
                    ];
                }
                $totalNum = $summaryParsed['total'] ?? $runningSum;
                $guestPreorderTotal = $totalNum > 0
                    ? $this->formatVndByLocale($totalNum, $effectiveLocale)
                    : ($guestHasMarketPrice ? $v['marketPrice'] : null);
            } else {
                $guestRawLines = [];
            }
        }

        return [
            'locale' => $locale,
            'effectiveLocale' => $effectiveLocale,
            'v' => $v,
            'resCode' => $resCode,
            'custName' => $custName,
            'custPhone' => $custPhone,
            'resDateFormatted' => $resDateFormatted,
            'resTime' => $resTime,
            'guests' => $guests,
            'partyValue' => $partyValue,
            'zoneLabel' => $zoneLabel,
            'festiveEveningLabel' => $festiveEveningLabel,
            'guestSummary' => $guestSummary,
            'preorder' => $preorder,
            'guestPreorderRows' => $guestPreorderRows,
            'guestDecorRow' => $guestDecorRow,
            'guestRawLines' => $guestRawLines,
            'guestPreorderTotal' => $guestPreorderTotal,
            'hasPreorderBlock' => ($guestPreorderRows !== [] || $guestDecorRow !== null || $guestRawLines !== []),
            'sanitizedSpecialReq' => $sanitizedSpecialReq,
            'isFestive' => $isFestive,
            'isConfirmedEmail' => $isConfirmedEmail,
            'assignedTableLabel' => $assignedTableLabel,
            'isDepositRequired' => $isDepositRequired,
            'cms' => $cms,
            'cmsInfo' => $cmsInfo,
        ];
    }

    /**
     * Build luxurious, mobile-responsive HTML Email template for Guest Booking Request / Confirmation.
     * Supports all 8 storefront languages strictly without language mixing, tabular pre-orders, and minimal emojis.
     */
    protected function buildCustomerReservationEmailHtml(array $data, string $locale = 'en'): string
    {
        $ctx = $this->prepareCustomerReservationEmailContext($data, $locale);
        $v = $ctx['v'];
        $effectiveLocale = $ctx['effectiveLocale'];
        $cmsInfo = $ctx['cmsInfo'];

        $resCode = htmlspecialchars($ctx['resCode'], ENT_QUOTES, 'UTF-8');
        $custPhone = htmlspecialchars($ctx['custPhone'], ENT_QUOTES, 'UTF-8');
        $resDate = htmlspecialchars($ctx['resDateFormatted'], ENT_QUOTES, 'UTF-8');
        $resTime = htmlspecialchars($ctx['resTime'], ENT_QUOTES, 'UTF-8');
        $partyValue = htmlspecialchars($ctx['partyValue'], ENT_QUOTES, 'UTF-8');
        $zoneLabel = htmlspecialchars($ctx['zoneLabel'], ENT_QUOTES, 'UTF-8');
        $festiveEveningHtml = htmlspecialchars($ctx['festiveEveningLabel'], ENT_QUOTES, 'UTF-8');
        $specialReq = htmlspecialchars($ctx['sanitizedSpecialReq'], ENT_QUOTES, 'UTF-8');
        $specialReqHtml = $specialReq !== ''
            ? nl2br($specialReq)
            : "<span style='color: #6B7280; font-style: italic;'>" . htmlspecialchars($v['noneNotes'], ENT_QUOTES, 'UTF-8') . "</span>";

        $emailTitle = $v['emailTitle'];
        $brandBadge = $v['brandBadge'];
        $subtitle = $v['subtitle'];
        $greeting = $v['greetingHtml'];
        $intro = $v['introHtml'];
        $codeLabel = $v['codeLabel'];
        $statusBadge = $v['statusBadge'];
        $statusBadgeBg = !empty($ctx['isConfirmedEmail']) ? '#DCFCE7' : '#FEF3C7';
        $statusBadgeColor = !empty($ctx['isConfirmedEmail']) ? '#166534' : '#92400E';
        $depositHtmlBlock = '';

        if ($ctx['isDepositRequired']) {
            $guests = (int) $ctx['guests'];
            $depAmt = (float) ($data['deposit_amount'] ?? 0);
            $depAmtFmt = EventDepositService::formatVnd($depAmt);
            $depUnitFmt = EventDepositService::formatVnd((float) ($data['deposit_unit_amount'] ?? 0));
            $depAdults = (int) ($data['adults'] ?? $guests);
            $depKids = (int) ($data['kids'] ?? 0);
            $depEvent = htmlspecialchars((string) ($data['deposit_reason'] ?? 'Special Event'), ENT_QUOTES, 'UTF-8');
            $freeAge = (int) ($data['free_kids_under_age'] ?? 12);
            $vietQrUrl = htmlspecialchars((string) ($data['deposit_vietqr_url'] ?? ''), ENT_QUOTES, 'UTF-8');
            $bankName = htmlspecialchars((string) ($data['bank_short_name'] ?? 'ICB'), ENT_QUOTES, 'UTF-8');
            $bankAcc = htmlspecialchars((string) ($data['bank_account'] ?? '106877259008'), ENT_QUOTES, 'UTF-8');
            $bankHolder = htmlspecialchars((string) ($data['bank_holder'] ?? 'TA NGOC THU'), ENT_QUOTES, 'UTF-8');
            $memo = htmlspecialchars("BAMBOO COC {$ctx['resCode']}", ENT_QUOTES, 'UTF-8');
            $waDisplayHtml = htmlspecialchars($cmsInfo['whatsapp'], ENT_QUOTES, 'UTF-8');

            if ($effectiveLocale === 'vi') {
                $emailTitle = 'YÊU CẦU ĐẶT BÀN — CHỜ ĐẶT CỌC';
                $intro = "Cảm ơn Quý khách đã đặt bàn tại <strong>Bamboo Restaurant Phú Quốc</strong> cho sự kiện <strong>{$depEvent}</strong>. <strong>Yêu cầu đặt bàn đã nhận — CHƯA xác nhận cho tới khi nhận cọc {$depAmtFmt}</strong>.";
                $statusBadge = "CHỜ CỌC {$depAmtFmt} (CHƯA XÁC NHẬN)";
                $kidsNote = $depKids > 0 ? " + {$depKids} trẻ em dưới {$freeAge} tuổi (miễn cọc)" : '';
                $depositHtmlBlock = "
            <div style='background: #FFFBEB; border: 2px solid #F59E0B; border-radius: 12px; padding: 18px; margin: 0 0 22px; text-align: center;'>
                <div style='font-size: 13px; font-weight: 800; color: #92400E; text-transform: uppercase; letter-spacing: 0.8px;'>YÊU CẦU ĐẶT BÀN ĐÃ NHẬN — CHƯA XÁC NHẬN CHO TỚI KHI NHẬN CỌC {$depAmtFmt}</div>
                <div style='font-size: 13px; color: #78350F; margin-top: 6px;'>Sự kiện: <strong>{$depEvent}</strong> • {$depAdults} người lớn × {$depUnitFmt}{$kidsNote}</div>
                <div style='font-size: 22px; font-weight: 800; color: #B45309; margin: 10px 0;'>Số tiền cọc: {$depAmtFmt}</div>"
                . ($vietQrUrl !== '' ? "<div style='margin: 12px 0;'><img src='{$vietQrUrl}' alt='VietQR {$depAmtFmt}' width='220' style='max-width: 220px; border-radius: 10px; border: 1px solid #FDE68A; background: #fff; padding: 6px;'></div>" : '')
                . "<div style='font-size: 13px; color: #374151; line-height: 1.7; text-align: left; display: inline-block;'>
                    • Ngân hàng: <strong>{$bankName}</strong><br>
                    • Số tài khoản: <strong>{$bankAcc}</strong><br>
                    • Chủ tài khoản: <strong>{$bankHolder}</strong><br>
                    • Nội dung CK: <strong>{$memo}</strong>
                </div>
                <div style='font-size: 12px; color: #78350F; margin-top: 10px;'>Tiền cọc được trừ 100% vào hóa đơn khi Quý khách dùng bữa. Sau khi chuyển khoản, vui lòng gửi ảnh biên lai qua Zalo/WhatsApp <strong>{$waDisplayHtml}</strong> để nhà hàng xác nhận giữ bàn.</div>
            </div>";
            } else {
                $emailTitle = 'RESERVATION REQUEST — DEPOSIT REQUIRED';
                $intro = "Thank you for requesting a table at <strong>Bamboo Restaurant Phu Quoc</strong> for <strong>{$depEvent}</strong>. <strong>Your reservation request has been received — it is NOT confirmed until the deposit of {$depAmtFmt} is received.</strong>";
                $statusBadge = "DEPOSIT PENDING: {$depAmtFmt} (NOT YET CONFIRMED)";
                $kidsNote = $depKids > 0 ? " + {$depKids} child(ren) under {$freeAge} (free)" : '';
                $depositHtmlBlock = "
            <div style='background: #FFFBEB; border: 2px solid #F59E0B; border-radius: 12px; padding: 18px; margin: 0 0 22px; text-align: center;'>
                <div style='font-size: 13px; font-weight: 800; color: #92400E; text-transform: uppercase; letter-spacing: 0.8px;'>RESERVATION REQUEST RECEIVED — NOT CONFIRMED UNTIL DEPOSIT OF {$depAmtFmt} IS RECEIVED</div>
                <div style='font-size: 13px; color: #78350F; margin-top: 6px;'>Event: <strong>{$depEvent}</strong> • {$depAdults} adult(s) × {$depUnitFmt}{$kidsNote}</div>
                <div style='font-size: 22px; font-weight: 800; color: #B45309; margin: 10px 0;'>Deposit Amount: {$depAmtFmt}</div>"
                . ($vietQrUrl !== '' ? "<div style='margin: 12px 0;'><img src='{$vietQrUrl}' alt='VietQR {$depAmtFmt}' width='220' style='max-width: 220px; border-radius: 10px; border: 1px solid #FDE68A; background: #fff; padding: 6px;'></div>" : '')
                . "<div style='font-size: 13px; color: #374151; line-height: 1.7; text-align: left; display: inline-block;'>
                    • Bank: <strong>{$bankName}</strong><br>
                    • Account No.: <strong>{$bankAcc}</strong><br>
                    • Account Holder: <strong>{$bankHolder}</strong><br>
                    • Transfer Memo: <strong>{$memo}</strong>
                </div>
                <div style='font-size: 12px; color: #78350F; margin-top: 10px;'>The deposit is 100% deducted from your final dining bill. After transferring, please send your receipt via WhatsApp <strong>{$waDisplayHtml}</strong> so we can confirm your table.</div>
            </div>";
            }
        }

        $assignedTableHtml = htmlspecialchars((string) ($ctx['assignedTableLabel'] ?? ''), ENT_QUOTES, 'UTF-8');
        $assignedTableRowHtml = ($assignedTableHtml !== '')
            ? "<tr>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; color: #6B7280; font-weight: 600;'>{$v['lblAssignedTable']}</td>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; font-weight: bold; color: #166534;'>{$assignedTableHtml}</td>
                </tr>"
            : '';

        $changeNoticeHtml = ($v['changeNotice'] !== '')
            ? "<div style='margin-bottom: 6px;'>" . htmlspecialchars($v['changeNotice'], ENT_QUOTES, 'UTF-8') . "</div>"
            : '';

        $festiveLateNote = $ctx['isFestive'] ? $this->getFestiveLateCancelNote((string) ($data['reservation_date'] ?? ''), $effectiveLocale) : '';
        $festiveLateNoteHtml = ($festiveLateNote !== '')
            ? "<div style='margin-bottom: 6px;'>" . htmlspecialchars($festiveLateNote, ENT_QUOTES, 'UTF-8') . "</div>"
            : '';

        $festiveRowHtml = $ctx['isFestive']
            ? "<tr>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; color: #6B7280; font-weight: 600;'>{$v['lblEvening']}</td>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; font-weight: 600; color: #92400E;'>{$festiveEveningHtml}</td>
                </tr>"
            : '';

        // Pre-order table block (A.5)
        $preOrderHtmlBlock = '';
        if ($ctx['hasPreorderBlock']) {
            $preOrderTitle = htmlspecialchars($v['lblPreOrder'], ENT_QUOTES, 'UTF-8');
            $estNoteHtml = htmlspecialchars($v['estNote'], ENT_QUOTES, 'UTF-8');

            if ($ctx['guestPreorderRows'] !== [] || $ctx['guestDecorRow'] !== null) {
                $rowsHtml = '';
                foreach ($ctx['guestPreorderRows'] as $row) {
                    $rName = htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8');
                    $rQty = (int) $row['qty'];
                    $rSub = htmlspecialchars((string) $row['subtotal_text'], ENT_QUOTES, 'UTF-8');
                    $subStyle = !empty($row['is_market_price'])
                        ? "color: #92400E; font-style: italic; font-weight: 600;"
                        : "color: #111827; font-weight: 600;";
                    $rowsHtml .= "
                        <tr>
                            <td style='padding: 8px 10px; border-bottom: 1px solid #E5E7EB; color: #1F2937;'>{$rName}</td>
                            <td style='padding: 8px 10px; border-bottom: 1px solid #E5E7EB; text-align: center; color: #374151;'>{$rQty}</td>
                            <td style='padding: 8px 10px; border-bottom: 1px solid #E5E7EB; text-align: right; {$subStyle} white-space: nowrap;'>{$rSub}</td>
                        </tr>";
                }
                if ($ctx['guestDecorRow'] !== null) {
                    $dName = htmlspecialchars((string) $ctx['guestDecorRow']['name'], ENT_QUOTES, 'UTF-8');
                    $dQty = (int) $ctx['guestDecorRow']['qty'];
                    $dSub = htmlspecialchars((string) $ctx['guestDecorRow']['subtotal_text'], ENT_QUOTES, 'UTF-8');
                    $rowsHtml .= "
                        <tr>
                            <td style='padding: 8px 10px; border-bottom: 1px solid #E5E7EB; color: #1F2937;'>{$dName}</td>
                            <td style='padding: 8px 10px; border-bottom: 1px solid #E5E7EB; text-align: center; color: #374151;'>{$dQty}</td>
                            <td style='padding: 8px 10px; border-bottom: 1px solid #E5E7EB; text-align: right; color: #111827; font-weight: 600; white-space: nowrap;'>{$dSub}</td>
                        </tr>";
                }
                $totalRowHtml = '';
                if ($ctx['guestPreorderTotal'] !== null) {
                    $totLbl = htmlspecialchars($v['totalLabel'], ENT_QUOTES, 'UTF-8');
                    $totVal = htmlspecialchars((string) $ctx['guestPreorderTotal'], ENT_QUOTES, 'UTF-8');
                    $totalRowHtml = "
                        <tr style='background: #FAF5EB;'>
                            <td colspan='2' style='padding: 9px 10px; font-weight: 800; color: #78350F;'>{$totLbl}</td>
                            <td style='padding: 9px 10px; text-align: right; font-weight: 800; color: #9E2A2B; font-size: 14.5px; white-space: nowrap;'>{$totVal}</td>
                        </tr>";
                }

                $colItem = htmlspecialchars($v['colItem'], ENT_QUOTES, 'UTF-8');
                $colQty = htmlspecialchars($v['colQty'], ENT_QUOTES, 'UTF-8');
                $colSub = htmlspecialchars($v['colSubtotal'], ENT_QUOTES, 'UTF-8');

                $preOrderHtmlBlock = "
            <div style='background: #FFFDF7; border: 1px solid #E5D5B5; border-left: 4px solid #D4A359; border-radius: 10px; padding: 14px 16px; margin-bottom: 20px; font-size: 13px; color: #1F2937;'>
                <div style='font-weight: 700; color: #78350F; margin-bottom: 10px; font-size: 14px; text-transform: uppercase; letter-spacing: 0.4px;'>{$preOrderTitle}</div>
                <table style='width: 100%; border-collapse: collapse; font-size: 13px; background: #ffffff; border: 1px solid #E5E7EB;'>
                    <thead>
                        <tr style='background: #F3EFE6; color: #4B5563; font-size: 12px; text-transform: uppercase;'>
                            <th style='padding: 8px 10px; text-align: left; border-bottom: 1px solid #E5E7EB;'>{$colItem}</th>
                            <th style='padding: 8px 10px; text-align: center; border-bottom: 1px solid #E5E7EB; width: 52px;'>{$colQty}</th>
                            <th style='padding: 8px 10px; text-align: right; border-bottom: 1px solid #E5E7EB; width: 120px;'>{$colSub}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {$rowsHtml}
                        {$totalRowHtml}
                    </tbody>
                </table>
                <div style='margin-top: 10px; font-size: 12px; color: #78350F;'>{$estNoteHtml}</div>
            </div>";
            } else {
                $fallbackLinesHtml = nl2br(htmlspecialchars(implode("\n", $ctx['guestRawLines']), ENT_QUOTES, 'UTF-8'));
                $preOrderHtmlBlock = "
            <div style='background: #FFFDF7; border: 1px solid #E5D5B5; border-left: 4px solid #D4A359; border-radius: 10px; padding: 14px 16px; margin-bottom: 20px; font-size: 13px; color: #1F2937;'>
                <div style='font-weight: 700; color: #78350F; margin-bottom: 8px; font-size: 14px; text-transform: uppercase; letter-spacing: 0.4px;'>{$preOrderTitle}</div>
                <div style='line-height: 1.65; color: #374151;'>{$fallbackLinesHtml}</div>
                <div style='margin-top: 10px; padding-top: 8px; border-top: 1px dashed #D4A359; font-size: 12px; color: #78350F;'>{$estNoteHtml}</div>
            </div>";
            }
        } elseif ($ctx['isFestive']) {
            $estNoteText = htmlspecialchars($v['estNote'], ENT_QUOTES, 'UTF-8');
            $preOrderHtmlBlock = "
            <div style='background: #FFFBEB; border: 1px solid #FDE68A; border-left: 4px solid #D97706; border-radius: 8px; padding: 12px 14px; margin-bottom: 20px; font-size: 12.5px; color: #78350F;'>
                {$estNoteText}
            </div>";
        }

        $notesTitle = htmlspecialchars($v['lblNotes'], ENT_QUOTES, 'UTF-8');
        $guestRequestsHtmlBlock = "
            <div style='background: #F9FAFB; border: 1px solid #E5E7EB; border-left: 4px solid #6B7280; border-radius: 8px; padding: 14px 16px; margin-bottom: 20px; font-size: 13.5px; color: #1F2937;'>
                <div style='font-weight: 700; color: #374151; margin-bottom: 6px; font-size: 13px; text-transform: uppercase; letter-spacing: 0.4px;'>{$notesTitle}</div>
                <div style='line-height: 1.6; color: #111827;'>{$specialReqHtml}</div>
            </div>";

        $lblHotline = htmlspecialchars($v['lblHotline'], ENT_QUOTES, 'UTF-8');
        $lblZalo = htmlspecialchars($v['lblZalo'], ENT_QUOTES, 'UTF-8');
        $lblZaloClick = htmlspecialchars($cmsInfo['zalo_display'], ENT_QUOTES, 'UTF-8');
        $zaloUrlHtml = htmlspecialchars($cmsInfo['zalo_url'], ENT_QUOTES, 'UTF-8');
        $lblWhatsapp = htmlspecialchars($v['lblWhatsapp'], ENT_QUOTES, 'UTF-8');
        $lblWhatsappClick = htmlspecialchars($cmsInfo['whatsapp'], ENT_QUOTES, 'UTF-8');
        $whatsappUrlHtml = htmlspecialchars($cmsInfo['whatsapp_url'], ENT_QUOTES, 'UTF-8');
        $phoneDisplayHtml = htmlspecialchars($cmsInfo['phone'], ENT_QUOTES, 'UTF-8');
        $telHrefRaw = preg_replace('/(?!^)\+/', '', preg_replace('/[^0-9+]/', '', (string) $cmsInfo['tel_href'])) ?? '';
        $telHrefHtml = htmlspecialchars($telHrefRaw, ENT_QUOTES, 'UTF-8');
        $custPhoneHrefRaw = preg_replace('/(?!^)\+/', '', preg_replace('/[^0-9+]/', '', (string) ($data['customer_phone'] ?? ''))) ?? '';
        $custPhoneHref = htmlspecialchars($custPhoneHrefRaw, ENT_QUOTES, 'UTF-8');
        $lblEmail = htmlspecialchars($v['lblEmail'], ENT_QUOTES, 'UTF-8');
        $emailDisplayHtml = htmlspecialchars($cmsInfo['email'], ENT_QUOTES, 'UTF-8');
        $lblAddress = htmlspecialchars($v['lblAddress'], ENT_QUOTES, 'UTF-8');
        $addressVal = htmlspecialchars($cmsInfo['address'], ENT_QUOTES, 'UTF-8');
        $lblHours = htmlspecialchars($v['lblHours'], ENT_QUOTES, 'UTF-8');
        $hoursVal = htmlspecialchars($cmsInfo['hours'], ENT_QUOTES, 'UTF-8');
        $mapsUrlHtml = htmlspecialchars($cmsInfo['maps_url'], ENT_QUOTES, 'UTF-8');
        $btnZalo = htmlspecialchars($v['btnZaloText'], ENT_QUOTES, 'UTF-8') . " ({$lblZaloClick})";
        $btnWhatsapp = htmlspecialchars($v['btnWhatsappText'], ENT_QUOTES, 'UTF-8') . " ({$lblWhatsappClick})";
        $btnMaps = htmlspecialchars($v['btnMaps'], ENT_QUOTES, 'UTF-8');
        $footerBrand = htmlspecialchars($v['footerBrand'], ENT_QUOTES, 'UTF-8');
        $footerWebsite = htmlspecialchars($v['footerWebsite'], ENT_QUOTES, 'UTF-8');
        $footerMaps = htmlspecialchars($v['footerMaps'], ENT_QUOTES, 'UTF-8');

        $html = "
<!DOCTYPE html>
<html lang='{$effectiveLocale}'>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>{$emailTitle} - {$footerBrand}</title>
</head>
<body style='margin: 0; padding: 20px 10px; background-color: #F3F4F6; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif; -webkit-font-smoothing: antialiased;'>
    <div style='max-width: 620px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.08); border: 1px solid #E5E7EB;'>
        
        <!-- HEADER WITH BAMBOO LOGO & TITLE -->
        <div style='background-color: #132A1C; background: linear-gradient(135deg, #132A1C 0%, #1D432B 100%); text-align: center; padding: 28px 20px 22px; border-bottom: 3px solid #D4A359;'>
            <table role='presentation' width='100%' cellspacing='0' cellpadding='0'>
                <tr>
                    <td align='center'>
                        <div style='display: inline-block; background: #ffffff; padding: 8px 14px; border-radius: 14px; box-shadow: 0 4px 12px rgba(0,0,0,0.25); margin-bottom: 12px;'>
                            <img src='https://bamboorestaurant.vn/images/bamboo/bamboo-logo.png' alt='Bamboo Restaurant Phu Quoc' width='110' style='display: block; max-width: 110px; height: auto;'>
                        </div>
                        <div style='color: #D4A359; font-size: 13px; font-weight: bold; letter-spacing: 2px; text-transform: uppercase;'>{$brandBadge}</div>
                        <h1 style='color: #ffffff; margin: 8px 0 4px; font-size: 22px; font-weight: bold;'>{$emailTitle}</h1>
                        <div style='color: #A3D9B5; font-size: 13px; font-style: italic; letter-spacing: 0.5px;'>{$subtitle}</div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- MAIN BODY CONTENT -->
        <div style='padding: 26px 24px; color: #2D3748; line-height: 1.6; font-size: 14px;'>
            
            <p style='margin-top: 0; font-size: 15px;'>
                {$greeting}
            </p>
            <p style='color: #4B5563; margin-bottom: 18px;'>
                {$intro}
            </p>

            <!-- BOOKING CODE HIGHLIGHT CARD -->
            <div style='background: #FAF5EB; border: 2px dashed #D4A359; border-radius: 12px; padding: 16px; margin: 18px 0 22px; text-align: center;'>
                <div style='font-size: 12px; color: #78350F; text-transform: uppercase; font-weight: bold; letter-spacing: 1.5px;'>{$codeLabel}</div>
                <div style='font-size: 26px; font-weight: 800; color: #9E2A2B; letter-spacing: 3px; margin: 6px 0 6px;'>#{$resCode}</div>
                <div style='display: inline-block; background: {$statusBadgeBg}; color: {$statusBadgeColor}; font-size: 12px; font-weight: bold; padding: 5px 14px; border-radius: 9999px;'>
                    {$statusBadge}
                </div>
            </div>

            {$depositHtmlBlock}

            <!-- RESERVATION DETAILS TABLE (ORDER PER A.4) -->
            <div style='font-weight: 700; color: #132A1C; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;'>{$v['sectionDetailsTitle']}</div>
            <table style='width: 100%; border-collapse: collapse; margin-bottom: 22px; font-size: 14px;'>
                <tr>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; width: 38%; color: #6B7280; font-weight: 600;'>{$v['lblDate']}</td>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; font-weight: bold; color: #166534; font-size: 15px;'>{$resDate}</td>
                </tr>
                <tr>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; color: #6B7280; font-weight: 600;'>{$v['lblTime']}</td>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; font-weight: bold; color: #166534; font-size: 15px;'>{$resTime}</td>
                </tr>
                {$festiveRowHtml}
                <tr>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; color: #6B7280; font-weight: 600;'>{$v['lblParty']}</td>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; font-weight: bold; color: #111827;'>{$partyValue}</td>
                </tr>
                <tr>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; color: #6B7280; font-weight: 600;'>{$v['lblZone']}</td>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; font-weight: bold; color: #111827;'>{$zoneLabel}</td>
                </tr>
                {$assignedTableRowHtml}
                <tr>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; color: #6B7280; font-weight: 600;'>{$v['lblPhone']}</td>
                    <td style='padding: 10px 12px; border-bottom: 1px solid #E5E7EB; font-weight: bold; color: #111827;'>
                        <a href='tel:{$custPhoneHref}' style='color: #1E40AF; text-decoration: none;'>{$custPhone}</a>
                    </td>
                </tr>
            </table>

            {$preOrderHtmlBlock}

            {$guestRequestsHtmlBlock}

            <!-- IMPORTANT GUEST GUIDELINES -->
            <div style='background: #F0FDF4; border-left: 4px solid #16A34A; padding: 14px 16px; border-radius: 8px; margin-bottom: 22px; font-size: 13px; color: #14532D;'>
                <div style='font-weight: bold; margin-bottom: 6px; font-size: 14px;'>{$v['noticeTitle']}</div>
                <div style='line-height: 1.65;'>{$changeNoticeHtml}{$festiveLateNoteHtml}{$v['notice2Html']}</div>
            </div>

            <!-- RESTAURANT CONTACT & SUPPORT INFORMATION -->
            <div style='background: #14251B; color: #ffffff; border-radius: 12px; padding: 20px 22px; margin-bottom: 22px; border: 1px solid rgba(212, 163, 89, 0.4);'>
                <div style='color: #D4A359; font-weight: bold; font-size: 14px; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 1px;'>
                    {$v['contactBoxTitle']}
                </div>
                <table style='width: 100%; border-collapse: collapse; font-size: 13px; color: #E5E7EB;'>
                    <tr>
                        <td style='padding: 6px 0; width: 36%; color: #9CA3AF;'>{$lblHotline}</td>
                        <td style='padding: 6px 0;'>
                            <a href='tel:{$telHrefHtml}' style='color: #FBBF24; font-weight: bold; text-decoration: none;'>{$phoneDisplayHtml}</a>
                        </td>
                    </tr>
                    <tr>
                        <td style='padding: 6px 0; color: #9CA3AF;'>{$lblZalo}</td>
                        <td style='padding: 6px 0;'>
                            <a href='{$zaloUrlHtml}' style='color: #38BDF8; font-weight: bold; text-decoration: none;'>{$lblZaloClick}</a>
                        </td>
                    </tr>
                    <tr>
                        <td style='padding: 6px 0; color: #9CA3AF;'>{$lblWhatsapp}</td>
                        <td style='padding: 6px 0;'>
                            <a href='{$whatsappUrlHtml}' style='color: #34D399; font-weight: bold; text-decoration: none;'>{$lblWhatsappClick}</a>
                        </td>
                    </tr>
                    <tr>
                        <td style='padding: 6px 0; color: #9CA3AF;'>{$lblEmail}</td>
                        <td style='padding: 6px 0;'>
                            <a href='mailto:{$emailDisplayHtml}' style='color: #60A5FA; text-decoration: none;'>{$emailDisplayHtml}</a>
                        </td>
                    </tr>
                    <tr>
                        <td style='padding: 6px 0; color: #9CA3AF;'>{$lblAddress}</td>
                        <td style='padding: 6px 0; color: #F3F4F6;'>{$addressVal}</td>
                    </tr>
                    <tr>
                        <td style='padding: 6px 0; color: #9CA3AF;'>{$lblHours}</td>
                        <td style='padding: 6px 0; color: #F3F4F6;'>{$hoursVal}</td>
                    </tr>
                </table>

                <!-- DIRECT ACTION BUTTONS -->
                <div style='margin-top: 18px; text-align: center;'>
                    <a href='{$zaloUrlHtml}' style='display: inline-block; background: #0068FF; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 13px; padding: 10px 18px; border-radius: 8px; margin: 4px;'>
                        {$btnZalo}
                    </a>
                    <a href='{$whatsappUrlHtml}' style='display: inline-block; background: #25D366; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 13px; padding: 10px 18px; border-radius: 8px; margin: 4px;'>
                        {$btnWhatsapp}
                    </a>
                    <a href='{$mapsUrlHtml}' style='display: inline-block; background: #D4A359; color: #14251B; text-decoration: none; font-weight: bold; font-size: 13px; padding: 10px 18px; border-radius: 8px; margin: 4px;'>
                        {$btnMaps}
                    </a>
                </div>
            </div>

            <p style='margin-bottom: 0; text-align: center; color: #6B7280; font-size: 13px;'>
                {$v['closing']}
            </p>
        </div>

        <!-- FOOTER & DELIVERABILITY COMPLIANCE -->
        <div style='background: #0B1910; color: #9CA3AF; text-align: center; padding: 18px 20px; font-size: 12px; border-top: 1px solid #1E293B; line-height: 1.6;'>
            <div style='font-weight: 600; color: #E5E7EB;'>{$footerBrand}</div>
            <div style='color: #94A3B8; font-size: 11px; margin-top: 4px;'>{$addressVal}</div>
            <div style='margin-top: 6px;'>
                <a href='https://bamboorestaurant.vn' style='color: #D4A359; text-decoration: none; font-weight: 600;'>{$footerWebsite}</a> • 
                <a href='{$zaloUrlHtml}' style='color: #38BDF8; text-decoration: none;'>Zalo</a> • 
                <a href='{$whatsappUrlHtml}' style='color: #34D399; text-decoration: none;'>WhatsApp</a> • 
                <a href='{$mapsUrlHtml}' style='color: #9CA3AF; text-decoration: none;'>{$footerMaps}</a>
            </div>
            <div style='color: #64748B; font-size: 11px; margin-top: 8px; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.06);'>
                {$v['disclaimer']}
            </div>
        </div>
    </div>
</body>
</html>
";
        return str_replace("\u{00A0}", '&nbsp;', $html);
    }

    /**
     * Build clean plain-text counterpart (multipart/alternative) matching HTML 1:1 across all 8 languages.
     */
    protected function buildCustomerReservationEmailPlainText(array $data, string $locale = 'en'): string
    {
        $ctx = $this->prepareCustomerReservationEmailContext($data, $locale);
        $v = $ctx['v'];
        $effectiveLocale = $ctx['effectiveLocale'];
        $cmsInfo = $ctx['cmsInfo'];

        $resCode = $ctx['resCode'];
        $custName = $ctx['custName'];
        $custPhone = $ctx['custPhone'];
        $resDate = $ctx['resDateFormatted'];
        $resTime = $ctx['resTime'];
        $guests = (int) $ctx['guests'];
        $zoneLabel = $ctx['zoneLabel'];
        $specialReq = $ctx['sanitizedSpecialReq'];

        if ($ctx['isDepositRequired']) {
            $depAmtFmt = EventDepositService::formatVnd((float) ($data['deposit_amount'] ?? 0));
            $depUnitFmt = EventDepositService::formatVnd((float) ($data['deposit_unit_amount'] ?? 0));
            $depAdults = (int) ($data['adults'] ?? $guests);
            $depKids = (int) ($data['kids'] ?? 0);
            $depEvent = (string) ($data['deposit_reason'] ?? 'Special Event');
            $vietQrUrl = (string) ($data['deposit_vietqr_url'] ?? '');
            $bankName = (string) ($data['bank_short_name'] ?? 'ICB');
            $bankAcc = (string) ($data['bank_account'] ?? '106877259008');
            $bankHolder = (string) ($data['bank_holder'] ?? 'TA NGOC THU');
            $memo = "BAMBOO COC {$resCode}";

            if ($effectiveLocale === 'vi') {
                return "BAMBOO RESTAURANT PHÚ QUỐC - YÊU CẦU ĐẶT BÀN (CHỜ CỌC)\n\n"
                    . "Kính gửi Quý khách {$custName},\n\n"
                    . "Yêu cầu đặt bàn đã nhận — CHƯA xác nhận cho tới khi nhận cọc {$depAmtFmt}.\n"
                    . "Sự kiện: {$depEvent} ({$depAdults} người lớn × {$depUnitFmt}" . ($depKids > 0 ? ", {$depKids} trẻ em miễn cọc" : '') . ")\n\n"
                    . "MÃ ĐẶT BÀN: #{$resCode}\n"
                    . "• Ngày: {$resDate} | Giờ: {$resTime} | Số khách: {$ctx['partyValue']} | Khu vực: {$zoneLabel}\n"
                    . "• Số tiền cọc: {$depAmtFmt}\n"
                    . "• Ngân hàng: {$bankName} | STK: {$bankAcc} | Chủ TK: {$bankHolder}\n"
                    . "• Nội dung chuyển khoản: {$memo}\n"
                    . ($vietQrUrl !== '' ? "• Link mã VietQR: {$vietQrUrl}\n" : '')
                    . "• Địa chỉ: {$cmsInfo['address']}\n"
                    . "• Giờ mở cửa: {$cmsInfo['hours']}\n"
                    . "\nLiên hệ Zalo/WhatsApp: {$cmsInfo['whatsapp']}.\n";
            }

            return "BAMBOO RESTAURANT PHU QUOC - RESERVATION REQUEST (DEPOSIT REQUIRED)\n\n"
                . "Dear {$custName},\n\n"
                . "Your reservation request has been received — NOT confirmed until deposit of {$depAmtFmt} is received.\n"
                . "Event: {$depEvent} ({$depAdults} adult(s) × {$depUnitFmt}" . ($depKids > 0 ? ", {$depKids} child(ren) free" : '') . ")\n\n"
                . "BOOKING CODE: #{$resCode}\n"
                . "• Date: {$resDate} | Time: {$resTime} | Guests: {$ctx['partyValue']} | Area: {$zoneLabel}\n"
                . "• Deposit Amount: {$depAmtFmt}\n"
                . "• Bank: {$bankName} | Account: {$bankAcc} | Holder: {$bankHolder}\n"
                . "• Transfer Memo: {$memo}\n"
                . ($vietQrUrl !== '' ? "• VietQR Link: {$vietQrUrl}\n" : '')
                . "• Address: {$cmsInfo['address']}\n"
                . "• Opening Hours: {$cmsInfo['hours']}\n"
                . "\nContact WhatsApp/Zalo: {$cmsInfo['whatsapp']}.\n";
        }

        $festiveLine = $ctx['isFestive'] ? "• {$v['lblEvening']} {$ctx['festiveEveningLabel']}\n" : '';
        $assignedTablePlainLine = !empty($ctx['assignedTableLabel']) ? "• {$v['lblAssignedTable']} {$ctx['assignedTableLabel']}\n" : '';
        $changeNoticePlainLine = ($v['changeNotice'] !== '') ? "• {$v['changeNotice']}\n" : '';
        $festiveLateNotePlain = $ctx['isFestive'] ? $this->getFestiveLateCancelNote((string) ($data['reservation_date'] ?? ''), $effectiveLocale) : '';
        $festiveLateNotePlainLine = ($festiveLateNotePlain !== '') ? "• {$festiveLateNotePlain}\n" : '';

        $preOrderPlain = '';
        if ($ctx['hasPreorderBlock']) {
            $preOrderPlain .= "\n" . mb_strtoupper($v['lblPreOrder'], 'UTF-8') . "\n";
            if ($ctx['guestPreorderRows'] !== [] || $ctx['guestDecorRow'] !== null) {
                    $frColon = ($effectiveLocale === 'fr') ? "\u{00A0}: " : ': ';
                    foreach ($ctx['guestPreorderRows'] as $row) {
                        $preOrderPlain .= "- {$row['name']} × {$row['qty']}{$frColon}{$row['subtotal_text']}\n";
                    }
                    if ($ctx['guestDecorRow'] !== null) {
                        $preOrderPlain .= "- {$ctx['guestDecorRow']['name']} × {$ctx['guestDecorRow']['qty']}{$frColon}{$ctx['guestDecorRow']['subtotal_text']}\n";
                    }
                    if ($ctx['guestPreorderTotal'] !== null) {
                        $preOrderPlain .= "* {$v['totalLabel']}{$frColon}{$ctx['guestPreorderTotal']}\n";
                    }
            } else {
                foreach ($ctx['guestRawLines'] as $line) {
                    $preOrderPlain .= "- {$line}\n";
                }
            }
            $preOrderPlain .= "{$v['estNote']}\n";
        } elseif ($ctx['isFestive']) {
            $preOrderPlain .= "\n{$v['estNote']}\n";
        }

        $headerTitle = mb_strtoupper($v['footerBrand'] . ' - ' . $v['emailTitle'], 'UTF-8');

        return "{$headerTitle}\n\n"
            . "{$v['greetingPlain']}\n\n"
            . "{$v['introPlain']}\n\n"
            . "--------------------------------------------------\n"
            . ($effectiveLocale === 'fr' ? "{$v['codeLabel']}\u{00A0}: #{$resCode}\n" : "{$v['codeLabel']}: #{$resCode}\n")
            . "{$v['statusBadge']}\n"
            . "--------------------------------------------------\n"
            . mb_strtoupper($v['sectionDetailsTitle'], 'UTF-8') . "\n"
            . "• {$v['lblDate']} {$resDate}\n"
            . "• {$v['lblTime']} {$resTime}\n"
            . $festiveLine
            . "• {$v['lblParty']} {$ctx['partyValue']}\n"
            . "• {$v['lblZone']} {$zoneLabel}\n"
            . $assignedTablePlainLine
            . "• {$v['lblPhone']} {$custPhone}\n"
            . $preOrderPlain
            . "\n" . mb_strtoupper($v['lblNotes'], 'UTF-8') . "\n"
            . ($specialReq !== '' ? $specialReq : $v['noneNotes']) . "\n\n"
            . mb_strtoupper($v['noticeTitle'], 'UTF-8') . "\n"
            . $changeNoticePlainLine
            . $festiveLateNotePlainLine
            . "• {$v['notice2Plain']}\n\n"
            . ($effectiveLocale === 'fr' ? "{$v['contactBoxTitle']}\u{00A0}:\n" : "{$v['contactBoxTitle']}:\n")
            . "• {$v['lblZalo']} {$cmsInfo['zalo_url']} ({$cmsInfo['zalo_display']})\n"
            . "• {$v['lblWhatsapp']} {$cmsInfo['whatsapp_url']} ({$cmsInfo['whatsapp']})\n"
            . "• {$v['lblHotline']} {$cmsInfo['phone']}\n"
            . "• {$v['lblEmail']} {$cmsInfo['email']}\n"
            . "• {$v['lblAddress']} {$cmsInfo['address']}\n"
            . ($effectiveLocale === 'fr' ? "• {$v['btnMaps']}\u{00A0}: {$cmsInfo['maps_url']}\n" : "• {$v['btnMaps']}: {$cmsInfo['maps_url']}\n")
            . "• {$v['lblHours']} {$cmsInfo['hours']}\n\n"
            . "{$v['closing']}\n"
            . "© 2026 {$v['footerBrand']}.\n"
            . "{$v['disclaimer']}";
    }

    /**
     * Build luxurious, mobile-responsive HTML Email template for Customer Thank-You.
     * Full language support: vi, en, ru, de, ja, ko, fr.
     */
    protected function buildCustomerThankYouEmailHtml(array $data, string $locale = 'en'): string
    {
        $resCode = htmlspecialchars($data['reservation_code'] ?? 'BB-00000');
        $custName = htmlspecialchars($data['customer_name'] ?? 'Quý Khách');
        $resDate = htmlspecialchars($data['reservation_date'] ?? date('Y-m-d'));
        $resTime = htmlspecialchars($data['reservation_time'] ?? '18:30');
        $guests = (int) ($data['guest_count'] ?? 2);
        $zoneLabel = htmlspecialchars($data['preferred_zone_label'] ?? '');

        $googleMapsUrl = 'https://maps.app.goo.gl/RZxp8UF62TWE6ovq9';

        $dict = [
            'vi' => [
                'emailTitle' => 'THƯ CẢM ƠN QUÝ KHÁCH',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • PHÚ QUỐC',
                'subtitle' => 'HẢI SẢN NƯỚNG CỦI & HOÀNG HÔN BÃI BIỂN ÔNG LANG',
                'greeting' => "Kính gửi Quý khách <strong style='color: #132A1C; font-size: 16px;'>{$custName}</strong>,",
                'intro' => "Toàn thể ban quản lý và đội ngũ nhân viên <strong>Bamboo Restaurant Phú Quốc</strong> xin gửi lời cảm ơn chân thành và sâu sắc nhất tới Quý khách vì đã ghé thăm và thưởng thức bữa ăn tại nhà hàng chúng tôi.",
                'experience' => "Chúng tôi hy vọng Quý khách đã có những phút giây thư giãn thật tuyệt vời bên gia đình và bạn bè, thưởng thức trọn vẹn hương vị hải sản tươi nướng than củi mộc mạc cùng khung cảnh hoàng hôn lãng mạn bên bờ biển Ông Lang.",
                'recapTitle' => 'THÔNG TIN BỮA ĂN VỪA QUA',
                'lblCode' => 'Mã đặt bàn:',
                'lblDate' => 'Ngày dùng bữa:',
                'lblTime' => 'Giờ hẹn:',
                'lblGuests' => 'Số khách:',
                'guestsVal' => "{$guests} người",
                'lblZone' => 'Khu vực:',
                'reviewTitle' => '🌟 ĐÁNH GIÁ TRẢI NGHIỆM CỦA BẠN',
                'reviewPrompt' => "Sự hài lòng và niềm vui của Quý khách chính là nguồn động lực to lớn nhất cho đội ngũ Bamboo. Nếu Quý khách cảm thấy hài lòng với bữa ăn và phong cách phục vụ chu đáo, xin hãy dành 1 phút để lại đánh giá 5 sao trên Google Maps giúp chúng tôi nhé!",
                'reviewBtn' => '⭐ Đánh Giá Trải Nghiệm Trên Google Maps (5 Sao)',
                'feedbackTitle' => 'Lắng Nghe & Đóng Góp Ý Kiến:',
                'feedbackPrompt' => "Nếu có bất kỳ điều gì khiến Quý khách chưa thật sự vừa ý hoặc cần góp ý để nhà hàng hoàn thiện hơn, xin đừng ngần ngại nhắn tin trực tiếp qua Hotline hoặc WhatsApp/Zalo. Chúng tôi luôn trân trọng lắng nghe mọi chia sẻ quý báu từ Quý khách.",
                'welcomeBack' => "Bamboo Restaurant luôn mở rộng vòng tay chào đón Quý khách cùng gia đình trong những chuyến ghé thăm đảo ngọc Phú Quốc tiếp theo!",
                'contactBoxTitle' => '🎋 THÔNG TIN LIÊN HỆ & ĐẶT BÀN',
                'lblAddress' => 'Địa chỉ:',
                'addressVal' => $this->getCmsContactInfo('vi')['address'],
                'lblHotline' => 'Hotline / Điện thoại:',
                'lblWhatsapp' => 'WhatsApp / Zalo:',
                'lblHours' => 'Giờ mở cửa:',
                'hoursVal' => '10:00 – 23:00 (Mở cửa tất cả các ngày)',
                'signature' => 'Trân trọng cảm ơn và kính chúc Quý khách luôn ngập tràn niềm vui!<br><strong>Đội ngũ Bamboo Restaurant Phú Quốc</strong>',
                'disclaimer' => 'Thư cảm ơn từ hệ thống Bamboo Restaurant Phú Quốc sau khi quý khách dùng bữa tại nhà hàng.',
            ],
            'en' => [
                'emailTitle' => 'THANK YOU FOR DINING WITH US',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • PHU QUOC ISLAND',
                'subtitle' => 'WOODFIRE SEAFOOD & SUNSET DINING • ONG LANG BEACH',
                'greeting' => "Dear Valued Guest <strong style='color: #132A1C; font-size: 16px;'>{$custName}</strong>,",
                'intro' => "On behalf of the entire team and management at <strong>Bamboo Restaurant Phu Quoc</strong>, we would like to express our heartfelt gratitude for choosing to dine with us today.",
                'experience' => "We sincerely hope you had a wonderful and memorable evening, savoring our fresh woodfire seafood flavors and the breathtaking sunset over pristine Ong Lang Beach.",
                'recapTitle' => 'YOUR DINING VISIT DETAILS',
                'lblCode' => 'Booking Code:',
                'lblDate' => 'Dining Date:',
                'lblTime' => 'Time:',
                'lblGuests' => 'Party Size:',
                'guestsVal' => "{$guests} guests",
                'lblZone' => 'Seating Area:',
                'reviewTitle' => '🌟 SHARE YOUR EXPERIENCE',
                'reviewPrompt' => "Your satisfaction and happiness are our greatest reward. If you enjoyed your dining experience and our hospitality, would you kindly take a minute to share a 5-star review on Google Maps? It truly means the world to our kitchen and service team!",
                'reviewBtn' => '⭐ Share Your 5-Star Review on Google Maps',
                'feedbackTitle' => 'Direct Feedback & Suggestions:',
                'feedbackPrompt' => "If any aspect of your visit fell short of perfection, please feel free to reach out to us directly via WhatsApp or email. We are deeply committed to listening to our guests and continuously improving.",
                'welcomeBack' => "We look forward to welcoming you, your family, and your friends back on your next trip to tropical Phu Quoc Island!",
                'contactBoxTitle' => '🎋 CONTACT & LOCATION INFORMATION',
                'lblAddress' => 'Address:',
                'addressVal' => $this->getCmsContactInfo('en')['address'],
                'lblHotline' => 'Hotline / Phone:',
                'lblWhatsapp' => 'WhatsApp / Zalo:',
                'lblHours' => 'Opening Hours:',
                'hoursVal' => '10:00 AM – 11:00 PM (Daily)',
                'signature' => 'Warmest regards and best wishes,<br><strong>The Bamboo Restaurant Phu Quoc Team</strong>',
                'disclaimer' => 'Thank-you email from Bamboo Restaurant Phu Quoc following your recent dining visit.',
            ],
            'ru' => [
                'emailTitle' => 'БЛАГОДАРИМ ЗА ВАШ ВИЗИТ',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • ОСТРОВ ФУКУОК',
                'subtitle' => 'МОРЕПРОДУКТЫ НА ДРОВЯНОМ ГРИЛЕ И УЖИН НА ЗАКАТЕ • ПЛЯЖ ОНГ ЛАНГ',
                'greeting' => "Здравствуйте, уважаемый гость <strong style='color: #132A1C; font-size: 16px;'>{$custName}</strong>,",
                'intro' => "Команда и руководство <strong>Bamboo Restaurant Phu Quoc</strong> искренне благодарят вас за визит и за то, что провели этот вечер с нами!",
                'experience' => "Мы очень надеемся, что вам понравились свежие морепродукты на дровяном гриле, тёплая атмосфера и чарующий закат на пляже Онг Ланг.",
                'recapTitle' => 'ДЕТАЛИ ВАШЕГО ВИЗИТА',
                'lblCode' => 'Код бронирования:',
                'lblDate' => 'Дата ужина:',
                'lblTime' => 'Время:',
                'lblGuests' => 'Гостей:',
                'guestsVal' => "{$guests} чел.",
                'lblZone' => 'Зона:',
                'reviewTitle' => '🌟 ВАШ ОТЗЫВ ОЧЕНЬ ВАЖЕН ДЛЯ НАС',
                'reviewPrompt' => "Ваша улыбка и удовольствие — главная награда для нас. Если вам понравилось у нас, пожалуйста, уделите минутку и оставьте отзыв 5 звёзд на Google Maps. Это лучшая поддержка для наших поваров и всей команды!",
                'reviewBtn' => '⭐ Оставить отзыв 5 звёзд на Google Maps',
                'feedbackTitle' => 'Прямая связь с нами:',
                'feedbackPrompt' => "Если что-то было не идеально или у вас есть пожелания, напишите нам напрямую в WhatsApp. Мы ценим мнение каждого гостя и стремимся быть лучше каждый день.",
                'welcomeBack' => "Будем счастливы снова приветствовать вас при следующей поездке на солнечный остров Фукуок!",
                'contactBoxTitle' => '🎋 КОНТАКТЫ И МАРШРУТ',
                'lblAddress' => 'Адрес:',
                'addressVal' => $this->getCmsContactInfo('ru')['address'],
                'lblHotline' => 'Телефон:',
                'lblWhatsapp' => 'WhatsApp / Zalo:',
                'lblHours' => 'Часы работы:',
                'hoursVal' => '10:00 – 23:00 (Ежедневно)',
                'signature' => 'С наилучшими пожеланиями,<br><strong>Команда Bamboo Restaurant Phu Quoc</strong>',
                'disclaimer' => 'Письмо с благодарностью от Bamboo Restaurant Phu Quoc после вашего визита.',
            ],
            'de' => [
                'emailTitle' => 'VIELEN DANK FÜR IHREN BESUCH',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • INSEL PHU QUOC',
                'subtitle' => 'HOLZFEUER-MEERESFRÜCHTE & DINNER BEI SONNENUNTERGANG • ONG LANG STRAND',
                'greeting' => "Sehr geehrte(r) <strong style='color: #132A1C; font-size: 16px;'>{$custName}</strong>,",
                'intro' => "Das gesamte Team des <strong>Bamboo Restaurant Phu Quoc</strong> bedankt sich ganz herzlich für Ihren Besuch und Ihr Vertrauen.",
                'experience' => "Wir hoffen sehr, dass Sie einen wunderbaren Abend bei frischen Meeresfrüchten vom Holzfeuer und dem traumhaften Sonnenuntergang am Strand von Ong Lang verbracht haben.",
                'recapTitle' => 'DETAILS ZU IHREM BESUCH',
                'lblCode' => 'Reservierungscode:',
                'lblDate' => 'Datum:',
                'lblTime' => 'Uhrzeit:',
                'lblGuests' => 'Personen:',
                'guestsVal' => "{$guests} Personen",
                'lblZone' => 'Bereich:',
                'reviewTitle' => '🌟 IHRE BEWERTUNG IST UNS WICHTIG',
                'reviewPrompt' => "Ihre Zufriedenheit liegt uns sehr am Herzen. Wenn es Ihnen bei uns gefallen hat, würden wir uns über eine kurze 5-Sterne-Bewertung auf Google Maps riesig freuen!",
                'reviewBtn' => '⭐ 5-Sterne-Bewertung auf Google Maps abgeben',
                'feedbackTitle' => 'Ihr persönliches Feedback:',
                'feedbackPrompt' => "Sollte etwas nicht zu Ihrer vollsten Zufriedenheit gewesen sein, zögern Sie bitte nicht, uns direkt via WhatsApp oder E-Mail zu kontaktieren. Wir schätzen Ihre Anregungen sehr.",
                'welcomeBack' => "Wir freuen uns schon darauf, Sie bei Ihrer nächsten Reise nach Phu Quoc wieder bei uns begrüßen zu dürfen!",
                'contactBoxTitle' => '🎋 KONTAKT & ANFAHRT',
                'lblAddress' => 'Adresse:',
                'addressVal' => $this->getCmsContactInfo('de')['address'],
                'lblHotline' => 'Hotline / Telefon:',
                'lblWhatsapp' => 'WhatsApp / Zalo:',
                'lblHours' => 'Öffnungszeiten:',
                'hoursVal' => '10:00 – 23:00 Uhr (Täglich)',
                'signature' => 'Herzliche Grüße,<br><strong>Ihr Team vom Bamboo Restaurant Phu Quoc</strong>',
                'disclaimer' => 'Dankschreiben des Bamboo Restaurant Phu Quoc nach Ihrem Restaurantbesuch.',
            ],
            'ja' => [
                'emailTitle' => 'ご来店誠にありがとうございました',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • フーコック島',
                'subtitle' => '薪火焼きシーフード＆サンセットダイニング • オンランビーチ',
                'greeting' => "<strong>{$custName}</strong> 様、",
                'intro' => "この度は<strong>バンブーレストラン・フーコック</strong>にご来店いただき、誠にありがとうございました。",
                'experience' => "当店自慢の新鮮な薪火焼きシーフードと、オンランビーチの美しい夕日をお楽しみいただけましたでしょうか。穏やかで心地よいひとときをお過ごしいただけておりましたら幸いです。",
                'recapTitle' => 'ご来店情報のご確認',
                'lblCode' => 'ご予約番号:',
                'lblDate' => 'ご来店日:',
                'lblTime' => '時間:',
                'lblGuests' => 'ご利用人数:',
                'guestsVal' => "{$guests} 名様",
                'lblZone' => 'お席のエリア:',
                'reviewTitle' => '🌟 ご感想をお聞かせください',
                'reviewPrompt' => "お客様の笑顔とご満足が、スタッフ一同にとって何よりの喜びです。もしお料理やサービスをお気に召していただけましたら、ぜひGoogleマップでの温かいクチコミ（★5つ）をお寄せいただけますと大変励みになります！",
                'reviewBtn' => '⭐ Googleマップで5つ星クチコミを投稿する',
                'feedbackTitle' => 'お客様からのご意見・ご要望：',
                'feedbackPrompt' => "万が一至らない点がございましたら、今後のサービス向上のため、WhatsAppやお電話にて率直なご意見をお聞かせいただけますと幸いです。",
                'welcomeBack' => "またフーコック島にお越しの際は、ぜひお立ち寄りください。スタッフ一同、心よりお待ち申し上げております。",
                'contactBoxTitle' => '🎋 店舗連絡先・次回のご予約',
                'lblAddress' => '住所:',
                'addressVal' => $this->getCmsContactInfo('ja')['address'],
                'lblHotline' => 'お電話:',
                'lblWhatsapp' => 'WhatsApp / Zalo:',
                'lblHours' => '営業時間:',
                'hoursVal' => '10:00 – 23:00（年中無休）',
                'signature' => '心よりの感謝を込めて、<br><strong>バンブーレストラン・フーコック スタッフ一同</strong>',
                'disclaimer' => '本メールはバンブーレストラン・フーコックより、ご来店いただいたお客様へお送りしております。',
            ],
            'ko' => [
                'emailTitle' => '방문해 주셔서 진심으로 감사드립니다',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • 푸꾸옥 섬',
                'subtitle' => '장작구이 해산물 & 선셋 다이닝 • 옹랑 비치',
                'greeting' => "<strong>{$custName}</strong> 고객님,",
                'intro' => "<strong>푸꾸옥 밤부 레스토랑</strong>을 찾아주시고 저희와 함께 소중한 식사 시간을 보내주셔서 진심으로 감사드립니다.",
                'experience' => "신선한 장작구이 해산물 요리와 옹랑 해변의 낭만적인 노을 속에서 행복하고 편안한 시간 되셨기를 바랍니다.",
                'recapTitle' => '고객님 방문 내역',
                'lblCode' => '예약 번호:',
                'lblDate' => '방문 날짜:',
                'lblTime' => '방문 시간:',
                'lblGuests' => '방문 인원:',
                'guestsVal' => "{$guests} 명",
                'lblZone' => '좌석 구역:',
                'reviewTitle' => '🌟 고객님의 소중한 후기',
                'reviewPrompt' => "고객님의 만족은 저희 팀의 가장 큰 기쁨이자 보람입니다. 오늘 식사가 만족스러우셨다면 구글 지도(Google Maps)에 따뜻한 별점 5점과 소중한 후기를 남겨주시면 큰 힘이 됩니다!",
                'reviewBtn' => '⭐ 구글 지도에 별점 5점 후기 남기기',
                'feedbackTitle' => '고객 의견 수렴 및 피드백:',
                'feedbackPrompt' => "혹시라도 이용 중 불편하셨던 점이나 아쉬운 부분이 있으셨다면 WhatsApp 또는 전화로 언제든 편하게 말씀해 주세요. 더욱 정성껏 개선하겠습니다.",
                'welcomeBack' => "다음 푸꾸옥 여행에서도 다시 모실 수 있기를 기대하며, 늘 건강과 행복이 가득하시길 바랍니다.",
                'contactBoxTitle' => '🎋 문의 및 다음 예약',
                'lblAddress' => '주소:',
                'addressVal' => $this->getCmsContactInfo('ko')['address'],
                'lblHotline' => '문의 전화:',
                'lblWhatsapp' => 'WhatsApp / Zalo:',
                'lblHours' => '영업 시간:',
                'hoursVal' => '10:00 – 23:00 (연중무휴)',
                'signature' => '감사한 마음을 담아,<br><strong>푸꾸옥 밤부 레스토랑 임직원 일동</strong>',
                'disclaimer' => '본 메일은 푸꾸옥 밤부 레스토랑을 이용해 주신 고객님께 발송되는 감사 서신입니다.',
            ],
            'fr' => [
                'emailTitle' => 'MERCI POUR VOTRE VISITE',
                'brandBadge' => '🎋 BAMBOO RESTAURANT • ÎLE DE PHU QUOC',
                'subtitle' => 'FRUITS DE MER AU FEU DE BOIS & COUCHER DE SOLEIL • PLAGE D’ONG LANG',
                'greeting' => "Cher(e) <strong style='color: #132A1C; font-size: 16px;'>{$custName}</strong>,",
                'intro' => "Toute l'équipe et la direction du <strong>Bamboo Restaurant Phu Quoc</strong> tiennent à vous remercier très chaleureusement pour votre visite.",
                'experience' => "Nous espérons sincèrement que vous avez passé un moment inoubliable, en savourant nos fruits de mer grillés au feu de bois face au magnifique coucher de soleil de la plage d'Ong Lang.",
                'recapTitle' => 'RÉCAPITULATIF DE VOTRE VISITE',
                'lblCode' => 'Code de réservation :',
                'lblDate' => 'Date du repas :',
                'lblTime' => 'Heure :',
                'lblGuests' => 'Couverts :',
                'guestsVal' => "{$guests} personnes",
                'lblZone' => 'Espace :',
                'reviewTitle' => '🌟 VOTRE AVIS COMPTE POUR NOUS',
                'reviewPrompt' => "Votre satisfaction est notre plus belle récompense. Si vous avez apprécié votre expérience parmi nous, nous vous serions très reconnaissants de bien vouloir laisser un avis 5 étoiles sur Google Maps !",
                'reviewBtn' => '⭐ Laisser un avis 5 étoiles sur Google Maps',
                'feedbackTitle' => 'Vos retours directs :',
                'feedbackPrompt' => "Si un aspect quelconque de notre service n'a pas été à la hauteur de vos attentes, n'hésitez pas à nous en faire part directement par WhatsApp ou email. Votre avis compte énormément pour nous.",
                'welcomeBack' => "Nous serons ravis de vous accueillir à nouveau lors de votre prochain séjour sur l'île de Phu Quoc !",
                'contactBoxTitle' => '🎋 CONTACT ET INFORMATIONS',
                'lblAddress' => 'Adresse :',
                'addressVal' => $this->getCmsContactInfo('fr')['address'],
                'lblHotline' => 'Téléphone :',
                'lblWhatsapp' => 'WhatsApp / Zalo :',
                'lblHours' => 'Horaires :',
                'hoursVal' => '10:00 – 23:00 (Tous les jours)',
                'signature' => 'Avec nos remerciements les plus chaleureux,<br><strong>L\'équipe du Bamboo Restaurant Phu Quoc</strong>',
                'disclaimer' => 'Email de remerciement envoyé par Bamboo Restaurant Phu Quoc suite à votre visite.',
            ],
        ];

        $v = $dict[$locale] ?? $dict['en'];
        $emailTitle = $v['emailTitle'];
        $brandBadge = $v['brandBadge'];
        $subtitle = $v['subtitle'];
        $greeting = $v['greeting'];
        $intro = $v['intro'];
        $experience = $v['experience'];
        $recapTitle = $v['recapTitle'];
        $lblCode = $v['lblCode'];
        $lblDate = $v['lblDate'];
        $lblTime = $v['lblTime'];
        $lblGuests = $v['lblGuests'];
        $guestsVal = $v['guestsVal'];
        $lblZone = $v['lblZone'];
        $zoneDisplay = $zoneLabel ?: 'Bamboo Garden / Beach';
        $reviewTitle = $v['reviewTitle'];
        $reviewPrompt = $v['reviewPrompt'];
        $reviewBtn = $v['reviewBtn'];
        $feedbackTitle = $v['feedbackTitle'];
        $feedbackPrompt = $v['feedbackPrompt'];
        $welcomeBack = $v['welcomeBack'];
        $contactBoxTitle = $v['contactBoxTitle'];
        $lblAddress = $v['lblAddress'];
        $addressVal = $v['addressVal'];
        $lblHotline = $v['lblHotline'];
        $lblWhatsapp = $v['lblWhatsapp'];
        $lblHours = $v['lblHours'];
        $hoursVal = $v['hoursVal'];
        $signature = $v['signature'];
        $disclaimer = $v['disclaimer'];

        $html = "
<!DOCTYPE html>
<html lang='{$locale}'>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>{$emailTitle} - Bamboo Restaurant Phu Quoc</title>
</head>
<body style='margin: 0; padding: 20px 10px; background-color: #F3F4F6; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif; -webkit-font-smoothing: antialiased;'>
    <div style='max-width: 620px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.08); border: 1px solid #E5E7EB;'>
        
        <!-- HEADER WITH BAMBOO LOGO & GOLD TITLE -->
        <div style='background: linear-gradient(135deg, #132A1C 0%, #1D432B 100%); text-align: center; padding: 30px 20px 24px; border-bottom: 3px solid #D4A359;'>
            <table role='presentation' width='100%' cellspacing='0' cellpadding='0'>
                <tr>
                    <td align='center'>
                        <div style='display: inline-block; background: #ffffff; padding: 8px 14px; border-radius: 14px; box-shadow: 0 4px 12px rgba(0,0,0,0.25); margin-bottom: 12px;'>
                            <img src='https://bamboorestaurant.vn/images/bamboo/bamboo-logo.png' alt='Bamboo Restaurant Phú Quốc' width='110' style='display: block; max-width: 110px; height: auto;'>
                        </div>
                        <div style='color: #D4A359; font-size: 13px; font-weight: bold; letter-spacing: 2px; text-transform: uppercase;'>{$brandBadge}</div>
                        <h1 style='color: #ffffff; margin: 8px 0 4px; font-size: 22px; font-weight: bold;'>{$emailTitle}</h1>
                        <div style='color: #A3D9B5; font-size: 13px; font-style: italic; letter-spacing: 0.5px;'>{$subtitle}</div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- MAIN BODY CONTENT -->
        <div style='padding: 26px 24px; color: #2D3748; line-height: 1.6; font-size: 14px;'>
            
            <p style='margin-top: 0; font-size: 16px;'>
                {$greeting}
            </p>
            <p style='color: #374151; font-size: 14.5px;'>
                {$intro}
            </p>
            <p style='color: #4B5563; font-size: 14px; background: #F9FAFB; padding: 14px 16px; border-radius: 10px; border-left: 4px solid #D4A359; margin: 16px 0 22px;'>
                {$experience}
            </p>

            <!-- VISIT RECAP CHIP -->
            <div style='background: #FAF5EB; border: 1px dashed #D4A359; border-radius: 12px; padding: 14px 18px; margin-bottom: 22px;'>
                <div style='font-size: 12px; color: #78350F; text-transform: uppercase; font-weight: bold; letter-spacing: 1px; margin-bottom: 8px;'>
                    🎋 {$recapTitle}
                </div>
                <table style='width: 100%; border-collapse: collapse; font-size: 13px;'>
                    <tr>
                        <td style='padding: 4px 0; color: #6B7280; width: 35%; font-weight: 600;'>{$lblCode}</td>
                        <td style='padding: 4px 0; font-weight: bold; color: #9E2A2B;'>#{$resCode}</td>
                    </tr>
                    <tr>
                        <td style='padding: 4px 0; color: #6B7280; font-weight: 600;'>{$lblDate}</td>
                        <td style='padding: 4px 0; font-weight: bold; color: #166534;'>{$resDate} ({$resTime})</td>
                    </tr>
                    <tr>
                        <td style='padding: 4px 0; color: #6B7280; font-weight: 600;'>{$lblGuests}</td>
                        <td style='padding: 4px 0; font-weight: bold; color: #111827;'>{$guestsVal}</td>
                    </tr>
                    <tr>
                        <td style='padding: 4px 0; color: #6B7280; font-weight: 600;'>{$lblZone}</td>
                        <td style='padding: 4px 0; color: #374151;'>{$zoneDisplay}</td>
                    </tr>
                </table>
            </div>

            <!-- PROMINENT GOOGLE MAPS REVIEW CALL TO ACTION -->
            <div style='background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border: 2px solid #F59E0B; border-radius: 14px; padding: 22px 20px; text-align: center; margin-bottom: 24px; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.15);'>
                <div style='font-size: 15px; font-weight: bold; color: #92400E; margin-bottom: 6px;'>
                    {$reviewTitle}
                </div>
                <div style='font-size: 20px; color: #D97706; margin-bottom: 8px;'>
                    ⭐⭐⭐⭐⭐
                </div>
                <p style='color: #78350F; font-size: 13.5px; margin: 0 0 16px; line-height: 1.5;'>
                    {$reviewPrompt}
                </p>
                <div>
                    <a href='{$googleMapsUrl}' target='_blank' style='display: inline-block; background: linear-gradient(135deg, #132A1C 0%, #1D432B 100%); border: 2px solid #D4A359; color: #FFFFFF; font-size: 15px; padding: 13px 26px; border-radius: 50px; font-weight: bold; text-decoration: none; box-shadow: 0 4px 14px rgba(212, 163, 89, 0.4);'>
                        {$reviewBtn}
                    </a>
                </div>
            </div>

            <!-- DIRECT PRIVATE FEEDBACK -->
            <div style='background: #F0FDF4; border: 1px solid #BBF7D0; border-radius: 10px; padding: 14px 16px; margin-bottom: 22px; font-size: 13px; color: #166534;'>
                <strong style='font-size: 13.5px;'>💬 {$feedbackTitle}</strong>
                <p style='margin: 6px 0 0; line-height: 1.55; color: #14532D;'>
                    {$feedbackPrompt}
                </p>
            </div>

            <p style='color: #374151; font-size: 14px; font-style: italic; text-align: center; margin-bottom: 22px;'>
                {$welcomeBack}
            </p>

            <!-- RESTAURANT CONTACT & ASSISTANCE -->
            <div style='background: #14251B; color: #ffffff; border-radius: 12px; padding: 20px 22px; margin-bottom: 20px; border: 1px solid rgba(212, 163, 89, 0.4);'>
                <div style='color: #D4A359; font-weight: bold; font-size: 13px; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 1px;'>
                    {$contactBoxTitle}
                </div>
                <table style='width: 100%; border-collapse: collapse; font-size: 13px; color: #E5E7EB;'>
                    <tr>
                        <td style='padding: 5px 0; width: 36%; color: #9CA3AF;'>{$lblHotline}</td>
                        <td style='padding: 5px 0;'>
                            <a href='tel:+84989259626' style='color: #FBBF24; font-weight: bold; text-decoration: none;'>+84 989 259 626</a>
                        </td>
                    </tr>
                    <tr>
                        <td style='padding: 5px 0; color: #9CA3AF;'>{$lblWhatsapp}</td>
                        <td style='padding: 5px 0;'>
                            <a href='https://wa.me/84989259626' style='color: #34D399; font-weight: bold; text-decoration: none;'>+84 989 259 626</a> / 
                            <a href='https://zalo.me/0989259626' style='color: #38BDF8; font-weight: bold; text-decoration: none;'>Zalo</a>
                        </td>
                    </tr>
                    <tr>
                        <td style='padding: 5px 0; color: #9CA3AF;'>✉️ Email:</td>
                        <td style='padding: 5px 0;'>
                            <a href='mailto:bamboorestaurant.vn@gmail.com' style='color: #60A5FA; text-decoration: none;'>bamboorestaurant.vn@gmail.com</a>
                        </td>
                    </tr>
                    <tr>
                        <td style='padding: 5px 0; color: #9CA3AF;'>{$lblAddress}</td>
                        <td style='padding: 5px 0; color: #F3F4F6;'>{$addressVal}</td>
                    </tr>
                    <tr>
                        <td style='padding: 5px 0; color: #9CA3AF;'>{$lblHours}</td>
                        <td style='padding: 5px 0; color: #F3F4F6;'>{$hoursVal}</td>
                    </tr>
                </table>

                <div style='margin-top: 16px; text-align: center;'>
                    <a href='https://wa.me/84989259626' style='display: inline-block; background: #25D366; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 13px; padding: 9px 18px; border-radius: 8px; margin: 3px;'>
                        💬 WhatsApp
                    </a>
                    <a href='https://zalo.me/0989259626' style='display: inline-block; background: #0068FF; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 13px; padding: 9px 18px; border-radius: 8px; margin: 3px;'>
                        💬 Zalo Bamboo
                    </a>
                    <a href='{$googleMapsUrl}' target='_blank' style='display: inline-block; background: #D4A359; color: #14251B; text-decoration: none; font-weight: bold; font-size: 13px; padding: 9px 18px; border-radius: 8px; margin: 3px;'>
                        🗺️ Google Maps
                    </a>
                </div>
            </div>

            <p style='text-align: center; color: #4B5563; font-size: 13.5px; line-height: 1.6; margin: 20px 0 0;'>
                {$signature}
            </p>
        </div>

        <!-- FOOTER & DELIVERABILITY COMPLIANCE -->
        <div style='background: #0B1910; color: #9CA3AF; text-align: center; padding: 18px 20px; font-size: 12px; border-top: 1px solid #1E293B; line-height: 1.6;'>
            <div style='font-weight: 600; color: #E5E7EB;'>Bamboo Restaurant Phú Quốc</div>
            <div style='color: #94A3B8; font-size: 11px; margin-top: 4px;'>Dinh Bà, Bãi biển Ông Lang, Cửa Dương, TP. Phú Quốc, Kiên Giang 92500, Việt Nam</div>
            <div style='margin-top: 6px;'>
                <a href='https://bamboorestaurant.vn' style='color: #D4A359; text-decoration: none; font-weight: 600;'>bamboorestaurant.vn</a> • 
                <a href='https://wa.me/84989259626' style='color: #34D399; text-decoration: none;'>WhatsApp</a> • 
                <a href='https://zalo.me/0989259626' style='color: #38BDF8; text-decoration: none;'>Zalo</a> • 
                <a href='{$googleMapsUrl}' style='color: #9CA3AF; text-decoration: none;'>Google Maps</a>
            </div>
            <div style='color: #64748B; font-size: 11px; margin-top: 8px; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.06);'>
                {$disclaimer}
            </div>
        </div>
    </div>
</body>
</html>
";
    }

    /**
     * Build clean plain-text counterpart for customer thank-you email.
     */
    protected function buildCustomerThankYouEmailPlainText(array $data, string $locale = 'en'): string
    {
        $resCode = $data['reservation_code'] ?? 'BB-00000';
        $custName = $data['customer_name'] ?? 'Quý Khách';
        $resDate = $data['reservation_date'] ?? date('Y-m-d');
        $resTime = $data['reservation_time'] ?? '18:30';
        $guests = (int) ($data['guest_count'] ?? 2);
        $mapsUrl = 'https://maps.app.goo.gl/RZxp8UF62TWE6ovq9';

        if ($locale === 'vi') {
            return "BAMBOO RESTAURANT PHÚ QUỐC - THƯ CẢM ƠN QUÝ KHÁCH\n"
                . "Hải Sản Nướng Củi & Ngắm Hoàng Hôn Bãi Biển Ông Lang\n\n"
                . "Kính gửi Quý khách {$custName},\n\n"
                . "Bamboo Restaurant Phú Quốc xin chân thành cảm ơn Quý khách vì đã ghé thăm và dùng bữa tại nhà hàng chúng tôi vào ngày {$resDate}.\n"
                . "Chúng tôi hy vọng Quý khách đã có một khoảng thời gian ấm cúng và ngon miệng bên người thân.\n\n"
                . "Mã phiếu đặt bàn: #{$resCode} ({$guests} khách • {$resTime})\n\n"
                . "ĐÁNH GIÁ TRẢI NGHIỆM TRÊN GOOGLE MAPS:\n"
                . "Nếu Quý khách hài lòng với bữa ăn và sự phục vụ, xin hãy dành 1 phút để lại đánh giá 5 sao trên Google Maps giúp chúng tôi nhé:\n"
                . "{$mapsUrl}\n\n"
                . "GÓP Ý & HỖ TRỢ TRỰC TIẾP:\n"
                . "• WhatsApp: https://wa.me/84989259626 (+84 989 259 626)\n"
                . "• Zalo Bamboo: https://zalo.me/0989259626 (0989 259 626)\n"
                . "• Hotline: +84 989 259 626\n"
                . "• Địa chỉ: " . $this->getCmsContactInfo('vi')['address'] . "\n"
                . "• Website: https://bamboorestaurant.vn\n\n"
                . "Bamboo Restaurant rất hân hạnh được đón tiếp Quý khách trong những chuyến du lịch Phú Quốc tiếp theo!\n"
                . "© 2026 Bamboo Restaurant Phu Quoc.";
        }

        return "BAMBOO RESTAURANT PHU QUOC - THANK YOU FOR DINING WITH US\n"
            . "Woodfire Seafood & Sunset Dining • Ong Lang Beach\n\n"
            . "Dear Valued Guest {$custName},\n\n"
            . "Thank you so much for dining with us at Bamboo Restaurant Phu Quoc on {$resDate}.\n"
            . "We sincerely hope you enjoyed a memorable evening savoring our fresh woodfire seafood and the tranquil beach sunset.\n\n"
            . "Booking Code: #{$resCode} ({$guests} guests • {$resTime})\n\n"
            . "SHARE YOUR 5-STAR REVIEW ON GOOGLE MAPS:\n"
            . "Your review means the world to our team! Please take a moment to share your experience:\n"
            . "{$mapsUrl}\n\n"
            . "DIRECT CONTACT & FEEDBACK:\n"
            . "• WhatsApp: https://wa.me/84989259626 (+84 989 259 626)\n"
            . "• Hotline / Phone: +84 989 259 626\n"
            . "• Address: Chua Ong Lane, Ong Lang Beach, Cua Duong, Phu Quoc Island, Vietnam\n"
            . "• Website: https://bamboorestaurant.vn\n\n"
            . "We look forward to welcoming you back on your next trip to Phu Quoc!\n"
            . "© 2026 Bamboo Restaurant Phu Quoc.";
    }

    /**
     * Prepare structured Vietnamese context for Staff Reservation Alert Email (Round 2).
     * Reads structured preorder JSON if provided, otherwise falls back cleanly to parsing internal POS notes.
     *
     * @return array<string, mixed>
     */
    protected function prepareStaffReservationEmailContext(array $data): array
    {
        $cms = [];
        if (isset($data['cms']) && is_array($data['cms'])) {
            $cms = $data['cms'];
        } else {
            try {
                $cms = $this->getCmsSettings();
            } catch (\Throwable $e) {
                $cms = [];
            }
        }

        $resCode = (string) ($data['reservation_code'] ?? 'BB-00000');
        $custName = (string) ($data['customer_name'] ?? 'Khách Hàng');
        $custPhone = (string) ($data['customer_phone'] ?? '');
        $custEmail = (string) ($data['customer_email'] ?? '');
        $rawDate = (string) ($data['reservation_date'] ?? date('Y-m-d'));
        $resTime = substr(trim((string) ($data['reservation_time'] ?? '18:30')), 0, 5);
        $guests = max(1, (int) ($data['guest_count'] ?? 2));
        $rawNotes = str_replace(["\r\n", "\r"], "\n", trim((string) ($data['special_request'] ?? '')));

        $preorder = $this->normalizePreorderPayload($data['preorder'] ?? null);

        $adults = array_key_exists('adults', $data) && $data['adults'] !== null
            ? max(1, (int) $data['adults'])
            : ($preorder['adults'] ?? null);
        $kids = array_key_exists('kids', $data) && $data['kids'] !== null
            ? max(0, (int) $data['kids'])
            : ($preorder['kids'] ?? 0);

        if ($adults === null && preg_match('/NL\s*:\s*(\d+)/ui', $rawNotes, $mAdults)) {
            $adults = max(1, (int) $mAdults[1]);
        }
        if ($kids === 0 && preg_match('/TE(?:\s*\([^)]*\))?\s*:\s*(\d+)/ui', $rawNotes, $mKids)) {
            $kids = max(0, (int) $mKids[1]);
        }

        $rawZone = strtolower(trim((string) ($data['preferred_zone'] ?? '')));
        if ($rawZone === '') {
            $rawZoneLbl = mb_strtolower((string) ($data['preferred_zone_label'] ?? ''), 'UTF-8');
            $rawZone = (str_contains($rawZoneLbl, 'indoor') || str_contains($rawZoneLbl, 'nhà') || str_contains($rawZoneLbl, 'зал') || str_contains($rawZoneLbl, 'salle') || str_contains($rawZoneLbl, '실내'))
                ? 'indoor'
                : 'beach';
        }
        $zoneShort = ($rawZone === 'indoor') ? 'Trong nhà' : 'Bãi cát';
        $zoneFullVi = ($rawZone === 'indoor')
            ? 'Khu Nhà Tre & Đèn Lồng (Bàn 01 – 10)'
            : 'Khu Bãi Cát Ngoài Trời (Bàn 11 – 30)';

        $locale = strtolower(trim((string) ($data['locale'] ?? '')));
        if ($locale === '' && preg_match('/Ngôn ngữ(?:\s+khách)?\s*:\s*([a-z]{2})/ui', $rawNotes, $mLoc)) {
            $locale = strtolower($mLoc[1]);
        }
        if ($locale === '') {
            $locale = 'en';
        }
        $languageNamesVi = [
            'vi' => 'Tiếng Việt',
            'en' => 'Tiếng Anh',
            'ru' => 'Tiếng Nga',
            'ko' => 'Tiếng Hàn',
            'ja' => 'Tiếng Nhật',
            'fr' => 'Tiếng Pháp',
            'de' => 'Tiếng Đức',
            'zh' => 'Tiếng Trung',
        ];
        $languageNameVi = $languageNamesVi[$locale] ?? ('Tiếng ' . strtoupper($locale));

        $shortDayMonthVi = $rawDate;
        $fullDateVi = $this->formatReservationDateByLocale($rawDate, 'vi', false);
        try {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($rawDate))) {
                $c = \Carbon\Carbon::createFromFormat('Y-m-d', trim($rawDate), 'Asia/Ho_Chi_Minh');
                $shortDayMap = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
                $shortDayMonthVi = ($shortDayMap[(int) $c->dayOfWeek] ?? '') . ' ' . $c->format('d/m');
            }
        } catch (\Throwable $e) {
            // Keep rawDate fallback
        }

        $isFestive = $this->isFestiveReservationEmail($data, $cms);
        $festiveEveningVi = $isFestive
            ? $this->resolveFestiveEveningLabel($rawDate, $preorder['evening'] ?? null, 'vi')
            : '';

        // Parse pre-order items + decor for staff in Vietnamese (structured preorder first, else legacy note fallback)
        $staffItems = [];
        $hasDecor = false;
        $decorPrice = 490000;
        $hasMarketPrice = false;
        $estimatedTotal = 0;

        if ($preorder !== null) {
            foreach ($preorder['items'] as $item) {
                $qty = max(1, (int) ($item['qty'] ?? 1));
                $unitPrice = $item['unit_price'] ?? null;
                $isMarket = ($unitPrice === null || $unitPrice <= 0);
                if ($isMarket) {
                    $hasMarketPrice = true;
                } else {
                    $estimatedTotal += ($unitPrice * $qty);
                }
                $staffItems[] = [
                    'name_vi' => (string) ($item['name_vi'] ?: ($item['name'] ?? 'Món đặt trước')),
                    'qty' => $qty,
                    'unit_price_text' => $isMarket ? 'Thời giá' : $this->formatVndByLocale($unitPrice, 'vi'),
                    'subtotal_text' => $isMarket ? 'Cần báo giá cho khách' : $this->formatVndByLocale($unitPrice * $qty, 'vi'),
                    'is_market_price' => $isMarket,
                ];
            }
            if (!empty($preorder['decor']['enabled'])) {
                $hasDecor = true;
                $decorPrice = max(0, (int) ($preorder['decor']['price'] ?? 490000));
                $estimatedTotal += $decorPrice;
            }
            if (($preorder['total'] ?? 0) > 0) {
                $estimatedTotal = (int) $preorder['total'];
            }
        } elseif ($rawNotes !== '') {
            // Legacy fallback: parse Vietnamese internal note lines (Món:, Set:, Trang trí...)
            $noteLines = preg_split("/\n/", $rawNotes) ?: [];
            foreach ($noteLines as $line) {
                $t = trim($line);
                if ($t === '') {
                    continue;
                }
                if (preg_match('/^(?:Món(?:\s+đặt trước)?|Set)\s*:\s*(.+)$/ui', $t, $mm)) {
                    $body = trim($mm[1]);
                    if (mb_strtolower($body, 'UTF-8') === 'chưa chọn' || $body === '') {
                        continue;
                    }
                    foreach (preg_split('/\s*[;|]\s*/u', $body) ?: [] as $part) {
                        $part = trim($part);
                        if ($part === '') {
                            continue;
                        }
                        if (preg_match('/trang trí/ui', $part)) {
                            $hasDecor = true;
                            if (preg_match('/(\d[\d\.,]*)\s*[đ₫]/u', $part, $dm)) {
                                $dVal = (int) preg_replace('/[^0-9]/', '', $dm[1]);
                                if ($dVal > 0) {
                                    $decorPrice = $dVal;
                                }
                            }
                            $estimatedTotal += $decorPrice;
                            continue;
                        }
                        $qty = 1;
                        $itemName = $part;
                        $unitPrice = null;
                        if (preg_match('/^(.+?)\s*[×xX]\s*(\d+)(?:\s*[—–\-]\s*(.+))?$/u', $part, $im)) {
                            $itemName = trim($im[1]);
                            $qty = max(1, (int) $im[2]);
                            $priceSeg = trim((string) ($im[3] ?? ''));
                            if ($priceSeg !== '' && !preg_match('/thời giá/ui', $priceSeg)) {
                                $pNum = (int) preg_replace('/[^0-9]/', '', $priceSeg);
                                if ($pNum > 0) {
                                    $unitPrice = $pNum;
                                }
                            }
                        }
                        $isMarket = (bool) preg_match('/thời giá/ui', $part);
                        if ($isMarket) {
                            $hasMarketPrice = true;
                        } elseif ($unitPrice !== null) {
                            $estimatedTotal += ($unitPrice * $qty);
                        }
                        $staffItems[] = [
                            'name_vi' => $itemName,
                            'qty' => $qty,
                            'unit_price_text' => $isMarket ? 'Thời giá' : ($unitPrice !== null ? $this->formatVndByLocale($unitPrice, 'vi') : 'Theo thực đơn'),
                            'subtotal_text' => $isMarket ? 'Cần báo giá cho khách' : ($unitPrice !== null ? $this->formatVndByLocale($unitPrice * $qty, 'vi') : '—'),
                            'is_market_price' => $isMarket,
                        ];
                    }
                } elseif (preg_match('/trang trí bàn|trang trí lãng mạn/ui', $t)) {
                    $hasDecor = true;
                    if (preg_match('/(\d[\d\.,]*)\s*[đ₫]/u', $t, $dm)) {
                        $dVal = (int) preg_replace('/[^0-9]/', '', $dm[1]);
                        if ($dVal > 0) {
                            $decorPrice = $dVal;
                        }
                    }
                    $estimatedTotal += $decorPrice;
                }
            }
        }

        // Guest verbatim note (strip system lines so customer's words stand out clearly in framed box)
        $guestNote = $this->extractGuestSpecialRequest($rawNotes, false);
        if ($guestNote === '' && $preorder !== null && !empty($preorder['guest_note'])) {
            $guestNote = (string) $preorder['guest_note'];
        }
        // If legacy note had only "Set: ..." / "Món: ..." besides the 4 stripped lines, strip those from guestNote too
        if ($guestNote !== '') {
            $filtered = [];
            foreach (preg_split("/\n/", $guestNote) ?: [] as $ln) {
                $t = trim($ln);
                if ($t === '' || preg_match('/^(?:Món(?:\s+đặt trước)?|Set|Trang trí(?:\s+bàn)?|Tạm tính|Tổng tạm tính)\s*:/ui', $t)) {
                    continue;
                }
                $filtered[] = $t;
            }
            $guestNote = implode("\n", $filtered);
        }

        $hasAllergy = (bool) preg_match(
            '/dị ứng|di ung|allerg|аллерг|알레르기|アレルギー|过敏|過敏|peanut|shellfish|lactose|gluten|anaphylax/ui',
            $guestNote . "\n" . $rawNotes
        );
        $needsChildChair = (bool) preg_match(
            '/ghế trẻ em|ghế em bé|ghế bé|high\s*chair|baby\s*chair|child\s*seat|детск\w*\s+стул|아기\s*의자|ベビーチェア|儿童椅/ui',
            $guestNote . "\n" . $rawNotes
        );

        $prepItems = [];
        if ($hasDecor) {
            $prepItems[] = 'Trang trí bàn lãng mạn (chuẩn bị nến, khăn trải bàn, hoa hồng tươi)';
        }
        if ($needsChildChair) {
            $prepItems[] = 'Ghế trẻ em';
        }
        if ($hasMarketPrice) {
            $prepItems[] = 'Báo giá món thời giá cho khách khi gọi xác nhận';
        }

        $partyDetailVi = $this->formatGuestCountByLocale($guests, $adults, $kids, 'vi', $adults !== null || $kids > 0);

        $digitsOnly = preg_replace('/[^0-9]/', '', $custPhone) ?: '';
        $waDigits = str_starts_with($digitsOnly, '0') ? ('84' . substr($digitsOnly, 1)) : $digitsOnly;
        $zaloDigits = (str_starts_with($digitsOnly, '84') && strlen($digitsOnly) === 11) ? ('0' . substr($digitsOnly, 2)) : $digitsOnly;
        $sourceCode = strtolower(trim((string) ($data['source'] ?? 'website'))) ?: 'website';
        $sourceLabel = AdminReservationService::sourceLabel($sourceCode);

        return [
            'resCode' => $resCode,
            'custName' => $custName,
            'custPhone' => $custPhone,
            'custEmail' => $custEmail,
            'rawDate' => $rawDate,
            'fullDateVi' => $fullDateVi,
            'shortDayMonthVi' => $shortDayMonthVi,
            'resTime' => $resTime,
            'guests' => $guests,
            'partyDetailVi' => $partyDetailVi,
            'zoneShort' => $zoneShort,
            'zoneFullVi' => $zoneFullVi,
            'locale' => $locale,
            'languageNameVi' => $languageNameVi,
            'isFestive' => $isFestive,
            'festiveEveningVi' => $festiveEveningVi,
            'staffItems' => $staffItems,
            'hasPreorderItems' => ($staffItems !== []),
            'hasDecor' => $hasDecor,
            'decorPrice' => $decorPrice,
            'hasMarketPrice' => $hasMarketPrice,
            'estimatedTotal' => $estimatedTotal,
            'guestNote' => $guestNote,
            'hasAllergy' => $hasAllergy,
            'needsChildChair' => $needsChildChair,
            'prepItems' => $prepItems,
            'waDigits' => $waDigits,
            'zaloDigits' => $zaloDigits,
            'sourceCode' => $sourceCode,
            'sourceLabel' => $sourceLabel,
        ];
    }

    /**
     * Build Staff Alert HTML email template in clear operational Vietnamese (Round 2).
     */
    protected function buildStaffReservationEmailHtml(array $data): string
    {
        $ctx = $this->prepareStaffReservationEmailContext($data);

        $resCode = htmlspecialchars($ctx['resCode'], ENT_QUOTES, 'UTF-8');
        $custName = htmlspecialchars($ctx['custName'], ENT_QUOTES, 'UTF-8');
        $custPhone = htmlspecialchars($ctx['custPhone'], ENT_QUOTES, 'UTF-8');
        $custEmail = htmlspecialchars($ctx['custEmail'], ENT_QUOTES, 'UTF-8');
        $resDate = htmlspecialchars($ctx['fullDateVi'], ENT_QUOTES, 'UTF-8');
        $resTime = htmlspecialchars($ctx['resTime'], ENT_QUOTES, 'UTF-8');
        $partyDetail = htmlspecialchars($ctx['partyDetailVi'], ENT_QUOTES, 'UTF-8');
        $zoneLabel = htmlspecialchars($ctx['zoneFullVi'], ENT_QUOTES, 'UTF-8');
        $langName = htmlspecialchars($ctx['languageNameVi'], ENT_QUOTES, 'UTF-8');
        $sourceLabelHtml = htmlspecialchars($ctx['sourceLabel'], ENT_QUOTES, 'UTF-8');
        $manageUrl = htmlspecialchars(url('/admin/bamboo/reservations?code=' . urlencode($ctx['resCode'])), ENT_QUOTES, 'UTF-8');
        $createdAtStr = now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y');

        $emailStatusNote = $custEmail !== ''
            ? "<span style='color: #166534; font-weight: bold;'>{$custEmail} (Đã gửi email tiếp nhận tự động)</span>"
            : "<span style='color: #6B7280; font-style: italic;'>Khách không để lại email</span>";

        $staffDepositRow = '';
        if (!empty($data['deposit_required']) && (float) ($data['deposit_amount'] ?? 0) > 0) {
            $depAmtFmt = EventDepositService::formatVnd((float) $data['deposit_amount']);
            $depUnitFmt = EventDepositService::formatVnd((float) ($data['deposit_unit_amount'] ?? 0));
            $depAdults = (int) ($data['adults'] ?? $ctx['guests']);
            $depKids = (int) ($data['kids'] ?? 0);
            $depEvent = htmlspecialchars((string) ($data['deposit_reason'] ?? 'Sự kiện'), ENT_QUOTES, 'UTF-8');
            $kidsTxt = $depKids > 0 ? " + {$depKids} trẻ em miễn" : '';
            $staffDepositRow = "
                <tr>
                    <td style='padding: 9px 12px; border: 1px solid #F59E0B; background: #FEF3C7; font-weight: bold; color: #92400E;'>Trạng thái cọc:</td>
                    <td style='padding: 9px 12px; border: 1px solid #F59E0B; background: #FFFBEB; font-weight: bold; color: #B45309;'>
                        Chờ cọc: {$depAmtFmt} ({$depAdults} NL × {$depUnitFmt}{$kidsTxt})<br>
                        <span style='color: #1E40AF; font-size: 13px;'>Sự kiện: {$depEvent}</span>
                    </td>
                </tr>";
        }

        $festiveRow = $ctx['isFestive']
            ? "<tr>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; background: #FAF3E8; font-weight: bold;'>Tối lễ hội:</td>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; font-weight: bold; color: #92400E;'>" . htmlspecialchars($ctx['festiveEveningVi'], ENT_QUOTES, 'UTF-8') . "</td>
                </tr>"
            : '';

        // Preorder table (B.4)
        $preorderSectionHtml = '';
        if ($ctx['hasPreorderItems'] || $ctx['hasDecor']) {
            $rowsHtml = '';
            foreach ($ctx['staffItems'] as $item) {
                $iName = htmlspecialchars((string) $item['name_vi'], ENT_QUOTES, 'UTF-8');
                $iQty = (int) $item['qty'];
                $iUnit = htmlspecialchars((string) $item['unit_price_text'], ENT_QUOTES, 'UTF-8');
                $iSub = htmlspecialchars((string) $item['subtotal_text'], ENT_QUOTES, 'UTF-8');
                $subCellStyle = !empty($item['is_market_price'])
                    ? "color: #B91C1C; font-weight: bold;"
                    : "color: #111827; font-weight: bold;";
                $rowsHtml .= "
                    <tr>
                        <td style='padding: 8px 10px; border: 1px solid #E5DEC9; color: #111827;'>{$iName}</td>
                        <td style='padding: 8px 10px; border: 1px solid #E5DEC9; text-align: center;'>{$iQty}</td>
                        <td style='padding: 8px 10px; border: 1px solid #E5DEC9; text-align: right; color: #4B5563;'>{$iUnit}</td>
                        <td style='padding: 8px 10px; border: 1px solid #E5DEC9; text-align: right; {$subCellStyle}'>{$iSub}</td>
                    </tr>";
            }
            if ($ctx['hasDecor']) {
                $dFmt = $this->formatVndByLocale((float) $ctx['decorPrice'], 'vi');
                $rowsHtml .= "
                    <tr>
                        <td style='padding: 8px 10px; border: 1px solid #E5DEC9; color: #111827;'>Trang trí bàn lãng mạn (nến, khăn trải bàn, hoa hồng tươi)</td>
                        <td style='padding: 8px 10px; border: 1px solid #E5DEC9; text-align: center;'>1</td>
                        <td style='padding: 8px 10px; border: 1px solid #E5DEC9; text-align: right; color: #4B5563;'>{$dFmt}</td>
                        <td style='padding: 8px 10px; border: 1px solid #E5DEC9; text-align: right; color: #111827; font-weight: bold;'>{$dFmt}</td>
                    </tr>";
            }

            $totalDisplay = $ctx['estimatedTotal'] > 0
                ? $this->formatVndByLocale((float) $ctx['estimatedTotal'], 'vi') . ($ctx['hasMarketPrice'] ? ' (+ món thời giá)' : '')
                : ($ctx['hasMarketPrice'] ? 'Chờ báo giá món thời giá' : '0 đ');

            $preorderSectionHtml = "
            <div style='margin-bottom: 18px;'>
                <div style='font-weight: bold; font-size: 14px; color: #78350F; text-transform: uppercase; margin-bottom: 8px;'>Món đặt trước & Dịch vụ kèm</div>
                <table style='width: 100%; border-collapse: collapse; font-size: 13.5px; background: #ffffff;'>
                    <thead>
                        <tr style='background: #FAF3E8; color: #78350F;'>
                            <th style='padding: 8px 10px; border: 1px solid #E5DEC9; text-align: left;'>Món (Tên tiếng Việt)</th>
                            <th style='padding: 8px 10px; border: 1px solid #E5DEC9; text-align: center; width: 46px;'>SL</th>
                            <th style='padding: 8px 10px; border: 1px solid #E5DEC9; text-align: right; width: 105px;'>Đơn giá</th>
                            <th style='padding: 8px 10px; border: 1px solid #E5DEC9; text-align: right; width: 140px;'>Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        {$rowsHtml}
                        <tr style='background: #FEF3C7;'>
                            <td colspan='3' style='padding: 9px 10px; border: 1px solid #E5DEC9; font-weight: bold; color: #78350F;'>Tổng tạm tính</td>
                            <td style='padding: 9px 10px; border: 1px solid #E5DEC9; text-align: right; font-weight: 800; color: #9E2A2B; font-size: 15px;'>" . htmlspecialchars($totalDisplay, ENT_QUOTES, 'UTF-8') . "</td>
                        </tr>
                    </tbody>
                </table>
            </div>";
        }

        // Guest request box + Red Allergy alert (B.5)
        $guestNoteHtml = $ctx['guestNote'] !== ''
            ? nl2br(htmlspecialchars($ctx['guestNote'], ENT_QUOTES, 'UTF-8'))
            : "<span style='color: #6B7280; font-style: italic;'>Không có ghi chú thêm</span>";
        $allergyBadge = $ctx['hasAllergy']
            ? "<span style='display: inline-block; background: #DC2626; color: #ffffff; font-size: 12px; font-weight: 800; padding: 3px 10px; border-radius: 9999px; margin-left: 8px;'>⚠ DỊ ỨNG</span>"
            : '';
        $noteBoxBorder = $ctx['hasAllergy'] ? '#DC2626' : '#D97706';
        $noteBoxBg = $ctx['hasAllergy'] ? '#FEF2F2' : '#FFFBEB';
        $noteBoxTitleColor = $ctx['hasAllergy'] ? '#991B1B' : '#92400E';

        $guestRequestBoxHtml = "
            <div style='background: {$noteBoxBg}; border: 2px solid {$noteBoxBorder}; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px;'>
                <div style='font-weight: 800; font-size: 14px; color: {$noteBoxTitleColor}; margin-bottom: 6px;'>
                    YÊU CẦU CỦA KHÁCH{$allergyBadge}
                </div>
                <div style='font-size: 14px; line-height: 1.6; color: #111827;'>{$guestNoteHtml}</div>
            </div>";

        // Auto-generated preparation checklist (B.6)
        $prepHtml = '';
        if ($ctx['prepItems'] !== []) {
            $li = '';
            foreach ($ctx['prepItems'] as $pItem) {
                $li .= "<li style='margin: 4px 0;'>" . htmlspecialchars($pItem, ENT_QUOTES, 'UTF-8') . '</li>';
            }
            $prepHtml = "
            <div style='background: #F0FDF4; border: 1px solid #86EFAC; border-left: 4px solid #16A34A; border-radius: 8px; padding: 14px 16px; margin-bottom: 18px;'>
                <div style='font-weight: 800; font-size: 13.5px; color: #166534; text-transform: uppercase; margin-bottom: 6px;'>Việc cần chuẩn bị</div>
                <ul style='margin: 0; padding-left: 18px; color: #14532D; font-size: 13.5px; font-weight: 600;'>{$li}</ul>
            </div>";
        }

        $waHref = $ctx['waDigits'] !== '' ? 'https://wa.me/' . htmlspecialchars($ctx['waDigits'], ENT_QUOTES, 'UTF-8') : '#';
        $zaloHref = $ctx['zaloDigits'] !== '' ? 'https://zalo.me/' . htmlspecialchars($ctx['zaloDigits'], ENT_QUOTES, 'UTF-8') : '#';

        $custPhoneHref = htmlspecialchars(
            preg_replace('/(?!^)\+/', '', preg_replace('/[^0-9+]/', '', (string) ($data['customer_phone'] ?? ''))) ?? '',
            ENT_QUOTES,
            'UTF-8'
        );

        return "
<!DOCTYPE html>
<html lang='vi'>
<head>
    <meta charset='utf-8'>
    <title>Thông Báo Đặt Bàn Mới #{$resCode} - Bamboo Restaurant</title>
</head>
<body style='margin: 0; padding: 20px 10px; background-color: #F8F9FA; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Arial, sans-serif;'>
    <div style='max-width: 640px; margin: 0 auto; border: 2px solid #D4A359; border-radius: 14px; overflow: hidden; background: #FFFDF9; box-shadow: 0 4px 15px rgba(0,0,0,0.06);'>
        
        <div style='background: #1A1614; color: #D4A359; padding: 18px 24px; border-bottom: 3px solid #D4A359;'>
            <table width='100%' cellspacing='0' cellpadding='0'>
                <tr>
                    <td style='vertical-align: middle;'>
                        <h2 style='margin: 0; font-size: 18px; color: #ffffff;'>PHIẾU ĐẶT BÀN MỚI #{$resCode}</h2>
                        <div style='color: #D4A359; font-size: 13px; margin-top: 4px;'>Bamboo Restaurant Phú Quốc • Hệ thống Lễ tân & Bếp</div>
                    </td>
                    <td align='right' style='width: 72px;'>
                        <img src='https://bamboorestaurant.vn/images/bamboo/bamboo-logo.png' alt='Bamboo' width='56' style='background: #ffffff; padding: 4px; border-radius: 8px;'>
                    </td>
                </tr>
            </table>
        </div>

        <div style='padding: 20px 24px; color: #241E1B; font-size: 14px;'>
            <!-- TOP ACTION CALLOUT (B.2) -->
            <div style='background: #EFF6FF; border: 2px solid #2563EB; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px;'>
                <div style='font-weight: 800; color: #1E3A8A; font-size: 14px; margin-bottom: 10px;'>
                    Gọi/nhắn khách xác nhận trong 2 giờ (9:00–21:00) – khách dùng ngôn ngữ: <span style='color: #B91C1C;'>{$langName}</span>
                </div>
                <div>
                    <a href='{$waHref}' style='display: inline-block; background: #16A34A; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 13px; padding: 8px 14px; border-radius: 6px; margin: 3px 6px 3px 0;'>WhatsApp ({$custPhone})</a>
                    <a href='{$zaloHref}' style='display: inline-block; background: #0068FF; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 13px; padding: 8px 14px; border-radius: 6px; margin: 3px 6px 3px 0;'>Zalo ({$custPhone})</a>
                    <a href='tel:{$custPhoneHref}' style='display: inline-block; background: #B91C1C; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 13px; padding: 8px 14px; border-radius: 6px; margin: 3px 6px 3px 0;'>Gọi ngay ({$custPhone})</a>
                    <a href='{$manageUrl}' style='display: inline-block; background: #1F2937; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 13px; padding: 8px 14px; border-radius: 6px; margin: 3px 0;'>Mở phiếu trong Admin</a>
                </div>
            </div>

            <!-- INFO TABLE (B.3) -->
            <table style='width: 100%; border-collapse: collapse; font-size: 14px; margin-bottom: 18px;'>
                <tr>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; background: #FAF3E8; font-weight: bold; width: 34%;'>Mã đặt bàn:</td>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; font-weight: bold; color: #9E2A2B; font-size: 16px;'>#{$resCode} <span style='font-size: 12px; background: #F0EDE7; color: #5B6B70; padding: 2px 8px; border-radius: 10px; margin-left: 6px;'>{$sourceLabelHtml}</span></td>
                </tr>
                <tr>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; background: #FAF3E8; font-weight: bold;'>Họ tên khách hàng:</td>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; font-weight: bold;'>{$custName}</td>
                </tr>
                <tr>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; background: #FAF3E8; font-weight: bold;'>Số điện thoại:</td>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9;'>
                        <a href='tel:{$custPhoneHref}' style='color: #9E2A2B; font-weight: bold; text-decoration: none;'>{$custPhone}</a>
                    </td>
                </tr>
                <tr>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; background: #FAF3E8; font-weight: bold;'>Email của khách:</td>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9;'>{$emailStatusNote}</td>
                </tr>
                <tr>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; background: #FAF3E8; font-weight: bold;'>Ngày & giờ đến:</td>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; font-weight: bold; color: #166534; font-size: 15px;'>{$resTime} — {$resDate}</td>
                </tr>
                {$festiveRow}
                <tr>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; background: #FAF3E8; font-weight: bold;'>Số lượng khách:</td>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9;'><strong>{$partyDetail}</strong></td>
                </tr>
                {$staffDepositRow}
                <tr>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; background: #FAF3E8; font-weight: bold;'>Khu vực bàn:</td>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; font-weight: bold;'>{$zoneLabel}</td>
                </tr>
                <tr>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; background: #FAF3E8; font-weight: bold;'>Ngôn ngữ khách:</td>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; font-weight: bold; color: #1E40AF;'>{$langName}</td>
                </tr>
                <tr>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; background: #FAF3E8; font-weight: bold;'>Thời điểm gửi phiếu:</td>
                    <td style='padding: 9px 12px; border: 1px solid #E5DEC9; color: #6B7280;'>{$createdAtStr}</td>
                </tr>
            </table>

            {$preorderSectionHtml}

            {$guestRequestBoxHtml}

            {$prepHtml}
        </div>

        <div style='background: #FAF3E8; color: #78350F; text-align: center; padding: 12px; font-size: 12px; border-top: 1px solid #E5DEC9;'>
            Bamboo Restaurant Phú Quốc • Hotline / WhatsApp: +84 989 259 626 • Email: bamboorestaurant.vn@gmail.com
        </div>
    </div>
</body>
</html>
";
    }

    /**
     * Place an order from Verified Table QR or Logged-in Staff POS.
     * Outside visitors WITHOUT a verified table QR token cannot place table orders!
     */
    public function placeOrder(Request $request): JsonResponse
    {
        $itemsInput = $request->input('items', []);
        if (empty($itemsInput) || !is_array($itemsInput)) {
            return response()->json(['ok' => false, 'message' => 'Giỏ món đang trống!'], 422);
        }

        $isStaff = AdminAuth::check() || session('bamboo_staff_authenticated') === true;
        if (!$isStaff) {
            $staffToken = $request->bearerToken()
                ?: $request->header('X-Bamboo-Token')
                ?: $request->input('token')
                ?: $request->cookie('bamboo_pos_token');
            if (!empty($staffToken) && Schema::hasColumn('admin_users', 'api_token')) {
                $staffRow = DB::table('admin_users')->where('api_token', $staffToken)->where('status', 1)->first();
                if ($staffRow) {
                    $isStaff = BambooMobilePosApiController::hasValidStaffTokenExpiry($staffRow);
                }
            }
        }
        $orderSource = $request->input('order_source', 'qr');
        if ($orderSource === 'pos' && !$isStaff) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }

        // Determine authorized table ID
        if ($isStaff && $orderSource === 'pos') {
            $tableId = (int) $request->input('table_id');
        } else {
            // Must match QR-verified table in session OR valid qr_token passed in request
            $verifiedTableId = (int) session('bamboo_qr_verified_table_id', 0);
            $reqTableId = (int) $request->input('table_id', 0);
            $reqToken = (string) $request->input('qr_token', '');

            if ($verifiedTableId > 0 && ($reqTableId === 0 || $reqTableId === $verifiedTableId)) {
                $tableId = $verifiedTableId;
            } elseif ($reqTableId > 0 && $reqToken !== '') {
                $checkTable = DB::table('dining_tables')->where('id', $reqTableId)->first();
                if ($checkTable && hash_equals((string) $checkTable->qr_token, $reqToken)) {
                    $tableId = (int) $checkTable->id;
                } else {
                    $tableId = 0;
                }
            } else {
                $tableId = 0;
            }
        }

        $table = $tableId > 0 ? DB::table('dining_tables')->where('id', $tableId)->first() : null;

        if (!$table) {
            return response()->json([
                'ok' => false,
                'message' => 'Không xác thực được mã QR của bàn! Quý khách vui lòng quét lại mã QR được dán trực tiếp trên bàn tại nhà hàng.',
            ], 403);
        }

        $orderNote = trim((string) $request->input('order_note', ''));
        $paymentCode = $request->input('payment_method', 'cod');
        $paperWidth = $request->input('paper_width', '80mm');

        $menuIds = collect($itemsInput)->pluck('menu_id')->map(fn($id) => (int) $id)->all();
        $menuRecords = DB::table('menus')
            ->leftJoin('menu_categories', 'menus.menu_id', '=', 'menu_categories.menu_id')
            ->leftJoin('categories', 'menu_categories.category_id', '=', 'categories.category_id')
            ->select(
                'menus.*',
                'categories.printer_station as category_station',
                'categories.name_vi as category_name_vi'
            )
            ->whereIn('menus.menu_id', $menuIds)
            ->get()
            ->keyBy('menu_id');

        $preparedItems = [];
        $orderTotal = 0;
        $totalQty = 0;

        foreach ($itemsInput as $line) {
            $mId = (int) ($line['menu_id'] ?? 0);
            $qty = max(1, (int) ($line['qty'] ?? 1));
            $note = trim((string) ($line['note'] ?? ''));
            $menuRow = $menuRecords->get($mId);

            if (!$menuRow) {
                continue;
            }

            // Hạng mục 1: Ngăn chặn đặt các món đã báo hết hôm nay (86 / Out of Stock)
            if (!empty($menuRow->is_sold_out)) {
                $dishName = $menuRow->menu_name_vi ?: $menuRow->menu_name;
                return response()->json([
                    'ok' => false,
                    'message' => "Món \"{$dishName}\" tạm thời đã bán hết hôm nay (Out of stock). Quý khách vui lòng chọn món khác!",
                ], 422);
            }

            $price = (float) $menuRow->menu_price;
            $subtotal = $price * $qty;
            $orderTotal += $subtotal;
            $totalQty += $qty;

            $station = BambooPrintService::resolvePrinterStation($menuRow, (object) ['printer_station' => $menuRow->category_station]);

            $preparedItems[] = [
                'menu_id' => $mId,
                'name' => $menuRow->menu_name_vi ?: $menuRow->menu_name,
                'name_vi' => $menuRow->menu_name_vi ?: $menuRow->menu_name,
                'name_en' => $menuRow->menu_name,
                'qty' => $qty,
                'price' => $price,
                'subtotal' => $subtotal,
                'note' => $note,
                'printer_station' => $station,
            ];
        }

        if (empty($preparedItems)) {
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy món hợp lệ!'], 422);
        }

        return DB::transaction(function () use (
            $table,
            $orderSource,
            $isStaff,
            $orderNote,
            $paymentCode,
            $preparedItems,
            $orderTotal,
            $totalQty,
            $paperWidth,
            $request
        ) {
            $activeSession = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $table->id)
                ->whereIn('status', ['open', 'billing'])
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            if (!$activeSession) {
                $roundNumber = 1;
                $tableSessionId = DB::table('bamboo_table_sessions')->insertGetId([
                    'dining_table_id' => $table->id,
                    'session_code' => 'TB' . str_pad((string) $table->id, 2, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(5)),
                    'status' => 'open',
                    'guest_count' => max(1, (int) $request->input('guest_count', 2)),
                    'total_rounds' => 1,
                    'subtotal' => $orderTotal,
                    'discount_amount' => 0,
                    'total_amount' => $orderTotal,
                    'payment_method' => $paymentCode,
                    'payment_status' => 'unpaid',
                    'notes' => $orderNote ?: null,
                    'opened_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $tableSessionId = $activeSession->id;
                $roundNumber = ((int) $activeSession->total_rounds) + 1;
                $newSubtotal = ((float) $activeSession->subtotal) + $orderTotal;
                $discount = (float) $activeSession->discount_amount;
                $newTotal = max(0, $newSubtotal - $discount);

                $updateData = [
                    'total_rounds' => $roundNumber,
                    'subtotal' => $newSubtotal,
                    'total_amount' => $newTotal,
                    'updated_at' => now(),
                ];
                if ($request->has('guest_count') && (int) $request->input('guest_count') > 0) {
                    $updateData['guest_count'] = (int) $request->input('guest_count');
                }

                DB::table('bamboo_table_sessions')
                    ->where('id', $activeSession->id)
                    ->update($updateData);
            }

            $newTableStatus = ($orderSource === 'qr') ? 'attention' : 'occupied';
            DB::table('dining_tables')->where('id', $table->id)->update([
                'current_status' => $newTableStatus,
                'updated_at' => now(),
            ]);

            $commentSummary = "[{$table->name} - {$table->zone_name} | Lượt #{$roundNumber}] " . $orderNote;

            $orderId = DB::table('orders')->insertGetId([
                'customer_id' => null,
                'first_name' => $table->name . ' (' . $table->zone_name . ')',
                'last_name' => 'Tại Bàn',
                'email' => 'bamboorestaurant@gmail.com',
                'telephone' => '+84 989 259 626',
                'location_id' => 1,
                'dining_table_id' => $table->id,
                'table_session_id' => $tableSessionId,
                'address_id' => null,
                'cart' => json_encode($preparedItems, JSON_UNESCAPED_UNICODE),
                'total_items' => $totalQty,
                'comment' => trim($commentSummary),
                'payment' => $paymentCode,
                'order_type' => 'dinein',
                'order_source' => $orderSource,
                'round_number' => $roundNumber,
                'order_time' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s'),
                'order_date' => now()->timezone('Asia/Ho_Chi_Minh')->format('Y-m-d'),
                'order_total' => $orderTotal,
                'status_id' => 1,
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 250),
                'invoice_prefix' => 'BB-PQ-',
                'invoice_date' => now(),
                'hash' => md5(uniqid('bamboo-order-', true)),
                'processed' => 1,
                'order_time_is_asap' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Column default is 'kitchen': without the real station, bar and service items look like kitchen items later.
            $hasStationColumn = Schema::hasColumn('order_menus', 'printer_station');
            foreach ($preparedItems as $item) {
                $itemInsert = [
                    'order_id' => $orderId,
                    'menu_id' => $item['menu_id'],
                    'name' => $item['name_vi'] . ' / ' . $item['name_en'],
                    'quantity' => $item['qty'],
                    'price' => $item['price'],
                    'subtotal' => $item['subtotal'],
                    'option_values' => null,
                    'comment' => $item['note'] ?: null,
                ];
                if ($hasStationColumn) {
                    $itemInsert['printer_station'] = $item['printer_station'];
                }
                DB::table('order_menus')->insert($itemInsert);
            }

            DB::table('order_totals')->insert([
                [
                    'order_id' => $orderId,
                    'code' => 'subtotal',
                    'title' => 'Tạm tính / Subtotal',
                    'value' => $orderTotal,
                    'priority' => 1,
                    'is_summable' => 0,
                ],
                [
                    'order_id' => $orderId,
                    'code' => 'total',
                    'title' => 'Tổng cộng / Total',
                    'value' => $orderTotal,
                    'priority' => 99,
                    'is_summable' => 0,
                ],
            ]);

            $targetPrinter = $request->input('target_printer', 'all');
            $wantPrint = $request->has('print_ticket') ? $request->boolean('print_ticket') : true;
            $shouldPrint = $wantPrint || !($isStaff && $orderSource === 'pos');

            $printJobIds = $shouldPrint
                ? $this->printService->routeOrderPrintJobs(
                    orderId: $orderId,
                    diningTableId: $table->id,
                    tableLabel: $table->name,
                    zoneName: $table->zone_name,
                    roundNumber: $roundNumber,
                    items: $preparedItems,
                    orderSource: $orderSource,
                    orderNote: $orderNote,
                    paperWidth: $paperWidth,
                    targetPrinter: $targetPrinter
                )
                : [];

            $msg = $shouldPrint
                ? "Đã in phiếu gọi món (Lượt #{$roundNumber}) cho {$table->name} và chuyển lệnh tới Bếp & Quầy Bar thành công!"
                : "Đã ghi món vào {$table->name}, không in phiếu";

            return response()->json([
                'ok' => true,
                'order_id' => $orderId,
                'table_session_id' => $tableSessionId,
                'round_number' => $roundNumber,
                'order_total' => $orderTotal,
                'order_total_formatted' => number_format($orderTotal, 0, ',', '.') . ' ₫',
                'table_name' => $table->name,
                'zone_name' => $table->zone_name,
                'print_job_ids' => $printJobIds,
                'message' => $msg,
            ]);
        });
    }

    /**
     * Quick service button at table (Only allowed for QR-verified table session).
     */
    public function callTableService(Request $request): JsonResponse
    {
        $verifiedTableId = (int) session('bamboo_qr_verified_table_id', 0);
        $reqTableId = (int) $request->input('table_id', 0);
        $reqToken = (string) $request->input('qr_token', '');

        $table = null;
        if ($verifiedTableId > 0) {
            $table = DB::table('dining_tables')->where('id', $verifiedTableId)->first();
        } elseif ($reqTableId > 0 && $reqToken !== '') {
            $candidate = DB::table('dining_tables')->where('id', $reqTableId)->first();
            if ($candidate && hash_equals((string) $candidate->qr_token, $reqToken)) {
                $table = $candidate;
            }
        }

        if (!$table) {
            return response()->json(['ok' => false, 'message' => 'Chỉ khách đang ngồi tại bàn quét mã QR mới sử dụng được tính năng này!'], 403);
        }

        $callType = $request->input('call_type', 'waiter');
        $messages = [
            'waiter' => "Khách tại {$table->name} ({$table->zone_name}) gọi nhân viên hỗ trợ",
            'ice_utensils' => "Khách tại {$table->name} ({$table->zone_name}) xin thêm đá / chén đũa",
            'bill' => "Khách tại {$table->name} ({$table->zone_name}) yêu cầu thanh toán hóa đơn",
        ];

        $message = $request->input('message') ?: ($messages[$callType] ?? $messages['waiter']);

        $activeSession = DB::table('bamboo_table_sessions')
            ->where('dining_table_id', $table->id)
            ->whereIn('status', ['open', 'billing'])
            ->orderByDesc('id')
            ->first();

        $callId = DB::table('bamboo_service_calls')->insertGetId([
            'dining_table_id' => $table->id,
            'table_session_id' => $activeSession?->id,
            'call_type' => $callType,
            'message' => $message,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($callType === 'bill' && $activeSession) {
            DB::table('bamboo_table_sessions')
                ->where('id', $activeSession->id)
                ->update(['status' => 'billing', 'updated_at' => now()]);
        }

        DB::table('dining_tables')
            ->where('id', $table->id)
            ->update(['current_status' => 'attention', 'updated_at' => now()]);

        return response()->json([
            'ok' => true,
            'call_id' => $callId,
            'message' => 'Đã gửi yêu cầu tới quầy thu ngân & nhân viên phục vụ!',
        ]);
    }

    /**
     * Render Table QR Code Manager & Printable Studio (Protected by BambooStaffAuth).
     */
    public function qrTableStudio(Request $request)
    {
        $this->ensureAdvancedModulesSchema();
        $cms = $this->getCmsSettings();
        $requestedIds = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('tables', '')))));
        $tablesQuery = DB::table('dining_tables')->where('table_code', '!=', 'KHACHLE');
        if (!empty($requestedIds)) {
            $tablesQuery->whereIn('id', $requestedIds);
        } else {
            $tablesQuery->where('is_enabled', 1);
        }
        $tables = $tablesQuery->orderBy('priority')->get();

        $activeWifiQuery = Schema::hasTable('bamboo_wifi_networks')
            ? DB::table('bamboo_wifi_networks')->where('is_active', 1)
            : null;
        if ($activeWifiQuery && Schema::hasColumn('bamboo_wifi_networks', 'is_staff')) {
            $activeWifiQuery->where('is_staff', 0);
        }
        $activeWifi = $activeWifiQuery ? $activeWifiQuery->orderBy('display_order')->orderBy('id')->first() : null;
        $wifiSsid = trim((string) ($activeWifi->ssid ?? ($cms['wifi_ssid'] ?? '')));
        $wifiPassword = trim((string) ($activeWifi->password ?? ($cms['wifi_password'] ?? ($cms['wifi_pass'] ?? ''))));

        return view('bamboo.qr-studio', [
            'tables' => $tables,
            'indoorTables' => $tables->where('zone_code', 'indoor')->values(),
            'beachTables' => $tables->where('zone_code', 'beach')->values(),
            'wifiSsid' => $wifiSsid,
            'wifiPassword' => $wifiPassword,
        ]);
    }

    /**
     * Render ITESO POS Dashboard (Protected by BambooStaffAuth).
     */
    public function posDashboard(Request $request)
    {
        $this->ensureAdvancedModulesSchema();
        $cms = $this->getCmsSettings();
        $categories = DB::table('categories')->where('status', 1)->orderBy('priority')->get();
        $menus = DB::table('menus')
            ->join('menu_categories', 'menus.menu_id', '=', 'menu_categories.menu_id')
            ->select('menus.*', 'menu_categories.category_id')
            ->where('menus.menu_status', 1)
            ->orderBy('menus.menu_priority')
            ->get();
        $allTables = DB::table('dining_tables')->where('is_enabled', 1)->orderBy('priority')->get();
        $printers = Schema::hasTable('bamboo_printers')
            ? DB::table('bamboo_printers')->where('is_enabled', 1)->orderBy('id')->get()
            : collect();

        return view('bamboo.pos', [
            'categories' => $categories,
            'menus' => $menus,
            'allTables' => $allTables,
            'printers' => $printers,
            'staffUser' => AdminAuth::getUser(),
            'cms' => $cms,
        ]);
    }

    /**
     * Render Kitchen & Bar Display System (KDS) + Auto-Print Relay Hub (Protected by BambooStaffAuth).
     */
    public function kdsDashboard(Request $request)
    {
        return view('bamboo.kds', [
            'staffUser' => AdminAuth::getUser(),
        ]);
    }

    /**
     * Render Admin CMS & Restaurant Management Portal (/admin/bamboo-cms) (Protected by BambooStaffAuth).
     */
    /**
     * Ensure database schema columns locale & thank_you_sent_at exist on bamboo_reservations.
     */
    protected function ensureReservationSchema(): void
    {
        try {
            if (Schema::hasTable('bamboo_reservations')) {
                if (!Schema::hasColumn('bamboo_reservations', 'locale')) {
                    Schema::table('bamboo_reservations', function ($table) {
                        $table->string('locale', 10)->default('en')->after('notes');
                    });
                }
                if (!Schema::hasColumn('bamboo_reservations', 'preorder_json')) {
                    Schema::table('bamboo_reservations', function ($table) {
                        $table->longText('preorder_json')->nullable()->after('notes');
                    });
                }
                if (!Schema::hasColumn('bamboo_reservations', 'thank_you_sent_at')) {
                    Schema::table('bamboo_reservations', function ($table) {
                        $table->timestamp('thank_you_sent_at')->nullable()->after('email_status');
                    });
                }
                if (!Schema::hasColumn('bamboo_reservations', 'confirmation_email_sent_at')) {
                    Schema::table('bamboo_reservations', function ($table) {
                        $table->timestamp('confirmation_email_sent_at')->nullable()->after('email_status');
                    });
                }
                if (!Schema::hasColumn('bamboo_reservations', 'whatsapp_opened_at')) {
                    Schema::table('bamboo_reservations', function ($table) {
                        $table->timestamp('whatsapp_opened_at')->nullable()->after('confirmation_email_sent_at');
                    });
                }
                if (!Schema::hasColumn('bamboo_reservations', 'source')) {
                    Schema::table('bamboo_reservations', function ($table) {
                        $table->string('source', 20)->nullable()->default('website')->after('status');
                    });
                }
                if (!Schema::hasColumn('bamboo_reservations', 'confirmed_at')) {
                    Schema::table('bamboo_reservations', function ($table) {
                        $table->dateTime('confirmed_at')->nullable()->after('source');
                    });
                }
                if (!Schema::hasColumn('bamboo_reservations', 'confirmed_by')) {
                    Schema::table('bamboo_reservations', function ($table) {
                        $table->integer('confirmed_by')->nullable()->after('confirmed_at');
                    });
                }
                if (!Schema::hasColumn('bamboo_reservations', 'no_show_at')) {
                    Schema::table('bamboo_reservations', function ($table) {
                        $table->dateTime('no_show_at')->nullable()->after('confirmed_by');
                    });
                }
            }
        } catch (\Throwable $th) {
            // Ignore if already created or restricted
        }
    }

    /**
     * Ensure column is_test exists on bamboo_table_sessions and orders to separate real vs test revenue.
     */
    protected function ensureRevenueAndBillingSchema(): void
    {
        try {
            if (Schema::hasTable('bamboo_table_sessions')) {
                if (!Schema::hasColumn('bamboo_table_sessions', 'is_test')) {
                    Schema::table('bamboo_table_sessions', function ($table) {
                        $table->tinyInteger('is_test')->default(0)->index()->after('status');
                    });
                }
            }
            if (Schema::hasTable('orders')) {
                if (!Schema::hasColumn('orders', 'is_test')) {
                    Schema::table('orders', function ($table) {
                        $table->tinyInteger('is_test')->default(0)->index()->after('status_id');
                    });
                }
            }
        } catch (\Throwable $th) {
            // Ignore if already created or restricted
        }
    }

    /**
     * Ensure database tables & columns exist for VIP Loyalty, KDS Bump Bar, Z-Report, Happy Hour, and e-Invoice.
     */
    protected function ensureAdvancedModulesSchema(): void
    {
        // 1. VIP Loyalty Customers Table
        try {
            if (!Schema::hasTable('bamboo_customers')) {
                Schema::create('bamboo_customers', function ($table) {
                    $table->bigIncrements('id');
                    $table->string('name', 100);
                    $table->string('phone', 30)->unique();
                    $table->string('email', 100)->nullable();
                    $table->string('tier', 20)->default('silver'); // bronze (0%), silver (5%), gold (10%), diamond (15%)
                    $table->integer('points')->default(0);
                    $table->decimal('total_spent', 15, 2)->default(0);
                    $table->integer('visits_count')->default(1);
                    $table->integer('discount_rate')->default(5);
                    $table->text('notes')->nullable();
                    $table->timestamps();
                });

                // Seed initial demo VIP members for instant testing
                DB::table('bamboo_customers')->insert([
                    [
                        'name' => 'Nguyễn Văn Tuấn',
                        'phone' => '0901234567',
                        'email' => 'tuan.nguyen@gmail.com',
                        'tier' => 'gold',
                        'points' => 1500,
                        'total_spent' => 15200000,
                        'visits_count' => 8,
                        'discount_rate' => 10,
                        'notes' => 'Khách quen biệt thự Ông Lang, thích bàn ngoài bãi biển',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'name' => 'Bamboo VIP Guest (Dmitry)',
                        'phone' => '0989259626',
                        'email' => 'vip@bamboorestaurant.vn',
                        'tier' => 'diamond',
                        'points' => 3800,
                        'total_spent' => 38500000,
                        'visits_count' => 15,
                        'discount_rate' => 15,
                        'notes' => 'VIP thường xuyên dùng bữa tối và vang trắng nướng củi',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'name' => 'Chị Hoàng Lan',
                        'phone' => '0918889999',
                        'email' => 'lan.hoang@phuquoc.vn',
                        'tier' => 'silver',
                        'points' => 600,
                        'total_spent' => 6200000,
                        'visits_count' => 3,
                        'discount_rate' => 5,
                        'notes' => 'Khách du lịch resort Chen Sea, thích hải sản nướng mỡ hành',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                ]);
            }
        } catch (\Throwable $th) {
            // Ignore if exists or error
        }

        // 2. Add VIP & e-Invoice columns to bamboo_table_sessions
        try {
            if (Schema::hasTable('bamboo_table_sessions')) {
                $colsToAdd = [
                    'customer_id' => "ALTER TABLE bamboo_table_sessions ADD COLUMN customer_id BIGINT UNSIGNED NULL AFTER guest_count",
                    'customer_name' => "ALTER TABLE bamboo_table_sessions ADD COLUMN customer_name VARCHAR(100) NULL AFTER customer_id",
                    'customer_phone' => "ALTER TABLE bamboo_table_sessions ADD COLUMN customer_phone VARCHAR(30) NULL AFTER customer_name",
                    'customer_tier' => "ALTER TABLE bamboo_table_sessions ADD COLUMN customer_tier VARCHAR(20) NULL AFTER customer_phone",
                    'vip_discount_rate' => "ALTER TABLE bamboo_table_sessions ADD COLUMN vip_discount_rate INT DEFAULT 0 AFTER customer_tier",
                    'einvoice_status' => "ALTER TABLE bamboo_table_sessions ADD COLUMN einvoice_status VARCHAR(20) DEFAULT 'none' AFTER payment_method",
                    'einvoice_code' => "ALTER TABLE bamboo_table_sessions ADD COLUMN einvoice_code VARCHAR(50) NULL AFTER einvoice_status",
                    'tax_company_name' => "ALTER TABLE bamboo_table_sessions ADD COLUMN tax_company_name VARCHAR(200) NULL AFTER einvoice_code",
                    'tax_id_number' => "ALTER TABLE bamboo_table_sessions ADD COLUMN tax_id_number VARCHAR(50) NULL AFTER tax_company_name",
                    'tax_company_address' => "ALTER TABLE bamboo_table_sessions ADD COLUMN tax_company_address VARCHAR(255) NULL AFTER tax_id_number",
                    'tax_company_email' => "ALTER TABLE bamboo_table_sessions ADD COLUMN tax_company_email VARCHAR(100) NULL AFTER tax_company_address",
                    'split_data' => "ALTER TABLE bamboo_table_sessions ADD COLUMN split_data TEXT NULL AFTER tax_company_email",
                    'deposit_amount' => "ALTER TABLE bamboo_table_sessions ADD COLUMN deposit_amount DECIMAL(12,2) DEFAULT 0 AFTER discount_amount",
                    'cleaning_started_at' => "ALTER TABLE bamboo_table_sessions ADD COLUMN cleaning_started_at DATETIME NULL AFTER closed_at",
                ];
                foreach ($colsToAdd as $col => $sql) {
                    try {
                        if (!Schema::hasColumn('bamboo_table_sessions', $col)) {
                            DB::statement($sql);
                        }
                    } catch (\Throwable $colEx) {
                        // column may already exist
                    }
                }
            }
        } catch (\Throwable $th) {
            // Ignore
        }

        // 2b. Add is_sold_out and shorthand_aliases columns to menus table
        try {
            if (Schema::hasTable('menus')) {
                if (!Schema::hasColumn('menus', 'is_sold_out')) {
                    DB::statement("ALTER TABLE menus ADD COLUMN is_sold_out TINYINT(1) DEFAULT 0 AFTER menu_status");
                }
                if (!Schema::hasColumn('menus', 'shorthand_aliases')) {
                    DB::statement("ALTER TABLE menus ADD COLUMN shorthand_aliases VARCHAR(255) NULL AFTER menu_name_vi");
                }
                // Auto-populate default shorthand codes for dishes that don't have one yet
                $emptyMenus = DB::table('menus')->whereNull('shorthand_aliases')->orWhere('shorthand_aliases', '')->get();
                foreach ($emptyMenus as $em) {
                    $defaultAlias = $this->generateDefaultShorthand((string) ($em->menu_name_vi ?: $em->menu_name));
                    if ($defaultAlias !== '') {
                        DB::table('menus')->where('menu_id', $em->menu_id)->update(['shorthand_aliases' => $defaultAlias]);
                    }
                }
            }
        } catch (\Throwable $th) {
            // Ignore
        }

        // 2c. Add Deposit tracking columns to bamboo_reservations
        try {
            if (Schema::hasTable('bamboo_reservations')) {
                $resCols = [
                    'deposit_required' => "ALTER TABLE bamboo_reservations ADD COLUMN deposit_required TINYINT(1) DEFAULT 0 AFTER status",
                    'deposit_amount' => "ALTER TABLE bamboo_reservations ADD COLUMN deposit_amount DECIMAL(12,2) DEFAULT 0 AFTER deposit_required",
                    'deposit_status' => "ALTER TABLE bamboo_reservations ADD COLUMN deposit_status VARCHAR(20) DEFAULT 'exempt' AFTER deposit_amount",
                    'deposit_paid_at' => "ALTER TABLE bamboo_reservations ADD COLUMN deposit_paid_at DATETIME NULL AFTER deposit_status",
                    'deposit_vietqr_url' => "ALTER TABLE bamboo_reservations ADD COLUMN deposit_vietqr_url TEXT NULL AFTER deposit_paid_at",
                ];
                foreach ($resCols as $col => $sql) {
                    try {
                        if (!Schema::hasColumn('bamboo_reservations', $col)) {
                            DB::statement($sql);
                        }
                    } catch (\Throwable $ex) {}
                }
            }
        } catch (\Throwable $th) {
            // Ignore
        }

        // 2d. Waitlist Table for Table Turnover Management
        try {
            if (!Schema::hasTable('bamboo_waitlist')) {
                Schema::create('bamboo_waitlist', function ($table) {
                    $table->bigIncrements('id');
                    $table->string('customer_name', 100);
                    $table->string('phone', 30);
                    $table->integer('guest_count')->default(2);
                    $table->string('preferred_zone', 30)->default('any'); // beach, indoor, any
                    $table->text('notes')->nullable();
                    $table->string('status', 20)->default('waiting'); // waiting, seated, cancelled
                    $table->unsignedBigInteger('seated_table_id')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $th) {
            // Ignore
        }

        // 2e. Ensure printer font, size, language, and footer customization columns in bamboo_printers
        try {
            if (Schema::hasTable('bamboo_printers')) {
                $prtCols = [
                    'font_family' => "ALTER TABLE bamboo_printers ADD COLUMN font_family VARCHAR(50) DEFAULT 'arial' AFTER paper_width",
                    'font_size' => "ALTER TABLE bamboo_printers ADD COLUMN font_size VARCHAR(30) DEFAULT 'standard' AFTER font_family",
                    'default_language' => "ALTER TABLE bamboo_printers ADD COLUMN default_language VARCHAR(20) DEFAULT 'vi' AFTER font_size",
                    'footer_note' => "ALTER TABLE bamboo_printers ADD COLUMN footer_note VARCHAR(255) NULL AFTER default_language",
                ];
                foreach ($prtCols as $col => $sql) {
                    try {
                        if (!Schema::hasColumn('bamboo_printers', $col)) {
                            DB::statement($sql);
                        }
                    } catch (\Throwable $ex) {}
                }
            }
        } catch (\Throwable $th) {
            // Ignore
        }

        // 3. KDS Real-Time Notifications Table
        try {
            if (!Schema::hasTable('bamboo_kds_notifications')) {
                Schema::create('bamboo_kds_notifications', function ($table) {
                    $table->bigIncrements('id');
                    $table->unsignedBigInteger('job_id')->nullable();
                    $table->unsignedBigInteger('dining_table_id')->nullable();
                    $table->string('table_name', 50);
                    $table->string('station', 20)->default('kitchen');
                    $table->string('item_summary', 255)->nullable();
                    $table->string('message', 255);
                    $table->string('status', 20)->default('ready'); // ready, served
                    $table->tinyInteger('is_acknowledged')->default(0);
                    $table->timestamps();
                });
            }
        } catch (\Throwable $th) {
            // Ignore
        }

        // 4. e-Invoice Records Table
        try {
            if (!Schema::hasTable('bamboo_einvoices')) {
                Schema::create('bamboo_einvoices', function ($table) {
                    $table->bigIncrements('id');
                    $table->unsignedBigInteger('session_id')->index();
                    $table->string('einvoice_code', 50)->unique();
                    $table->string('tax_company_name', 200);
                    $table->string('tax_id_number', 50);
                    $table->string('tax_company_address', 255);
                    $table->string('tax_company_email', 100);
                    $table->decimal('subtotal', 15, 2);
                    $table->decimal('vat_rate', 5, 2)->default(8.00);
                    $table->decimal('vat_amount', 15, 2)->default(0);
                    $table->decimal('total_amount', 15, 2);
                    $table->string('status', 20)->default('issued');
                    $table->timestamp('issued_at')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $th) {
            // Ignore
        }

        // 5. Z-Reports Table
        try {
            if (!Schema::hasTable('bamboo_zreports')) {
                Schema::create('bamboo_zreports', function ($table) {
                    $table->bigIncrements('id');
                    $table->date('report_date');
                    $table->decimal('real_revenue', 15, 2)->default(0);
                    $table->decimal('test_revenue', 15, 2)->default(0);
                    $table->integer('real_bills_count')->default(0);
                    $table->integer('test_bills_count')->default(0);
                    $table->decimal('cash_amount', 15, 2)->default(0);
                    $table->decimal('bank_amount', 15, 2)->default(0);
                    $table->decimal('card_amount', 15, 2)->default(0);
                    $table->text('payload_json')->nullable();
                    $table->tinyInteger('sent_to_telegram')->default(0);
                    $table->timestamp('sent_at')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $th) {
            // Ignore
        }

        // 6. Ensure TastyIgniter languages table contains Vietnamese as active & default
        try {
            if (Schema::hasTable('languages')) {
                $hasVi = DB::table('languages')->where('code', 'vi')->first();
                if (!$hasVi) {
                    DB::table('languages')->insert([
                        'code' => 'vi',
                        'name' => 'Tiếng Việt (Vietnamese)',
                        'image' => 'flags/vn.png',
                        'status' => 1,
                        'is_default' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('languages')->where('code', 'vi')->update([
                        'status' => 1,
                        'is_default' => 1,
                        'updated_at' => now(),
                    ]);
                }
            }
        } catch (\Throwable $th) {
            // Ignore
        }

        // 7. Add Cancel / Void tracking & Custom Item columns to order_menus
        try {
            if (Schema::hasTable('order_menus')) {
                $tableName = DB::getTablePrefix() . 'order_menus';
                $existingCols = [];
                try {
                    $rawCols = DB::select("SHOW COLUMNS FROM `{$tableName}`");
                    foreach ($rawCols as $rc) {
                        $existingCols[] = $rc->Field;
                    }
                } catch (\Throwable $e) {}

                if (!in_array('is_cancelled', $existingCols)) {
                    DB::statement("ALTER TABLE `{$tableName}` ADD COLUMN `is_cancelled` TINYINT(1) DEFAULT 0");
                }
                if (!in_array('cancel_reason', $existingCols)) {
                    DB::statement("ALTER TABLE `{$tableName}` ADD COLUMN `cancel_reason` VARCHAR(255) NULL");
                }
                if (!in_array('cancelled_at', $existingCols)) {
                    DB::statement("ALTER TABLE `{$tableName}` ADD COLUMN `cancelled_at` DATETIME NULL");
                }
                if (!in_array('cancelled_by', $existingCols)) {
                    DB::statement("ALTER TABLE `{$tableName}` ADD COLUMN `cancelled_by` VARCHAR(100) NULL");
                }
                if (!in_array('is_custom', $existingCols)) {
                    DB::statement("ALTER TABLE `{$tableName}` ADD COLUMN `is_custom` TINYINT(1) DEFAULT 0");
                }
                if (!in_array('custom_notes', $existingCols)) {
                    DB::statement("ALTER TABLE `{$tableName}` ADD COLUMN `custom_notes` TEXT NULL");
                }
                if (!in_array('printer_station', $existingCols)) {
                    DB::statement("ALTER TABLE `{$tableName}` ADD COLUMN `printer_station` VARCHAR(50) DEFAULT 'kitchen'");
                }
            }
        } catch (\Throwable $th) {
            \Illuminate\Support\Facades\Log::error('Schema order_menus update error: ' . $th->getMessage());
        }

        // 8. Create bamboo_void_logs Table for Auditing Cancelled Items
        try {
            if (!Schema::hasTable('bamboo_void_logs')) {
                Schema::create('bamboo_void_logs', function ($table) {
                    $table->bigIncrements('id');
                    $table->unsignedBigInteger('order_id')->nullable();
                    $table->unsignedBigInteger('table_session_id')->nullable();
                    $table->unsignedBigInteger('dining_table_id')->nullable();
                    $table->string('table_name', 50)->nullable();
                    $table->unsignedBigInteger('menu_id')->nullable();
                    $table->string('item_name', 200);
                    $table->integer('qty_cancelled')->default(1);
                    $table->decimal('unit_price', 15, 2)->default(0);
                    $table->decimal('amount_cancelled', 15, 2)->default(0);
                    $table->string('printer_station', 50)->default('kitchen');
                    $table->string('cancel_reason', 255)->nullable();
                    $table->string('cancelled_by', 100)->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $th) {}

        // 9. Wi-Fi Hotspots & Modem QR Management Table
        try {
            if (!Schema::hasTable('bamboo_wifi_networks')) {
                Schema::create('bamboo_wifi_networks', function ($table) {
                    $table->bigIncrements('id');
                    $table->string('name', 100);
                    $table->string('ssid', 100);
                    $table->string('password', 100)->nullable();
                    $table->string('security_type', 20)->default('WPA'); // WPA, WEP, nopass
                    $table->string('location', 100)->nullable();
                    $table->tinyInteger('is_hidden')->default(0);
                    $table->tinyInteger('is_active')->default(1);
                    $table->boolean('is_staff')->default(false);
                    $table->integer('display_order')->default(1);
                    $table->text('notes')->nullable();
                    $table->timestamps();
                });

                DB::table('bamboo_wifi_networks')->insert([
                    [
                        'name' => 'Wi-Fi Khách Bãi Cát Biển (Beachside Guest)',
                        'ssid' => 'Bamboo Restaurant_Beach 5G',
                        'password' => 'bamboo6868',
                        'security_type' => 'WPA',
                        'location' => 'Khu Vực Bãi Cát Biển Ông Lang (Bàn 11 - 30)',
                        'is_hidden' => 0,
                        'is_active' => 1,
                        'display_order' => 1,
                        'notes' => 'Modem Bãi Cát - Tốc độ cao 5GHz ngoài trời dành cho khách check-in và gọi món',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'name' => 'Wi-Fi Khách Trong Nhà (Indoor Dining Guest)',
                        'ssid' => 'Bamboo Restaurant_Indoor',
                        'password' => 'bamboo6868',
                        'security_type' => 'WPA',
                        'location' => 'Khu Vực Nhà Tre & Đèn Lồng (Bàn 01 - 10)',
                        'is_hidden' => 0,
                        'is_active' => 1,
                        'display_order' => 2,
                        'notes' => 'Modem Nhà Tre - Phủ sóng sảnh trong nhà ấm cúng',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'name' => 'Wi-Fi Quầy Bar & Sunset Lounge',
                        'ssid' => 'Bamboo Bar_Lounge 5G',
                        'password' => 'bamboo6868',
                        'security_type' => 'WPA',
                        'location' => 'Quầy Pha Chế Bar & Sunset Cocktail Lounge',
                        'is_hidden' => 0,
                        'is_active' => 1,
                        'display_order' => 3,
                        'notes' => 'Modem Quầy Bar - Phục vụ khách ngồi quầy bar & chill hoàng hôn',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'name' => 'Wi-Fi Nội Bộ Nhân Viên & Máy POS (Staff Only)',
                        'ssid' => 'Bamboo_Staff_POS',
                        'password' => 'bamboo@pos2026',
                        'security_type' => 'WPA',
                        'location' => 'Khu vực quầy Thu ngân & Máy in bếp/bar',
                        'is_hidden' => 0,
                        'is_active' => 1,
                        'display_order' => 4,
                        'notes' => 'Mạng bảo mật chuyên dụng cho thiết bị POS di động, KDS Bếp Bar và Máy in nhiệt',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                ]);
            }
        } catch (\Throwable $th) {}
    }

    /**
     * Generate default shorthand initials & phonetic alias for a Vietnamese dish name.
     */
    public function generateDefaultShorthand(string $nameVi): string
    {
        $clean = trim(preg_replace('/\([^)]*\)/', '', mb_strtolower($nameVi, 'UTF-8')));
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
            'đ'=>'d',
        ];
        $ascii = preg_replace('/[^a-z0-9\s]/', ' ', strtr($clean, $map));
        $words = array_values(array_filter(explode(' ', $ascii), fn($w) => strlen($w) >= 1));
        if (empty($words)) {
            return '';
        }
        $initials = implode('', array_map(fn($w) => $w[0], $words));
        $firstTwo = implode(' ', array_slice($words, 0, min(2, count($words))));
        return $initials . ', ' . $firstTwo;
    }

    /**
     * Compile Financial Z-Report Data for today.
     */
    public function buildZReportData(): array
    {
        $todayStart = OwnerDashboardService::todayVnStartString();
        $closedToday = DB::table('bamboo_table_sessions')
            ->where('status', 'closed')
            ->where('closed_at', '>=', $todayStart)
            ->get();

        $realClosed = $closedToday->where('is_test', 0);
        $testClosed = $closedToday->where('is_test', 1);

        $paySummary = OwnerDashboardService::summarizeSessionsByPaymentGroup($realClosed);
        $realRev = $paySummary['total'];
        $testRev = (float) $testClosed->sum('total_amount');
        $cashRev = $paySummary['cash'];
        $bankRev = $paySummary['bank_qr'];
        $cardRev = $paySummary['card'];
        $otherRev = $paySummary['other'];
        $discountTotal = (float) $realClosed->sum('discount_amount');

        $sessIds = $realClosed->pluck('id');
        $orderIds = DB::table('orders')->whereIn('table_session_id', $sessIds)->pluck('order_id');
        $topDishes = DB::table('order_menus')
            ->select('name', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(subtotal) as total_revenue'))
            ->whereIn('order_id', $orderIds)
            ->groupBy('name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get()
            ->toArray();

        return [
            'report_date' => now()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y'),
            'report_time' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i'),
            'real_revenue' => $realRev,
            'test_revenue' => $testRev,
            'real_bills_count' => $realClosed->count(),
            'test_bills_count' => $testClosed->count(),
            'cash_revenue' => $cashRev,
            'bank_revenue' => $bankRev,
            'card_revenue' => $cardRev,
            'other_revenue' => $otherRev,
            'discount_total' => $discountTotal,
            'top_dishes' => $topDishes,
        ];
    }

    /**
     * Dispatch Financial Z-Report to Telegram Bot.
     */
    public function sendTelegramZReport(?string $botToken = null, ?string $chatId = null): array
    {
        $cms = $this->getCmsSettings();
        $botToken = $botToken ?: ($cms['telegram_bot_token'] ?? '');
        $chatId = $chatId ?: ($cms['telegram_chat_id'] ?? '');

        if (empty($botToken) || empty($chatId)) {
            return [
                'ok' => false,
                'message' => 'Vui lòng cấu hình Telegram Bot Token và Chat ID trong Bamboo CMS trước khi gửi báo cáo!',
            ];
        }

        $rep = $this->buildZReportData();

        $topDishesStr = '';
        if (!empty($rep['top_dishes'])) {
            foreach ($rep['top_dishes'] as $idx => $d) {
                $num = $idx + 1;
                $topDishesStr .= "{$num}. {$d->name} — <b>{$d->total_qty} phần</b> (" . number_format($d->total_revenue, 0, ',', '.') . " ₫)\n";
            }
        } else {
            $topDishesStr = "<i>Chưa có đơn món ăn hoàn tất hôm nay.</i>\n";
        }

        $realRevFmt = number_format($rep['real_revenue'], 0, ',', '.') . ' ₫';
        $cashFmt = number_format($rep['cash_revenue'], 0, ',', '.') . ' ₫';
        $bankFmt = number_format($rep['bank_revenue'], 0, ',', '.') . ' ₫';
        $cardFmt = number_format($rep['card_revenue'], 0, ',', '.') . ' ₫';
        $discFmt = number_format($rep['discount_total'], 0, ',', '.') . ' ₫';

        $text = "🎋 <b>BAMBOO RESTAURANT — BÁO CÁO TÀI CHÍNH CA (Z-REPORT)</b> 🎋\n"
            . "📅 Ngày: <b>{$rep['report_date']}</b> • Giờ chốt: <b>{$rep['report_time']}</b>\n"
            . "📍 Cơ sở: Dinh Bà, Bãi biển Ông Lang, Phú Quốc\n"
            . "━━━━━━━━━━━━━━━━━━━━━━\n"
            . "💰 <b>DOANH THU THỰC TẾ: {$realRevFmt}</b>\n"
            . "🧾 Số hóa đơn chính thức: <b>{$rep['real_bills_count']} đơn</b>\n"
            . "🎟️ Tiền giảm giá / VIP: <b>-{$discFmt}</b>\n"
            . "━━━━━━━━━━━━━━━━━━━━━━\n"
            . "💵 Tiền mặt (Cash): <b>{$cashFmt}</b>\n"
            . "🏦 Chuyển khoản VietQR: <b>{$bankFmt}</b>\n"
            . "💳 Quẹt thẻ POS: <b>{$cardFmt}</b>\n"
            . "━━━━━━━━━━━━━━━━━━━━━━\n"
            . "🔥 <b>TOP MÓN BÁN CHẠY NHẤT:</b>\n"
            . $topDishesStr
            . "━━━━━━━━━━━━━━━━━━━━━━\n"
            . "🧪 Đơn Test / Chạy thử: {$rep['test_bills_count']} đơn (Đã tách riêng)\n"
            . "✅ <i>Hệ thống tự động chốt két Bamboo POS Cloud.</i>";

        $apiUrl = "https://api.telegram.org/bot{$botToken}/sendMessage";
        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'chat_id' => $chatId,
                'text' => str_replace('\\n', "\n", $text),
                'parse_mode' => 'HTML',
            ]),
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $resData = json_decode($response, true);
        if ($httpCode === 200 && !empty($resData['ok'])) {
            DB::table('bamboo_zreports')->insert([
                'report_date' => now()->timezone('Asia/Ho_Chi_Minh')->toDateString(),
                'real_revenue' => $rep['real_revenue'],
                'test_revenue' => $rep['test_revenue'],
                'real_bills_count' => $rep['real_bills_count'],
                'test_bills_count' => $rep['test_bills_count'],
                'cash_amount' => $rep['cash_revenue'],
                'bank_amount' => $rep['bank_revenue'],
                'card_amount' => $rep['card_revenue'],
                'payload_json' => json_encode($rep, JSON_UNESCAPED_UNICODE),
                'sent_to_telegram' => 1,
                'sent_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'ok' => true,
                'message' => 'Đã gửi Báo Cáo Tài Chính Z-Report qua Telegram thành công rực rỡ!',
                'report' => $rep,
            ];
        }

        return [
            'ok' => false,
            'message' => 'Lỗi gửi Telegram: ' . ($resData['description'] ?? 'HTTP ' . $httpCode),
            'raw' => $response,
        ];
    }


    public function adminCmsDashboard(Request $request)
    {
        $this->ensureReservationSchema();
        $this->ensureRevenueAndBillingSchema();
        $this->ensureAdvancedModulesSchema();
        $cms = $this->getCmsSettings();
        $categories = DB::table('categories')->orderBy('priority')->get();
        $menus = DB::table('menus')
            ->leftJoin('menu_categories', 'menus.menu_id', '=', 'menu_categories.menu_id')
            ->leftJoin('categories', 'menu_categories.category_id', '=', 'categories.category_id')
            ->select('menus.*', 'menu_categories.category_id', 'categories.printer_station as category_station')
            ->orderBy('menus.menu_priority')
            ->get()
            ->map(function ($m) {
                $m->printer_station = BambooPrintService::resolvePrinterStation($m, (object) ['printer_station' => $m->category_station ?? null]);
                return $m;
            });
        $reservations = DB::table('bamboo_reservations')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(function ($r) {
                $r->special_request = $r->notes ?? '';
                if (empty($r->locale)) {
                    $r->locale = $this->detectCustomerLocale($r->customer_phone ?? '', $r->notes ?? '');
                }
                $r->whatsapp = $this->buildReservationWhatsAppConfirmPayload($r);
                $r->whatsapp_opened_label = $r->whatsapp['opened_label'] ?? null;
                return $r;
            });
        $tables = DB::table('dining_tables')->where('table_code', '!=', 'KHACHLE')->orderBy('priority')->get();

        $todayStart = OwnerDashboardService::todayVnStartString();
        $allClosedSessions = DB::table('bamboo_table_sessions')
            ->leftJoin('dining_tables', 'bamboo_table_sessions.dining_table_id', '=', 'dining_tables.id')
            ->select(
                'bamboo_table_sessions.*',
                'dining_tables.name as table_name',
                'dining_tables.zone_name',
                'dining_tables.zone_code'
            )
            ->where('bamboo_table_sessions.status', 'closed')
            ->orderByDesc('bamboo_table_sessions.closed_at')
            ->limit(200)
            ->get()
            ->map(function ($s) {
                $orders = DB::table('orders')->where('table_session_id', $s->id)->pluck('order_id');
                $items = DB::table('order_menus')->whereIn('order_id', $orders)->get();
                $s->items_count = (int) $items->sum('quantity');
                $s->distinct_items_count = $items->count();
                $s->items_summary = $items->take(3)->map(fn($it) => "{$it->quantity}x {$it->name}")->implode(', ');
                if ($items->count() > 3) {
                    $s->items_summary .= '... (+' . ($items->count() - 3) . ' món khác)';
                }
                $s->minutes_seated = $s->opened_at && $s->closed_at
                    ? max(1, (int) round((strtotime((string)$s->closed_at) - strtotime((string)$s->opened_at)) / 60))
                    : 15;
                $s->is_test = (int) ($s->is_test ?? 0);
                return $s;
            });

        $closedToday = $allClosedSessions->filter(fn($s) => $s->closed_at && (string)$s->closed_at >= $todayStart);
        $realClosedToday = $closedToday->where('is_test', 0);
        $testClosedToday = $closedToday->where('is_test', 1);

        $realAllClosed = $allClosedSessions->where('is_test', 0);
        $testAllClosed = $allClosedSessions->where('is_test', 1);

        // Daily Revenue Breakdown (Doanh thu tổng hợp theo từng ngày cho Quản trị)
        $dailyRevenueStats = DB::table('bamboo_table_sessions')
            ->selectRaw("
                DATE(closed_at) as report_date,
                COUNT(CASE WHEN is_test = 0 THEN 1 END) as real_orders_count,
                SUM(CASE WHEN is_test = 0 THEN total_amount ELSE 0 END) as real_revenue,
                SUM(CASE WHEN is_test = 0 AND LOWER(TRIM(COALESCE(payment_method,''))) IN ('cod','cash') THEN total_amount ELSE 0 END) as real_cash,
                SUM(CASE WHEN is_test = 0 AND LOWER(TRIM(COALESCE(payment_method,''))) IN ('bank_qr','bamboo_bank','transfer') THEN total_amount ELSE 0 END) as real_bank,
                SUM(CASE WHEN is_test = 0 AND LOWER(TRIM(COALESCE(payment_method,''))) IN ('card','bamboo_card') THEN total_amount ELSE 0 END) as real_card,
                SUM(CASE WHEN is_test = 0 AND LOWER(TRIM(COALESCE(payment_method,''))) NOT IN ('cod','cash','bank_qr','bamboo_bank','transfer','card','bamboo_card') THEN total_amount ELSE 0 END) as real_other,
                SUM(CASE WHEN is_test = 0 THEN guest_count ELSE 0 END) as total_guests,
                COUNT(CASE WHEN is_test = 1 THEN 1 END) as test_orders_count,
                SUM(CASE WHEN is_test = 1 THEN total_amount ELSE 0 END) as test_revenue
            ")
            ->where('status', 'closed')
            ->whereNotNull('closed_at')
            ->groupBy(DB::raw("DATE(closed_at)"))
            ->orderByDesc('report_date')
            ->limit(90)
            ->get()
            ->map(function ($day) {
                $day->real_revenue = (float) ($day->real_revenue ?? 0);
                $day->real_cash = (float) ($day->real_cash ?? 0);
                $day->real_bank = (float) ($day->real_bank ?? 0);
                $day->real_card = (float) ($day->real_card ?? 0);
                $day->real_other = (float) ($day->real_other ?? 0);
                $day->real_orders_count = (int) ($day->real_orders_count ?? 0);
                $day->total_guests = (int) ($day->total_guests ?? 0);
                $day->test_orders_count = (int) ($day->test_orders_count ?? 0);
                $day->test_revenue = (float) ($day->test_revenue ?? 0);
                $day->avg_bill = $day->real_orders_count > 0 ? (float) ($day->real_revenue / $day->real_orders_count) : 0;
                $day->avg_guest = $day->total_guests > 0 ? (float) ($day->real_revenue / $day->total_guests) : 0;
                return $day;
            });

        $openSessions = DB::table('bamboo_table_sessions')
            ->whereIn('status', ['open', 'billing'])
            ->get();

        $cmsSchema = [
            'hero' => [
                ['key' => 'hero_badge_vi', 'label' => 'Nhãn phụ trên cùng (VI)', 'type' => 'text'],
                ['key' => 'hero_badge_en', 'label' => 'Nhãn phụ trên cùng (EN)', 'type' => 'text'],
                ['key' => 'hero_title_vi', 'label' => 'Tiêu đề lớn Trang Chủ (VI)', 'type' => 'textarea'],
                ['key' => 'hero_title_en', 'label' => 'Tiêu đề lớn Trang Chủ (EN)', 'type' => 'textarea'],
                ['key' => 'hero_subtitle_vi', 'label' => 'Mô tả ngắn dưới tiêu đề (VI)', 'type' => 'textarea'],
                ['key' => 'hero_subtitle_en', 'label' => 'Mô tả ngắn dưới tiêu đề (EN)', 'type' => 'textarea'],
            ],
            'story' => [
                ['key' => 'story_title_vi', 'label' => 'Tiêu đề Câu chuyện thương hiệu (VI)', 'type' => 'text'],
                ['key' => 'story_title_en', 'label' => 'Tiêu đề Câu chuyện thương hiệu (EN)', 'type' => 'text'],
                ['key' => 'story_content_vi', 'label' => 'Nội dung giới thiệu nhà hàng (VI)', 'type' => 'textarea'],
                ['key' => 'story_content_en', 'label' => 'Nội dung giới thiệu nhà hàng (EN)', 'type' => 'textarea'],
                ['key' => 'zone_indoor_title_vi', 'label' => 'Tiêu đề Khu Trong Nhà (VI)', 'type' => 'text'],
                ['key' => 'zone_indoor_desc_vi', 'label' => 'Mô tả Khu Trong Nhà (VI)', 'type' => 'textarea'],
                ['key' => 'zone_beach_title_vi', 'label' => 'Tiêu đề Khu Bãi Cát (VI)', 'type' => 'text'],
                ['key' => 'zone_beach_desc_vi', 'label' => 'Mô tả Khu Bãi Cát (VI)', 'type' => 'textarea'],
            ],
            'contact' => [
                ['key' => 'restaurant_address_vi', 'label' => 'Địa chỉ nhà hàng (VI)', 'type' => 'text'],
                ['key' => 'restaurant_address_en', 'label' => 'Địa chỉ nhà hàng (EN)', 'type' => 'text'],
                ['key' => 'restaurant_phone', 'label' => 'Số điện thoại Hotline', 'type' => 'text'],
                ['key' => 'restaurant_email', 'label' => 'Email liên hệ', 'type' => 'text'],
                ['key' => 'opening_hours', 'label' => 'Giờ mở cửa', 'type' => 'text'],
                ['key' => 'wifi_password', 'label' => 'Mật khẩu Wi-Fi tại quán', 'type' => 'text'],
            ],
            'map' => [
                ['key' => 'google_maps_embed_url', 'label' => 'Link nhúng bản đồ Google Maps (Iframe src)', 'type' => 'text'],
                ['key' => 'google_maps_directions_url', 'label' => 'Link nút Mở Google Maps Chỉ Đường', 'type' => 'text'],
                ['key' => 'landmark_directions_vi', 'label' => 'Hướng dẫn đường đi chi tiết (VI)', 'type' => 'textarea'],
                ['key' => 'landmark_directions_en', 'label' => 'Hướng dẫn đường đi chi tiết (EN)', 'type' => 'textarea'],
            ],
            'reservation' => [
                ['key' => 'reservation_notify_email', 'label' => 'Email nhận thông báo khi khách Đặt Bàn (Mặc định: thutniteso@gmail.com)', 'type' => 'text'],
                ['key' => 'reservation_note_vi', 'label' => 'Ghi chú chính sách Đặt bàn giữ chỗ (VI)', 'type' => 'textarea'],
                ['key' => 'reservation_note_en', 'label' => 'Ghi chú chính sách Đặt bàn giữ chỗ (EN)', 'type' => 'textarea'],
            ],
            'payment' => [
                ['key' => 'bank_short_name', 'label' => 'Mã ngân hàng VietQR (VD: VCB, MB, TCB)', 'type' => 'text'],
                ['key' => 'bank_account', 'label' => 'Số tài khoản nhận chuyển khoản', 'type' => 'text'],
                ['key' => 'bank_holder', 'label' => 'Tên chủ tài khoản', 'type' => 'text'],
            ],
        ];

        $cmsGrouped = [];
        foreach ($cmsSchema as $grp => $fields) {
            $cmsGrouped[$grp] = array_map(fn($f) => (object) [
                'setting_key' => $f['key'],
                'label' => $f['label'],
                'field_type' => $f['type'],
                'setting_value' => $cms[$f['key']] ?? '',
            ], $fields);
        }

        $printers = Schema::hasTable('bamboo_printers')
            ? DB::table('bamboo_printers')->orderBy('id')->get()
            : collect();

        $cmsSupportedLanguages = [
            'vi' => ['code' => 'vi', 'name' => 'Tiếng Việt', 'flag' => '🇻🇳', 'badge' => 'VI', 'desc' => 'Nội dung tiếng Việt mặc định'],
            'en' => ['code' => 'en', 'name' => 'English', 'flag' => '🇬🇧', 'badge' => 'EN', 'desc' => 'Tiếng Anh cho khách quốc tế'],
            'ru' => ['code' => 'ru', 'name' => 'Русский (Nga)', 'flag' => '🇷🇺', 'badge' => 'RU', 'desc' => 'Tiếng Nga cho du khách'],
            'de' => ['code' => 'de', 'name' => 'Deutsch (Đức)', 'flag' => '🇩🇪', 'badge' => 'DE', 'desc' => 'Tiếng Đức cho du khách'],
            'ja' => ['code' => 'ja', 'name' => '日本語 (Nhật)', 'flag' => '🇯🇵', 'badge' => 'JA', 'desc' => 'Tiếng Nhật cho du khách'],
            'ko' => ['code' => 'ko', 'name' => '한국어 (Hàn)', 'flag' => '🇰🇷', 'badge' => 'KO', 'desc' => 'Tiếng Hàn cho du khách'],
            'fr' => ['code' => 'fr', 'name' => 'Français (Pháp)', 'flag' => '🇫🇷', 'badge' => 'FR', 'desc' => 'Tiếng Pháp cho du khách'],
        ];

        $staffUser = AdminAuth::getUser();

        $todayPayAdmin = OwnerDashboardService::summarizeSessionsByPaymentGroup($realClosedToday);
        $todayVnDate = OwnerDashboardService::todayVnDateString();
        return view('bamboo.admin-cms', [
            'activeTab' => $request->query('tab', 'overview'),
            'staffUser' => $staffUser,
            'staffToken' => '',
            'cms' => $cms,
            'cmsGrouped' => $cmsGrouped,
            'cmsSupportedLanguages' => $cmsSupportedLanguages,
            'galleryItems' => $this->getGalleryItems($cms),
            'categories' => $categories,
            'menus' => $menus,
            'reservations' => $reservations,
            'tables' => $tables,
            'printers' => $printers,
            'stats' => [
                'occupied_tables' => $openSessions->count(),
                'open_revenue' => (float) $openSessions->sum('total_amount'),
                'today_revenue' => (float) $realClosedToday->sum('total_amount'),
                'today_test_revenue' => (float) $testClosedToday->sum('total_amount'),
                'today_orders' => $realClosedToday->count(),
                'today_test_orders' => $testClosedToday->count(),
                'all_real_revenue' => (float) $realAllClosed->sum('total_amount'),
                'all_test_revenue' => (float) $testAllClosed->sum('total_amount'),
                'all_real_orders' => $realAllClosed->count(),
                'all_test_orders' => $testAllClosed->count(),
                'today_cash' => $todayPayAdmin['cash'],
                'today_bank' => $todayPayAdmin['bank_qr'],
                'today_card' => $todayPayAdmin['card'],
                'today_other' => $todayPayAdmin['other'],
                'pending_reservations' => $reservations->where('status', 'pending')->count(),
                'today_reservations' => $reservations->where('reservation_date', $todayVnDate)->count(),
                'total_dishes' => $menus->count(),
                'total_printers' => $printers->where('is_enabled', 1)->count(),
                'total_tables' => $tables->count(),
                'indoor_tables' => $tables->where('zone_code', 'indoor')->count(),
                'beach_tables' => $tables->where('zone_code', 'beach')->count(),
            ],
            'paidBills' => $allClosedSessions,
            'dailyRevenueStats' => $dailyRevenueStats,
            'customers' => Schema::hasTable('bamboo_customers') ? DB::table('bamboo_customers')->orderByDesc('total_spent')->get() : collect(),
            'wifiNetworks' => Schema::hasTable('bamboo_wifi_networks') ? DB::table('bamboo_wifi_networks')->orderBy('display_order')->orderBy('id')->get() : collect(),
            'happyHour' => ['enabled' => false, 'is_active' => false],
            'zreports' => Schema::hasTable('bamboo_zreports') ? DB::table('bamboo_zreports')->orderByDesc('id')->limit(15)->get() : collect(),
        ]);
    }

    /**
     * Save CMS Website Settings, Menu Item Details, or Reservation Status from Admin CMS.
     */
    protected function syncFirstActiveGuestWifiToCms(): void
    {
        if (!Schema::hasTable('bamboo_wifi_networks') || !Schema::hasTable('bamboo_cms_settings')) {
            return;
        }
        $q = DB::table('bamboo_wifi_networks')->where('is_active', 1);
        if (Schema::hasColumn('bamboo_wifi_networks', 'is_staff')) {
            $q->where('is_staff', 0);
        }
        $first = $q->orderBy('display_order')->orderBy('id')->first();
        if (!$first) {
            return;
        }
        foreach (['wifi_ssid' => (string) $first->ssid, 'wifi_password' => (string) ($first->password ?? '')] as $k => $v) {
            DB::table('bamboo_cms_settings')->updateOrInsert(
                ['key' => $k],
                ['value' => $v, 'group' => 'website', 'updated_at' => now()]
            );
        }
    }

    protected function tableHasActiveSession(int $tableId): bool
    {
        if (!Schema::hasTable('bamboo_table_sessions')) {
            return false;
        }
        return DB::table('bamboo_table_sessions')
            ->where('dining_table_id', $tableId)
            ->whereIn('status', ['open', 'billing'])
            ->exists();
    }

    protected function tableHasHistoryOrUpcomingBooking(int $tableId): bool
    {
        if (Schema::hasTable('bamboo_table_sessions') && DB::table('bamboo_table_sessions')->where('dining_table_id', $tableId)->exists()) {
            return true;
        }
        if (Schema::hasTable('bamboo_reservations')) {
            $today = now()->timezone('Asia/Ho_Chi_Minh')->toDateString();
            $hasBooking = DB::table('bamboo_reservations')
                ->where('assigned_table_id', $tableId)
                ->where('reservation_date', '>=', $today)
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->exists();
            if ($hasBooking) {
                return true;
            }
        }
        return false;
    }

    protected function formatTableLabel(string $name): string
    {
        $trimmed = trim($name);
        return preg_match('/^bàn\b/iu', $trimmed) ? $trimmed : ('Bàn ' . $trimmed);
    }

    public function saveAdminCmsAction(Request $request): JsonResponse
    {
        $rawJson = json_decode($request->getContent(), true) ?: [];
        if (!empty($rawJson) && is_array($rawJson)) {
            $request->merge($rawJson);
        }
        $action = trim((string) ($request->input('action') ?: ($rawJson['action'] ?? '')));

        // --- WI-FI QR ACTIONS (Nhiều Modem Internet) ---
        if ($action === 'save_wifi_network') {
            try {
                $this->ensureAdvancedModulesSchema();
                $id = (int) $request->input('id', 0);
                $existing = $id > 0 ? DB::table('bamboo_wifi_networks')->where('id', $id)->first() : null;
                if ($id > 0 && !$existing) {
                    return response()->json(['ok' => false, 'message' => 'Không tìm thấy mạng Wi-Fi cần cập nhật!'], 404);
                }

                $name = trim((string) $request->input('name'));
                $ssid = trim((string) $request->input('ssid'));
                $password = (string) $request->input('password', '');
                $securityType = $request->has('security_type')
                    ? trim((string) $request->input('security_type', 'WPA'))
                    : (string) ($existing->security_type ?? 'WPA');
                $location = $request->has('location')
                    ? trim((string) $request->input('location', ''))
                    : (string) ($existing->location ?? '');
                $isHidden = $request->has('is_hidden')
                    ? (int) $request->input('is_hidden', 0)
                    : (int) ($existing->is_hidden ?? 0);
                $isActive = $request->has('is_active')
                    ? (int) $request->input('is_active', 1)
                    : (int) ($existing->is_active ?? 1);
                $isStaff = $request->has('is_staff')
                    ? ((int) $request->input('is_staff', 0) ? 1 : 0)
                    : (int) ($existing->is_staff ?? 0);
                $displayOrder = $request->has('display_order')
                    ? (int) $request->input('display_order', 1)
                    : ($existing ? (int) ($existing->display_order ?? 1) : (((int) DB::table('bamboo_wifi_networks')->max('display_order')) + 1));
                $notes = $request->has('notes')
                    ? trim((string) $request->input('notes', ''))
                    : (string) ($existing->notes ?? '');

                if (empty($name) || empty($ssid)) {
                    return response()->json(['ok' => false, 'message' => 'Vui lòng nhập Tên vị trí và Tên Wi-Fi (SSID)!'], 422);
                }

                $data = [
                    'name' => $name,
                    'ssid' => $ssid,
                    'password' => $password,
                    'security_type' => $securityType,
                    'location' => $location,
                    'is_hidden' => $isHidden,
                    'is_active' => $isActive,
                    'display_order' => $displayOrder,
                    'notes' => $notes,
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('bamboo_wifi_networks', 'is_staff')) {
                    $data['is_staff'] = $isStaff;
                }

                if ($id > 0) {
                    if ($password === '' && (!$request->has('password') || $request->boolean('keep_password'))) {
                        unset($data['password']);
                    }
                    DB::table('bamboo_wifi_networks')->where('id', $id)->update($data);
                    $msg = "Đã cập nhật thông tin mạng Wi-Fi '{$ssid}' thành công!";
                } else {
                    $data['created_at'] = now();
                    $id = DB::table('bamboo_wifi_networks')->insertGetId($data);
                    $msg = "Đã thêm mới mạng Wi-Fi '{$ssid}' thành công!";
                }

                $this->syncFirstActiveGuestWifiToCms();

                return response()->json([
                    'ok' => true,
                    'id' => $id,
                    'message' => $msg,
                ]);
            } catch (\Throwable $e) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Lỗi xử lý database Wi-Fi: ' . $e->getMessage()
                ], 500);
            }
        }

        if ($action === 'reveal_wifi_password') {
            $this->ensureAdvancedModulesSchema();
            $id = (int) $request->input('id', 0);
            $net = DB::table('bamboo_wifi_networks')->where('id', $id)->first();
            if (!$net) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy mạng Wi-Fi!'], 404);
            }
            return response()->json(['ok' => true, 'password' => (string) ($net->password ?? '')]);
        }

        if ($action === 'delete_wifi_network') {
            $this->ensureAdvancedModulesSchema();
            $id = (int) $request->input('id');
            $net = DB::table('bamboo_wifi_networks')->where('id', $id)->first();
            if ($net) {
                DB::table('bamboo_wifi_networks')->where('id', $id)->delete();
                $this->syncFirstActiveGuestWifiToCms();
                return response()->json(['ok' => true, 'message' => "Đã xóa mạng Wi-Fi '{$net->ssid}' thành công!"]);
            }
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy mạng Wi-Fi cần xóa!'], 404);
        }

        if ($action === 'toggle_wifi_active') {
            $this->ensureAdvancedModulesSchema();
            $id = (int) $request->input('id');
            $isActive = (int) $request->input('is_active', 1);
            DB::table('bamboo_wifi_networks')->where('id', $id)->update([
                'is_active' => $isActive,
                'updated_at' => now(),
            ]);
            $this->syncFirstActiveGuestWifiToCms();
            return response()->json(['ok' => true, 'is_active' => $isActive, 'message' => "Đã cập nhật trạng thái hoạt động của Wi-Fi!"]);
        }

        if ($action === 'disconnect_telegram') {
            foreach (['telegram_bot_token', 'telegram_chat_id'] as $tgKey) {
                DB::table('bamboo_cms_settings')->updateOrInsert(
                    ['key' => $tgKey],
                    ['value' => '', 'group' => 'website', 'updated_at' => now()]
                );
            }
            return response()->json(['ok' => true, 'message' => 'Đã ngắt kết nối Telegram!']);
        }

        if ($action === 'save_cms_settings') {
            $settings = $request->input('settings', []);
            if (!is_array($settings)) {
                return response()->json(['ok' => false, 'message' => 'Dữ liệu cấu hình không hợp lệ!'], 422);
            }

            // R1: validate bank fields before saving anything
            foreach (['bank_short_name', 'bank_account', 'bank_holder'] as $bkKey) {
                if (array_key_exists($bkKey, $settings)) {
                    $v = (string) $settings[$bkKey];
                    if ($bkKey === 'bank_account') {
                        $v = preg_replace('/[^a-zA-Z0-9]/', '', $v);
                    } else {
                        $v = trim($v);
                    }
                    if ($v === '') {
                        return response()->json([
                            'ok' => false,
                            'message' => 'Vui lòng nhập đầy đủ mã ngân hàng, số tài khoản và chủ tài khoản!',
                        ], 422);
                    }
                }
            }

            foreach ($settings as $key => $val) {
                if (in_array($key, ['smtp_password', 'telegram_bot_token', 'telegram_chat_id'], true) && trim((string) $val) === '') {
                    continue;
                }
                $valStr = (string) $val;
                if ($key === 'bank_short_name') {
                    $valStr = BambooPrintService::normalizeBankCode($valStr);
                } elseif ($key === 'bank_account') {
                    $valStr = preg_replace('/[^a-zA-Z0-9]/', '', $valStr);
                } elseif ($key === 'deposit_events_json') {
                    $normalizedEvents = EventDepositService::parseEvents($valStr);
                    $valStr = (string) json_encode($normalizedEvents, JSON_UNESCAPED_UNICODE);
                }
                DB::table('bamboo_cms_settings')->updateOrInsert(
                    ['key' => $key],
                    ['value' => $valStr, 'group' => 'website', 'updated_at' => now()]
                );
            }
            return response()->json(['ok' => true, 'message' => 'Đã lưu nội dung CMS Trang Chủ thành công!']);
        }

        if ($action === 'upload_gallery_image') {
            $decoded = $this->decodeValidatedImageBase64((string) $request->input('image_base64', ''));
            if (!$decoded['ok']) {
                return response()->json(['ok' => false, 'message' => $decoded['message']], 422);
            }

            $galleryDir = public_path('images/bamboo/gallery');
            if (!is_dir($galleryDir)) {
                @mkdir($galleryDir, 0755, true);
            }

            $newFileName = 'bamboo-space-' . date('Ymd-His') . '-' . strtolower(Str::random(4)) . '.' . $decoded['ext'];
            $destPath = $galleryDir . '/' . $newFileName;
            if (!$this->writeBinaryFileChecked($destPath, $decoded['binary'])) {
                if (is_file($destPath)) {
                    @unlink($destPath);
                }
                return response()->json(['ok' => false, 'message' => 'Không ghi được tệp ảnh (máy chủ đầy hoặc lỗi ghi đĩa).'], 500);
            }

            return response()->json([
                'ok' => true,
                'image_url' => '/images/bamboo/gallery/' . $newFileName,
                'message' => 'Đã tải ảnh lên thư viện nhà hàng thành công!',
            ]);
        }

        if ($action === 'save_site_photo') {
            $placeKey = trim((string) $request->input('place_key', ''));
            $placesByKey = collect(self::sitePhotoPlaces())->keyBy('key');
            if (!$placesByKey->has($placeKey)) {
                return response()->json(['ok' => false, 'message' => 'Vị trí ảnh website không hợp lệ!'], 422);
            }
            $place = $placesByKey->get($placeKey);
            $altEn = trim((string) $request->input('alt_en', ''));
            if ($altEn === '') {
                $altEn = (string) ($place['default_alt_en'] ?? '');
            }

            $cms = $this->getCmsSettings();
            $sitePhotos = $this->getSitePhotos($cms);
            $active = $sitePhotos['active'];
            $history = $sitePhotos['history'];

            $images = $request->input('images');
            if (empty($images)) {
                if (!isset($active[$placeKey])) {
                    return response()->json(['ok' => false, 'message' => 'Chọn ảnh mới trước!'], 422);
                }
                $entry = $active[$placeKey];
                $entry['alt_en'] = $altEn;
                $entry['updated_at'] = now()->toIso8601String();
                $active[$placeKey] = $entry;

                DB::table('bamboo_cms_settings')->updateOrInsert(
                    ['key' => 'site_photos_json'],
                    [
                        'value' => json_encode($active, JSON_UNESCAPED_UNICODE),
                        'group' => 'site_photos',
                        'updated_at' => now(),
                    ]
                );

                return response()->json([
                    'ok' => true,
                    'place_key' => $placeKey,
                    'entry' => $entry,
                    'message' => 'Đã cập nhật mô tả ảnh!',
                ]);
            }

            if (!is_array($images)) {
                return response()->json(['ok' => false, 'message' => 'Thiếu dữ liệu ảnh 3 kích thước!'], 422);
            }

            $decodedSizes = [];
            foreach (['640', '1280', '1920'] as $wKey) {
                $d = $this->decodeValidatedImageBase64((string) ($images[$wKey] ?? ''));
                if (!$d['ok']) {
                    return response()->json(['ok' => false, 'message' => $d['message']], 422);
                }
                $decodedSizes[$wKey] = $d;
            }

            $siteDir = public_path('images/bamboo/site');
            if (!is_dir($siteDir)) {
                @mkdir($siteDir, 0755, true);
            }

            $stamp = date('Ymd-His') . '-' . strtolower(Str::random(4));
            $newUrls = [];
            $writtenPaths = [];
            foreach ($decodedSizes as $wKey => $d) {
                $fileName = $placeKey . '-' . $stamp . '-' . $wKey . '.' . $d['ext'];
                $fullPath = $siteDir . '/' . $fileName;
                if (!$this->writeBinaryFileChecked($fullPath, $d['binary'])) {
                    foreach ($writtenPaths as $wp) {
                        if (is_file($wp)) {
                            @unlink($wp);
                        }
                    }
                    if (is_file($fullPath)) {
                        @unlink($fullPath);
                    }
                    return response()->json(['ok' => false, 'message' => 'Không ghi được đủ 3 tệp ảnh (máy chủ đầy hoặc lỗi ghi đĩa).'], 500);
                }
                $writtenPaths[] = $fullPath;
                $newUrls['w' . $wKey] = '/images/bamboo/site/' . $fileName;
            }

            $staleUrls = $history[$placeKey] ?? [];
            $prevUrls = [];
            if (isset($active[$placeKey])) {
                foreach (['w640', 'w1280', 'w1920'] as $wk) {
                    if (!empty($active[$placeKey][$wk])) {
                        $prevUrls[] = $active[$placeKey][$wk];
                    }
                }
            }
            $history[$placeKey] = $prevUrls;

            $entry = [
                'alt_en' => $altEn,
                'w640' => $newUrls['w640'],
                'w1280' => $newUrls['w1280'],
                'w1920' => $newUrls['w1920'],
                'updated_at' => now()->toIso8601String(),
            ];
            $active[$placeKey] = $entry;

            DB::table('bamboo_cms_settings')->updateOrInsert(
                ['key' => 'site_photos_json'],
                [
                    'value' => json_encode($active, JSON_UNESCAPED_UNICODE),
                    'group' => 'site_photos',
                    'updated_at' => now(),
                ]
            );
            DB::table('bamboo_cms_settings')->updateOrInsert(
                ['key' => 'site_photos_history_json'],
                [
                    'value' => json_encode($history, JSON_UNESCAPED_UNICODE),
                    'group' => 'site_photos',
                    'updated_at' => now(),
                ]
            );

            $this->pruneSitePhotoFiles($staleUrls);

            return response()->json([
                'ok' => true,
                'place_key' => $placeKey,
                'entry' => $entry,
                'message' => 'Đã đưa ảnh mới lên website!',
            ]);
        }

        if ($action === 'reset_site_photo') {
            $placeKey = trim((string) $request->input('place_key', ''));
            $placesByKey = collect(self::sitePhotoPlaces())->keyBy('key');
            if (!$placesByKey->has($placeKey)) {
                return response()->json(['ok' => false, 'message' => 'Vị trí ảnh website không hợp lệ!'], 422);
            }

            $cms = $this->getCmsSettings();
            $sitePhotos = $this->getSitePhotos($cms);
            $active = $sitePhotos['active'];
            $history = $sitePhotos['history'];

            $staleUrls = $history[$placeKey] ?? [];
            $prevUrls = [];
            if (isset($active[$placeKey])) {
                foreach (['w640', 'w1280', 'w1920'] as $wk) {
                    if (!empty($active[$placeKey][$wk])) {
                        $prevUrls[] = $active[$placeKey][$wk];
                    }
                }
                unset($active[$placeKey]);
                $history[$placeKey] = $prevUrls;

                DB::table('bamboo_cms_settings')->updateOrInsert(
                    ['key' => 'site_photos_json'],
                    [
                        'value' => json_encode($active, JSON_UNESCAPED_UNICODE),
                        'group' => 'site_photos',
                        'updated_at' => now(),
                    ]
                );
                DB::table('bamboo_cms_settings')->updateOrInsert(
                    ['key' => 'site_photos_history_json'],
                    [
                        'value' => json_encode($history, JSON_UNESCAPED_UNICODE),
                        'group' => 'site_photos',
                        'updated_at' => now(),
                    ]
                );
                $this->pruneSitePhotoFiles($staleUrls);
            }

            return response()->json([
                'ok' => true,
                'place_key' => $placeKey,
                'message' => 'Đã khôi phục ảnh gốc!',
            ]);
        }

        if ($action === 'upload_dish_image') {
            $menuId = (int) $request->input('menu_id', 0);
            $dishName = trim((string) $request->input('dish_name', ''));
            $dataUrl = (string) $request->input('image_base64', '');
            $fileNameOrig = preg_replace('/[^a-zA-Z0-9._-]/', '', (string) $request->input('filename', 'dish.jpg')) ?: 'dish.jpg';
            $ext = strtolower(pathinfo($fileNameOrig, PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                $ext = 'jpg';
            }

            $binary = null;
            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $ext = strtolower($file->getClientOriginalExtension()) ?: 'jpg';
                $binary = file_get_contents($file->getRealPath());
            } elseif (preg_match('/^data:image\/(\w+);base64,/', $dataUrl, $matches)) {
                $rawBase64 = substr($dataUrl, strpos($dataUrl, ',') + 1);
                $binary = base64_decode($rawBase64);
            }

            if ($binary === false || strlen($binary) < 64) {
                return response()->json(['ok' => false, 'message' => 'Dữ liệu file ảnh không hợp lệ!'], 422);
            }

            $menusDir = public_path('images/bamboo/menus');
            if (!is_dir($menusDir)) {
                @mkdir($menusDir, 0755, true);
            }

            $slugPrefix = $dishName ? Str::slug($dishName) : ($menuId > 0 ? ('dish-' . $menuId) : 'bamboo-dish');
            $newFileName = $slugPrefix . '-' . date('Ymd-His') . '-' . strtolower(Str::random(4)) . '.' . $ext;
            $savePath = $menusDir . '/' . $newFileName;
            file_put_contents($savePath, $binary);

            $relativeUrl = '/images/bamboo/menus/' . $newFileName;

            // If a specific menu_id was provided, update it immediately in database
            if ($menuId > 0 && DB::table('menus')->where('menu_id', $menuId)->exists()) {
                DB::table('menus')->where('menu_id', $menuId)->update([
                    'image_url' => $relativeUrl,
                    'updated_at' => now(),
                ]);
            }

            return response()->json([
                'ok' => true,
                'image_url' => $relativeUrl,
                'menu_id' => $menuId,
                'message' => 'Đã tải ảnh món ăn lên máy chủ thành công!',
            ]);
        }

        if ($action === 'save_gallery_items') {
            $items = $request->input('items', []);
            if (!is_array($items)) {
                return response()->json(['ok' => false, 'message' => 'Danh sách ảnh không hợp lệ!'], 422);
            }
            DB::table('bamboo_cms_settings')->updateOrInsert(
                ['key' => 'gallery_items_json'],
                [
                    'value' => json_encode(array_values($items), JSON_UNESCAPED_UNICODE),
                    'group' => 'gallery',
                    'updated_at' => now(),
                ]
            );

            return response()->json([
                'ok' => true,
                'message' => 'Đã lưu Thư Viện Hình Ảnh Không Gian Nhà Hàng thành công!',
            ]);
        }

        if ($action === 'resend_reservation_email') {
            $resId = (int) $request->input('reservation_id', 0);
            $r = DB::table('bamboo_reservations')->where('id', $resId)->first();
            if (!$r) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy phiếu đặt bàn!'], 404);
            }
            $cms = $this->getCmsSettings();
            $targetEmail = trim((string) ($cms['reservation_notify_email'] ?? 'bamboorestaurant.vn@gmail.com')) ?: 'bamboorestaurant.vn@gmail.com';
            $zoneLabel = ($r->preferred_zone ?? 'beach') === 'beach' ? 'Khu Bãi Cát (Beachside)' : 'Khu Trong Nhà (Indoor)';

            $decodedPreorder = null;
            if (!empty($r->preorder_json) && is_string($r->preorder_json)) {
                $decoded = json_decode($r->preorder_json, true);
                if (is_array($decoded)) {
                    $decodedPreorder = $this->normalizePreorderPayload($decoded);
                }
            }
            $resData = [
                'reservation_code' => $r->reservation_code,
                'customer_name' => $r->customer_name,
                'customer_phone' => $r->customer_phone,
                'customer_email' => $r->customer_email,
                'reservation_date' => $r->reservation_date,
                'reservation_time' => $r->reservation_time,
                'guest_count' => $r->guest_count,
                'adults' => $r->adults ?? $r->guest_count,
                'kids' => $r->kids ?? 0,
                'preferred_zone' => $r->preferred_zone ?? 'beach',
                'preferred_zone_label' => $zoneLabel,
                'special_request' => $r->notes ?? '',
                'preorder' => $decodedPreorder,
                'locale' => $r->locale ?? 'en',
            ];

            $messages = [];
            if (!empty($r->customer_email) && filter_var($r->customer_email, FILTER_VALIDATE_EMAIL)) {
                $custRes = $this->sendCustomerReservationConfirmation($r->customer_email, $resData, $r->locale ?? 'en');
                $messages[] = "Khách ({$r->customer_email}): " . ($custRes['ok'] ? 'Đã gửi' : 'Lỗi');
            }

            $staffRes = $this->sendStaffReservationNotification($targetEmail, $resData);
            $messages[] = "Lễ tân ({$targetEmail}): " . ($staffRes['ok'] ? 'Đã gửi' : 'Lỗi');

            if (Schema::hasColumn('bamboo_reservations', 'email_notified_to')) {
                DB::table('bamboo_reservations')->where('id', $resId)->update([
                    'email_notified_at' => now(),
                    'email_status' => implode(' | ', $messages),
                ]);
            }

            return response()->json([
                'ok' => true,
                'message' => "Đã gửi lại email phiếu #{$r->reservation_code}: " . implode('; ', $messages),
            ]);
        }

        if ($action === 'send_thank_you_email') {
            $this->ensureReservationSchema();
            $resId = (int) $request->input('reservation_id', 0);
            $r = DB::table('bamboo_reservations')->where('id', $resId)->first();
            if (!$r) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy phiếu đặt bàn này!'], 404);
            }

            $targetEmail = trim((string) ($request->input('customer_email') ?: ($r->customer_email ?? '')));
            if (empty($targetEmail) || !filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Vui lòng nhập địa chỉ email hợp lệ của khách hàng để gửi thư cảm ơn!',
                ], 422);
            }

            $locale = trim((string) $request->input('locale', ''));
            if (!in_array($locale, ['vi', 'en', 'ru', 'de', 'ja', 'ko', 'fr'], true)) {
                $locale = !empty($r->locale) ? $r->locale : $this->detectCustomerLocale($r->customer_phone ?? '', $r->notes ?? '');
            }

            $zoneLabel = ($r->preferred_zone ?? 'beach') === 'beach' ? 'Khu Bãi Cát Ngoài Trời (Beachside)' : 'Khu Trong Nhà Nhà Tre (Indoor)';
            $resData = [
                'reservation_code' => $r->reservation_code,
                'customer_name' => $r->customer_name,
                'customer_phone' => $r->customer_phone,
                'customer_email' => $targetEmail,
                'reservation_date' => $r->reservation_date,
                'reservation_time' => $r->reservation_time,
                'guest_count' => $r->guest_count,
                'preferred_zone_label' => $zoneLabel,
                'special_request' => $r->notes ?? '',
                'locale' => $locale,
            ];

            $sendRes = $this->sendCustomerThankYouEmail($targetEmail, $resData, $locale);
            if (!$sendRes['ok']) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Gửi email cảm ơn thất bại: ' . ($sendRes['error'] ?? 'Lỗi máy chủ gửi email'),
                ], 500);
            }

            $updateData = [
                'status' => 'completed',
                'customer_email' => $targetEmail,
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('bamboo_reservations', 'locale')) {
                $updateData['locale'] = $locale;
            }
            if (Schema::hasColumn('bamboo_reservations', 'thank_you_sent_at')) {
                $updateData['thank_you_sent_at'] = now();
            }
            if (Schema::hasColumn('bamboo_reservations', 'email_status')) {
                $prev = $r->email_status ? $r->email_status . ' | ' : '';
                $updateData['email_status'] = $prev . "Thư cảm ơn [{$locale}]: Gửi {$targetEmail} lúc " . now()->format('H:i d/m');
            }
            DB::table('bamboo_reservations')->where('id', $resId)->update($updateData);

            $localeLabels = [
                'vi' => 'Tiếng Việt 🇻🇳',
                'en' => 'English 🇬🇧',
                'ru' => 'Русский 🇷🇺',
                'de' => 'Deutsch 🇩🇪',
                'ja' => '日本語 🇯🇵',
                'ko' => '한국어 🇰🇷',
                'fr' => 'Français 🇫🇷',
            ];
            $langName = $localeLabels[$locale] ?? $locale;

            return response()->json([
                'ok' => true,
                'message' => "Đã gửi thư cảm ơn thành công đến khách {$r->customer_name} ({$targetEmail}) bằng ngôn ngữ {$langName}!",
                'locale' => $locale,
                'locale_name' => $langName,
                'customer_email' => $targetEmail,
                'thank_you_sent_at' => now()->format('H:i d/m/Y'),
            ]);
        }

        if (in_array($action, ['save_menu_item', 'create_menu_item'], true)) {
            $this->ensureAdvancedModulesSchema();
            $menuId = (int) $request->input('menu_id', 0);
            $categoryId = (int) $request->input('category_id', 1);
            $nameVi = trim((string) $request->input('menu_name_vi'));
            $nameEn = trim((string) $request->input('menu_name'));
            $shorthandAliases = trim((string) $request->input('shorthand_aliases', ''));
            if ($shorthandAliases === '') {
                $shorthandAliases = $this->generateDefaultShorthand($nameVi ?: $nameEn);
            }
            $hasSoldOutParam = $request->has('is_sold_out');
            $existingMenuRow = ($menuId > 0) ? DB::table('menus')->where('menu_id', $menuId)->first() : null;
            $resolvedSoldOut = $hasSoldOutParam
                ? (int) $request->input('is_sold_out', 0)
                : ($existingMenuRow ? (int) ($existingMenuRow->is_sold_out ?? 0) : 0);

            $data = [
                'menu_name_vi' => $nameVi,
                'menu_name' => $nameEn,
                'shorthand_aliases' => $shorthandAliases,
                'menu_price' => max(0, (float) $request->input('menu_price', 0)),
                'printer_station' => $request->input('printer_station', 'kitchen'),
                'is_sold_out' => $resolvedSoldOut,
                'menu_status' => (int) $request->input('menu_status', 1),
                'menu_description_vi' => trim((string) $request->input('menu_description_vi')),
                'menu_description' => trim((string) $request->input('menu_description')),
                'ingredients_vi' => trim((string) $request->input('ingredients_vi')),
                'ingredients_en' => trim((string) $request->input('ingredients_en')),
                'prep_time_minutes' => max(1, (int) $request->input('prep_time_minutes', 15)),
                'serving_size_vi' => trim((string) $request->input('serving_size_vi')),
                'serving_size_en' => trim((string) $request->input('serving_size_en')),
                'highlight_tag_vi' => trim((string) $request->input('highlight_tag_vi')),
                'highlight_tag_en' => trim((string) $request->input('highlight_tag_en')),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('menus', 'sold_out_at') && $hasSoldOutParam) {
                $prevSoldOut = $existingMenuRow ? (int) ($existingMenuRow->is_sold_out ?? 0) : -1;
                if ($resolvedSoldOut !== $prevSoldOut) {
                    $data['sold_out_at'] = $resolvedSoldOut ? now() : null;
                }
            }

            if (!empty($request->input('image_url'))) {
                $data['image_url'] = trim((string) $request->input('image_url'));
            }

            if ($menuId > 0) {
                DB::table('menus')->where('menu_id', $menuId)->update($data);
                DB::table('menu_categories')->updateOrInsert(
                    ['menu_id' => $menuId],
                    ['category_id' => $categoryId]
                );
            } else {
                $data['minimum_qty'] = 1;
                $data['menu_priority'] = ((int) DB::table('menus')->max('menu_priority')) + 1;
                $data['image_url'] = $data['image_url'] ?? '/images/bamboo/bamboo-logo.png';
                $data['created_at'] = now();
                $newId = DB::table('menus')->insertGetId($data);
                DB::table('menu_categories')->insert(['menu_id' => $newId, 'category_id' => $categoryId]);
                DB::table('locationables')->insert([
                    'location_id' => 1,
                    'locationable_id' => $newId,
                    'locationable_type' => 'menus',
                ]);
            }

            return response()->json(['ok' => true, 'message' => 'Đã cập nhật thông tin chi tiết món ăn thành công!']);
        }

        if ($action === 'update_reservation') {
            $resId = (int) $request->input('reservation_id');
            $status = (string) $request->input('status', 'confirmed');
            $existingRow = DB::table('bamboo_reservations')->where('id', $resId)->first();
            $assignedTableId = $request->has('assigned_table_id')
                ? ($request->input('assigned_table_id') ? (int) $request->input('assigned_table_id') : null)
                : ($existingRow && !empty($existingRow->assigned_table_id) ? (int) $existingRow->assigned_table_id : null);
            $result = $this->processReservationStatusUpdate($resId, $status, $assignedTableId, false);
            $code = (int) ($result['status_code'] ?? 200);
            unset($result['status_code']);
            if (!empty($result['ok']) && $request->boolean('hydrate')) {
                $fresh = DB::table('bamboo_reservations')->where('id', $resId)->first();
                $tablesAll = Schema::hasTable('dining_tables') ? DB::table('dining_tables')->where('table_code', '!=', 'KHACHLE')->orderBy('priority')->orderBy('id')->get() : collect();
                $result['booking'] = $fresh ? app(AdminReservationService::class)->hydrateBooking($fresh, $tablesAll, $this, now()->timezone('Asia/Ho_Chi_Minh'), true) : null;
            }
            return response()->json($result, $code);
        }

        if ($action === 'send_confirmation_email') {
            $resId = (int) $request->input('reservation_id');
            $tableIdInput = $request->input('assigned_table_id') ? (int) $request->input('assigned_table_id') : null;
            $result = $this->processReservationStatusUpdate($resId, 'confirmed', $tableIdInput, true);
            $code = (int) ($result['status_code'] ?? 200);
            unset($result['status_code']);
            return response()->json($result, $code);
        }

        if ($action === 'log_whatsapp_opened') {
            $resId = (int) $request->input('reservation_id');
            $res = $this->markReservationWhatsAppOpened($resId);
            if (!$res) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy phiếu đặt bàn!'], 404);
            }
            return response()->json($res);
        }

        if ($action === 'delete_reservation') {
            $resId = (int) $request->input('reservation_id');
            $res = DB::table('bamboo_reservations')->where('id', $resId)->first();
            if ($res) {
                // Delete mirrored reservation in TastyIgniter reservations table if present
                if (Schema::hasTable('reservations') && !empty($res->reservation_code)) {
                    DB::table('reservations')->where('comment', 'LIKE', '%' . $res->reservation_code . '%')->delete();
                }
                DB::table('bamboo_reservations')->where('id', $resId)->delete();
                return response()->json(['ok' => true, 'message' => "Đã xóa vĩnh viễn phiếu đặt bàn #{$res->reservation_code} ({$res->customer_name})!"]);
            }
            return response()->json(['ok' => false, 'message' => 'Phiếu đặt bàn không tồn tại hoặc đã bị xóa trước đó.'], 404);
        }

        if ($action === 'delete_test_reservations') {
            $testItems = DB::table('bamboo_reservations')
                ->where(function($q) {
                    $q->where('customer_name', 'LIKE', '%test%')
                      ->orWhere('customer_name', 'LIKE', '%Test%')
                      ->orWhere('customer_name', 'LIKE', '%demo%')
                      ->orWhere('customer_name', 'LIKE', '%Nguyễn Văn An%')
                      ->orWhere('customer_name', 'LIKE', '%David Smith%')
                      ->orWhere('status', 'cancelled');
                })
                ->get();

            $deletedCount = 0;
            foreach ($testItems as $item) {
                if (Schema::hasTable('reservations') && !empty($item->reservation_code)) {
                    DB::table('reservations')->where('comment', 'LIKE', '%' . $item->reservation_code . '%')->delete();
                }
                DB::table('bamboo_reservations')->where('id', $item->id)->delete();
                $deletedCount++;
            }

            return response()->json([
                'ok' => true,
                'message' => "Đã dọn dẹp và xóa thành công {$deletedCount} phiếu đặt bàn thử nghiệm (Test)!"
            ]);
        }

        if ($action === 'delete_print_job') {
            $jobId = (int) $request->input('job_id');
            $job = DB::table('bamboo_print_jobs')->where('id', $jobId)->first();
            if ($job) {
                DB::table('bamboo_print_jobs')->where('id', $jobId)->delete();
                return response()->json([
                    'ok' => true,
                    'message' => "Đã xóa phiếu in #{$jobId} khỏi màn hình KDS!",
                ]);
            }
            return response()->json(['ok' => false, 'message' => 'Phiếu order không tồn tại hoặc đã bị xóa.'], 404);
        }

        if ($action === 'clear_print_jobs') {
            $mode = (string) $request->input('mode', 'test');
            $station = (string) $request->input('station', 'all');

            $query = DB::table('bamboo_print_jobs');
            if (in_array($station, ['kitchen', 'bar', 'cashier'], true)) {
                $query->where('station', $station);
            }

            if ($mode === 'test') {
                $query->where(function($q) {
                    $q->where('payload', 'LIKE', '%test%')
                      ->orWhere('payload', 'LIKE', '%Test%')
                      ->orWhere('payload', 'LIKE', '%demo%')
                      ->orWhere('payload', 'LIKE', '%Demo%')
                      ->orWhere('payload', 'LIKE', '%Alexander%')
                      ->orWhere('payload', 'LIKE', '%Dmitry%');
                });
            } elseif ($mode === 'printed') {
                $query->whereIn('status', ['printed', 'completed']);
            }

            $jobsToDel = $query->get();
            $deletedCount = 0;
            foreach ($jobsToDel as $j) {
                DB::table('bamboo_print_jobs')->where('id', $j->id)->delete();
                $deletedCount++;
            }

            return response()->json([
                'ok' => true,
                'deleted_count' => $deletedCount,
                'message' => "Đã dọn dẹp và xóa thành công {$deletedCount} phiếu order khỏi KDS!",
            ]);
        }

        if ($action === 'regenerate_qr_token') {
            $tableId = (int) $request->input('table_id');
            $t = DB::table('dining_tables')->where('id', $tableId)->first();
            if ($t && strtoupper((string) ($t->table_code ?? '')) === 'KHACHLE') {
                return response()->json(['ok' => false, 'message' => 'Không thể thao tác với bàn hệ thống Khách lẻ!'], 422);
            }
            if ($t) {
                $newToken = substr(hash_hmac('sha256', $t->table_code . '-' . microtime(), config('app.key')), 0, 12);
                DB::table('dining_tables')->where('id', $t->id)->update([
                    'qr_token' => $newToken,
                    'updated_at' => now(),
                ]);
                return response()->json(['ok' => true, 'new_token' => $newToken, 'message' => "Đã tạo mã Token QR mới cho {$t->name}!"]);
            }
        }

        if ($action === 'regenerate_qr_tokens') {
            $tables = DB::table('dining_tables')->where('table_code', '!=', 'KHACHLE')->get();
            foreach ($tables as $t) {
                $newToken = substr(hash_hmac('sha256', $t->table_code . '-' . microtime(), config('app.key')), 0, 12);
                DB::table('dining_tables')->where('id', $t->id)->update([
                    'qr_token' => $newToken,
                    'updated_at' => now(),
                ]);
            }
            return response()->json(['ok' => true, 'message' => 'Đã làm mới mã bảo mật QR cho toàn bộ 30 bàn!']);
        }

        if ($action === 'setup_thirty_tables') {
            return response()->json([
                'ok' => false,
                'message' => 'Chức năng Setup 30 bàn đã ngừng sử dụng.',
            ], 410);
        }

        if ($action === 'update_table_qr_info') {
            $tableId = (int) $request->input('table_id');
            $existing = DB::table('dining_tables')->where('id', $tableId)->first();
            if (!$existing) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy bàn cần cập nhật!'], 404);
            }
            if (strtoupper((string) ($existing->table_code ?? '')) === 'KHACHLE') {
                return response()->json(['ok' => false, 'message' => 'Không thể sửa bàn hệ thống Khách lẻ!'], 422);
            }

            $name = trim((string) $request->input('name'));
            $zoneCode = trim((string) $request->input('zone_code', $existing->zone_code ?? 'beach'));
            if (!in_array($zoneCode, ['indoor', 'beach'], true)) {
                $zoneCode = 'beach';
            }
            $zoneName = trim((string) $request->input('zone_name', $zoneCode === 'indoor' ? 'Trong Nhà' : 'Bãi Cát'));
            $minCapacity = max(1, (int) $request->input('min_capacity', $existing->min_capacity ?? 2));
            $maxCapacity = max($minCapacity, (int) $request->input('max_capacity', $existing->max_capacity ?? 6));
            $isEnabled = (int) $request->input('is_enabled', (int) ($existing->is_enabled ?? 1));

            if (empty($name)) {
                return response()->json(['ok' => false, 'message' => 'Vui lòng nhập Tên bàn!'], 422);
            }

            if ($isEnabled === 0 && $this->tableHasActiveSession($tableId)) {
                $lbl = $this->formatTableLabel((string) $existing->name);
                return response()->json([
                    'ok' => false,
                    'message' => "{$lbl} đang có khách, không thể tắt lúc này!",
                ], 422);
            }

            // table_code and qr_token are NEVER changed here so renaming never breaks a printed QR.
            DB::table('dining_tables')->where('id', $tableId)->update([
                'name' => $name,
                'zone_code' => $zoneCode,
                'zone_name' => $zoneName,
                'min_capacity' => $minCapacity,
                'max_capacity' => $maxCapacity,
                'is_enabled' => $isEnabled,
                'updated_at' => now(),
            ]);

            return response()->json([
                'ok' => true,
                'message' => "Đã cập nhật thông tin bàn {$name} thành công!",
                'qr_url' => url('/t/' . $existing->table_code . '?token=' . $existing->qr_token),
            ]);
        }

        if ($action === 'add_tables_batch') {
            $zoneCode = trim((string) $request->input('zone_code', 'beach'));
            if (!in_array($zoneCode, ['indoor', 'beach'], true)) {
                $zoneCode = 'beach';
            }
            $zoneName = $zoneCode === 'indoor' ? 'Trong Nhà' : 'Bãi Cát';
            $prefix = $zoneCode === 'indoor' ? 'A' : 'B';
            $maxCapacity = max(1, min(50, (int) $request->input('max_capacity', 4)));
            $minCapacity = min(2, $maxCapacity);
            $count = max(1, min(10, (int) $request->input('count', 1)));

            $existingNames = DB::table('dining_tables')->pluck('name')->map(fn ($n) => trim((string) $n))->all();
            $existingCodes = DB::table('dining_tables')->pluck('table_code')->map(fn ($c) => strtolower(trim((string) $c)))->all();
            $maxNum = 0;
            foreach ($existingNames as $en) {
                if (preg_match('/^' . $prefix . '(\d+)$/i', $en, $m)) {
                    $maxNum = max($maxNum, (int) $m[1]);
                } elseif (preg_match('/^Bàn\s+' . $prefix . '(\d+)$/iu', $en, $m)) {
                    $maxNum = max($maxNum, (int) $m[1]);
                }
            }
            $maxPriority = (int) DB::table('dining_tables')->max('priority');
            $created = [];

            for ($i = 0; $i < $count; $i++) {
                $maxNum++;
                $name = 'Bàn ' . $prefix . $maxNum;
                while (in_array($name, $existingNames, true) || in_array($prefix . $maxNum, $existingNames, true)) {
                    $maxNum++;
                    $name = 'Bàn ' . $prefix . $maxNum;
                }
                $existingNames[] = $name;

                $baseCode = 'ban-' . strtolower($prefix) . $maxNum;
                $tableCode = $baseCode;
                $suffix = 1;
                while (in_array($tableCode, $existingCodes, true)) {
                    $suffix++;
                    $tableCode = $baseCode . '-' . $suffix;
                }
                $existingCodes[] = $tableCode;

                $qrToken = substr(hash_hmac('sha256', $tableCode . '-' . microtime() . '-' . $i, config('app.key')), 0, 12);
                $maxPriority++;

                $newId = DB::table('dining_tables')->insertGetId([
                    'dining_area_id' => 1,
                    'dining_section_id' => $zoneCode === 'indoor' ? 1 : 2,
                    'name' => $name,
                    'table_code' => $tableCode,
                    'qr_token' => $qrToken,
                    'zone_code' => $zoneCode,
                    'zone_name' => $zoneName,
                    'current_status' => 'available',
                    'shape' => $zoneCode === 'indoor' ? 'rectangle' : 'round',
                    'min_capacity' => $minCapacity,
                    'max_capacity' => $maxCapacity,
                    'extra_capacity' => 2,
                    'is_combo' => 0,
                    'is_enabled' => 1,
                    'priority' => $maxPriority,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $created[] = ['id' => $newId, 'name' => $name, 'table_code' => $tableCode];
            }

            return response()->json([
                'ok' => true,
                'created' => $created,
                'message' => 'Đã thêm ' . count($created) . ' bàn mới!',
            ]);
        }

        if ($action === 'add_table') {
            $name = trim((string) $request->input('name'));
            $tableCode = strtolower(trim((string) $request->input('table_code')));
            $zoneCode = trim((string) $request->input('zone_code', 'beach'));
            $zoneName = trim((string) $request->input('zone_name', $zoneCode === 'indoor' ? 'Trong Nhà' : 'Bãi Cát'));
            $minCapacity = max(1, (int) $request->input('min_capacity', 2));
            $maxCapacity = max($minCapacity, (int) $request->input('max_capacity', 6));

            if (empty($name)) {
                return response()->json(['ok' => false, 'message' => 'Vui lòng nhập Tên bàn!'], 422);
            }

            if (empty($tableCode)) {
                $count = DB::table('dining_tables')->count();
                $tableCode = 'ban-' . str_pad((string) ($count + 1), 2, '0', STR_PAD_LEFT);
            }

            $exists = DB::table('dining_tables')->where('table_code', $tableCode)->first();
            if ($exists) {
                return response()->json(['ok' => false, 'message' => "Mã bàn {$tableCode} đã tồn tại! Vui lòng chọn mã khác."], 422);
            }

            $qrToken = substr(hash_hmac('sha256', $tableCode . '-' . microtime(), config('app.key')), 0, 12);
            $maxPriority = (int) DB::table('dining_tables')->max('priority');

            $newId = DB::table('dining_tables')->insertGetId([
                'dining_area_id' => 1,
                'dining_section_id' => $zoneCode === 'indoor' ? 1 : 2,
                'name' => $name,
                'table_code' => $tableCode,
                'qr_token' => $qrToken,
                'zone_code' => $zoneCode,
                'zone_name' => $zoneName,
                'current_status' => 'available',
                'shape' => $zoneCode === 'indoor' ? 'rectangle' : 'round',
                'min_capacity' => $minCapacity,
                'max_capacity' => $maxCapacity,
                'extra_capacity' => 2,
                'is_combo' => 0,
                'is_enabled' => 1,
                'priority' => $maxPriority + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'ok' => true,
                'id' => $newId,
                'message' => "Đã thêm bàn mới {$name} thành công!",
                'qr_url' => url('/t/' . $tableCode . '?token=' . $qrToken),
            ]);
        }

        if ($action === 'delete_table') {
            $tableId = (int) $request->input('table_id');
            $table = DB::table('dining_tables')->where('id', $tableId)->first();
            if ($table) {
                if (strtoupper((string) ($table->table_code ?? '')) === 'KHACHLE') {
                    return response()->json(['ok' => false, 'message' => 'Không thể xoá bàn hệ thống Khách lẻ!'], 422);
                }
                if ($this->tableHasActiveSession($tableId)) {
                    $lbl = $this->formatTableLabel((string) $table->name);
                    return response()->json(['ok' => false, 'message' => "{$lbl} đang có khách ngồi dùng bữa, không thể xóa lúc này!"], 422);
                }
                if ($this->tableHasHistoryOrUpcomingBooking($tableId)) {
                    return response()->json(['ok' => false, 'message' => 'Bàn đã có lịch sử, hãy tắt bàn thay vì xoá.'], 422);
                }

                DB::table('dining_tables')->where('id', $tableId)->delete();
                $lbl = $this->formatTableLabel((string) $table->name);
                return response()->json(['ok' => true, 'message' => "Đã xóa {$lbl} khỏi hệ thống!"]);
            }
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy bàn cần xóa!'], 404);
        }

        if ($action === 'toggle_table_enabled') {
            $tableId = (int) $request->input('table_id');
            $isEnabled = (int) $request->input('is_enabled', 1);
            $table = DB::table('dining_tables')->where('id', $tableId)->first();
            if (!$table) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy bàn!'], 404);
            }
            if (strtoupper((string) ($table->table_code ?? '')) === 'KHACHLE') {
                return response()->json(['ok' => false, 'message' => 'Không thể bật/tắt bàn hệ thống Khách lẻ!'], 422);
            }
            if ($isEnabled === 0 && $this->tableHasActiveSession($tableId)) {
                $lbl = $this->formatTableLabel((string) $table->name);
                return response()->json([
                    'ok' => false,
                    'message' => "{$lbl} đang có khách, không thể tắt lúc này!",
                ], 422);
            }
            DB::table('dining_tables')->where('id', $tableId)->update([
                'is_enabled' => $isEnabled,
                'updated_at' => now(),
            ]);
            return response()->json(['ok' => true, 'is_enabled' => $isEnabled, 'message' => "Đã cập nhật trạng thái hoạt động của bàn!"]);
        }

        if ($action === 'save_printer') {
            $printerId = (int) $request->input('printer_id', 0);
            $station = in_array($request->input('station'), ['kitchen', 'bar', 'cashier'], true)
                ? $request->input('station')
                : 'kitchen';

            $defaultCatSummary = match ($station) {
                'bar' => 'Đồ Uống & Bia (Drinks), Nước Ép & Trái Cây (Fresh Juice)',
                'cashier' => 'Phiếu tạm tính & Hóa đơn thanh toán (Kèm mã VietQR)',
                default => 'Món Khai Vị (Starters), Hải Sản Phú Quốc (Seafood)',
            };

            $fontFamily = in_array($request->input('font_family'), ['arial', 'times', 'roboto', 'monospace'], true)
                ? $request->input('font_family')
                : 'arial';
            $fontSize = in_array($request->input('font_size'), ['standard', 'compact', 'large', 'extralarge'], true)
                ? $request->input('font_size')
                : 'standard';
            $defaultLang = in_array($request->input('default_language'), ['vi', 'en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh', 'dynamic'], true)
                ? $request->input('default_language')
                : 'vi';

            $data = [
                'name' => trim((string) $request->input('name', 'Máy In Nhiệt')),
                'station' => $station,
                'connection_type' => $request->input('connection_type', 'lan'),
                'ip_address' => trim((string) $request->input('ip_address', '')),
                'port' => max(1, (int) $request->input('port', 9100)),
                'paper_width' => $request->input('paper_width') === '58mm' ? '58mm' : '80mm',
                'font_family' => $fontFamily,
                'font_size' => $fontSize,
                'default_language' => $defaultLang,
                'footer_note' => trim((string) $request->input('footer_note', '')),
                'copies' => max(1, min(5, (int) $request->input('copies', 1))),
                'auto_print' => (bool) $request->input('auto_print', true),
                'is_default' => (bool) $request->input('is_default', true),
                'is_enabled' => (bool) $request->input('is_enabled', true),
                'categories_summary' => trim((string) ($request->input('categories_summary') ?: $defaultCatSummary)),
                'location_note' => trim((string) $request->input('location_note', '')),
                'updated_at' => now(),
            ];

            if ($data['is_default']) {
                DB::table('bamboo_printers')->where('station', $station)->update(['is_default' => 0]);
            }

            if ($printerId > 0) {
                DB::table('bamboo_printers')->where('id', $printerId)->update($data);
            } else {
                $data['last_status'] = 'Mới khởi tạo';
                $data['created_at'] = now();
                DB::table('bamboo_printers')->insert($data);
            }

            return response()->json([
                'ok' => true,
                'message' => 'Đã lưu cấu hình máy in thành công!',
            ]);
        }

        if ($action === 'clear_views_cache') {
            $count = 0;
            try {
                $cachedViews = glob(storage_path('framework/views/*.php'));
                if (!empty($cachedViews)) {
                    foreach ($cachedViews as $vf) {
                        if (@unlink($vf)) $count++;
                    }
                }
            } catch (\Throwable $e) {}
            return response()->json(['ok' => true, 'message' => "Đã xóa {$count} tệp view cache!"]);
        }

        if ($action === 'save_global_printer_settings') {
            $font = in_array($request->input('printer_font_family'), ['arial', 'times', 'roboto', 'monospace'], true) ? $request->input('printer_font_family') : 'arial';
            $size = in_array($request->input('printer_font_size'), ['standard', 'compact', 'large', 'extralarge'], true) ? $request->input('printer_font_size') : 'standard';
            $paper = $request->input('printer_paper_width') === '58mm' ? '58mm' : '80mm';
            $lang = in_array($request->input('printer_default_lang'), ['vi', 'en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh'], true) ? $request->input('printer_default_lang') : 'vi';

            $settings = [
                'printer_font_family' => $font,
                'printer_font_size' => $size,
                'printer_paper_width' => $paper,
                'printer_default_lang' => $lang,
            ];
            foreach ($settings as $k => $v) {
                DB::table('bamboo_cms_settings')->updateOrInsert(
                    ['key' => $k],
                    ['value' => $v, 'group' => 'printer', 'updated_at' => now()]
                );
            }

            try {
                $cachedViews = glob(storage_path('framework/views/*.php'));
                if (!empty($cachedViews)) {
                    foreach ($cachedViews as $vf) {
                        @unlink($vf);
                    }
                }
            } catch (\Throwable $e) {}

            return response()->json([
                'ok' => true,
                'message' => 'Đã lưu cấu hình máy in & hóa đơn toàn hệ thống thành công!',
                'settings' => $settings,
            ]);
        }

        if ($action === 'delete_printer') {
            $printerId = (int) $request->input('printer_id', 0);
            $targetPrinter = DB::table('bamboo_printers')->where('id', $printerId)->first();
            if ($targetPrinter && (int) ($targetPrinter->is_enabled ?? 0) === 1) {
                $enabledCount = DB::table('bamboo_printers')->where('is_enabled', 1)->count();
                if ($enabledCount <= 1) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Không thể xoá máy in đang bật duy nhất.',
                    ], 422);
                }
            }
            DB::table('bamboo_printers')->where('id', $printerId)->delete();

            return response()->json([
                'ok' => true,
                'message' => 'Đã xóa máy in!',
            ]);
        }

        if ($action === 'test_printer') {
            $printerId = (int) $request->input('printer_id', 0);
            $res = $this->printService->createTestPrintJob($printerId);

            return response()->json($res);
        }

        if ($action === 'send_test_email') {
            $cms = $this->getCmsSettings();
            $targetEmail = trim((string) ($request->input('email') ?: ($cms['reservation_notify_email'] ?? 'bamboorestaurant.vn@gmail.com')));

            $res = $this->sendCustomerReservationConfirmation($targetEmail, [
                'reservation_code' => 'BB-TEST' . rand(100, 999),
                'customer_name' => 'Khách Hàng Kiểm Thử (Test Customer)',
                'customer_phone' => '+84 989 259 626',
                'customer_email' => $targetEmail,
                'reservation_date' => now()->timezone('Asia/Ho_Chi_Minh')->toDateString(),
                'reservation_time' => '18:30',
                'guest_count' => 4,
                'preferred_zone_label' => 'Khu Bãi Cát Biển Ông Lang (Bàn 26 – 50)',
                'special_request' => 'Bàn gần mép biển ngắm hoàng hôn Ông Lang. Đây là email kiểm tra mẫu gửi xác nhận cho khách hàng.',
            ]);

            return response()->json([
                'ok' => $res['ok'],
                'recipient' => $targetEmail,
                'status' => $res['status'],
                'error' => $res['error'] ?? null,
                'message' => $res['ok']
                    ? "Đã gửi email xác nhận đặt bàn mẫu (có Logo Bamboo, WhatsApp, Hotline) tới {$targetEmail} thành công!"
                    : "Lỗi gửi email: " . ($res['error'] ?? $res['status']),
            ]);
        }

        // REVENUE & BILLING MANAGEMENT ACTIONS
        if ($action === 'toggle_session_test_mode') {
            $sessionId = (int) $request->input('session_id');
            $session = DB::table('bamboo_table_sessions')->where('id', $sessionId)->first();
            if (!$session) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy hóa đơn!'], 404);
            }
            $newVal = empty($session->is_test) ? 1 : 0;
            DB::table('bamboo_table_sessions')->where('id', $sessionId)->update([
                'is_test' => $newVal,
                'updated_at' => now(),
            ]);
            if (Schema::hasColumn('orders', 'is_test')) {
                DB::table('orders')->where('table_session_id', $sessionId)->update([
                    'is_test' => $newVal,
                    'updated_at' => now(),
                ]);
            }
            $label = $newVal ? '🟡 Dữ liệu Test / Chạy thử' : '🟢 Dữ liệu Thực tế (Chính thức)';
            return response()->json([
                'ok' => true,
                'is_test' => $newVal,
                'message' => "Đã chuyển hóa đơn #{$session->session_code} sang: {$label}",
            ]);
        }

        if ($action === 'update_session') {
            $sessionId = (int) $request->input('session_id');
            $session = DB::table('bamboo_table_sessions')->where('id', $sessionId)->first();
            if (!$session) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy hóa đơn!'], 404);
            }
            if ($request->has('total_amount') || $request->has('discount_amount')) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Không sửa được số tiền của hoá đơn đã thu. Hãy huỷ bill và ghi lý do.',
                ], 422);
            }

            $salesService = app(\App\Services\Bamboo\AdminSalesService::class);
            $staffUser = $request->attributes->get('bamboo_staff') ?: AdminAuth::getUser();
            $toMethod = (string) $request->input('payment_method', '');
            // The old edit form always sends the method: correct it only when it really changes
            if ($toMethod !== ''
                && \App\Services\Bamboo\OwnerDashboardService::normalizePaymentGroup($toMethod)
                    !== \App\Services\Bamboo\OwnerDashboardService::normalizePaymentGroup($session->payment_method ?? null)) {
                $reason = trim((string) $request->input('reason', '')) ?: 'Đổi cách trả từ trang quản lý';
                $payRes = $salesService->correctPaymentMethod($sessionId, $toMethod, (int) ($staffUser->user_id ?? 1), $reason);
                if (!($payRes['ok'] ?? false)) {
                    return response()->json($payRes, 422);
                }
            }

            $updateData = [];
            if ($request->has('notes')) {
                $updateData['notes'] = (string) $request->input('notes');
            }
            if ($request->has('is_test')) {
                $updateData['is_test'] = (int) $request->input('is_test');
            }
            if (!empty($updateData)) {
                $updateData['updated_at'] = now();
                $prevIsTest = (int) ($session->is_test ?? 0);
                DB::transaction(function () use ($sessionId, $updateData, $prevIsTest, $salesService, $staffUser): void {
                    DB::table('bamboo_table_sessions')->where('id', $sessionId)->update($updateData);
                    if (isset($updateData['is_test'])) {
                        $nextIsTest = (int) $updateData['is_test'];
                        if (Schema::hasColumn('orders', 'is_test')) {
                            DB::table('orders')->where('table_session_id', $sessionId)->update(['is_test' => $nextIsTest]);
                        }
                        if ($nextIsTest !== $prevIsTest) {
                            $salesService->recordBillTestEvent($sessionId, $nextIsTest === 1, $staffUser);
                        }
                    }
                });
            }

            return response()->json([
                'ok' => true,
                'message' => "Đã cập nhật thông tin hóa đơn #{$session->session_code} thành công!",
            ]);
        }

        if ($action === 'delete_session') {
            $staffUser = $request->attributes->get('bamboo_staff') ?: AdminAuth::getUser();
            $isOwner = $staffUser && (
                (int) ($staffUser->super_user ?? 0) === 1
                || (method_exists($staffUser, 'isSuperUser') && $staffUser->isSuperUser())
            );
            if (!$isOwner) {
                return response()->json(['ok' => false, 'message' => 'Chỉ chủ quán mới được xoá hoá đơn!'], 403);
            }
            $sessionId = (int) $request->input('session_id');
            $reason = trim((string) $request->input('reason', ''));
            if ($reason === '') {
                return response()->json(['ok' => false, 'message' => 'Vui lòng nhập lý do xoá hoá đơn!'], 422);
            }
            $res = app(\App\Services\Bamboo\AdminSalesService::class)->voidClosedBill($sessionId, $reason, $staffUser);
            return response()->json($res, (int) ($res['status'] ?? (($res['ok'] ?? false) ? 200 : 422)));
        }

        if ($action === 'bulk_delete_test_sessions') {
            $staffUser = $request->attributes->get('bamboo_staff') ?: AdminAuth::getUser();
            $isOwner = $staffUser && (
                (int) ($staffUser->super_user ?? 0) === 1
                || (method_exists($staffUser, 'isSuperUser') && $staffUser->isSuperUser())
            );
            if (!$isOwner) {
                return response()->json(['ok' => false, 'message' => 'Chỉ chủ quán mới được dọn đơn thử!'], 403);
            }
            $testSessions = DB::table('bamboo_table_sessions')
                ->where('is_test', 1)
                ->where('status', 'closed')
                ->get();
            if ($testSessions->isEmpty()) {
                return response()->json(['ok' => true, 'deleted_count' => 0, 'message' => 'Không có hóa đơn test đã thu nào cần dọn!']);
            }
            $salesService = app(\App\Services\Bamboo\AdminSalesService::class);
            $count = 0;
            foreach ($testSessions as $ts) {
                $res = $salesService->voidClosedBill((int) $ts->id, 'Dọn đơn thử', $staffUser);
                if (!empty($res['ok'])) {
                    $count++;
                }
            }

            return response()->json([
                'ok' => true,
                'deleted_count' => $count,
                'message' => "Đã chuyển {$count} hóa đơn test sang mục Đã xoá và giữ nguyên dữ liệu kiểm toán!",
            ]);
        }

        if ($action === 'mark_all_current_as_test') {
            $staffUser = $request->attributes->get('bamboo_staff') ?: AdminAuth::getUser();
            $isOwner = $staffUser && (
                (int) ($staffUser->super_user ?? 0) === 1
                || (method_exists($staffUser, 'isSuperUser') && $staffUser->isSuperUser())
            );
            if (!$isOwner) {
                return response()->json(['ok' => false, 'message' => 'Chỉ chủ quán mới được đánh dấu toàn bộ đơn là đơn thử!'], 403);
            }
            $salesService = app(\App\Services\Bamboo\AdminSalesService::class);
            $updated = DB::transaction(function () use ($salesService, $staffUser): int {
                $targetIds = DB::table('bamboo_table_sessions')
                    ->where(function ($q) {
                        $q->whereNull('is_test')->orWhere('is_test', 0);
                    })
                    ->pluck('id')
                    ->all();
                if (empty($targetIds)) {
                    return 0;
                }
                $cnt = DB::table('bamboo_table_sessions')->whereIn('id', $targetIds)->update([
                    'is_test' => 1,
                    'updated_at' => now(),
                ]);
                if (Schema::hasColumn('orders', 'is_test')) {
                    DB::table('orders')->whereIn('table_session_id', $targetIds)->update(['is_test' => 1]);
                }
                foreach ($targetIds as $sid) {
                    $salesService->recordBillTestEvent((int) $sid, true, $staffUser);
                }
                return $cnt;
            });
            return response()->json([
                'ok' => true,
                'updated_count' => $updated,
                'message' => "Đã chuyển {$updated} hóa đơn hiện có sang nhóm Dữ liệu Test. Doanh thu thực tế đã được đưa về chuẩn 0 đ!",
            ]);
        }

        // ==========================================
        // ADVANCED MODULE ACTIONS (VIP, Z-REPORT, E-INVOICE, CORE LANG)
        // ==========================================

        if ($action === 'save_customer') {
            $this->ensureAdvancedModulesSchema();
            $id = (int) $request->input('id', 0);
            $phone = trim((string) $request->input('phone', ''));
            $name = trim((string) $request->input('name', ''));
            $tier = trim((string) $request->input('tier', 'silver'));
            $rate = (int) $request->input('discount_rate', 5);
            $points = (int) $request->input('points', 0);
            $notes = (string) $request->input('notes', '');
            $email = (string) $request->input('email', '');

            if (!$phone || !$name) {
                return response()->json(['ok' => false, 'message' => 'Vui lòng nhập họ tên và số điện thoại khách hàng!'], 422);
            }

            $data = [
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
                'tier' => $tier,
                'discount_rate' => $rate,
                'points' => $points,
                'notes' => $notes,
                'updated_at' => now(),
            ];

            if ($id > 0) {
                DB::table('bamboo_customers')->where('id', $id)->update($data);
                $msg = "Đã cập nhật thông tin khách hàng VIP: {$name} ({$phone})";
            } else {
                $data['created_at'] = now();
                $data['total_spent'] = (float) $request->input('total_spent', 0);
                $data['visits_count'] = max(1, (int) $request->input('visits_count', 1));
                $id = DB::table('bamboo_customers')->insertGetId($data);
                $msg = "Đã thêm mới thành viên VIP: {$name} ({$phone})";
            }

            return response()->json(['ok' => true, 'message' => $msg, 'customer_id' => $id]);
        }

        if ($action === 'delete_customer') {
            $id = (int) $request->input('id');
            DB::table('bamboo_customers')->where('id', $id)->delete();
            return response()->json(['ok' => true, 'message' => 'Đã xóa thành viên VIP thành công!']);
        }

        if (in_array($action, ['send_zreport_now', 'get_zreport_preview'], true) && !RevenueAccess::requestCanView($request)) {
            return response()->json(['ok' => false, 'message' => RevenueAccess::DENIED_MESSAGE], 403);
        }

        if ($action === 'send_zreport_now') {
            $botToken = $request->input('bot_token');
            $chatId = $request->input('chat_id');
            $res = $this->sendTelegramZReport($botToken, $chatId);
            return response()->json($res);
        }

        if ($action === 'get_zreport_preview') {
            $data = $this->buildZReportData();
            return response()->json(['ok' => true, 'report' => $data]);
        }

        if ($action === 'issue_einvoice') {
            $this->ensureAdvancedModulesSchema();
            try {
                $sessionId = (int) $request->input('session_id');
                $sess = DB::table('bamboo_table_sessions')->where('id', $sessionId)->first();
                if (!$sess) {
                    return response()->json(['ok' => false, 'message' => 'Không tìm thấy hóa đơn cần xuất HĐĐT!'], 404);
                }

                $taxName = trim((string) $request->input('tax_company_name', ''));
                $taxId = trim((string) $request->input('tax_id_number', ''));
                $taxAddr = trim((string) $request->input('tax_company_address', ''));
                $taxEmail = trim((string) $request->input('tax_company_email', ''));
                $vatRate = (float) $request->input('vat_rate', 8.0);

                if (!$taxName || !$taxId) {
                    return response()->json(['ok' => false, 'message' => 'Vui lòng nhập Tên đơn vị và Mã số thuế (MST)!'], 422);
                }

                $total = (float) $sess->total_amount;
                $subtotal = round($total / (1 + ($vatRate / 100)));
                $vatAmount = $total - $subtotal;
                $eCode = 'BB26E-' . str_pad((string)$sessionId, 6, '0', STR_PAD_LEFT);

                DB::table('bamboo_einvoices')->updateOrInsert(
                    ['session_id' => $sessionId],
                    [
                        'einvoice_code' => $eCode,
                        'tax_company_name' => $taxName,
                        'tax_id_number' => $taxId,
                        'tax_company_address' => $taxAddr,
                        'tax_company_email' => $taxEmail,
                        'subtotal' => $subtotal,
                        'vat_rate' => $vatRate,
                        'vat_amount' => $vatAmount,
                        'total_amount' => $total,
                        'status' => 'issued',
                        'issued_at' => now(),
                        'updated_at' => now(),
                    ]
                );

                DB::table('bamboo_table_sessions')->where('id', $sessionId)->update([
                    'einvoice_status' => 'issued',
                    'einvoice_code' => $eCode,
                    'tax_company_name' => $taxName,
                    'tax_id_number' => $taxId,
                    'tax_company_address' => $taxAddr,
                    'tax_company_email' => $taxEmail,
                    'updated_at' => now(),
                ]);

                return response()->json([
                    'ok' => true,
                    'message' => "Đã khởi tạo và cấp mã Hóa Đơn Điện Tử VAT thành công: {$eCode}!",
                    'einvoice_code' => $eCode,
                    'einvoice_view_url' => url("/pos/einvoice/{$eCode}"),
                ]);
            } catch (\Throwable $e) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Lỗi khi khởi tạo HĐĐT: ' . $e->getMessage()
                ], 500);
            }
        }

        if ($action === 'deploy_vietnamese_core') {
            $this->ensureAdvancedModulesSchema();
            // Deploy files directly on server filesystem
            $dirsToCreate = [
                base_path('lang/vendor/igniter/vi'),
                base_path('lang/vendor/igniter-user/vi'),
                base_path('vendor/tastyigniter/core/resources/lang/vi'),
                base_path('vendor/tastyigniter/ti-ext-user/resources/lang/vi'),
                base_path('vendor/tastyigniter/ti-ext-pages/resources/lang/vi'),
                base_path('vendor/tastyigniter/ti-ext-coupons/resources/lang/vi'),
                base_path('vendor/tastyigniter/ti-ext-reservation/resources/lang/vi'),
                base_path('vendor/tastyigniter/ti-ext-local/resources/lang/vi'),
                base_path('vendor/tastyigniter/ti-ext-cart/resources/lang/vi'),
            ];
            foreach ($dirsToCreate as $d) {
                if (!is_dir($d)) {
                    @mkdir($d, 0755, true);
                }
            }

            // Ensure DB record in languages table
            if (Schema::hasTable('languages')) {
                DB::table('languages')->where('code', '!=', 'vi')->update(['is_default' => 0]);
                DB::table('languages')->updateOrInsert(
                    ['code' => 'vi'],
                    [
                        'name' => 'Tiếng Việt (Vietnamese)',
                        'image' => 'flags/vn.png',
                        'status' => 1,
                        'is_default' => 1,
                        'updated_at' => now(),
                    ]
                );
            }

            // Update supported_languages parameter so Flame Localization accepts 'vi'
            try {
                if (class_exists(\Igniter\System\Models\Language::class)) {
                    \Igniter\System\Models\Language::clearInternalCache();
                    \Igniter\System\Models\Language::applySupportedLanguages();
                }
            } catch (\Throwable $ex) {}

            try {
                if (function_exists('setting')) {
                    setting()->setPref('supported_languages', ['vi', 'en']);
                    setting()->set('default_language', 'vi');
                    setting()->save();
                }
            } catch (\Throwable $ex) {}

            return response()->json([
                'ok' => true,
                'message' => 'Đã kích hoạt & thiết lập ngôn ngữ Tiếng Việt làm ngôn ngữ mặc định của hệ thống TastyIgniter Core!',
            ]);
        }

        if ($action === 'get_session_details') {
            $sessionId = (int) $request->input('session_id');
            $session = DB::table('bamboo_table_sessions')
                ->leftJoin('dining_tables', 'bamboo_table_sessions.dining_table_id', '=', 'dining_tables.id')
                ->select('bamboo_table_sessions.*', 'dining_tables.name as table_name', 'dining_tables.zone_name')
                ->where('bamboo_table_sessions.id', $sessionId)
                ->first();
            if (!$session) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy hóa đơn!'], 404);
            }

            $orderIds = DB::table('orders')->where('table_session_id', $sessionId)->pluck('order_id');
            $rawItems = DB::table('order_menus')->whereIn('order_id', $orderIds)->get();

            $merged = [];
            foreach ($rawItems as $it) {
                $k = 'm_' . $it->menu_id;
                if (!isset($merged[$k])) {
                    $merged[$k] = [
                        'menu_id' => $it->menu_id,
                        'name' => $it->name,
                        'qty' => (int) $it->quantity,
                        'price' => (float) $it->price,
                        'subtotal' => (float) $it->subtotal,
                        'comment' => $it->comment,
                    ];
                } else {
                    $merged[$k]['qty'] += (int) $it->quantity;
                    $merged[$k]['subtotal'] += (float) $it->subtotal;
                }
            }

            return response()->json([
                'ok' => true,
                'session' => $session,
                'resolved_bill_lang' => self::resolveSessionBillLang($session),
                'items' => array_values($merged),
                'reprint_url_vi' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $sessionId, ['lang' => 'vi'], 960),
                'reprint_url_en' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $sessionId, ['lang' => 'en'], 960),
                'reprint_url_ru' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $sessionId, ['lang' => 'ru'], 960),
                'reprint_url_de' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $sessionId, ['lang' => 'de'], 960),
                'reprint_url_fr' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $sessionId, ['lang' => 'fr'], 960),
                'reprint_url_ja' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $sessionId, ['lang' => 'ja'], 960),
                'reprint_url_ko' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $sessionId, ['lang' => 'ko'], 960),
                'reprint_url_zh' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $sessionId, ['lang' => 'zh'], 960),
            ]);
        }

        if ($action === 'simulate_table_wait_time') {
            try {
                $tableId = (int) $request->input('table_id', 5);
                $openedMinutesAgo = max(1, (int) $request->input('opened_minutes_ago', 32));
                $confirmedMinutesAgo = max(0, (int) $request->input('confirmed_minutes_ago', max(0, $openedMinutesAgo - 3)));

                $sess = DB::table('bamboo_table_sessions')
                    ->where('dining_table_id', $tableId)
                    ->where('status', 'open')
                    ->orderByDesc('id')
                    ->first();

                if (!$sess) {
                    return response()->json(['ok' => false, 'message' => 'Bàn chưa có phiên mở!'], 404);
                }

                $openedTime = \Carbon\Carbon::now()->subMinutes($openedMinutesAgo);
                $confirmedTime = \Carbon\Carbon::now()->subMinutes($confirmedMinutesAgo);

                DB::table('bamboo_table_sessions')->where('id', $sess->id)->update([
                    'opened_at' => $openedTime,
                    'updated_at' => $confirmedTime,
                ]);

                $orderUpdate = ['created_at' => $confirmedTime];
                if (Schema::hasColumn('orders', 'updated_at')) {
                    $orderUpdate['updated_at'] = $confirmedTime;
                }
                DB::table('orders')->where('table_session_id', $sess->id)->update($orderUpdate);

                // Update print jobs for this table so KDS & print tickets also reflect the exact timestamps
                $openedDisplay = $openedTime->copy()->setTimezone('Asia/Ho_Chi_Minh')->format('H:i (d/m/Y)');
                $confirmedDisplay = $confirmedTime->copy()->setTimezone('Asia/Ho_Chi_Minh')->format('H:i:s (d/m/Y)');

                $orderIds = DB::table('orders')->where('table_session_id', $sess->id)->pluck('order_id');
                if ($orderIds->isNotEmpty()) {
                    $jobs = DB::table('bamboo_print_jobs')->whereIn('order_id', $orderIds)->get();
                    foreach ($jobs as $j) {
                        $pl = json_decode($j->payload ?? '{}', true) ?: [];
                        $pl['table_opened_at_display'] = $openedDisplay;
                        $pl['order_confirmed_at_display'] = $confirmedDisplay;
                        DB::table('bamboo_print_jobs')->where('id', $j->id)->update([
                            'payload' => json_encode($pl, JSON_UNESCAPED_UNICODE),
                            'created_at' => $confirmedTime,
                        ]);
                    }
                }

                return response()->json([
                    'ok' => true,
                    'session_id' => $sess->id,
                    'opened_at_display' => $openedDisplay,
                    'order_confirmed_at_display' => $confirmedDisplay,
                ]);
            } catch (\Throwable $e) {
                return response()->json([
                    'ok' => false,
                    'message' => $e->getMessage(),
                ], 500);
            }
        }

        // HẠNG MỤC 1: BẬT / TẮT TRẠNG THÁI HẾT HÀNG TỪ CMS
        if ($action === 'clear_views_cache') {
            try {
                \Illuminate\Support\Facades\Artisan::call('view:clear');
                \Illuminate\Support\Facades\Artisan::call('route:clear');
                if (function_exists('opcache_reset')) {
                    @opcache_reset();
                }
            } catch (\Throwable $e) {}
            $viewDir = storage_path('framework/views');
            $deleted = 0;
            if (is_dir($viewDir)) {
                foreach (glob($viewDir . '/*.php') ?: [] as $f) {
                    if (@unlink($f)) {
                        $deleted++;
                    }
                }
            }
            return response()->json(['ok' => true, 'message' => "Đã xóa {$deleted} tệp view cache, route cache & opcache!"]);
        }

        if ($action === 'toggle_dish_sold_out') {
            $this->ensureAdvancedModulesSchema();
            $menuId = (int) $request->input('menu_id');
            $menu = DB::table('menus')->where('menu_id', $menuId)->first();
            if (!$menu) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy món ăn!'], 404);
            }

            $isSoldOut = (int) $request->input('is_sold_out', $menu->is_sold_out ? 0 : 1);
            $updSoldOut = [
                'is_sold_out' => $isSoldOut,
                'updated_at' => now(),
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('menus', 'sold_out_at')) {
                $updSoldOut['sold_out_at'] = $isSoldOut ? now() : null;
            }
            DB::table('menus')->where('menu_id', $menuId)->update($updSoldOut);

            $dishName = $menu->menu_name_vi ?: $menu->menu_name;
            $statusLabel = $isSoldOut ? 'Tạm Hết Món' : 'Còn Món (Đang Bán)';

            return response()->json([
                'ok' => true,
                'menu_id' => $menuId,
                'is_sold_out' => $isSoldOut,
                'message' => "Món \"{$dishName}\" đã được chuyển sang: {$statusLabel}!",
            ]);
        }

        // HẠNG MỤC 2: XÁC NHẬN ĐÃ NHẬN TIỀN CỌC ĐẶT BÀN TỪ CMS
        if ($action === 'confirm_reservation_deposit') {
            $resId = (int) $request->input('reservation_id');
            $res = DB::table('bamboo_reservations')->where('id', $resId)->first();
            if (!$res) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy lượt đặt bàn!'], 404);
            }

            $depUpd = [
                'deposit_status' => 'paid',
                'deposit_paid_at' => now(),
                'status' => 'confirmed',
                'updated_at' => now(),
            ];
            if (empty($res->confirmed_at) && Schema::hasColumn('bamboo_reservations', 'confirmed_at')) {
                $depUpd['confirmed_at'] = now();
            }
            if (empty($res->confirmed_by) && Schema::hasColumn('bamboo_reservations', 'confirmed_by') && AdminAuth::check()) {
                $depUpd['confirmed_by'] = (int) AdminAuth::getId();
            }
            DB::table('bamboo_reservations')->where('id', $resId)->update($depUpd);

            if (Schema::hasTable('reservations') && !empty($res->reservation_code)) {
                DB::table('reservations')->where('comment', 'LIKE', '%' . $res->reservation_code . '%')->update([
                    'status_id' => 2,
                    'updated_at' => now(),
                ]);
            }

            return response()->json([
                'ok' => true,
                'reservation_id' => $resId,
                'message' => "Đã xác nhận nhận tiền cọc của khách {$res->customer_name} (#{$res->reservation_code}) thành công!",
            ]);
        }

        if (str_starts_with($action, 'reservation_')) {
            return $this->handleAdminBookingAction($request, $action);
        }

        return response()->json(['ok' => false, 'message' => 'Action không hợp lệ'], 400);
    }

    /**
     * Dispatch Telegram booking alert when configured (never throws or blocks reservation save).
     */
    protected function sendReservationTelegramNotification(array $data, array $cms): void
    {
        if (app()->environment('testing')) {
            return;
        }
        $botToken = trim((string) ($cms['telegram_bot_token'] ?? ''));
        $chatId = trim((string) ($cms['telegram_chat_id'] ?? ''));
        if ($botToken === '' || $chatId === '') {
            return;
        }

        try {
            $ctx = $this->prepareStaffReservationEmailContext($data);
            $depLine = !empty($data['deposit_required']) && (float) ($data['deposit_amount'] ?? 0) > 0
                ? "\n💰 Cọc: <b>" . EventDepositService::formatVnd((float) $data['deposit_amount']) . "</b> (Chờ chuyển)"
                : '';
            $noteLine = $ctx['guestNote'] !== '' ? ("\n📝 Ghi chú: " . htmlspecialchars($ctx['guestNote'], ENT_QUOTES, 'UTF-8')) : '';
            $text = "📅 <b>ĐẶT BÀN MỚI #{$ctx['resCode']}</b> ({$ctx['sourceLabel']})\n"
                . "👤 Khách: <b>" . htmlspecialchars($ctx['custName'], ENT_QUOTES, 'UTF-8') . "</b> · {$ctx['custPhone']}\n"
                . "🕒 Lúc: <b>{$ctx['resTime']}</b> · {$ctx['shortDayMonthVi']}\n"
                . "👥 Số khách: {$ctx['partyDetailVi']} · {$ctx['zoneShort']}"
                . $depLine
                . $noteLine;

            $ch = curl_init("https://api.telegram.org/bot{$botToken}/sendMessage");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query([
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                ]),
                CURLOPT_TIMEOUT => 6,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            @curl_exec($ch);
            @curl_close($ch);
        } catch (\Throwable $e) {
            Log::warning('AG-P039 Telegram booking notification failed: ' . $e->getMessage());
        }
    }

    /**
     * Handle AG-P039 Admin Bookings ("Khách & Đặt bàn") JSON actions cleanly via /admin/bamboo-cms/action.
     */
    protected function handleAdminBookingAction(Request $request, string $action): JsonResponse
    {
        $this->ensureReservationSchema();
        $svc = app(AdminReservationService::class);
        $cms = $this->getCmsSettings();
        $tables = Schema::hasTable('dining_tables') ? DB::table('dining_tables')->where('table_code', '!=', 'KHACHLE')->orderBy('priority')->orderBy('id')->get() : collect();
        $nowVn = now()->timezone('Asia/Ho_Chi_Minh');

        if ($action === 'reservation_list_data') {
            $payload = $svc->buildAdminBookingsPayload(
                $this,
                $cms,
                $request->input('date'),
                (string) $request->input('search', ''),
                (string) $request->input('status_filter', 'all'),
                $nowVn
            );
            return response()->json(['ok' => true, 'data' => $payload]);
        }

        if ($action === 'reservation_lookup_guest') {
            $phone = (string) $request->input('phone', '');
            return response()->json([
                'ok' => true,
                'guest' => $svc->lookupGuestByPhone($phone),
            ]);
        }

        if ($action === 'reservation_free_tables') {
            $date = trim((string) $request->input('date', $nowVn->toDateString()));
            $time = substr(trim((string) $request->input('time', '18:30')), 0, 5);
            $zone = (string) $request->input('zone', 'beach');
            $excludeId = (int) $request->input('exclude_id', 0);
            return response()->json([
                'ok' => true,
                'tables' => $svc->getFreeTablesForSlot($date, $time, $zone === 'any' ? null : $zone, $excludeId > 0 ? $excludeId : null, $nowVn),
            ]);
        }

        if ($action === 'reservation_eval_deposit') {
            $date = trim((string) $request->input('date', ''));
            $time = substr(trim((string) $request->input('time', '18:30')), 0, 5);
            $adults = max(1, (int) $request->input('adults', 2));
            $eval = EventDepositService::evaluate($date, $time, $adults, $cms);
            return response()->json(['ok' => true, 'deposit' => $eval]);
        }

        if ($action === 'reservation_create_manual') {
            $source = strtolower(trim((string) $request->input('source', 'phone')));
            if (!in_array($source, AdminReservationService::MANUAL_SOURCES, true)) {
                return response()->json(['ok' => false, 'message' => 'Vui lòng chọn nguồn đặt bàn hợp lệ.'], 422);
            }

            $name = trim((string) $request->input('customer_name', ''));
            $rawPhone = trim((string) $request->input('customer_phone', ''));
            $phoneCode = trim((string) $request->input('phone_country_code', '+84'));
            $phone = $rawPhone;
            if ($phone !== '' && !str_starts_with($phone, '+')) {
                $digits = preg_replace('/\D+/', '', $phone) ?? '';
                $digits = ltrim($digits, '0');
                $cleanCc = '+' . (preg_replace('/\D+/', '', $phoneCode) ?: '84');
                $phone = $cleanCc . ' ' . $digits;
            }
            $email = trim((string) $request->input('customer_email', ''));
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return response()->json(['ok' => false, 'message' => 'Email không đúng định dạng.'], 422);
            }
            $locale = strtolower(trim((string) $request->input('locale', 'vi')));
            if (!in_array($locale, AdminReservationService::VALID_LOCALES, true)) {
                $locale = 'en';
            }

            $date = trim((string) $request->input('reservation_date', ''));
            $time = substr(trim((string) $request->input('reservation_time', '18:30')), 0, 5);
            if ($name === '' || $rawPhone === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return response()->json(['ok' => false, 'message' => 'Vui lòng nhập đầy đủ Tên khách, SĐT, Ngày và Giờ.'], 422);
            }
            if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
                $time = '18:30';
            }

            $adults = max(1, min(100, (int) $request->input('adults', 2)));
            $kids = max(0, min(50, (int) $request->input('kids', 0)));
            $guests = $adults + $kids;

            $assignedTableId = (int) $request->input('assigned_table_id', 0);
            $zoneInput = strtolower(trim((string) $request->input('preferred_zone', 'beach')));
            $zone = in_array($zoneInput, ['beach', 'indoor', 'any'], true) ? $zoneInput : 'beach';
            if ($assignedTableId > 0) {
                $tblRow = $tables->firstWhere('id', $assignedTableId);
                if ($tblRow && !empty($tblRow->zone_code)) {
                    $zone = (string) $tblRow->zone_code;
                }
            }
            $notes = trim((string) $request->input('notes', ''));

            $resCode = 'BB-' . strtoupper(Str::random(5));
            $depositEval = EventDepositService::evaluate($date, $time, $adults, $cms);
            $isDepositRequired = !empty($depositEval['deposit_required']);
            $depositAmount = $isDepositRequired ? (float) ($depositEval['deposit_amount'] ?? 0) : 0.0;
            $depositUnit = $isDepositRequired ? (float) ($depositEval['deposit_unit_amount'] ?? 0) : 0.0;
            $depositReason = $isDepositRequired ? ($depositEval['deposit_reason'] ?? null) : null;
            $depositVietQrUrl = ($isDepositRequired && $depositAmount > 0)
                ? BambooPrintService::generateVietQrUrl($depositAmount, "BAMBOO COC {$resCode}", $cms)
                : null;

            $insertData = [
                'reservation_code' => $resCode,
                'customer_name' => $name,
                'customer_phone' => $phone,
                'customer_email' => $email !== '' ? $email : null,
                'guest_count' => $guests,
                'adults' => $adults,
                'kids' => $kids,
                'reservation_date' => $date,
                'reservation_time' => $time,
                'preferred_zone' => $zone === 'any' ? 'beach' : $zone,
                'assigned_table_id' => $assignedTableId > 0 ? $assignedTableId : null,
                'notes' => $notes !== '' ? $notes : null,
                'status' => 'confirmed',
                'locale' => $locale,
                'deposit_required' => $isDepositRequired ? 1 : 0,
                'deposit_amount' => $depositAmount,
                'deposit_unit_amount' => $depositUnit,
                'deposit_reason' => $depositReason,
                'deposit_status' => $isDepositRequired ? 'pending' : 'exempt',
                'deposit_vietqr_url' => $depositVietQrUrl,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('bamboo_reservations', 'source')) {
                $insertData['source'] = $source;
            }
            if (Schema::hasColumn('bamboo_reservations', 'confirmed_at')) {
                $insertData['confirmed_at'] = now();
            }
            if (Schema::hasColumn('bamboo_reservations', 'confirmed_by')) {
                $insertData['confirmed_by'] = AdminAuth::check() ? (int) AdminAuth::getId() : null;
            }

            $resId = (int) DB::table('bamboo_reservations')->insertGetId($insertData);

            if (Schema::hasTable('reservations')) {
                try {
                    DB::table('reservations')->insert([
                        'location_id' => 1,
                        'table_id' => $assignedTableId > 0 ? $assignedTableId : ($zone === 'indoor' ? 1 : 11),
                        'guest_num' => $guests,
                        'first_name' => $name,
                        'last_name' => AdminReservationService::sourceLabel($source),
                        'email' => $email !== '' ? $email : 'bamboorestaurant.vn@gmail.com',
                        'telephone' => $phone,
                        'comment' => "[Code: {$resCode}] {$notes}",
                        'reserve_time' => "{$time}:00",
                        'reserve_date' => $date,
                        'status_id' => 2,
                        'assignee_id' => AdminAuth::check() ? (int) AdminAuth::getId() : 1,
                        'notify' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (\Throwable $e) {
                }
            }

            $zoneFullLabels = [
                'en' => $zone === 'indoor' ? 'Cozy Indoor Bamboo Hall (Tables 01 – 10)' : 'Sunset Beach Sand Area (Tables 11 – 30)',
                'vi' => $zone === 'indoor' ? 'Khu Nhà Tre & Đèn Lồng (Bàn 01 – 10)' : 'Khu Bãi Cát Ngoài Trời (Bàn 11 – 30)',
            ];
            $resData = [
                'reservation_code' => $resCode,
                'customer_name' => $name,
                'customer_phone' => $phone,
                'customer_email' => $email,
                'reservation_date' => $date,
                'reservation_time' => $time,
                'guest_count' => $guests,
                'adults' => $adults,
                'kids' => $kids,
                'adults_explicit' => true,
                'assigned_table_id' => $assignedTableId > 0 ? $assignedTableId : null,
                'preferred_zone' => $zone === 'any' ? 'beach' : $zone,
                'preferred_zone_label' => $zoneFullLabels[$locale] ?? $zoneFullLabels['en'],
                'special_request' => $notes,
                'preorder' => null,
                'locale' => $locale,
                'source' => $source,
                'deposit_required' => $isDepositRequired ? 1 : 0,
                'deposit_amount' => $depositAmount,
                'deposit_unit_amount' => $depositUnit,
                'deposit_reason' => $depositReason,
                'deposit_status' => $isDepositRequired ? 'pending' : 'exempt',
                'deposit_vietqr_url' => $depositVietQrUrl,
            ];

            $emailParts = [];
            if ($email !== '') {
                $custRes = $this->sendCustomerTableConfirmedEmail($email, $resData, $locale);
                $emailParts[] = "Khách: {$email} (" . (!empty($custRes['ok']) ? 'Thành công' : 'Lỗi') . ')';
                if (!empty($custRes['ok']) && Schema::hasColumn('bamboo_reservations', 'confirmation_email_sent_at')) {
                    DB::table('bamboo_reservations')->where('id', $resId)->update(['confirmation_email_sent_at' => now()]);
                }
            }
            $notifyEmail = trim((string) ($cms['reservation_notify_email'] ?? 'bamboorestaurant.vn@gmail.com')) ?: 'bamboorestaurant.vn@gmail.com';
            $staffRes = $this->sendStaffReservationNotification($notifyEmail, $resData);
            $emailParts[] = "Lễ tân: {$notifyEmail} (" . (!empty($staffRes['ok']) ? 'Thành công' : 'Lỗi') . ')';
            if (Schema::hasColumn('bamboo_reservations', 'email_status')) {
                DB::table('bamboo_reservations')->where('id', $resId)->update([
                    'email_notified_to' => $email !== '' ? "Khách: {$email} | Lễ tân: {$notifyEmail}" : "Lễ tân: {$notifyEmail}",
                    'email_notified_at' => now(),
                    'email_status' => implode(' | ', $emailParts),
                ]);
            }

            $this->sendReservationTelegramNotification($resData, $cms);

            $row = DB::table('bamboo_reservations')->where('id', $resId)->first();
            $hydrated = $svc->hydrateBooking($row, $tables, $this, $nowVn, true);

            return response()->json([
                'ok' => true,
                'message' => "Đã lưu đặt bàn #{$resCode} (Đã giữ bàn).",
                'booking' => $hydrated,
            ]);
        }

        if ($action === 'reservation_update_fields') {
            $resId = (int) $request->input('reservation_id', 0);
            $row = DB::table('bamboo_reservations')->where('id', $resId)->first();
            if (!$row) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy phiếu đặt bàn!'], 404);
            }

            $upd = ['updated_at' => now()];
            if ($request->has('adults') || $request->has('kids')) {
                $adults = max(1, (int) $request->input('adults', $row->adults ?? $row->guest_count ?? 2));
                $kids = max(0, (int) $request->input('kids', $row->kids ?? 0));
                $upd['adults'] = $adults;
                $upd['kids'] = $kids;
                $upd['guest_count'] = $adults + $kids;
            }
            if ($request->has('preferred_zone')) {
                $z = strtolower(trim((string) $request->input('preferred_zone', 'beach')));
                if (in_array($z, ['beach', 'indoor'], true)) {
                    $upd['preferred_zone'] = $z;
                }
            }
            if ($request->has('assigned_table_id')) {
                $tid = (int) $request->input('assigned_table_id', 0);
                $upd['assigned_table_id'] = $tid > 0 ? $tid : null;
                if ($tid > 0) {
                    $tblRow = $tables->firstWhere('id', $tid);
                    if ($tblRow && in_array((string) ($tblRow->zone_code ?? ''), ['beach', 'indoor'], true)) {
                        $upd['preferred_zone'] = (string) $tblRow->zone_code;
                    }
                }
            }
            if ($request->has('reservation_date')) {
                $d = trim((string) $request->input('reservation_date', ''));
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                    $upd['reservation_date'] = $d;
                }
            }
            if ($request->has('reservation_time')) {
                $t = substr(trim((string) $request->input('reservation_time', '')), 0, 5);
                if (preg_match('/^\d{2}:\d{2}$/', $t)) {
                    $upd['reservation_time'] = $t;
                }
            }

            // Re-evaluate AG-025 deposit if unpaid & date/time/adults changed
            $newDate = (string) ($upd['reservation_date'] ?? $row->reservation_date);
            $newTime = substr((string) ($upd['reservation_time'] ?? $row->reservation_time ?? '18:30'), 0, 5);
            $newAdults = (int) ($upd['adults'] ?? $row->adults ?? $row->guest_count ?? 2);
            if ((string) ($row->deposit_status ?? 'exempt') !== 'paid'
                && ($request->has('reservation_date') || $request->has('reservation_time') || $request->has('adults'))) {
                $eval = EventDepositService::evaluate($newDate, $newTime, $newAdults, $cms);
                $upd['deposit_required'] = !empty($eval['deposit_required']) ? 1 : 0;
                $upd['deposit_amount'] = !empty($eval['deposit_required']) ? (float) ($eval['deposit_amount'] ?? 0) : 0;
                $upd['deposit_unit_amount'] = !empty($eval['deposit_required']) ? (float) ($eval['deposit_unit_amount'] ?? 0) : 0;
                $upd['deposit_reason'] = !empty($eval['deposit_required']) ? ($eval['deposit_reason'] ?? null) : null;
                $upd['deposit_status'] = !empty($eval['deposit_required']) ? 'pending' : 'exempt';
            }

            DB::table('bamboo_reservations')->where('id', $resId)->update($upd);
            $fresh = DB::table('bamboo_reservations')->where('id', $resId)->first();

            return response()->json([
                'ok' => true,
                'message' => 'Đã lưu cập nhật phiếu #' . $fresh->reservation_code,
                'booking' => $svc->hydrateBooking($fresh, $tables, $this, $nowVn, true),
            ]);
        }

        if ($action === 'reservation_mark_no_show') {
            $resId = (int) $request->input('reservation_id', 0);
            $result = $this->processReservationStatusUpdate($resId, 'no_show', null, false);
            $code = (int) ($result['status_code'] ?? 200);
            unset($result['status_code']);
            if (!empty($result['ok'])) {
                $fresh = DB::table('bamboo_reservations')->where('id', $resId)->first();
                $result['booking'] = $fresh ? $svc->hydrateBooking($fresh, $tables, $this, $nowVn, true) : null;
                $result['message'] = 'Đã đánh dấu Khách không đến.';
            }
            return response()->json($result, $code);
        }

        if ($action === 'reservation_cancel_with_reason') {
            $resId = (int) $request->input('reservation_id', 0);
            $reason = trim((string) $request->input('reason', ''));
            $row = DB::table('bamboo_reservations')->where('id', $resId)->first();
            if (!$row) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy phiếu đặt bàn!'], 404);
            }
            if ($reason !== '') {
                $prev = trim((string) ($row->notes ?? ''));
                $newNote = $prev !== '' ? ($prev . "\n[Lý do huỷ: {$reason}]") : "[Lý do huỷ: {$reason}]";
                DB::table('bamboo_reservations')->where('id', $resId)->update(['notes' => $newNote, 'updated_at' => now()]);
            }
            $result = $this->processReservationStatusUpdate($resId, 'cancelled', null, false);
            $code = (int) ($result['status_code'] ?? 200);
            unset($result['status_code']);
            if (!empty($result['ok'])) {
                $fresh = DB::table('bamboo_reservations')->where('id', $resId)->first();
                $result['booking'] = $fresh ? $svc->hydrateBooking($fresh, $tables, $this, $nowVn, true) : null;
                $result['message'] = 'Đã huỷ đặt bàn' . ($reason !== '' ? " ({$reason})" : '') . '.';
            }
            return response()->json($result, $code);
        }

        return response()->json(['ok' => false, 'message' => 'Action không hợp lệ'], 400);
    }

    /**
     * Real-time Smart Poll endpoint for POS & KDS (Protected by BambooStaffAuth).
     */
    public function pollPosState(Request $request): JsonResponse
    {
        $tables = DB::table('dining_tables')
            ->where('is_enabled', 1)
            ->orderBy('priority')
            ->get();

        $openSessions = DB::table('bamboo_table_sessions')
            ->whereIn('status', ['open', 'billing'])
            ->get()
            ->keyBy('dining_table_id');

        $sessionIds = $openSessions->pluck('id')->all();
        $ordersBySession = collect();
        $ticketedOrderIds = [];

        if (!empty($sessionIds)) {
            $orders = DB::table('orders')
                ->whereIn('table_session_id', $sessionIds)
                ->orderBy('order_id')
                ->get();

            $orderIds = $orders->pluck('order_id')->all();
            $ticketedOrderIds = BambooPrintService::ticketedOrderIds($orderIds);
            $orderItems = !empty($orderIds)
                ? DB::table('order_menus')->whereIn('order_id', $orderIds)->get()->groupBy('order_id')
                : collect();

            foreach ($orders as $order) {
                $order->items = $orderItems->get($order->order_id, collect())->values();
            }

            $ordersBySession = $orders->groupBy('table_session_id');
        }

        $cms = $this->getCmsSettings();
        $waitWarnMins = max(1, (int) ($cms['wait_warning_minutes'] ?? 15));
        $waitOverdueMins = max($waitWarnMins + 1, (int) ($cms['wait_overdue_minutes'] ?? 25));

        $tablesPayload = $tables->map(function ($t) use ($openSessions, $ordersBySession, $ticketedOrderIds, $cms, $waitWarnMins, $waitOverdueMins) {
            $sess = $openSessions->get($t->id);
            $orders = $sess ? $ordersBySession->get($sess->id, collect())->values() : collect();

            $mergedItems = [];
            $cancelledItems = [];
            $firstOrderCreatedAt = null;
            $lastOrderCreatedAt = null;
            $lastOrderTimeStr = null;
            foreach ($orders as $o) {
                $oCreated = !empty($o->created_at) ? (string) $o->created_at : null;
                $oTimeStr = !empty($o->order_time) ? substr((string) $o->order_time, 0, 8) : null;
                if ($oCreated) {
                    if ($firstOrderCreatedAt === null) {
                        $firstOrderCreatedAt = $oCreated;
                    }
                    $lastOrderCreatedAt = $oCreated;
                }
                if ($oTimeStr) {
                    $lastOrderTimeStr = $oTimeStr;
                }

                $itemConfirmedTime = $oTimeStr;
                if (!$itemConfirmedTime && $oCreated) {
                    try {
                        $itemConfirmedTime = \Carbon\Carbon::parse($oCreated)->timezone('Asia/Ho_Chi_Minh')->format('H:i:s');
                    } catch (\Throwable $e) {
                        $itemConfirmedTime = date('H:i:s', strtotime($oCreated));
                    }
                }

                $orderHasPrintJob = isset($ticketedOrderIds[(int) $o->order_id]);
                foreach ($o->items as $it) {
                    $mId = (int) $it->menu_id;
                    $cNote = trim((string) ($it->comment ?? ''));
                    $isCancelled = !empty($it->is_cancelled);

                    if ($isCancelled) {
                        $cancelledItems[] = [
                            'order_menu_id' => $it->order_menu_id,
                            'order_id' => $o->order_id,
                            'menu_id' => $mId,
                            'name' => $it->name,
                            'qty' => (int) $it->quantity,
                            'price' => (float) $it->price,
                            'cancel_reason' => $it->cancel_reason ?? 'Khách đổi ý',
                            'cancelled_at' => $it->cancelled_at,
                            'cancelled_by' => $it->cancelled_by ?? 'Nhân viên phục vụ',
                        ];
                        continue;
                    }

                    $itStation = $it->printer_station ?? 'kitchen';
                    $isUnprintedRoundItem = ($o->order_source ?? 'pos') === 'pos'
                        && !BambooPrintService::isNonPrintableStation($itStation)
                        && !BambooPrintService::isServiceKeywordMatch((string) $it->name)
                        && !$orderHasPrintJob;

                    // Key by menu_id if > 0, or by normalized name if custom item so duplicate calls to same dish merge into 1 line
                    $groupKey = $mId > 0 ? ('m_' . $mId) : ('custom_' . md5(mb_strtolower(trim($it->name), 'UTF-8')));

                    if (!isset($mergedItems[$groupKey])) {
                        $mergedItems[$groupKey] = [
                            'order_menu_id' => $it->order_menu_id,
                            'order_id' => $o->order_id,
                            'round_number' => $o->round_number ?? 1,
                            'confirmed_at_time' => $itemConfirmedTime ?: '',
                            'menu_id' => $mId,
                            'is_custom' => !empty($it->is_custom) || $mId === 0,
                            'name' => $it->name,
                            'qty' => (int) $it->quantity,
                            'price' => (float) $it->price,
                            'subtotal' => (float) $it->subtotal,
                            'note' => $cNote,
                            'printer_station' => $itStation,
                            'rounds' => [(int) ($o->round_number ?? 1)],
                            'no_print_ticket' => $isUnprintedRoundItem,
                            'no_print_order_id' => $isUnprintedRoundItem ? (int) $o->order_id : null,
                        ];
                    } else {
                        // Increase quantity and subtotal when same dish is ordered across rounds
                        $mergedItems[$groupKey]['qty'] += (int) $it->quantity;
                        $mergedItems[$groupKey]['subtotal'] += (float) $it->subtotal;
                        if ($itemConfirmedTime) {
                            $mergedItems[$groupKey]['confirmed_at_time'] = $itemConfirmedTime;
                        }
                        if ($isUnprintedRoundItem) {
                            $mergedItems[$groupKey]['no_print_ticket'] = true;
                            $mergedItems[$groupKey]['no_print_order_id'] = (int) $o->order_id;
                        } elseif (!$mergedItems[$groupKey]['no_print_ticket']) {
                            $mergedItems[$groupKey]['no_print_ticket'] = false;
                        }
                        $rNum = (int) ($o->round_number ?? 1);
                        if (!in_array($rNum, $mergedItems[$groupKey]['rounds'], true)) {
                            $mergedItems[$groupKey]['rounds'][] = $rNum;
                        }
                        if ($cNote !== '' && !str_contains($mergedItems[$groupKey]['note'], $cNote)) {
                            $mergedItems[$groupKey]['note'] = $mergedItems[$groupKey]['note']
                                ? ($mergedItems[$groupKey]['note'] . '; ' . $cNote)
                                : $cNote;
                        }
                    }
                }
            }
            $flatItems = array_values($mergedItems);

            $status = $t->current_status ?: 'available';
            if ($sess && $status === 'available') {
                $status = 'occupied';
            }
            if (!$sess && $status === 'occupied') {
                $status = 'available';
            }

            $minutesSeated = $sess && $sess->opened_at
                ? max(1, (int) round((time() - strtotime((string) $sess->opened_at)) / 60))
                : 0;

            $openedAtDisplay = '';
            $openedAtTime = '';
            if ($sess && !empty($sess->opened_at)) {
                try {
                    $dtOpen = \Carbon\Carbon::parse((string) $sess->opened_at)->timezone('Asia/Ho_Chi_Minh');
                    $openedAtDisplay = $dtOpen->format('H:i (d/m/Y)');
                    $openedAtTime = $dtOpen->format('H:i');
                } catch (\Throwable $e) {
                    $openedAtDisplay = date('H:i (d/m/Y)', strtotime((string) $sess->opened_at));
                    $openedAtTime = date('H:i', strtotime((string) $sess->opened_at));
                }
            }

            $lastOrderConfirmedDisplay = '';
            $lastOrderConfirmedTime = $lastOrderTimeStr ?: '';
            if ($lastOrderCreatedAt) {
                try {
                    $dtOrd = \Carbon\Carbon::parse($lastOrderCreatedAt)->timezone('Asia/Ho_Chi_Minh');
                    $lastOrderConfirmedDisplay = $dtOrd->format('H:i:s (d/m/Y)');
                    if (!$lastOrderConfirmedTime) {
                        $lastOrderConfirmedTime = $dtOrd->format('H:i:s');
                    }
                } catch (\Throwable $e) {
                    $lastOrderConfirmedDisplay = date('H:i:s (d/m/Y)', strtotime($lastOrderCreatedAt));
                }
            } elseif ($openedAtDisplay) {
                $lastOrderConfirmedDisplay = $openedAtDisplay;
                $lastOrderConfirmedTime = $openedAtTime;
            }

            $waitLevel = 'normal';
            if ($sess && $status !== 'available' && $status !== 'cleaning') {
                if ($minutesSeated >= $waitOverdueMins) {
                    $waitLevel = 'overdue';
                } elseif ($minutesSeated >= $waitWarnMins) {
                    $waitLevel = 'warning';
                }
            }

            $minutesCleaning = 0;
            if ($status === 'cleaning') {
                $lastSess = DB::table('bamboo_table_sessions')
                    ->where('dining_table_id', $t->id)
                    ->orderByDesc('id')
                    ->first();
                $cleanSecs = ($lastSess && !empty($lastSess->cleaning_started_at))
                    ? (time() - strtotime((string)$lastSess->cleaning_started_at))
                    : 999;
                if ($cleanSecs >= 120) { // Tự động dọn xong sau 2 phút, giải phóng bàn đón khách mới
                    DB::table('dining_tables')->where('id', $t->id)->update([
                        'current_status' => 'available',
                        'updated_at' => now(),
                    ]);
                    if ($lastSess && !empty($lastSess->cleaning_started_at)) {
                        DB::table('bamboo_table_sessions')->where('id', $lastSess->id)->update([
                            'cleaning_started_at' => null,
                        ]);
                    }
                    $status = 'available';
                    $minutesCleaning = 0;
                } else {
                    $minutesCleaning = max(1, (int) round($cleanSecs / 60));
                }
            }

            return [
                'id' => $t->id,
                'name' => $t->name,
                'table_code' => $t->table_code,
                'qr_token' => $t->qr_token,
                'zone_code' => $t->zone_code,
                'zone_name' => $t->zone_name,
                'status' => $status,
                'minutes_seated' => $minutesSeated,
                'wait_level' => $waitLevel,
                'minutes_cleaning' => $minutesCleaning,
                'session' => $sess ? [
                    'id' => $sess->id,
                    'session_code' => $sess->session_code,
                    'status' => $sess->status,
                    'guest_count' => $sess->guest_count,
                    'total_rounds' => $sess->total_rounds,
                    'subtotal' => (float) $sess->subtotal,
                    'discount_amount' => (float) $sess->discount_amount,
                    'deposit_amount' => (float) ($sess->deposit_amount ?? 0),
                    'total_amount' => (float) $sess->total_amount,
                    'opened_at' => $sess->opened_at,
                    'opened_at_display' => $openedAtDisplay,
                    'opened_at_time' => $openedAtTime,
                    'last_order_confirmed_at' => $lastOrderConfirmedDisplay,
                    'last_order_time' => $lastOrderConfirmedTime,
                    'minutes_seated' => $minutesSeated,
                    'wait_level' => $waitLevel,
                    'items' => $flatItems,
                    'cancelled_items' => $cancelledItems,
                    'vietqr_url' => BambooPrintService::generateVietQrUrl(
                        (float) $sess->total_amount,
                        'BAMBOO ' . strtoupper(str_replace('-', ' ', (string) $t->table_code)),
                        $cms
                    ),
                    'vietqr_bank' => $cms['bank_short_name'] ?? 'ICB',
                    'vietqr_account' => $cms['bank_account'] ?? '106877259008',
                    'vietqr_holder' => $cms['bank_holder'] ?? 'TA NGOC THU',
                    'vietqr_memo' => 'BAMBOO ' . strtoupper(str_replace('-', ' ', (string) $t->table_code)),
                    'bill_lang' => $sess->bill_lang ?? null,
                    'resolved_bill_lang' => ($billCtx = self::resolveSessionBillContext($sess))['lang'],
                    'resolved_bill_source' => $billCtx['reservation_code'],
                    'bill_printed_at_hm' => $billCtx['printed_at_hm'],
                    'payment_method' => self::normalizePosPaymentMethod($sess->payment_method ?? null),
                    'split_data' => !empty($sess->split_data) ? json_decode((string)$sess->split_data, true) : null,
                ] : null,
            ];
        });

        $pendingCalls = DB::table('bamboo_service_calls')
            ->join('dining_tables', 'bamboo_service_calls.dining_table_id', '=', 'dining_tables.id')
            ->select(
                'bamboo_service_calls.*',
                'dining_tables.name as table_name',
                'dining_tables.zone_name',
                'dining_tables.zone_code'
            )
            ->where('bamboo_service_calls.status', 'pending')
            ->orderByDesc('bamboo_service_calls.id')
            ->get();

        $enrichPrintJob = function ($job) use ($openSessions, $waitWarnMins, $waitOverdueMins) {
            $payload = json_decode((string) $job->payload, true) ?: [];
            if (empty($payload['order_confirmed_at_display'])) {
                $payload['order_confirmed_at_display'] = $payload['created_at_display']
                    ?? ($job->created_at ? \Carbon\Carbon::parse((string) $job->created_at)->timezone('Asia/Ho_Chi_Minh')->format('H:i:s (d/m/Y)') : '');
            }
            if (empty($payload['table_opened_at_display'])) {
                $sess = $job->dining_table_id ? $openSessions->get($job->dining_table_id) : null;
                if ($sess && !empty($sess->opened_at)) {
                    try {
                        $payload['table_opened_at_display'] = \Carbon\Carbon::parse((string) $sess->opened_at)->timezone('Asia/Ho_Chi_Minh')->format('H:i (d/m/Y)');
                    } catch (\Throwable $e) {
                        $payload['table_opened_at_display'] = date('H:i (d/m/Y)', strtotime((string) $sess->opened_at));
                    }
                } else {
                    $payload['table_opened_at_display'] = $payload['order_confirmed_at_display'];
                }
            }
            $waitingMins = $job->created_at ? max(0, (int) round((time() - strtotime((string) $job->created_at)) / 60)) : 0;
            $wLevel = 'normal';
            if ($job->status === 'pending') {
                if ($waitingMins >= $waitOverdueMins) {
                    $wLevel = 'overdue';
                } elseif ($waitingMins >= $waitWarnMins) {
                    $wLevel = 'warning';
                }
            }
            return [
                'id' => $job->id,
                'order_id' => $job->order_id,
                'dining_table_id' => $job->dining_table_id,
                'station' => $job->station,
                'status' => $job->status ?? 'pending',
                'paper_width' => $job->paper_width,
                'payload' => $payload,
                'waiting_minutes' => $waitingMins,
                'wait_level' => $wLevel,
                'print_url_80' => BambooPrintService::buildSignedPrintUrl('job', (int) $job->id, ['paper' => '80mm'], 960),
                'print_url_58' => BambooPrintService::buildSignedPrintUrl('job', (int) $job->id, ['paper' => '58mm'], 960),
                'rawbt_url_80' => $this->printService->buildRawBtIntentUrl($payload, '80mm'),
                'rawbt_url_58' => $this->printService->buildRawBtIntentUrl($payload, '58mm'),
                'created_at' => $job->created_at,
            ];
        };

        $pendingPrintJobs = DB::table('bamboo_print_jobs')
            ->where('status', 'pending')
            ->orderBy('id')
            ->limit(25)
            ->get()
            ->map($enrichPrintJob);

        $recentPrintJobs = DB::table('bamboo_print_jobs')
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map($enrichPrintJob);

        $todayStart = OwnerDashboardService::todayVnStartString();
        $closedToday = DB::table('bamboo_table_sessions')
            ->leftJoin('dining_tables', 'bamboo_table_sessions.dining_table_id', '=', 'dining_tables.id')
            ->select(
                'bamboo_table_sessions.*',
                'dining_tables.name as table_name',
                'dining_tables.zone_name',
                'dining_tables.zone_code'
            )
            ->where('bamboo_table_sessions.status', 'closed')
            ->where('bamboo_table_sessions.closed_at', '>=', $todayStart)
            ->orderByDesc('bamboo_table_sessions.closed_at')
            ->get();

        $realClosedToday = $closedToday->where('is_test', 0);
        $testClosedToday = $closedToday->where('is_test', 1);

        $todayVn = now()->timezone('Asia/Ho_Chi_Minh')->toDateString();
        $nowVn = now()->timezone('Asia/Ho_Chi_Minh');

        // 1. Auto-transition past reservations (reservation_date < today) to completed
        if (Schema::hasTable('bamboo_reservations')) {
            try {
                DB::table('bamboo_reservations')
                    ->where('reservation_date', '<', $todayVn)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->update(['status' => 'completed', 'updated_at' => now()]);
            } catch (\Throwable $e) {}
        }

        $pendingReservations = Schema::hasTable('bamboo_reservations')
            ? DB::table('bamboo_reservations')
                ->whereIn('status', ['pending', 'confirmed'])
                ->orderByRaw("CASE WHEN reservation_date >= '{$todayVn}' THEN 0 ELSE 1 END")
                ->orderBy('reservation_date', 'asc')
                ->orderBy('reservation_time', 'asc')
                ->limit(50)
                ->get()
                ->map(function ($r) use ($todayVn, $nowVn) {
                    $phone = trim((string) $r->customer_phone);
                    $digitsOnly = preg_replace('/[^0-9]/', '', $phone);
                    $intlPhone = str_starts_with($digitsOnly, '0') ? ('84' . substr($digitsOnly, 1)) : $digitsOnly;
                    $rTime = substr((string) $r->reservation_time, 0, 5);
                    $rDate = $r->reservation_date;
                    $isPast = ($rDate < $todayVn);
                    $hasTable = !empty($r->assigned_table_id);
                    $zoneLabel = $r->preferred_zone === 'beach' ? 'Bãi Cát (Bàn 11-30)' : 'Trong Nhà (Bàn 01-10)';

                    $msg = "Xin chào {$r->customer_name}! Bamboo Restaurant Phú Quốc xin xác nhận thông tin đặt bàn của Quý khách:\n"
                        . "• Mã đặt bàn: #{$r->reservation_code}\n"
                        . "• Số khách: {$r->guest_count} khách\n"
                        . "• Giờ đến: {$rTime}, ngày {$rDate}\n"
                        . "• Khu vực: {$zoneLabel}\n"
                        . "• Định vị Google Maps dẫn đường: https://maps.app.goo.gl/RZxp8UF62TWE6ovq9\n"
                        . "• Địa chỉ: Dinh Bà, Bãi biển Ông Lang, Phú Quốc. Hotline: 0989 259 626\n"
                        . "Rất hân hạnh được đón tiếp Quý khách!";

                    $isToday = ($rDate === $todayVn);
                    $isReminderDue = false;
                    if ($isToday && strlen($rTime) >= 4) {
                        try {
                            $resDt = \Carbon\Carbon::parse("{$todayVn} {$rTime}", 'Asia/Ho_Chi_Minh');
                            $diffMins = $nowVn->diffInMinutes($resDt, false);
                            if ($diffMins >= -15 && $diffMins <= 30) {
                                $isReminderDue = true;
                            }
                        } catch (\Throwable $e) {}
                    }

                    return [
                        'id' => (int) $r->id,
                        'reservation_code' => $r->reservation_code,
                        'customer_name' => $r->customer_name,
                        'customer_phone' => $phone,
                        'customer_email' => $r->customer_email,
                        'guest_count' => (int) $r->guest_count,
                        'adults' => (int) ($r->adults ?? $r->guest_count),
                        'kids' => (int) ($r->kids ?? 0),
                        'reservation_date' => $rDate,
                        'reservation_time' => $rTime,
                        'preferred_zone' => $r->preferred_zone,
                        'preferred_zone_label' => $zoneLabel,
                        'assigned_table_id' => $hasTable ? (int) $r->assigned_table_id : null,
                        'table_name' => $hasTable ? ('Bàn ' . str_pad((string) $r->assigned_table_id, 2, '0', STR_PAD_LEFT)) : null,
                        'is_past' => $isPast,
                        'is_assigned' => $hasTable,
                        'is_pending_unassigned' => (!$isPast && !$hasTable && $r->status === 'pending'),
                        'notes' => $r->notes,
                        'status' => $r->status,
                        'deposit_required' => (int) ($r->deposit_required ?? 0),
                        'deposit_amount' => (float) ($r->deposit_amount ?? 0),
                        'deposit_unit_amount' => (float) ($r->deposit_unit_amount ?? 0),
                        'deposit_reason' => $r->deposit_reason ?? null,
                        'deposit_status' => (string) ($r->deposit_status ?? 'exempt'),
                        'deposit_vietqr_url' => $r->deposit_vietqr_url ?? null,
                        'is_reminder_due' => $isReminderDue,
                        'whatsapp_url' => "https://wa.me/{$intlPhone}?text=" . rawurlencode($msg),
                        'zalo_url' => "https://zalo.me/{$digitsOnly}",
                        'sms_url' => "sms:{$digitsOnly}?body=" . rawurlencode($msg),
                        'maps_url' => "https://maps.app.goo.gl/RZxp8UF62TWE6ovq9",
                    ];
                })
            : collect();

        $upcomingReminders = $pendingReservations->where('is_reminder_due', true)->values()->all();

        $activeWaitlist = Schema::hasTable('bamboo_waitlist')
            ? DB::table('bamboo_waitlist')->where('status', 'waiting')->orderBy('created_at')->get()
            : collect();

        $posTodayPay = OwnerDashboardService::summarizeSessionsByPaymentGroup($realClosedToday);
        $stats = [
            'total_tables' => $tables->count(),
            'occupied_count' => $openSessions->count(),
            'available_count' => max(0, $tables->count() - $openSessions->count() - $tablesPayload->where('status', 'cleaning')->count()),
            'cleaning_count' => $tablesPayload->where('status', 'cleaning')->count(),
            'waitlist_count' => $activeWaitlist->count(),
            'attention_count' => $tablesPayload->where('status', 'attention')->count(),
            'pending_reservations_count' => $pendingReservations->where('is_pending_unassigned', true)->count(),
            'open_revenue' => (float) $openSessions->sum('total_amount'),
            'closed_revenue_today' => $posTodayPay['total'],
            'test_revenue_today' => (float) $testClosedToday->sum('total_amount'),
            'cash_revenue_today' => $posTodayPay['cash'],
            'bank_revenue_today' => $posTodayPay['bank_qr'],
            'card_revenue_today' => $posTodayPay['card'],
            'other_revenue_today' => $posTodayPay['other'],
            'closed_bills_today' => $realClosedToday->count(),
            'test_bills_today' => $testClosedToday->count(),
        ];

        $closedSessionsPayload = $closedToday->map(function ($s) {
            return [
                'id' => (int) $s->id,
                'session_code' => $s->session_code,
                'table_name' => $s->table_name ?? 'Bàn',
                'zone_name' => $s->zone_name ?? '',
                'total_amount' => (float) $s->total_amount,
                'discount_amount' => (float) $s->discount_amount,
                'payment_method' => $s->payment_method,
                'is_test' => (int) ($s->is_test ?? 0),
                'notes' => $s->notes,
                'closed_at' => $s->closed_at ? date('H:i d/m', strtotime((string)$s->closed_at)) : '',
                'print_receipt_url' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $s->id, [], 960),
                'reprint_urls' => [
                    'vi' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $s->id, ['lang' => 'vi'], 960),
                    'en' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $s->id, ['lang' => 'en'], 960),
                    'ru' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $s->id, ['lang' => 'ru'], 960),
                    'ko' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $s->id, ['lang' => 'ko'], 960),
                    'ja' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $s->id, ['lang' => 'ja'], 960),
                    'zh' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $s->id, ['lang' => 'zh'], 960),
                    'de' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $s->id, ['lang' => 'de'], 960),
                    'fr' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $s->id, ['lang' => 'fr'], 960),
                ],
            ];
        });

        $canViewRevenue = RevenueAccess::requestCanView($request);
        $stats['can_view_revenue'] = $canViewRevenue;
        if (!$canViewRevenue) {
            // Staff keep today's bills for reprinting, without any amount that adds up to revenue.
            foreach (array_keys($stats) as $statKey) {
                if (str_contains($statKey, 'revenue') && $statKey !== 'can_view_revenue') {
                    unset($stats[$statKey]);
                }
            }
            $closedSessionsPayload = $closedSessionsPayload->map(function (array $bill) {
                unset($bill['total_amount'], $bill['discount_amount']);

                return $bill;
            });
            $recentPrintJobs = $recentPrintJobs
                ->reject(fn (array $job) => !empty($job['payload']['is_zreport']))
                ->values();
        }

        return response()->json([
            'ok' => true,
            'timestamp' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s'),
            'stats' => $stats,
            'tables' => $tablesPayload,
            'pending_calls' => $pendingCalls,
            'pending_print_jobs' => $pendingPrintJobs,
            'recent_print_jobs' => $recentPrintJobs,
            'pending_reservations' => $pendingReservations,
            'upcoming_reminders' => $upcomingReminders,
            'closed_sessions_today' => $closedSessionsPayload,
            'kds_ready_notifications' => Schema::hasTable('bamboo_kds_notifications')
                ? DB::table('bamboo_kds_notifications')
                    ->where('is_acknowledged', 0)
                    ->orderByDesc('id')
                    ->limit(10)
                    ->get()
                : collect(),
            'happy_hour' => ['enabled' => false, 'is_active' => false],
            'active_waitlist' => $activeWaitlist,
            'sold_out_ids' => Schema::hasColumn('menus', 'is_sold_out')
                ? DB::table('menus')->where('is_sold_out', 1)->pluck('menu_id')->all()
                : [],
            'quick_modifiers' => [
                'kitchen' => array_values(array_filter(array_map('trim', explode(',', (string) ($cms['quick_modifiers_kitchen'] ?? 'Ít cay, Không cay, Không hành, Không tỏi, Nướng kỹ, Chín kỹ, Làm gấp / Ra trước, Để sốt riêng'))))),
                'bar' => array_values(array_filter(array_map('trim', explode(',', (string) ($cms['quick_modifiers_bar'] ?? 'Ướp lạnh sâu, Ít đá, Không đá, Đá để riêng, Ít ngọt, Không đường, Thêm chanh'))))),
            ],
            'wait_thresholds' => [
                'warning_minutes' => $waitWarnMins,
                'overdue_minutes' => $waitOverdueMins,
            ],
            'all_dishes' => DB::table('menus')
                ->leftJoin('menu_categories', 'menus.menu_id', '=', 'menu_categories.menu_id')
                ->leftJoin('categories', 'menu_categories.category_id', '=', 'categories.category_id')
                ->select(
                    'menus.menu_id',
                    'menus.menu_name',
                    'menus.menu_name_vi',
                    'menus.menu_price',
                    'menus.printer_station',
                    'categories.printer_station as category_station',
                    'menus.is_sold_out',
                    DB::raw(Schema::hasColumn('menus', 'shorthand_aliases') ? 'menus.shorthand_aliases' : "'' as shorthand_aliases")
                )
                ->where('menus.menu_status', 1)
                ->orderBy('menus.menu_name_vi')
                ->get()
                ->map(function ($m) {
                    $m->printer_station = BambooPrintService::resolvePrinterStation($m, (object) ['printer_station' => $m->category_station ?? null]);
                    return $m;
                }),
        ], 200, [
            'Cache-Control' => 'no-cache, no-store, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Execute POS Table Management & Checkout Actions (Protected by BambooStaffAuth).
     */
    protected function resolveActingStaffName(Request $request, string $fallback): string
    {
        $staffAttr = $request->attributes->get('bamboo_staff_user');
        if (is_object($staffAttr)) {
            $name = trim((string) ($staffAttr->name ?? $staffAttr->username ?? ''));
            if ($name !== '') {
                return $name;
            }
        }
        if (AdminAuth::check()) {
            $admin = AdminAuth::user();
            if ($admin) {
                $name = trim((string) ($admin->name ?? $admin->username ?? ''));
                if ($name !== '') {
                    return $name;
                }
            }
        }
        return $fallback;
    }

    public function handlePosTableAction(Request $request): JsonResponse
    {
        $this->ensureAdvancedModulesSchema();
        $action = $request->input('action');
        $tableId = (int) $request->input('table_id');

        if ($action === 'acknowledge_call') {
            $callId = (int) $request->input('call_id');
            $call = DB::table('bamboo_service_calls')->where('id', $callId)->first();
            if ($call) {
                DB::table('bamboo_service_calls')->where('id', $callId)->update([
                    'status' => 'completed',
                    'resolved_at' => now(),
                    'updated_at' => now(),
                ]);
                $hasOtherPending = DB::table('bamboo_service_calls')
                    ->where('dining_table_id', $call->dining_table_id)
                    ->where('status', 'pending')
                    ->exists();
                if (!$hasOtherPending) {
                    $hasOpenSess = DB::table('bamboo_table_sessions')
                        ->where('dining_table_id', $call->dining_table_id)
                        ->whereIn('status', ['open', 'billing'])
                        ->exists();
                    DB::table('dining_tables')->where('id', $call->dining_table_id)->update([
                        'current_status' => $hasOpenSess ? 'occupied' : 'available',
                        'updated_at' => now(),
                    ]);
                }
            }
            return response()->json(['ok' => true]);
        }

        if ($action === 'clear_attention') {
            $hasOpenSess = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->exists();
            DB::table('dining_tables')->where('id', $tableId)->update([
                'current_status' => $hasOpenSess ? 'occupied' : 'available',
                'updated_at' => now(),
            ]);
            DB::table('bamboo_service_calls')
                ->where('dining_table_id', $tableId)
                ->where('status', 'pending')
                ->update(['status' => 'completed', 'resolved_at' => now(), 'updated_at' => now()]);

            // Auto-complete any reservation associated with this table for today or earlier
            if (Schema::hasTable('bamboo_reservations')) {
                DB::table('bamboo_reservations')
                    ->where('assigned_table_id', $tableId)
                    ->whereIn('status', ['pending', 'confirmed', 'seated'])
                    ->where('reservation_date', '<=', now()->timezone('Asia/Ho_Chi_Minh')->toDateString())
                    ->update([
                        'status' => 'completed',
                        'updated_at' => now(),
                    ]);
            }
            return response()->json(['ok' => true]);
        }

        if ($action === 'mark_printed') {
            $jobId = (int) $request->input('job_id');
            DB::table('bamboo_print_jobs')->where('id', $jobId)->update([
                'status' => 'printed',
                'printed_at' => now(),
                'updated_at' => now(),
            ]);
            return response()->json(['ok' => true]);
        }

        // KDS BUMP BAR: CHANGE DISH STATUS (Cooking / Ready / Served)
        if ($action === 'kds_bump_job') {
            $this->ensureAdvancedModulesSchema();
            $jobId = (int) $request->input('job_id');
            $newStatus = (string) $request->input('status', 'ready'); // 'cooking', 'ready', 'served'

            $job = DB::table('bamboo_print_jobs')->where('id', $jobId)->first();
            if ($job) {
                $dbStatus = match ($newStatus) {
                    'cooking' => 'cooking',
                    'ready' => 'ready',
                    'served' => 'served',
                    default => 'completed',
                };

                DB::table('bamboo_print_jobs')->where('id', $jobId)->update([
                    'status' => $dbStatus,
                    'printed_at' => now(),
                    'updated_at' => now(),
                ]);

                $p = json_decode((string)$job->payload, true) ?: [];
                $tableName = $p['table_name'] ?? 'Bàn';
                $stationLabel = $job->station === 'bar' ? 'Quầy Bar' : 'Bếp Nóng';

                if ($newStatus === 'ready') {
                    $itemNames = [];
                    foreach (($p['items'] ?? []) as $it) {
                        $itemNames[] = ($it['name_vi'] ?? $it['name'] ?? 'Món') . ' - ' . ($it['qty'] ?? 1);
                    }
                    $itemsSummary = implode(', ', array_slice($itemNames, 0, 3));

                    DB::table('bamboo_kds_notifications')->insert([
                        'job_id' => $jobId,
                        'dining_table_id' => $job->dining_table_id,
                        'table_name' => $tableName,
                        'station' => $job->station,
                        'item_summary' => $itemsSummary,
                        'message' => "{$tableName}: {$stationLabel} đã làm xong món ({$itemsSummary})!",
                        'status' => 'ready',
                        'is_acknowledged' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } elseif ($newStatus === 'served') {
                    if (Schema::hasTable('bamboo_kds_notifications')) {
                        DB::table('bamboo_kds_notifications')->where('job_id', $jobId)->update([
                            'is_acknowledged' => 1,
                            'updated_at' => now(),
                        ]);
                    }
                }

                $statusLabel = $newStatus === 'cooking' ? '🔥 Đang chế biến' : ($newStatus === 'ready' ? '✅ Món đã xong (Chờ bưng)' : '🍽️ Đã lên bàn (Đã ẩn khỏi Bếp & Bar)');
                return response()->json([
                    'ok' => true,
                    'message' => "{$tableName} — {$stationLabel}: {$statusLabel}",
                    'job_id' => $jobId,
                    'status' => $newStatus,
                ]);
            }
            return response()->json(['ok' => false, 'message' => 'Không tìm thấy phiếu order!'], 404);
        }

        if ($action === 'kds_ack_notification') {
            $notifId = (int) $request->input('notification_id');
            $ackAll = $request->boolean('ack_all');
            if ($ackAll) {
                DB::table('bamboo_kds_notifications')->where('is_acknowledged', 0)->update([
                    'is_acknowledged' => 1,
                    'updated_at' => now(),
                ]);
                return response()->json(['ok' => true, 'ack_all' => true]);
            }
            if ($notifId > 0) {
                DB::table('bamboo_kds_notifications')->where('id', $notifId)->update([
                    'is_acknowledged' => 1,
                    'updated_at' => now(),
                ]);
            }
            return response()->json(['ok' => true]);
        }

        if ($action === 'search_customer_pos') {
            $query = trim((string) $request->input('query', ''));
            $res = DB::table('bamboo_customers')
                ->where('phone', 'LIKE', "%{$query}%")
                ->orWhere('name', 'LIKE', "%{$query}%")
                ->limit(5)
                ->get();
            return response()->json(['ok' => true, 'customers' => $res]);
        }

        if ($action === 'assign_customer_to_table') {
            $this->ensureAdvancedModulesSchema();
            $session = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();

            if (!$session) {
                return response()->json(['ok' => false, 'message' => 'Bàn này chưa mở phiên phục vụ!'], 422);
            }

            $customerId = (int) $request->input('customer_id');
            $customer = DB::table('bamboo_customers')->where('id', $customerId)->first();
            if (!$customer) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy hồ sơ thành viên!'], 404);
            }

            $rate = (int) ($customer->discount_rate ?? 5);
            $subtotal = (float) $session->subtotal;
            $discAmount = round($subtotal * $rate / 100);
            $totalAmount = max(0, $subtotal - $discAmount);

            DB::table('bamboo_table_sessions')->where('id', $session->id)->update([
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'customer_tier' => $customer->tier,
                'vip_discount_rate' => $rate,
                'discount_amount' => $discAmount,
                'total_amount' => $totalAmount,
                'updated_at' => now(),
            ]);

            $tierLabels = ['bronze' => 'Đồng (0%)', 'silver' => 'Bạc (5%)', 'gold' => 'Vàng (10%)', 'diamond' => 'Kim Cương (15%)'];
            $tierName = $tierLabels[$customer->tier] ?? ($customer->tier . " ({$rate}%)");

            return response()->json([
                'ok' => true,
                'message' => "Đã áp dụng quyền lợi VIP {$tierName} cho khách {$customer->name}! Giảm: " . number_format($discAmount, 0, ',', '.') . " ₫",
                'discount_amount' => $discAmount,
                'total_amount' => $totalAmount,
                'customer' => $customer,
            ]);
        }

        if ($action === 'apply_happy_hour') {
            return response()->json(['ok' => false, 'message' => 'Giờ vàng đã ngừng áp dụng.'], 422);
        }

        if ($action === 'complete_print_job') {
            $jobId = (int) $request->input('job_id');
            DB::table('bamboo_print_jobs')->where('id', $jobId)->update([
                'status' => 'completed',
                'printed_at' => now(),
                'updated_at' => now(),
            ]);
            return response()->json(['ok' => true, 'message' => "Đã đánh dấu hoàn thành phiếu order #{$jobId}!"]);
        }

        if ($action === 'reprint_print_job') {
            $jobId = (int) $request->input('job_id');
            $job = DB::table('bamboo_print_jobs')->where('id', $jobId)->first();
            if (!$job) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy phiếu in!'], 404);
            }

            DB::table('bamboo_print_jobs')->where('id', $jobId)->update([
                'status' => 'pending',
                'updated_at' => now(),
            ]);

            $paper = $request->input('paper', $job->paper_width ?: '80mm');
            $printUrl = \App\Services\Bamboo\BambooPrintService::buildSignedPrintUrl('ticket', (int) $jobId, [
                'paper' => $paper,
                'autoprint' => 1,
            ]);

            return response()->json([
                'ok' => true,
                'job_id' => $jobId,
                'print_url' => $printUrl,
                'message' => "Đã gửi lại lệnh in cho phiếu #{$jobId} (Trạm: " . strtoupper((string)$job->station) . ")!",
            ]);
        }

        if ($action === 'print_proforma') {
            $session = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();
            if (!$session) {
                return response()->json(['ok' => false, 'message' => 'Bàn này chưa có hóa đơn tạm tính!'], 422);
            }
            $paperWidth = $request->input('paper_width', '80mm');
            $validLangs = ['vi', 'en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh'];
            $rawLang = strtolower(trim((string) ($request->input('lang') ?? $request->query('lang') ?? '')));
            $lang = in_array($rawLang, $validLangs, true) ? $rawLang : self::resolveSessionBillLang($session);
            $paymentMethod = self::normalizePosPaymentMethod($request->input('payment_method'));

            $sessUpd = ['updated_at' => now()];
            if (Schema::hasColumn('bamboo_table_sessions', 'bill_lang')) {
                $sessUpd['bill_lang'] = $lang;
            }
            if ($paymentMethod !== null) {
                $sessUpd['payment_method'] = $paymentMethod;
            }
            if (count($sessUpd) > 1) {
                DB::table('bamboo_table_sessions')->where('id', $session->id)->update($sessUpd);
            }

            $jobId = $this->printService->queueCustomerReceiptJob((int) $session->id, $paperWidth, $lang);

            $receiptUrl = BambooPrintService::buildSignedPrintUrl('receipt', (int) $session->id, ['paper' => $paperWidth, 'lang' => $lang]);

            return response()->json([
                'ok' => true,
                'job_id' => $jobId,
                'bill_lang' => $lang,
                'bill_printed_at_hm' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i'),
                'payment_method' => $paymentMethod ?? self::normalizePosPaymentMethod($session->payment_method ?? null),
                'receipt_url' => $receiptUrl,
                'message' => 'Đã gửi lệnh in tạm tính tới máy in LAN (192.168.1.199)!',
            ]);
        }

        if ($action === 'delete_print_job') {
            $jobId = (int) $request->input('job_id');
            $job = DB::table('bamboo_print_jobs')->where('id', $jobId)->first();
            if ($job) {
                DB::table('bamboo_print_jobs')->where('id', $jobId)->delete();
                return response()->json([
                    'ok' => true,
                    'message' => "Đã xóa phiếu in #{$jobId} khỏi màn hình KDS!",
                ]);
            }
            return response()->json(['ok' => false, 'message' => 'Phiếu order không tồn tại hoặc đã bị xóa.'], 404);
        }

        if ($action === 'clear_print_jobs') {
            $mode = (string) $request->input('mode', 'test');
            $station = (string) $request->input('station', 'all');

            $query = DB::table('bamboo_print_jobs');
            if (in_array($station, ['kitchen', 'bar', 'cashier'], true)) {
                $query->where('station', $station);
            }

            if ($mode === 'test') {
                $query->where(function($q) {
                    $q->where('payload', 'LIKE', '%test%')
                      ->orWhere('payload', 'LIKE', '%Test%')
                      ->orWhere('payload', 'LIKE', '%demo%')
                      ->orWhere('payload', 'LIKE', '%Demo%')
                      ->orWhere('payload', 'LIKE', '%Alexander%')
                      ->orWhere('payload', 'LIKE', '%Dmitry%');
                });
            } elseif ($mode === 'printed') {
                $query->whereIn('status', ['printed', 'completed']);
            }

            $jobsToDel = $query->get();
            $deletedCount = 0;
            foreach ($jobsToDel as $j) {
                DB::table('bamboo_print_jobs')->where('id', $j->id)->delete();
                $deletedCount++;
            }

            return response()->json([
                'ok' => true,
                'deleted_count' => $deletedCount,
                'message' => "Đã dọn dẹp và xóa thành công {$deletedCount} phiếu order khỏi KDS!",
            ]);
        }

        if ($action === 'transfer_table') {
            $targetTableId = (int) $request->input('target_table_id');
            if (!$tableId || !$targetTableId || $tableId === $targetTableId) {
                return response()->json(['ok' => false, 'message' => 'Bàn đích không hợp lệ!'], 422);
            }

            $sourceSession = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();

            if (!$sourceSession) {
                return response()->json(['ok' => false, 'message' => 'Bàn hiện tại chưa có hóa đơn mở!'], 422);
            }

            $targetExisting = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $targetTableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();

            return DB::transaction(function () use ($tableId, $targetTableId, $sourceSession, $targetExisting) {
                if ($targetExisting) {
                    DB::table('orders')
                        ->where('table_session_id', $sourceSession->id)
                        ->update([
                            'dining_table_id' => $targetTableId,
                            'table_session_id' => $targetExisting->id,
                            'updated_at' => now(),
                        ]);

                    $newSub = (float) $targetExisting->subtotal + (float) $sourceSession->subtotal;
                    $newDisc = (float) $targetExisting->discount_amount + (float) $sourceSession->discount_amount;
                    DB::table('bamboo_table_sessions')->where('id', $targetExisting->id)->update([
                        'subtotal' => $newSub,
                        'discount_amount' => $newDisc,
                        'total_amount' => max(0, $newSub - $newDisc),
                        'total_rounds' => (int) $targetExisting->total_rounds + (int) $sourceSession->total_rounds,
                        'updated_at' => now(),
                    ]);

                    DB::table('bamboo_table_sessions')->where('id', $sourceSession->id)->delete();
                } else {
                    DB::table('bamboo_table_sessions')->where('id', $sourceSession->id)->update([
                        'dining_table_id' => $targetTableId,
                        'updated_at' => now(),
                    ]);
                    DB::table('orders')->where('table_session_id', $sourceSession->id)->update([
                        'dining_table_id' => $targetTableId,
                        'updated_at' => now(),
                    ]);
                }

                DB::table('dining_tables')->where('id', $tableId)->update([
                    'current_status' => 'available',
                    'updated_at' => now(),
                ]);
                DB::table('dining_tables')->where('id', $targetTableId)->update([
                    'current_status' => 'occupied',
                    'updated_at' => now(),
                ]);

                return response()->json([
                    'ok' => true,
                    'message' => $targetExisting
                        ? 'Đã gộp hóa đơn sang bàn đích thành công!'
                        : 'Đã chuyển bàn thành công!',
                ]);
            });
        }

        // SMART MERGE TABLES (Ghép 1 hoặc nhiều bàn vào bàn chính)
        if ($action === 'merge_tables') {
            $this->ensureAdvancedModulesSchema();
            $targetTableId = (int) $request->input('target_table_id');
            $sourceTableIds = (array) $request->input('source_table_ids', []);
            $sourceTableIds = array_map('intval', array_filter($sourceTableIds));

            if (!$targetTableId || empty($sourceTableIds)) {
                return response()->json(['ok' => false, 'message' => 'Vui lòng chọn bàn chính và ít nhất một bàn cần ghép!'], 422);
            }

            $sourceTableIds = array_values(array_diff($sourceTableIds, [$targetTableId]));
            if (empty($sourceTableIds)) {
                return response()->json(['ok' => false, 'message' => 'Bàn cần ghép không được trùng với bàn chính!'], 422);
            }

            return DB::transaction(function () use ($targetTableId, $sourceTableIds) {
                $targetTable = DB::table('dining_tables')->where('id', $targetTableId)->first();
                if (!$targetTable) {
                    return response()->json(['ok' => false, 'message' => 'Bàn chính không tồn tại!'], 404);
                }

                $targetSession = DB::table('bamboo_table_sessions')
                    ->where('dining_table_id', $targetTableId)
                    ->whereIn('status', ['open', 'billing'])
                    ->orderByDesc('id')
                    ->first();

                // If target table has no active session, look for the first source session to be promoted
                if (!$targetSession) {
                    $firstSrcSess = DB::table('bamboo_table_sessions')
                        ->whereIn('dining_table_id', $sourceTableIds)
                        ->whereIn('status', ['open', 'billing'])
                        ->first();
                    if ($firstSrcSess) {
                        DB::table('bamboo_table_sessions')->where('id', $firstSrcSess->id)->update([
                            'dining_table_id' => $targetTableId,
                            'updated_at' => now(),
                        ]);
                        DB::table('orders')->where('table_session_id', $firstSrcSess->id)->update([
                            'dining_table_id' => $targetTableId,
                            'updated_at' => now(),
                        ]);
                        $targetSession = DB::table('bamboo_table_sessions')->where('id', $firstSrcSess->id)->first();
                        $sourceTableIds = array_values(array_diff($sourceTableIds, [$firstSrcSess->dining_table_id]));
                    }
                }

                if (!$targetSession) {
                    return response()->json(['ok' => false, 'message' => 'Không tìm thấy hóa đơn mở nào để ghép!'], 422);
                }

                $mergedTableNames = [];
                $addedSubtotal = 0;
                $addedDiscount = 0;
                $addedGuests = 0;
                $addedRounds = 0;

                foreach ($sourceTableIds as $srcId) {
                    $srcTable = DB::table('dining_tables')->where('id', $srcId)->first();
                    $srcName = $srcTable ? $srcTable->name : "Bàn #{$srcId}";

                    $srcSess = DB::table('bamboo_table_sessions')
                        ->where('dining_table_id', $srcId)
                        ->whereIn('status', ['open', 'billing'])
                        ->orderByDesc('id')
                        ->first();

                    if ($srcSess) {
                        $mergedTableNames[] = $srcName;
                        $addedSubtotal += (float) $srcSess->subtotal;
                        $addedDiscount += (float) $srcSess->discount_amount;
                        $addedGuests += (int) $srcSess->guest_count;
                        $addedRounds += (int) $srcSess->total_rounds;

                        // Transfer orders to target session
                        DB::table('orders')->where('table_session_id', $srcSess->id)->update([
                            'table_session_id' => $targetSession->id,
                            'dining_table_id' => $targetTableId,
                            'updated_at' => now(),
                        ]);

                        // Mark source session merged
                        DB::table('bamboo_table_sessions')->where('id', $srcSess->id)->update([
                            'status' => 'merged',
                            'notes' => ($srcSess->notes ? $srcSess->notes . ' | ' : '') . "Đã ghép vào {$targetTable->name}",
                            'updated_at' => now(),
                        ]);
                    }

                    // Reset source table status to available
                    DB::table('dining_tables')->where('id', $srcId)->update([
                        'current_status' => 'available',
                        'updated_at' => now(),
                    ]);
                }

                $newSub = (float) $targetSession->subtotal + $addedSubtotal;
                $newDisc = (float) $targetSession->discount_amount + $addedDiscount;
                $newTotal = max(0, $newSub - $newDisc);
                $newGuests = (int) $targetSession->guest_count + $addedGuests;
                $newRounds = (int) $targetSession->total_rounds + $addedRounds;

                $mergeNote = !empty($mergedTableNames)
                    ? "Ghép từ các bàn: " . implode(', ', $mergedTableNames)
                    : "";
                $currentNotes = $targetSession->notes ? $targetSession->notes . ' | ' . $mergeNote : $mergeNote;

                DB::table('bamboo_table_sessions')->where('id', $targetSession->id)->update([
                    'subtotal' => $newSub,
                    'discount_amount' => $newDisc,
                    'total_amount' => $newTotal,
                    'guest_count' => $newGuests,
                    'total_rounds' => $newRounds,
                    'notes' => $currentNotes,
                    'updated_at' => now(),
                ]);

                DB::table('dining_tables')->where('id', $targetTableId)->update([
                    'current_status' => 'occupied',
                    'updated_at' => now(),
                ]);

                return response()->json([
                    'ok' => true,
                    'message' => "Đã ghép thành công " . count($mergedTableNames) . " bàn (" . implode(', ', $mergedTableNames) . ") vào {$targetTable->name}!",
                    'target_table_id' => $targetTableId,
                ]);
            });
        }

        // SMART SPLIT BILL: BY DISHES / ITEMS (Tách món sang bàn khác hoặc bill phụ tại chỗ)
        if ($action === 'split_bill_by_items') {
            $this->ensureAdvancedModulesSchema();
            $sourceTableId = (int) $request->input('source_table_id');
            $targetTableId = (int) $request->input('target_table_id', 0); // 0 = split into sub-bill at same table
            $splitItems = (array) $request->input('split_items', []); // [ ['menu_id' => 12, 'qty' => 1], ... ]

            if (!$sourceTableId || empty($splitItems)) {
                return response()->json(['ok' => false, 'message' => 'Vui lòng chọn bàn nguồn và các món cần tách!'], 422);
            }

            return DB::transaction(function () use ($sourceTableId, $targetTableId, $splitItems) {
                $srcTable = DB::table('dining_tables')->where('id', $sourceTableId)->first();
                $srcSess = DB::table('bamboo_table_sessions')
                    ->where('dining_table_id', $sourceTableId)
                    ->whereIn('status', ['open', 'billing'])
                    ->orderByDesc('id')
                    ->first();

                if (!$srcSess) {
                    return response()->json(['ok' => false, 'message' => 'Bàn hiện tại không có hóa đơn mở!'], 422);
                }

                // If targetTableId is 0 or same table, create a sub-bill session for this table
                if ($targetTableId === 0 || $targetTableId === $sourceTableId) {
                    $newSessionCode = $srcSess->session_code . '-B';
                    $newSessionId = DB::table('bamboo_table_sessions')->insertGetId([
                        'dining_table_id' => $sourceTableId,
                        'session_code' => $newSessionCode,
                        'opened_at' => now(),
                        'guest_count' => 1,
                        'total_rounds' => 1,
                        'subtotal' => 0,
                        'discount_amount' => 0,
                        'total_amount' => 0,
                        'status' => 'open',
                        'notes' => "Hóa đơn tách từ bill {$srcSess->session_code}",
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $targetSession = DB::table('bamboo_table_sessions')->where('id', $newSessionId)->first();
                    $destTableId = $sourceTableId;
                } else {
                    $destTableId = $targetTableId;
                    $targetSession = DB::table('bamboo_table_sessions')
                        ->where('dining_table_id', $targetTableId)
                        ->whereIn('status', ['open', 'billing'])
                        ->orderByDesc('id')
                        ->first();
                    if (!$targetSession) {
                        $sessCode = 'TB-' . str_pad((string)$targetTableId, 2, '0', STR_PAD_LEFT) . '-' . date('ymd-His');
                        $newSessionId = DB::table('bamboo_table_sessions')->insertGetId([
                            'dining_table_id' => $targetTableId,
                            'session_code' => $sessCode,
                            'opened_at' => now(),
                            'guest_count' => 2,
                            'total_rounds' => 1,
                            'subtotal' => 0,
                            'discount_amount' => 0,
                            'total_amount' => 0,
                            'status' => 'open',
                            'notes' => "Mở từ tách món {$srcTable->name}",
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $targetSession = DB::table('bamboo_table_sessions')->where('id', $newSessionId)->first();
                        DB::table('dining_tables')->where('id', $targetTableId)->update([
                            'current_status' => 'occupied',
                            'updated_at' => now(),
                        ]);
                    }
                }

                // Create a container order for the new session
                $newOrderId = DB::table('orders')->insertGetId([
                    'table_session_id' => $targetSession->id,
                    'dining_table_id' => $destTableId,
                    'customer_id' => null,
                    'first_name' => 'Tách Bill',
                    'last_name' => '',
                    'email' => 'pos@bamboorestaurant.vn',
                    'telephone' => '',
                    'order_type' => 'dine-in',
                    'order_total' => 0,
                    'order_time_is_asap' => 1,
                    'round_number' => 1,
                    'status_id' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Find orders of source session
                $srcOrderIds = DB::table('orders')->where('table_session_id', $srcSess->id)->pluck('order_id')->all();

                $splitTotal = 0;
                foreach ($splitItems as $item) {
                    $mId = (int) ($item['menu_id'] ?? 0);
                    $qtyToSplit = (int) ($item['qty'] ?? 0);
                    if ($mId <= 0 || $qtyToSplit <= 0) continue;

                    $omRows = DB::table('order_menus')
                        ->whereIn('order_id', $srcOrderIds)
                        ->where('menu_id', $mId)
                        ->get();

                    $remainingToSplit = $qtyToSplit;
                    $itemPrice = 0;
                    $itemName = '';
                    $itemComment = '';

                    foreach ($omRows as $row) {
                        if ($remainingToSplit <= 0) break;
                        $itemPrice = (float) $row->price;
                        $itemName = $row->name;
                        $itemComment = $row->comment ?? '';

                        $avail = (int) $row->quantity;
                        if ($avail <= $remainingToSplit) {
                            $remainingToSplit -= $avail;
                            DB::table('order_menus')->where('order_menu_id', $row->order_menu_id)->delete();
                        } else {
                            $newQty = $avail - $remainingToSplit;
                            $newSub = $newQty * $itemPrice;
                            DB::table('order_menus')->where('order_menu_id', $row->order_menu_id)->update([
                                'quantity' => $newQty,
                                'subtotal' => $newSub,
                            ]);
                            $remainingToSplit = 0;
                        }
                    }

                    $subThis = $qtyToSplit * $itemPrice;
                    $splitTotal += $subThis;

                    DB::table('order_menus')->insert([
                        'order_id' => $newOrderId,
                        'menu_id' => $mId,
                        'name' => $itemName ?: "Món #{$mId}",
                        'quantity' => $qtyToSplit,
                        'price' => $itemPrice,
                        'subtotal' => $subThis,
                        'comment' => $itemComment,
                    ]);
                }

                DB::table('orders')->where('order_id', $newOrderId)->update(['order_total' => $splitTotal]);

                // Recalculate Target Session subtotal
                $destOrders = DB::table('orders')->where('table_session_id', $targetSession->id)->pluck('order_id')->all();
                $destSubtotal = (float) DB::table('order_menus')->whereIn('order_id', $destOrders)->sum('subtotal');
                DB::table('bamboo_table_sessions')->where('id', $targetSession->id)->update([
                    'subtotal' => $destSubtotal,
                    'total_amount' => max(0, $destSubtotal - (float)$targetSession->discount_amount),
                    'updated_at' => now(),
                ]);

                // Recalculate Source Session subtotal
                $srcRemainingOrders = DB::table('orders')->where('table_session_id', $srcSess->id)->pluck('order_id')->all();
                $srcSubtotal = (float) DB::table('order_menus')->whereIn('order_id', $srcRemainingOrders)->sum('subtotal');
                DB::table('bamboo_table_sessions')->where('id', $srcSess->id)->update([
                    'subtotal' => $srcSubtotal,
                    'total_amount' => max(0, $srcSubtotal - (float)$srcSess->discount_amount),
                    'updated_at' => now(),
                ]);

                return response()->json([
                    'ok' => true,
                    'message' => "Đã tách món thành công! Hóa đơn mới: " . number_format($splitTotal, 0, ',', '.') . " ₫ (Hóa đơn gốc còn lại: " . number_format($srcSubtotal, 0, ',', '.') . " ₫)",
                    'new_session_id' => $targetSession->id,
                    'new_session_code' => $targetSession->session_code ?? '',
                ]);
            });
        }

        // SMART SPLIT BILL: EQUAL DIVISION (Chia đều hóa đơn theo số người)
        if ($action === 'split_bill_equally') {
            $this->ensureAdvancedModulesSchema();
            $splitCount = max(2, min(20, (int) $request->input('split_count', 2)));
            $session = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();

            if (!$session) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy hóa đơn mở!'], 422);
            }

            $cms = $this->getCmsSettings();
            $table = DB::table('dining_tables')->where('id', $tableId)->first();
            $tableCode = $table ? $table->table_code : "ban-{$tableId}";

            $totalAmount = (float) $session->total_amount;
            $baseAmount = floor($totalAmount / $splitCount);
            $remainder = $totalAmount - ($baseAmount * $splitCount);

            $parts = [];
            for ($i = 1; $i <= $splitCount; $i++) {
                $partAmount = ($i === $splitCount) ? ($baseAmount + $remainder) : $baseAmount;
                $memo = 'BAMBOO ' . strtoupper(str_replace('-', ' ', (string) $tableCode)) . " P{$i}";
                $qrUrl = BambooPrintService::generateVietQrUrl($partAmount, $memo, $cms);

                $parts[] = [
                    'part_number' => $i,
                    'amount' => $partAmount,
                    'formatted_amount' => number_format($partAmount, 0, ',', '.') . ' ₫',
                    'vietqr_url' => $qrUrl,
                    'memo' => $memo,
                    'is_paid' => false,
                    'paid_method' => null,
                ];
            }

            $splitPayload = [
                'type' => 'equal',
                'split_count' => $splitCount,
                'total_amount' => $totalAmount,
                'parts' => $parts,
                'created_at' => now()->toDateTimeString(),
            ];

            DB::table('bamboo_table_sessions')->where('id', $session->id)->update([
                'split_data' => json_encode($splitPayload),
                'updated_at' => now(),
            ]);

            return response()->json([
                'ok' => true,
                'message' => "Đã tạo bảng chia đều cho {$splitCount} khách ({$parts[0]['formatted_amount']} / người)!",
                'split_data' => $splitPayload,
            ]);
        }

        if ($action === 'mark_split_part_paid') {
            $partNumber = (int) $request->input('part_number', 1);
            $paymentMethod = (string) $request->input('payment_method', 'cash'); // cash, bank, card

            $session = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();

            if (!$session || !$session->split_data) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy dữ liệu chia bill!'], 422);
            }

            $splitData = json_decode((string) $session->split_data, true);
            $allPaid = true;
            if (isset($splitData['parts']) && is_array($splitData['parts'])) {
                foreach ($splitData['parts'] as &$p) {
                    if ((int)$p['part_number'] === $partNumber) {
                        $p['is_paid'] = true;
                        $p['paid_method'] = $paymentMethod;
                        $p['paid_at'] = now()->toDateTimeString();
                    }
                    if (empty($p['is_paid'])) {
                        $allPaid = false;
                    }
                }
            }

            DB::table('bamboo_table_sessions')->where('id', $session->id)->update([
                'split_data' => json_encode($splitData),
                'updated_at' => now(),
            ]);

            return response()->json([
                'ok' => true,
                'all_parts_paid' => $allPaid,
                'message' => "Đã ghi nhận thanh toán Phần {$partNumber} ({$paymentMethod})!" . ($allPaid ? ' 🎉 Tất cả các phần đã thanh toán đủ!' : ''),
                'split_data' => $splitData,
            ]);
        }

        if ($action === 'apply_discount') {
            $session = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();

            if (!$session) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy phiên bàn!'], 422);
            }

            $discountType = $request->input('discount_type', 'amount');
            $discountValue = max(0, (float) $request->input('discount_value', 0));
            $subtotal = (float) $session->subtotal;

            $discountAmount = $discountType === 'percent'
                ? round($subtotal * min(100, $discountValue) / 100)
                : min($subtotal, $discountValue);

            $totalAmount = max(0, $subtotal - $discountAmount);

            DB::table('bamboo_table_sessions')->where('id', $session->id)->update([
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'updated_at' => now(),
            ]);

            return response()->json([
                'ok' => true,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
            ]);
        }

        // HỦY MÓN ĐÃ GỬI BẾP/BAR (BẮN PHIẾU BÁO HỦY GẠCH NGANG & TRỪ TIỀN)
        if (in_array($action, ['cancel_item', 'remove_item'], true)) {
            $orderMenuId = (int) $request->input('order_menu_id');
            $cancelReason = trim((string) ($request->input('cancel_reason') ?: $request->input('reason', 'Khách đổi ý')));
            $cancelledBy = $this->resolveActingStaffName($request, 'Nhân viên phục vụ');
            $cancelQty = max(0, (int) ($request->input('cancel_qty') ?: $request->input('qty', 0)));

            $item = DB::table('order_menus')->where('order_menu_id', $orderMenuId)->first();
            if (!$item) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy món cần hủy!'], 404);
            }

            $order = DB::table('orders')->where('order_id', $item->order_id)->first();
            $sess = $order && $order->table_session_id
                ? DB::table('bamboo_table_sessions')->where('id', $order->table_session_id)->first()
                : null;
            $table = $order && $order->dining_table_id
                ? DB::table('dining_tables')->where('id', $order->dining_table_id)->first()
                : ($tableId ? DB::table('dining_tables')->where('id', $tableId)->first() : null);

            $tableName = $table ? $table->name : "Bàn {$tableId}";
            $zoneName = $table ? $table->zone_name : "";

            // Xác định trạm chế biến của món (Bếp / Bar / Dịch vụ 'none')
            $menuRowForStation = $item->menu_id > 0
                ? DB::table('menus')->where('menu_id', $item->menu_id)->first()
                : null;
            $catRowForStation = $item->menu_id > 0
                ? DB::table('menu_categories')
                    ->join('categories', 'menu_categories.category_id', '=', 'categories.category_id')
                    ->where('menu_categories.menu_id', $item->menu_id)
                    ->select('categories.printer_station')
                    ->first()
                : null;
            $station = BambooPrintService::resolvePrinterStation($menuRowForStation, $catRowForStation, $item);

            $unitPrice = (float) $item->price;

            // Find all active (uncancelled) rows for this dish in the current table session
            $sessOrderIds = $sess
                ? DB::table('orders')->where('table_session_id', $sess->id)->pluck('order_id')->all()
                : [$item->order_id];

            $dishQuery = DB::table('order_menus')
                ->whereIn('order_id', $sessOrderIds)
                ->where(function ($q) {
                    $q->whereNull('is_cancelled')->orWhere('is_cancelled', 0);
                });

            if ((int)$item->menu_id > 0) {
                $dishQuery->where('menu_id', $item->menu_id);
            } else {
                $dishQuery->where('name', $item->name);
            }

            $activeRows = $dishQuery->orderByDesc('order_menu_id')->get();
            $totalActiveQty = (int) $activeRows->sum('quantity');

            $printedOrderIds = BambooPrintService::ticketedOrderIds($sessOrderIds);

            $toCancel = ($cancelQty > 0) ? min($cancelQty, $totalActiveQty) : $totalActiveQty;
            $qtyCancelled = $toCancel;
            $remainingToCancel = $toCancel;
            $printedQtyCancelled = 0;
            $amountCancelled = $qtyCancelled * $unitPrice;

            foreach ($activeRows as $row) {
                if ($remainingToCancel <= 0) break;
                $rowQty = (int) $row->quantity;
                $take = min($remainingToCancel, $rowQty);
                if (isset($printedOrderIds[(int) $row->order_id])) {
                    $printedQtyCancelled += $take;
                }
                if ($remainingToCancel >= $rowQty) {
                    // Fully cancel this row (no updated_at column in order_menus)
                    DB::table('order_menus')->where('order_menu_id', $row->order_menu_id)->update([
                        'is_cancelled' => 1,
                        'cancel_reason' => $cancelReason,
                        'cancelled_at' => now(),
                        'cancelled_by' => $cancelledBy,
                        'subtotal' => 0,
                    ]);
                    $remainingToCancel -= $rowQty;
                } else {
                    // Partially cancel this row
                    $newQty = $rowQty - $remainingToCancel;
                    $newSub = $newQty * $unitPrice;
                    DB::table('order_menus')->where('order_menu_id', $row->order_menu_id)->update([
                        'quantity' => $newQty,
                        'subtotal' => $newSub,
                    ]);
                    $remainingToCancel = 0;
                }
            }

            // Ghi nhật ký vào bảng bamboo_void_logs phục vụ kiểm toán
            try {
                DB::table('bamboo_void_logs')->insert([
                    'order_id' => $item->order_id,
                    'table_session_id' => $sess?->id,
                    'dining_table_id' => $table?->id,
                    'table_name' => $tableName,
                    'menu_id' => $item->menu_id,
                    'item_name' => $item->name,
                    'qty_cancelled' => $qtyCancelled,
                    'unit_price' => $unitPrice,
                    'amount_cancelled' => $amountCancelled,
                    'printer_station' => $station,
                    'cancel_reason' => $cancelReason,
                    'cancelled_by' => $cancelledBy,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (\Throwable $e) {}

            // Cập nhật lại số tiền trên hóa đơn bàn
            if ($sess) {
                $sessOrders = DB::table('orders')->where('table_session_id', $sess->id)->pluck('order_id');
                $newSubtotal = (float) DB::table('order_menus')
                    ->whereIn('order_id', $sessOrders)
                    ->where('is_cancelled', 0)
                    ->sum('subtotal');
                $disc = (float) $sess->discount_amount;

                DB::table('bamboo_table_sessions')->where('id', $sess->id)->update([
                    'subtotal' => $newSubtotal,
                    'total_amount' => max(0, $newSubtotal - $disc),
                    'updated_at' => now(),
                ]);
            }

            // PHÁT LỆNH IN PHIẾU BÁO HỦY MÓN TỨC THÌ TỚI MÁY IN BẾP / BAR (Dịch vụ 'none' hoặc lượt không in phiếu thì không in)
            if (BambooPrintService::isNonPrintableStation($station) || $printedQtyCancelled <= 0) {
                $voidJobId = null;
            } else {
                $voidJobId = $this->printService->queueVoidStationTicketJob(
                    diningTableId: (int) ($table?->id ?? $tableId),
                    tableName: $tableName,
                    zoneName: $zoneName,
                    itemName: $item->name,
                    qtyCancelled: $printedQtyCancelled,
                    unitPrice: $unitPrice,
                    station: $station,
                    reason: $cancelReason,
                    cancelledBy: $cancelledBy,
                    orderId: $item->order_id
                );
            }

            return response()->json([
                'ok' => true,
                'void_job_id' => $voidJobId,
                'print_url' => $voidJobId ? \App\Services\Bamboo\BambooPrintService::buildSignedPrintUrl('job', (int) $voidJobId, [
                    'paper' => '80mm',
                    'autoprint' => 1,
                ]) : null,
                'item_name' => $item->name,
                'qty_cancelled' => $qtyCancelled,
                'station' => $station,
                'message' => $voidJobId
                    ? "Đã hủy {$qtyCancelled}x '{$item->name}' và bắn phiếu báo hủy về " . ($station === 'bar' ? 'Quầy Bar' : 'Bếp Nóng') . "!"
                    : "Đã hủy {$qtyCancelled}x '{$item->name}' (không in phiếu báo hủy)!",
            ]);
        }

        // THÊM MÓN NGOÀI MENU / MÓN TÙY BIẾN (CUSTOM OPEN ITEM)
        if ($action === 'add_custom_item') {
            $customName = trim((string) $request->input('name', 'Món theo yêu cầu'));
            $customPrice = max(0, (float) $request->input('price', 0));
            $customQty = max(1, (int) $request->input('qty', 1));
            $rawStation = strtolower(trim((string) ($request->input('station') ?: $request->input('printer_station', ''))));
            $stationManual = $request->boolean('station_manual');
            if ($rawStation !== '' && BambooPrintService::isNonPrintableStation($rawStation)) {
                $station = 'none';
            } elseif (BambooPrintService::isServiceKeywordMatch($customName) && $rawStation !== 'bar' && !$stationManual) {
                $station = 'none';
            } else {
                $station = in_array($rawStation, ['bar', 'kitchen'], true) ? $rawStation : 'kitchen';
            }
            $note = trim((string) $request->input('note', ''));
            $staffName = trim((string) ($request->input('staff_name') ?: 'Nhân viên phục vụ'));

            $table = DB::table('dining_tables')->where('id', $tableId)->first();
            if (!$table) {
                return response()->json(['ok' => false, 'message' => 'Bàn không tồn tại!'], 404);
            }

            $session = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();

            if (!$session) {
                $sessId = DB::table('bamboo_table_sessions')->insertGetId([
                    'dining_table_id' => $tableId,
                    'session_code' => 'SS-' . date('ymd') . '-T' . str_pad((string)$tableId, 2, '0', STR_PAD_LEFT) . '-' . substr(uniqid(), -4),
                    'status' => 'open',
                    'guest_count' => 2,
                    'opened_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $session = DB::table('bamboo_table_sessions')->where('id', $sessId)->first();
                DB::table('dining_tables')->where('id', $tableId)->update(['current_status' => 'occupied', 'updated_at' => now()]);
            }

            $order = DB::table('orders')->where('table_session_id', $session->id)->orderByDesc('order_id')->first();
            $shouldCustomPrint = $request->has('print_ticket') ? $request->boolean('print_ticket') : true;

            // A round is either printed or not. A kitchen / bar item that differs from the last round gets its own round,
            // otherwise its ticket would hide the "Không in phiếu" label of dishes the kitchen never received.
            $startNewRound = false;
            if ($order && !BambooPrintService::isNonPrintableStation($station)) {
                $roundHasPrintable = DB::table('order_menus')
                    ->where('order_id', $order->order_id)
                    ->where(function ($q): void {
                        $q->whereNull('is_cancelled')->orWhere('is_cancelled', 0);
                    })
                    ->get()
                    ->contains(fn ($row) => !BambooPrintService::isNonPrintableStation($row->printer_station ?? 'kitchen')
                        && !BambooPrintService::isServiceKeywordMatch((string) $row->name));
                $roundHasTicket = isset(BambooPrintService::ticketedOrderIds([(int) $order->order_id])[(int) $order->order_id]);
                $startNewRound = ($roundHasPrintable || $roundHasTicket) && $roundHasTicket !== $shouldCustomPrint;
            }

            $customRound = (int) ($order?->round_number ?? 1);
            if ($startNewRound) {
                $customRound = 1 + (int) DB::table('orders')->where('table_session_id', $session->id)->max('round_number');
                DB::table('bamboo_table_sessions')->where('id', $session->id)->update(['total_rounds' => $customRound]);
            }

            $orderId = ($order && !$startNewRound) ? $order->order_id : null;
            if (!$orderId) {
                $customOrder = [
                    'table_session_id' => $session->id,
                    'dining_table_id' => $tableId,
                    'order_date' => now()->toDateString(),
                    'order_time' => now()->toTimeString(),
                    'round_number' => $customRound,
                    'order_type' => 'dine_in',
                    'order_total' => 0,
                    'status_id' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('orders', 'order_source')) {
                    $customOrder['order_source'] = 'pos';
                }
                $orderId = DB::table('orders')->insertGetId($customOrder);
            }

            $subtotal = $customPrice * $customQty;
            $orderMenuId = DB::table('order_menus')->insertGetId([
                'order_id' => $orderId,
                'menu_id' => 0,
                'name' => $customName,
                'quantity' => $customQty,
                'price' => $customPrice,
                'subtotal' => $subtotal,
                'comment' => $note ?: null,
                'is_custom' => 1,
                'printer_station' => $station,
            ]);

            $allOrderIds = DB::table('orders')->where('table_session_id', $session->id)->pluck('order_id');
            $newSubtotal = (float) DB::table('order_menus')
                ->whereIn('order_id', $allOrderIds)
                ->where('is_cancelled', 0)
                ->sum('subtotal');
            $discount = (float) ($session->discount_amount ?? 0);

            DB::table('bamboo_table_sessions')->where('id', $session->id)->update([
                'subtotal' => $newSubtotal,
                'total_amount' => max(0, $newSubtotal - $discount),
                'updated_at' => now(),
            ]);

            if (BambooPrintService::isNonPrintableStation($station) || !$shouldCustomPrint) {
                $customMsg = BambooPrintService::isNonPrintableStation($station)
                    ? "Đã thêm dịch vụ '{$customName}' vào {$table->name} (không in bếp/bar)!"
                    : "Đã thêm '{$customName}' vào {$table->name}, không in phiếu";
                return response()->json([
                    'ok' => true,
                    'order_menu_id' => $orderMenuId,
                    'print_job_id' => null,
                    'station' => $station,
                    'message' => $customMsg,
                ]);
            }

            // Phát lệnh in phiếu Order ngay tới Bếp / Bar
            $printer = $this->printService->getStationPrinter($station);
            $paperWidth = $printer->paper_width ?? '80mm';
            $pTarget = !empty($printer?->ip_address)
                ? ($printer->ip_address . ':' . ($printer->port ?: 9100))
                : '192.168.1.199:9100';

            $jobPayload = [
                'title' => $station === 'bar' ? 'PHIẾU QUẦY BAR (BAR TICKET)' : 'PHIẾU BẾP NÓNG (KITCHEN TICKET)',
                'station_label' => $station === 'bar' ? 'QUẦY PHA CHẾ & ĐỒ UỐNG (BAR)' : 'BẾP NÓNG CHẾ BIẾN',
                'printer_name' => $printer->name ?? ($station === 'bar' ? 'Máy in Quầy Bar' : 'Máy in Bếp Nóng'),
                'printer_target' => $pTarget,
                'copies' => max(1, (int)($printer->copies ?? 1)),
                'order_id' => $orderId,
                'table_id' => $tableId,
                'table_name' => $table->name,
                'zone_name' => $table->zone_name,
                'round_number' => $customRound,
                'order_note' => $note,
                'items' => [
                    [
                        'name_vi' => '[MÓN THEO YÊU CẦU] ' . $customName,
                        'name' => '[MÓN THEO YÊU CẦU] ' . $customName,
                        'qty' => $customQty,
                        'price' => $customPrice,
                        'subtotal' => $subtotal,
                        'note' => $note,
                    ]
                ],
                'created_at_display' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y'),
            ];

            $printJobId = $this->printService->createPrintJob(
                orderId: $orderId,
                diningTableId: $tableId,
                station: $station,
                paperWidth: $paperWidth,
                payload: $jobPayload,
                connectionType: $printer->connection_type ?? 'lan',
                printerTarget: $pTarget,
                printerId: $printer?->id ? (int) $printer->id : null,
                printerName: $printer?->name ?? 'Máy in Bếp',
                copies: (int)($printer->copies ?? 1),
                jobType: 'station_ticket'
            );

            return response()->json([
                'ok' => true,
                'order_menu_id' => $orderMenuId,
                'print_job_id' => $printJobId,
                'message' => "Đã thêm món '{$customName}' vào {$table->name} và bắn lệnh in {$station}!",
            ]);
        }

        if ($action === 'checkout') {
            $session = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();

            if (!$session) {
                return response()->json(['ok' => false, 'message' => 'Bàn này không có hóa đơn chờ thanh toán!'], 422);
            }

            $rawPayment = $request->input('payment_method');
            $paymentMethod = self::normalizePosPaymentMethod($rawPayment !== null ? (string) $rawPayment : null);
            if ($paymentMethod === null) {
                Log::warning('POS checkout missing payment_method; falling back', [
                    'session_id' => $session->id,
                    'table_id' => $tableId,
                    'session_payment_method' => $session->payment_method ?? null,
                ]);
                $paymentMethod = self::normalizePosPaymentMethod($session->payment_method ?? null) ?? 'cod';
            }
            $cashReceived = (float) ($request->input('cash_received') ?: $session->total_amount);
            $changeDue = max(0, $cashReceived - (float) $session->total_amount);
            $paperWidth = $request->input('paper_width', '80mm');
            $validLangs = ['vi', 'en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh'];
            $rawLang = strtolower(trim((string) ($request->input('lang') ?? '')));
            $receiptLang = in_array($rawLang, $validLangs, true) ? $rawLang : self::resolveSessionBillLang($session);

            $checkoutUpdate = [
                'status' => 'closed',
                'payment_method' => $paymentMethod,
                'payment_status' => 'paid',
                'cash_received' => $cashReceived,
                'change_due' => $changeDue,
                'closed_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('bamboo_table_sessions', 'bill_lang')) {
                $checkoutUpdate['bill_lang'] = $receiptLang;
            }
            DB::table('bamboo_table_sessions')->where('id', $session->id)->update($checkoutUpdate);

            $orderUpdateData = [
                'payment' => $paymentMethod,
                'status_id' => 5,
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('orders', 'pos_status')) {
                $orderUpdateData['pos_status'] = 'completed';
            }
            DB::table('orders')->where('table_session_id', $session->id)->update($orderUpdateData);

            DB::table('dining_tables')->where('id', $tableId)->update([
                'current_status' => 'cleaning',
                'updated_at' => now(),
            ]);

            DB::table('bamboo_table_sessions')->where('id', $session->id)->update([
                'cleaning_started_at' => now(),
            ]);

            DB::table('bamboo_service_calls')
                ->where('dining_table_id', $tableId)
                ->where('status', 'pending')
                ->update(['status' => 'completed', 'resolved_at' => now(), 'updated_at' => now()]);

            // Auto-complete any reservation associated with this table for today or earlier
            if (Schema::hasTable('bamboo_reservations')) {
                DB::table('bamboo_reservations')
                    ->where('assigned_table_id', $tableId)
                    ->whereIn('status', ['pending', 'confirmed', 'seated'])
                    ->where('reservation_date', '<=', now()->timezone('Asia/Ho_Chi_Minh')->toDateString())
                    ->update([
                        'status' => 'completed',
                        'updated_at' => now(),
                    ]);
            }

            $printReceipt = $request->has('print_receipt') ? $request->boolean('print_receipt') : true;
            $receiptJobId = $printReceipt
                ? $this->printService->queueCustomerReceiptJob((int) $session->id, $paperWidth, $receiptLang)
                : null;

            return response()->json([
                'ok' => true,
                'session_id' => $session->id,
                'receipt_job_id' => $receiptJobId,
                'receipt_url' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $session->id, ['paper' => $paperWidth, 'lang' => $receiptLang]),
                'message' => 'Đã thanh toán thành công! Bàn chuyển sang trạng thái [Đang Dọn Dẹp].',
            ]);
        }

        // HỦY / ĐÓNG BÀN ĐANG MỞ (DO NHẬP SAI, LỖI, KHÁCH ĐỔI Ý...)
        if (in_array($action, ['cancel_table', 'void_table', 'close_error_table'], true)) {
            $table = DB::table('dining_tables')->where('id', $tableId)->first();
            if (!$table) {
                return response()->json(['ok' => false, 'message' => 'Bàn không tồn tại!'], 404);
            }

            $session = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->orderByDesc('id')
                ->first();

            if (!$session) {
                return response()->json(['ok' => false, 'message' => 'Bàn này hiện không có phiên mở để hủy!'], 422);
            }

            $reason = trim((string) ($request->input('reason') ?: 'Nhân viên nhập sai / khách hủy bàn'));
            $staffName = $this->resolveActingStaffName($request, 'Nhân viên');

            return DB::transaction(function () use ($table, $tableId, $session, $reason, $staffName) {
                $orderIds = DB::table('orders')->where('table_session_id', $session->id)->pluck('order_id')->all();

                if (!empty($orderIds)) {
                    // Mark all active items cancelled
                    DB::table('order_menus')
                        ->whereIn('order_id', $orderIds)
                        ->where(function ($q) {
                            $q->whereNull('is_cancelled')->orWhere('is_cancelled', 0);
                        })
                        ->update([
                            'is_cancelled' => 1,
                            'cancel_reason' => $reason,
                            'cancelled_at' => now(),
                            'cancelled_by' => $staffName,
                            'subtotal' => 0,
                        ]);

                    // Cancel orders
                    DB::table('orders')->whereIn('order_id', $orderIds)->update([
                        'status_id' => 7, // Canceled
                        'updated_at' => now(),
                    ]);
                }

                // Close session as cancelled
                DB::table('bamboo_table_sessions')->where('id', $session->id)->update([
                    'status' => 'cancelled',
                    'notes' => ($session->notes ? $session->notes . ' | ' : '') . "ĐÃ HỦY BÀN: {$reason} (bởi {$staffName})",
                    'closed_at' => now(),
                    'updated_at' => now(),
                ]);

                // Reset table status to available
                DB::table('dining_tables')->where('id', $tableId)->update([
                    'current_status' => 'available',
                    'updated_at' => now(),
                ]);

                // Clean up service calls and pending print jobs for this table
                DB::table('bamboo_service_calls')
                    ->where('dining_table_id', $tableId)
                    ->where('status', 'pending')
                    ->update(['status' => 'completed', 'resolved_at' => now(), 'updated_at' => now()]);

                DB::table('bamboo_print_jobs')
                    ->where('dining_table_id', $tableId)
                    ->where('status', 'pending')
                    ->update(['status' => 'completed', 'updated_at' => now()]);

                try {
                    DB::table('bamboo_void_logs')->insert([
                        'table_session_id' => $session->id,
                        'dining_table_id' => $tableId,
                        'table_name' => $table->name,
                        'item_name' => "[TOÀN BỘ BÀN] " . $table->name,
                        'qty_cancelled' => 1,
                        'unit_price' => (float) $session->total_amount,
                        'amount_cancelled' => (float) $session->total_amount,
                        'printer_station' => 'kitchen',
                        'cancel_reason' => $reason,
                        'cancelled_by' => $staffName,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (\Throwable $e) {}

                return response()->json([
                    'ok' => true,
                    'message' => "Đã hủy bàn {$table->name} thành công. Bàn đã chuyển về trạng thái Trống!",
                    'table_id' => $tableId,
                    'status' => 'available',
                ]);
            });
        }

        // HẠNG MỤC 4: BÁO DỌN XONG BÀN (TABLE CLEANED -> AVAILABLE)
        if ($action === 'mark_table_cleaned') {
            DB::table('dining_tables')->where('id', $tableId)->update([
                'current_status' => 'available',
                'updated_at' => now(),
            ]);

            DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereNotNull('cleaning_started_at')
                ->update(['cleaning_started_at' => null]);

            $table = DB::table('dining_tables')->where('id', $tableId)->first();
            $tableName = $table ? $table->name : "Bàn {$tableId}";

            // Kiểm tra xem có khách nào đang trong danh sách chờ bàn không (Waitlist)
            $suggestedGuest = null;
            if (Schema::hasTable('bamboo_waitlist')) {
                $suggestedGuest = DB::table('bamboo_waitlist')
                    ->where('status', 'waiting')
                    ->orderBy('created_at')
                    ->first();
            }

            return response()->json([
                'ok' => true,
                'table_id' => $tableId,
                'status' => 'available',
                'suggested_guest' => $suggestedGuest,
                'message' => "{$tableName} đã được dọn sạch sẽ và sẵn sàng đón khách mới!",
            ]);
        }

        // HẠNG MỤC 4: CHUYỂN BÀN THỦ CÔNG SANG TRẠNG THÁI DỌN DẸP
        if ($action === 'set_table_cleaning') {
            DB::table('dining_tables')->where('id', $tableId)->update([
                'current_status' => 'cleaning',
                'updated_at' => now(),
            ]);

            $lastSess = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->orderByDesc('id')
                ->first();
            if ($lastSess) {
                DB::table('bamboo_table_sessions')->where('id', $lastSess->id)->update([
                    'cleaning_started_at' => now(),
                ]);
            }

            $table = DB::table('dining_tables')->where('id', $tableId)->first();
            return response()->json([
                'ok' => true,
                'table_id' => $tableId,
                'status' => 'cleaning',
                'message' => "{$table?->name} đã chuyển sang trạng thái Đang Dọn Dẹp.",
            ]);
        }

        // HẠNG MỤC 1: BÁO HẾT MÓN / CÒN MÓN NHANH
        if ($action === 'toggle_dish_sold_out') {
            $this->ensureAdvancedModulesSchema();
            $menuId = (int) $request->input('menu_id');
            $menu = DB::table('menus')->where('menu_id', $menuId)->first();
            if (!$menu) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy món ăn!'], 404);
            }

            $isSoldOut = (int) $request->input('is_sold_out', $menu->is_sold_out ? 0 : 1);
            $updSoldOut = [
                'is_sold_out' => $isSoldOut,
                'updated_at' => now(),
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('menus', 'sold_out_at')) {
                $updSoldOut['sold_out_at'] = $isSoldOut ? now() : null;
            }
            DB::table('menus')->where('menu_id', $menuId)->update($updSoldOut);

            $dishName = $menu->menu_name_vi ?: $menu->menu_name;
            $statusLabel = $isSoldOut ? 'Tạm Hết Món' : 'Còn Món (Đang Bán)';

            return response()->json([
                'ok' => true,
                'menu_id' => $menuId,
                'is_sold_out' => $isSoldOut,
                'message' => "Món \"{$dishName}\" đã được cập nhật: {$statusLabel}!",
            ]);
        }

        // HẠNG MỤC 4: THÊM KHÁCH CHỜ BÀN (WAITLIST)
        if ($action === 'add_waitlist') {
            $this->ensureAdvancedModulesSchema();
            $name = trim((string) $request->input('customer_name', ''));
            $phone = trim((string) ($request->input('phone') ?: $request->input('customer_phone') ?: ''));
            $guestCount = max(1, (int) $request->input('guest_count', 2));
            $zone = (string) $request->input('preferred_zone', 'any');
            $notes = trim((string) $request->input('notes', ''));

            if ($name === '') {
                return response()->json(['ok' => false, 'message' => 'Vui lòng nhập tên khách chờ!'], 422);
            }

            $waitlistId = DB::table('bamboo_waitlist')->insertGetId([
                'customer_name' => $name,
                'phone' => $phone,
                'guest_count' => $guestCount,
                'preferred_zone' => $zone,
                'notes' => $notes ?: null,
                'status' => 'waiting',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'ok' => true,
                'waitlist_id' => $waitlistId,
                'message' => "Đã ghi nhận khách chờ \"{$name}\" ({$guestCount} người) vào danh sách chờ bàn!",
            ]);
        }

        // HẠNG MỤC 4: XẾP BÀN CHO KHÁCH CHỜ (SEAT WAITLIST)
        if ($action === 'seat_waitlist') {
            $waitlistId = (int) $request->input('waitlist_id');
            $targetTableId = (int) $request->input('table_id');

            $wait = DB::table('bamboo_waitlist')->where('id', $waitlistId)->first();
            if (!$wait) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy thông tin khách chờ!'], 404);
            }

            $table = DB::table('dining_tables')->where('id', $targetTableId)->first();
            if (!$table) {
                return response()->json(['ok' => false, 'message' => 'Bàn không tồn tại!'], 404);
            }

            DB::table('bamboo_waitlist')->where('id', $waitlistId)->update([
                'status' => 'seated',
                'seated_table_id' => $targetTableId,
                'updated_at' => now(),
            ]);

            // Mở session mới cho bàn nếu chưa có
            $existingSession = DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $targetTableId)
                ->whereIn('status', ['open', 'billing'])
                ->first();

            if (!$existingSession) {
                DB::table('dining_tables')->where('id', $targetTableId)->update([
                    'current_status' => 'occupied',
                    'updated_at' => now(),
                ]);

                DB::table('bamboo_table_sessions')->insert([
                    'dining_table_id' => $targetTableId,
                    'session_code' => 'SESS-' . strtoupper(Str::random(6)),
                    'customer_name' => $wait->customer_name,
                    'customer_phone' => $wait->phone,
                    'guest_count' => $wait->guest_count,
                    'status' => 'open',
                    'opened_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return response()->json([
                'ok' => true,
                'message' => "Đã xếp khách {$wait->customer_name} vào {$table->name} thành công!",
            ]);
        }

        // HẠNG MỤC 4: HỦY KHÁCH CHỜ BÀN
        if ($action === 'cancel_waitlist') {
            $waitlistId = (int) $request->input('waitlist_id');
            DB::table('bamboo_waitlist')->where('id', $waitlistId)->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);
            return response()->json(['ok' => true, 'message' => 'Đã hủy khách chờ bàn!']);
        }

        // HẠNG MỤC 2: XÁC NHẬN ĐÃ NHẬN TIỀN CỌC ĐẶT BÀN
        if ($action === 'confirm_reservation_deposit') {
            $resId = (int) $request->input('reservation_id');
            $res = DB::table('bamboo_reservations')->where('id', $resId)->first();
            if (!$res) {
                return response()->json(['ok' => false, 'message' => 'Không tìm thấy lượt đặt bàn!'], 404);
            }

            $depUpd = [
                'deposit_status' => 'paid',
                'deposit_paid_at' => now(),
                'status' => 'confirmed',
                'updated_at' => now(),
            ];
            if (empty($res->confirmed_at) && Schema::hasColumn('bamboo_reservations', 'confirmed_at')) {
                $depUpd['confirmed_at'] = now();
            }
            if (empty($res->confirmed_by) && Schema::hasColumn('bamboo_reservations', 'confirmed_by') && AdminAuth::check()) {
                $depUpd['confirmed_by'] = (int) AdminAuth::getId();
            }
            DB::table('bamboo_reservations')->where('id', $resId)->update($depUpd);

            if (Schema::hasTable('reservations') && !empty($res->reservation_code)) {
                DB::table('reservations')->where('comment', 'LIKE', '%' . $res->reservation_code . '%')->update([
                    'status_id' => 2,
                    'updated_at' => now(),
                ]);
            }

            return response()->json([
                'ok' => true,
                'reservation_id' => $resId,
                'message' => "Đã xác nhận nhận tiền cọc của khách {$res->customer_name} (#{$res->reservation_code})!",
            ]);
        }

        // XÓA PHIẾU ĐẶT BÀN TỪ POS
        if ($action === 'delete_reservation') {
            $resId = (int) $request->input('reservation_id');
            $res = DB::table('bamboo_reservations')->where('id', $resId)->first();
            if ($res) {
                if (Schema::hasTable('reservations') && !empty($res->reservation_code)) {
                    DB::table('reservations')->where('comment', 'LIKE', '%' . $res->reservation_code . '%')->delete();
                }
                DB::table('bamboo_reservations')->where('id', $resId)->delete();
                return response()->json(['ok' => true, 'message' => "Đã xóa vĩnh viễn phiếu đặt bàn #{$res->reservation_code} ({$res->customer_name})!"]);
            }
            return response()->json(['ok' => false, 'message' => 'Phiếu đặt bàn không tồn tại hoặc đã bị xóa.'], 404);
        }

        // HỦY TRẠNG THÁI CHIA BILL (QUAY LẠI BILL CHUNG)
        if ($action === 'reset_split_bill') {
            DB::table('bamboo_table_sessions')
                ->where('dining_table_id', $tableId)
                ->whereIn('status', ['open', 'billing'])
                ->update([
                    'split_data' => null,
                    'updated_at' => now(),
                ]);
            return response()->json(['ok' => true, 'message' => 'Đã hủy trạng thái chia bill, trở về hóa đơn bàn chung!']);
        }

        // TÁCH MÓN VÀ THANH TOÁN NGAY CHO KHÁCH RỜI BÀN SỚM
        if ($action === 'split_and_pay_items') {
            $this->ensureAdvancedModulesSchema();
            $sourceTableId = (int) $request->input('source_table_id', $tableId);
            $splitItems = (array) $request->input('split_items', []);
            $paymentMethod = (string) $request->input('payment_method', 'cod');

            if (!$sourceTableId || empty($splitItems)) {
                return response()->json(['ok' => false, 'message' => 'Vui lòng chọn các món cần thanh toán tách!'], 422);
            }

            return DB::transaction(function () use ($sourceTableId, $splitItems, $paymentMethod) {
                $srcTable = DB::table('dining_tables')->where('id', $sourceTableId)->first();
                $srcSess = DB::table('bamboo_table_sessions')
                    ->where('dining_table_id', $sourceTableId)
                    ->whereIn('status', ['open', 'billing'])
                    ->orderByDesc('id')
                    ->first();

                if (!$srcSess) {
                    return response()->json(['ok' => false, 'message' => 'Bàn không có hóa đơn mở!'], 422);
                }

                $splitSessCode = $srcSess->session_code . '-SP' . date('His');
                $newSessId = DB::table('bamboo_table_sessions')->insertGetId([
                    'dining_table_id' => $sourceTableId,
                    'session_code' => $splitSessCode,
                    'opened_at' => $srcSess->opened_at,
                    'closed_at' => now(),
                    'guest_count' => 1,
                    'total_rounds' => 1,
                    'subtotal' => 0,
                    'discount_amount' => 0,
                    'total_amount' => 0,
                    'payment_method' => $paymentMethod,
                    'payment_status' => 'paid',
                    'status' => 'closed',
                    'notes' => "Tách thanh toán từ {$srcSess->session_code}",
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $newOrderId = DB::table('orders')->insertGetId([
                    'table_session_id' => $newSessId,
                    'dining_table_id' => $sourceTableId,
                    'customer_id' => null,
                    'first_name' => 'Tách Thanh Toán',
                    'last_name' => '',
                    'email' => 'pos@bamboorestaurant.vn',
                    'telephone' => '',
                    'order_type' => 'dine-in',
                    'order_total' => 0,
                    'order_time_is_asap' => 1,
                    'round_number' => 1,
                    'status_id' => 5,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $srcOrderIds = DB::table('orders')->where('table_session_id', $srcSess->id)->pluck('order_id')->all();
                $splitTotal = 0;

                foreach ($splitItems as $item) {
                    $mId = (int) ($item['menu_id'] ?? 0);
                    $qtyToSplit = (int) ($item['qty'] ?? 0);
                    if ($mId <= 0 || $qtyToSplit <= 0) continue;

                    $omRows = DB::table('order_menus')
                        ->whereIn('order_id', $srcOrderIds)
                        ->where('menu_id', $mId)
                        ->get();

                    $remainingToSplit = $qtyToSplit;
                    $itemPrice = 0;
                    $itemName = '';
                    $itemComment = '';

                    foreach ($omRows as $row) {
                        if ($remainingToSplit <= 0) break;
                        $itemPrice = (float) $row->price;
                        $itemName = $row->name;
                        $itemComment = $row->comment ?? '';

                        $avail = (int) $row->quantity;
                        if ($avail <= $remainingToSplit) {
                            $remainingToSplit -= $avail;
                            DB::table('order_menus')->where('order_menu_id', $row->order_menu_id)->delete();
                        } else {
                            $newQty = $avail - $remainingToSplit;
                            $newSub = $newQty * $itemPrice;
                            DB::table('order_menus')->where('order_menu_id', $row->order_menu_id)->update([
                                'quantity' => $newQty,
                                'subtotal' => $newSub,
                            ]);
                            $remainingToSplit = 0;
                        }
                    }

                    $subThis = $qtyToSplit * $itemPrice;
                    $splitTotal += $subThis;

                    DB::table('order_menus')->insert([
                        'order_id' => $newOrderId,
                        'menu_id' => $mId,
                        'name' => $itemName ?: "Món #{$mId}",
                        'quantity' => $qtyToSplit,
                        'price' => $itemPrice,
                        'subtotal' => $subThis,
                        'comment' => $itemComment,
                    ]);
                }

                DB::table('orders')->where('order_id', $newOrderId)->update(['order_total' => $splitTotal]);
                DB::table('bamboo_table_sessions')->where('id', $newSessId)->update([
                    'subtotal' => $splitTotal,
                    'total_amount' => $splitTotal,
                ]);

                // Recalculate Source Session
                $srcRemainingOrders = DB::table('orders')->where('table_session_id', $srcSess->id)->pluck('order_id')->all();
                $srcSubtotal = (float) DB::table('order_menus')->whereIn('order_id', $srcRemainingOrders)->sum('subtotal');
                $newSrcTotal = max(0, $srcSubtotal - (float)$srcSess->discount_amount);
                
                DB::table('bamboo_table_sessions')->where('id', $srcSess->id)->update([
                    'subtotal' => $srcSubtotal,
                    'total_amount' => $newSrcTotal,
                    'updated_at' => now(),
                ]);

                if ($srcSubtotal <= 0) {
                    DB::table('bamboo_table_sessions')->where('id', $srcSess->id)->update([
                        'status' => 'closed',
                        'closed_at' => now(),
                    ]);
                    DB::table('dining_tables')->where('id', $sourceTableId)->update([
                        'current_status' => 'cleaning',
                        'updated_at' => now(),
                    ]);
                }

                return response()->json([
                    'ok' => true,
                    'message' => "Đã thanh toán tách thành công số tiền " . number_format($splitTotal, 0, ',', '.') . " ₫!",
                    'paid_session_id' => $newSessId,
                    'paid_session_code' => $splitSessCode,
                    'receipt_url' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $newSessId),
                    'remaining_total' => $newSrcTotal,
                ]);
            });
        }

        return response()->json(['ok' => false, 'message' => 'Hành động không hợp lệ'], 400);
    }

    /**
     * Render Thermal Print Ticket (80mm or 58mm) for Kitchen/Bar Job or Customer Receipt.
     * Enforces valid 10-min Laravel temporary signed URL OR authenticated Staff/AdminAuth session.
     */
    public function renderThermalPrint(Request $request, string $type, int $id)
    {
        $hasValidSig = $request->hasValidSignatureWhileIgnoring(['autoprint']);
        $isAuthed = $hasValidSig || AdminAuth::check() || $this->resolveRequestingStaffToken($request) !== '';
        abort_unless($isAuthed, 403, 'Liên kết in không hợp lệ hoặc đã hết hạn.');

        $paperWidth = $request->query('paper', '80mm') === '58mm' ? '58mm' : '80mm';

        if ($type === 'job' || $type === 'ticket') {
            $job = DB::table('bamboo_print_jobs')->where('id', $id)->first();
            abort_unless((bool) $job, 404);
            $payload = json_decode((string) $job->payload, true) ?: [];

            // Chỉ đánh dấu "đã in" khi người dùng chủ động in thủ công (autoprint=1).
            // Xem trước phiếu KHÔNG được "cướp" lệnh in của LAN Relay (nguyên nhân lúc in được lúc không).
            if ($request->query('autoprint') === '1') {
                DB::table('bamboo_print_jobs')->where('id', $id)->where('status', '!=', 'printed')->update([
                    'status' => 'printed',
                    'printed_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $isVoid = !empty($payload['is_void_ticket']) || ($job && $job->job_type === 'void_station_ticket');
            $isReceipt = !empty($payload['is_receipt']) || ($job && $job->job_type === 'customer_receipt');

            if ($isReceipt && !empty($payload['session_id'])) {
                $sessId = (int) $payload['session_id'];
                $rLang = $request->query('lang', $payload['lang'] ?? 'vi');
                return redirect()->to(BambooPrintService::buildSignedPrintUrl('receipt', $sessId, ['paper' => $paperWidth, 'lang' => $rLang]));
            }

            return view('bamboo.thermal-print', [
                'mode' => $isVoid ? 'void_ticket' : 'station_ticket',
                'paperWidth' => $paperWidth,
                'job' => $job,
                'payload' => $payload,
                'rawBtUrl' => $this->printService->buildRawBtIntentUrl($payload, $paperWidth),
            ]);
        }

        $session = DB::table('bamboo_table_sessions')->where('id', $id)->first();
        abort_unless((bool) $session, 404);

        $table = DB::table('dining_tables')->where('id', $session->dining_table_id)->first();
        $orders = DB::table('orders')->where('table_session_id', $session->id)->pluck('order_id');
        if ($orders->isEmpty()) {
            $orders = DB::table('orders')
                ->where('dining_table_id', $session->dining_table_id)
                ->orderByDesc('order_id')
                ->limit(1)
                ->pluck('order_id');
        }
        if ($orders->isEmpty() && Schema::hasTable('bamboo_print_jobs')) {
            $lastJobOrderId = DB::table('bamboo_print_jobs')
                ->where('dining_table_id', $session->dining_table_id)
                ->whereNotNull('order_id')
                ->orderByDesc('id')
                ->value('order_id');
            if ($lastJobOrderId) {
                $orders = collect([(int) $lastJobOrderId]);
            }
        }

        $tableOpenedAtDisplay = now()->timezone('Asia/Ho_Chi_Minh')->format('H:i (d/m/Y)');
        if (!empty($session->opened_at)) {
            try {
                $tableOpenedAtDisplay = \Carbon\Carbon::parse((string) $session->opened_at)
                    ->timezone('Asia/Ho_Chi_Minh')
                    ->format('H:i (d/m/Y)');
            } catch (\Throwable $e) {
                $tableOpenedAtDisplay = date('H:i (d/m/Y)', strtotime((string) $session->opened_at));
            }
        }

        $orderConfirmedAtDisplay = $tableOpenedAtDisplay;
        if ($orders->isNotEmpty()) {
            $latestOrderRow = DB::table('orders')->whereIn('order_id', $orders)->orderByDesc('order_id')->first();
            if ($latestOrderRow && !empty($latestOrderRow->created_at)) {
                try {
                    $orderConfirmedAtDisplay = \Carbon\Carbon::parse((string) $latestOrderRow->created_at)
                        ->timezone('Asia/Ho_Chi_Minh')
                        ->format('H:i:s (d/m/Y)');
                } catch (\Throwable $e) {
                    $orderConfirmedAtDisplay = date('H:i:s (d/m/Y)', strtotime((string) $latestOrderRow->created_at));
                }
            }
        }
        $rawItems = DB::table('order_menus')
            ->whereIn('order_id', $orders)
            ->where(function ($q) {
                $q->whereNull('is_cancelled')->orWhere('is_cancelled', 0);
            })
            ->get();

        // Fallback if session_id was unlinked from orders in older test sessions: read from latest print job payload
        if ($rawItems->isEmpty() && Schema::hasTable('bamboo_print_jobs')) {
            $fallbackJob = DB::table('bamboo_print_jobs')
                ->where(function ($q) use ($session) {
                    $q->where('dining_table_id', $session->dining_table_id)
                      ->orWhere('payload', 'LIKE', '%"session_id":' . (int) $session->id . '%');
                })
                ->orderByDesc('id')
                ->first();
            if ($fallbackJob) {
                $fbPayload = json_decode((string) $fallbackJob->payload, true) ?: [];
                $fbItems = [];
                foreach ($fbPayload['items'] ?? [] as $idx => $fIt) {
                    $fQty = max(1, (int) ($fIt['qty'] ?? $fIt['quantity'] ?? 1));
                    $fPrice = (float) ($fIt['price'] ?? 0);
                    $fSub = (float) ($fIt['subtotal'] ?? 0);
                    if ($fSub <= 0 && $fPrice > 0) {
                        $fSub = $fPrice * $fQty;
                    }
                    $fbItems[] = (object) [
                        'menu_id' => (int) ($fIt['menu_id'] ?? ($idx + 1)),
                        'name' => (string) ($fIt['name_vi'] ?? $fIt['name'] ?? 'Món'),
                        'quantity' => $fQty,
                        'price' => $fPrice,
                        'subtotal' => $fSub,
                        'comment' => (string) ($fIt['note'] ?? ''),
                    ];
                }
                $rawItems = collect($fbItems);
            }
        }

        // 1. Requirement 1: Merge identical dishes into single line with summed quantity
        $mergedItems = [];
        foreach ($rawItems as $it) {
            $mId = (int) $it->menu_id;
            // Key by menu_id if regular, or by normalized name if custom item
            $groupKey = $mId > 0 ? ('m_' . $mId) : ('custom_' . md5(mb_strtolower(trim($it->name), 'UTF-8')));
            if (!isset($mergedItems[$groupKey])) {
                $clone = clone $it;
                $clone->quantity = (int) $it->quantity;
                $clone->subtotal = (float) $it->subtotal;
                $clone->comment = trim((string) ($it->comment ?? ''));
                $mergedItems[$groupKey] = $clone;
            } else {
                $mergedItems[$groupKey]->quantity += (int) $it->quantity;
                $mergedItems[$groupKey]->subtotal += (float) $it->subtotal;
                $cNote = trim((string) ($it->comment ?? ''));
                if ($cNote !== '' && !str_contains($mergedItems[$groupKey]->comment, $cNote)) {
                    $mergedItems[$groupKey]->comment = $mergedItems[$groupKey]->comment
                        ? ($mergedItems[$groupKey]->comment . '; ' . $cNote)
                        : $cNote;
                }
            }
        }
        $items = collect(array_values($mergedItems));

        // 2. Requirement 3: 100% Multi-Language Customer Receipt (Cashier selected)
        $validLangs = ['vi', 'en', 'ru', 'de', 'fr', 'ja', 'ko', 'zh'];
        $rawLang = strtolower(trim((string) ($request->query('lang') ?? '')));
        $lang = in_array($rawLang, $validLangs, true) ? $rawLang : self::resolveSessionBillLang($session);

        $receiptI18nAll = BambooPrintService::getReceiptI18nAll();
        $txt = $receiptI18nAll[$lang] ?? $receiptI18nAll['vi'];

        foreach ($items as $it) {
            $mId = (int) $it->menu_id;
            $it->display_name = $this->printService->translateDishName($mId, (string) $it->name, $lang);
        }

        $tableLoc = BambooPrintService::localizeReceiptTableAndZone($table, $lang);
        $subtotalAmount = (float) ($session->subtotal ?: ($session->total_amount + $session->discount_amount));

        $payload = [
            'title' => $session->status === 'closed' ? $txt['title_closed'] : $txt['title_open'],
            'table_name' => $tableLoc['table_display'],
            'zone_name' => $tableLoc['zone_display'],
            'order_id' => $session->session_code,
            'round_number' => $session->total_rounds,
            'table_opened_at_display' => $tableOpenedAtDisplay,
            'order_confirmed_at_display' => $orderConfirmedAtDisplay,
            'created_at_display' => now()->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y'),
            'items' => $items->map(fn($it) => [
                'name_vi' => $it->display_name,
                'name' => $it->display_name,
                'qty' => $it->quantity,
                'price' => $it->price,
                'subtotal' => $it->subtotal,
                'note' => $it->comment,
            ])->all(),
        ];

        $splitPart = (int) $request->query('split_part', 0);
        $splitPartAmount = null;
        $splitTotalParts = 0;
        if ($splitPart > 0 && !empty($session->split_data)) {
            $splitInfo = json_decode((string)$session->split_data, true);
            if (!empty($splitInfo['parts'])) {
                $splitTotalParts = (int) ($splitInfo['split_count'] ?? count($splitInfo['parts']));
                foreach ($splitInfo['parts'] as $p) {
                    if ((int)$p['part_number'] === $splitPart) {
                        $splitPartAmount = (float) $p['amount'];
                        $payload['title'] = ($session->status === 'closed' ? $txt['title_closed'] : $txt['title_open']) . " (PHẦN {$splitPart}/{$splitTotalParts})";
                        break;
                    }
                }
            }
        }

        $cms = $this->getCmsSettings();
        $billAmountForQr = $splitPartAmount !== null ? $splitPartAmount : (float) $session->total_amount;
        $billMemoForQr = $splitPart > 0
            ? ('BAMBOO ' . strtoupper(str_replace('-', ' ', (string) ($table?->table_code ?? $session->session_code))) . " P{$splitPart}")
            : ('BAMBOO ' . strtoupper(str_replace('-', ' ', (string) ($table?->table_code ?? $session->session_code))));

        $vietQrUrl = BambooPrintService::generateVietQrUrl(
            $billAmountForQr,
            $billMemoForQr,
            $cms
        );

        $cashierPrinter = Schema::hasTable('bamboo_printers')
            ? DB::table('bamboo_printers')->where('station', 'cashier')->where('is_enabled', 1)->orderByDesc('is_default')->orderByDesc('id')->first()
            : null;
        $fontChoice = strtolower((string)$request->query('font', $cashierPrinter?->font_family ?: ($cms['printer_font_family'] ?? 'arial')));
        $sizeChoice = strtolower((string)$request->query('size', $cashierPrinter?->font_size ?: ($cms['printer_font_size'] ?? 'standard')));

        $rawFooterNote = $cashierPrinter?->footer_note ?: ($cms['printer_footer_note'] ?? null);
        $cleanFooterNote = null;
        if (!empty($rawFooterNote)) {
            // Strictly exclude any Wi-Fi details (SSID, password, wifi phrases) from customer bills
            $cleanFooterNote = preg_replace('/wifi:[^|•\n\r]+(\||\•|\-)?/i', '', (string)$rawFooterNote);
            $cleanFooterNote = preg_replace('/wi-fi:[^|•\n\r]+(\||\•|\-)?/i', '', $cleanFooterNote);
            $cleanFooterNote = preg_replace('/pass(word)?:[^|•\n\r]+(\||\•|\-)?/i', '', $cleanFooterNote);
            $cleanFooterNote = preg_replace('/\b(wifi|wi-fi)\b/i', '', $cleanFooterNote);
            $cleanFooterNote = trim($cleanFooterNote, " \t\n\r\0\x0B|•-");
        }

        return view('bamboo.thermal-print', [
            'mode' => 'receipt',
            'paperWidth' => $paperWidth,
            'fontChoice' => $fontChoice,
            'sizeChoice' => $sizeChoice,
            'session' => $session,
            'table' => $table,
            'subtotalAmount' => $subtotalAmount,
            'items' => $items,
            'payload' => $payload,
            'vietQrUrl' => $vietQrUrl,
            'splitPart' => $splitPart,
            'splitPartAmount' => $splitPartAmount,
            'splitTotalParts' => $splitTotalParts,
            'bankShortName' => $cms['bank_short_name'] ?? 'ICB',
            'bankAccount' => $cms['bank_account'] ?? '106877259008',
            'bankHolder' => $cms['bank_holder'] ?? 'TA NGOC THU',
            'rawBtUrl' => $this->printService->buildRawBtIntentUrl($payload, $paperWidth),
            'lang' => $lang,
            'txt' => $txt,
            'receiptI18nAll' => $receiptI18nAll,
            'printerFooterNote' => $cleanFooterNote ?: null,
        ]);
    }

    /**
     * GET /bamboo/api/tts?text=...
     * Returns audio/mpeg stream with high-clarity natural Vietnamese voice.
     * Caches generated audio in storage/app/tts_cache for instantaneous playback.
     */
    public function streamVietnameseTts(Request $request)
    {
        $text = trim((string) $request->input('text', ''));
        if ($text === '') {
            return response()->json(['error' => 'No text provided'], 422);
        }

        $cleanText = mb_substr(preg_replace('/\s+/', ' ', $text), 0, 180, 'UTF-8');
        $hash = md5($cleanText);
        $cacheDir = storage_path('app/tts_cache');
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
        $cacheFile = $cacheDir . '/' . $hash . '.mp3';

        if (!file_exists($cacheFile) || filesize($cacheFile) === 0) {
            $url = 'https://translate.google.com/translate_tts?ie=UTF-8&tl=vi&client=tw-ob&q=' . urlencode($cleanText);
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
            ]);
            $audio = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 && !empty($audio)) {
                @file_put_contents($cacheFile, $audio);
            } else {
                return response()->json(['error' => 'TTS upstream unavailable'], 502);
            }
        }

        return response(file_get_contents($cacheFile), 200, [
            'Content-Type' => 'audio/mpeg',
            'Cache-Control' => 'public, max-age=604800, immutable',
            'Content-Length' => filesize($cacheFile),
            'Accept-Ranges' => 'bytes',
        ]);
    }

    /**
     * Render Electronic Tax Invoice (Hóa Đơn Điện Tử Khởi Tạo Từ Máy Tính Tiền - TT78 & NĐ123).
     */
    public function renderEInvoice(Request $request, string $code)
    {
        $this->ensureAdvancedModulesSchema();
        $inv = DB::table('bamboo_einvoices')->where('einvoice_code', $code)->first();
        if (!$inv) {
            $inv = DB::table('bamboo_einvoices')->where('session_id', (int)$code)->first();
        }
        abort_unless((bool) $inv, 404, 'Không tìm thấy hóa đơn điện tử!');

        $session = DB::table('bamboo_table_sessions')->where('id', $inv->session_id)->first();
        $table = $session ? DB::table('dining_tables')->where('id', $session->dining_table_id)->first() : null;

        $orderIds = DB::table('orders')->where('table_session_id', $inv->session_id)->pluck('order_id');
        $rawItems = DB::table('order_menus')
            ->whereIn('order_id', $orderIds)
            ->where(function ($q) {
                $q->whereNull('is_cancelled')->orWhere('is_cancelled', 0);
            })
            ->get();

        $merged = [];
        foreach ($rawItems as $it) {
            $mId = (int) $it->menu_id;
            $k = $mId > 0 ? ('m_' . $mId) : ('custom_' . md5(mb_strtolower(trim($it->name), 'UTF-8')));
            if (!isset($merged[$k])) {
                $merged[$k] = [
                    'name' => $it->name,
                    'qty' => (int) $it->quantity,
                    'price' => (float) $it->price,
                    'subtotal' => (float) $it->subtotal,
                ];
            } else {
                $merged[$k]['qty'] += (int) $it->quantity;
                $merged[$k]['subtotal'] += (float) $it->subtotal;
            }
        }
        $items = array_values($merged);
        $cms = $this->getCmsSettings();

        return view('bamboo.einvoice-view', [
            'einvoice' => $inv,
            'session' => $session,
            'table' => $table,
            'subtotalAmount' => $subtotalAmount,
            'items' => $items,
            'cms' => $cms,
        ]);
    }

    /**
     * Standard ZXing Wi-Fi QR Code string generator.
     * Complies strictly with iOS & Android camera QR standards: WIFI:T:<sec>;S:<ssid>;P:<password>;;
     */
    public static function formatWifiQrPayload(string $ssid, string $password = '', string $securityType = 'WPA'): string
    {
        $cleanSsid = addcslashes(trim($ssid), "\\;,:\"");
        $sec = strtoupper(trim($securityType));
        if (!in_array($sec, ['WPA', 'WEP', 'NOPASS'], true)) {
            $sec = 'WPA';
        }

        if ($sec === 'NOPASS' || empty($password)) {
            return "WIFI:T:nopass;S:{$cleanSsid};;";
        }

        $cleanPass = addcslashes($password, "\\;,:\"");
        return "WIFI:T:{$sec};S:{$cleanSsid};P:{$cleanPass};;";
    }

    /**
     * Render Printable Wi-Fi Standee Tent Card: GET /wifi-qr-print/{id?}
     */
    public function renderWifiQrPrint(Request $request, $id = null)
    {
        $this->ensureAdvancedModulesSchema();
        $cms = $this->getCmsSettings();

        $query = Schema::hasTable('bamboo_wifi_networks')
            ? DB::table('bamboo_wifi_networks')->where('is_active', 1)
            : null;
        if ($query && Schema::hasColumn('bamboo_wifi_networks', 'is_staff')) {
            $query->where('is_staff', 0);
        }

        if ($id) {
            $networks = $query ? $query->where('id', (int) $id)->get() : collect();
            if ($networks->isEmpty()) {
                abort(404);
            }
        } else {
            $networks = $query ? $query->orderBy('display_order')->orderBy('id')->get() : collect();
        }

        if ($networks->isEmpty()) {
            $networks = collect([(object) [
                'id' => 1,
                'name' => 'Wi-Fi Khách Hàng Bamboo Restaurant',
                'ssid' => trim((string) ($cms['wifi_ssid'] ?? '')),
                'password' => trim((string) ($cms['wifi_password'] ?? ($cms['wifi_pass'] ?? ''))),
                'security_type' => trim((string) ($cms['wifi_password'] ?? ($cms['wifi_pass'] ?? ''))) !== '' ? 'WPA' : 'NOPASS',
                'location' => 'Toàn bộ nhà hàng & Bãi biển',
                'is_hidden' => 0,
                'is_active' => 1,
                'notes' => 'Quét mã để kết nối Internet tốc độ cao miễn phí',
            ]]);
        }

        return view('bamboo.wifi-print', [
            'networks' => $networks,
            'cms' => $cms,
            'single' => (bool) $id,
        ]);
    }

    /**
     * PHƯƠNG ÁN 1: Real-time VietQR Bank Transfer Webhook + Soundbox Voice Announcement
     * Endpoint: POST /bamboo/api/webhook/bank-transfer
     * Supports Casso, SePay, VietinBank iPay, Napas 247 & POS Live Simulator
     */
    public function handleBankWebhook(Request $request): JsonResponse
    {
        $payload = $request->all();
        // Support nested Casso / SePay array format `{"data": [{...}]}`
        if (isset($payload['data']) && is_array($payload['data']) && isset($payload['data'][0]) && is_array($payload['data'][0])) {
            $tx = $payload['data'][0];
        } else {
            $tx = $payload;
        }

        $tableId = (int) ($tx['table_id'] ?? $request->input('table_id', 0));
        $sessionId = (int) ($tx['session_id'] ?? $request->input('session_id', 0));
        $memo = trim((string) ($tx['content'] ?? $tx['description'] ?? $tx['memo'] ?? $tx['addInfo'] ?? $request->input('memo', '')));
        $rawAmount = (float) ($tx['amount'] ?? $tx['transferAmount'] ?? $tx['value'] ?? $request->input('amount', 0));
        $paperWidth = (string) ($tx['paper_width'] ?? $request->input('paper_width', '80mm'));
        $receiptLang = (string) ($tx['lang'] ?? $request->input('lang', 'vi'));

        $session = null;
        $table = null;

        if ($sessionId > 0) {
            $session = DB::table('bamboo_table_sessions')->where('id', $sessionId)->first();
            if ($session) {
                $table = DB::table('dining_tables')->where('id', $session->dining_table_id)->first();
            }
        }

        if (!$session && $tableId > 0) {
            $table = DB::table('dining_tables')->where('id', $tableId)->first();
            if ($table) {
                if (strtoupper((string) ($table->table_code ?? '')) === 'KHACHLE') {
                    return response()->json(['ok' => false, 'message' => 'Không thể xoá bàn hệ thống Khách lẻ!'], 422);
                }
                $session = DB::table('bamboo_table_sessions')
                    ->where('dining_table_id', $table->id)
                    ->whereIn('status', ['open', 'billing'])
                    ->orderByDesc('id')
                    ->first();
            }
        }

        // Parse from transfer memo (e.g., "BAMBOO BAN 01", "BAMBOO BAN 5", "TB01-XXXXX")
        if (!$session && $memo !== '') {
            $memoUpper = mb_strtoupper($memo, 'UTF-8');
            if (preg_match('/(TB\d{2}-[A-Z0-9]{4,8})/', $memoUpper, $mCode)) {
                $session = DB::table('bamboo_table_sessions')
                    ->where('session_code', $mCode[1])
                    ->whereIn('status', ['open', 'billing'])
                    ->first();
                if ($session) {
                    $table = DB::table('dining_tables')->where('id', $session->dining_table_id)->first();
                }
            }
            if (!$session && preg_match('/(?:BAN|BÀN|TABLE|TB)\s*0*(\d{1,2})/u', $memoUpper, $mTable)) {
                $num = (int) $mTable[1];
                $codeCandidate = 'ban-' . str_pad((string) $num, 2, '0', STR_PAD_LEFT);
                $table = DB::table('dining_tables')
                    ->where('table_code', $codeCandidate)
                    ->orWhere('id', $num)
                    ->first();
                if ($table) {
                    $session = DB::table('bamboo_table_sessions')
                        ->where('dining_table_id', $table->id)
                        ->whereIn('status', ['open', 'billing'])
                        ->orderByDesc('id')
                        ->first();
                }
            }
        }

        if (!$table && $session) {
            $table = DB::table('dining_tables')->where('id', $session->dining_table_id)->first();
        }

        if (!$session || !$table) {
            return response()->json([
                'ok' => false,
                'message' => 'Không tìm thấy phiên bàn đang mở khớp với giao dịch chuyển khoản VietQR này!',
            ], 404);
        }

        $paidAmount = $rawAmount > 0 ? $rawAmount : (float) $session->total_amount;
        if ($paidAmount <= 0) {
            $paidAmount = (float) $session->subtotal;
        }

        DB::table('bamboo_table_sessions')->where('id', $session->id)->update([
            'status' => 'closed',
            'payment_method' => 'bamboo_bank',
            'payment_status' => 'paid',
            'cash_received' => $paidAmount,
            'change_due' => 0,
            'closed_at' => now(),
            'cleaning_started_at' => now(),
            'updated_at' => now(),
        ]);

        $orderUpdateData = [
            'payment' => 'bamboo_bank',
            'status_id' => 5,
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('orders', 'pos_status')) {
            $orderUpdateData['pos_status'] = 'completed';
        }
        DB::table('orders')->where('table_session_id', $session->id)->update($orderUpdateData);

        DB::table('dining_tables')->where('id', $table->id)->update([
            'current_status' => 'cleaning',
            'updated_at' => now(),
        ]);

        DB::table('bamboo_service_calls')
            ->where('dining_table_id', $table->id)
            ->where('status', 'pending')
            ->update(['status' => 'completed', 'resolved_at' => now(), 'updated_at' => now()]);

        if (Schema::hasTable('bamboo_reservations')) {
            DB::table('bamboo_reservations')
                ->where('assigned_table_id', $table->id)
                ->whereIn('status', ['pending', 'confirmed', 'seated'])
                ->where('reservation_date', '<=', now()->timezone('Asia/Ho_Chi_Minh')->toDateString())
                ->update(['status' => 'completed', 'updated_at' => now()]);
        }

        $receiptJobId = $this->printService->queueCustomerReceiptJob((int) $session->id, $paperWidth, $receiptLang);

        $formattedMoney = number_format($paidAmount, 0, ',', '.');
        $spokenAmount = number_format($paidAmount, 0, ',', ' ') . ' đồng';
        if ($paidAmount >= 1000 && ((int) $paidAmount % 1000 === 0)) {
            $k = (int) round($paidAmount / 1000);
            if ($k >= 1000 && ($k % 1000 === 0)) {
                $spokenAmount = ($k / 1000) . ' triệu đồng';
            } elseif ($k >= 1000) {
                $tr = floor($k / 1000);
                $remK = $k % 1000;
                $spokenAmount = "{$tr} triệu {$remK} nghìn đồng";
            } else {
                $spokenAmount = "{$k} nghìn đồng";
            }
        }

        $ttsText = "Ting ting! {$table->name} đã thanh toán chuyển khoản VietQR thành công {$spokenAmount}!";
        $alertMessage = "💸 TING TING! {$table->name} đã chuyển khoản VietQR thành công {$formattedMoney} ₫ (Tự động gạch nợ & in hóa đơn)";

        if (Schema::hasTable('bamboo_kds_notifications')) {
            try {
                DB::table('bamboo_kds_notifications')->insert([
                    'job_id' => $receiptJobId ?: 0,
                    'dining_table_id' => $table->id,
                    'table_name' => $table->name,
                    'station' => 'bank_qr',
                    'item_summary' => "+{$formattedMoney} ₫ (VietQR)",
                    'message' => $alertMessage,
                    'status' => 'ready',
                    'is_acknowledged' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (\Throwable $e) {}
        }

        return response()->json([
            'ok' => true,
            'webhook_matched' => true,
            'table_id' => (int) $table->id,
            'table_name' => $table->name,
            'session_id' => (int) $session->id,
            'session_code' => $session->session_code,
            'amount' => $paidAmount,
            'amount_formatted' => $formattedMoney . ' ₫',
            'payment_method' => 'bamboo_bank',
            'tts_text' => $ttsText,
            'tts_url' => url('/bamboo/api/tts?text=' . urlencode($ttsText)),
            'receipt_job_id' => $receiptJobId,
            'receipt_url' => BambooPrintService::buildSignedPrintUrl('receipt', (int) $session->id, ['paper' => $paperWidth, 'lang' => $receiptLang]),
            'message' => $alertMessage,
        ]);
    }

    /**
     * PHƯƠNG ÁN 6: Voice-to-Order AI (Gọi Món Bằng Giọng Nói Tiếng Việt)
     * Endpoint: POST /bamboo/api/pos/voice-parse & POST /bamboo/api/v1/mobile/orders/voice-parse
     */
    public function parseVoiceOrder(Request $request): JsonResponse
    {
        if (!AdminAuth::check() && $this->resolveRequestingStaffToken($request) === '') {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }

        $transcript = trim((string) $request->input('transcript', ''));
        if ($transcript === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Vui lòng nói hoặc nhập câu gọi món (VD: "Một cá hồng nướng than ít cay, hai dừa tươi, một nem rán Hà Nội")',
            ], 422);
        }

        $menus = DB::table('menus')
            ->leftJoin('menu_categories', 'menus.menu_id', '=', 'menu_categories.menu_id')
            ->leftJoin('categories', 'menu_categories.category_id', '=', 'categories.category_id')
            ->select('menus.*', 'categories.printer_station as category_station')
            ->where('menus.menu_status', 1)
            ->orderBy('menus.menu_priority')
            ->get();

        $stripAccents = function (string $str): string {
            $str = mb_strtolower($str, 'UTF-8');
            $map = [
                'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
                'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
                'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
                'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
                'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
                'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
                'đ'=>'d',
            ];
            return strtr($str, $map);
        };

        $this->ensureAdvancedModulesSchema();
        $cms = $this->getCmsSettings();

        // Prepare indexed catalog with aliases & keywords
        $catalog = [];
        foreach ($menus as $m) {
            $nameVi = trim((string) ($m->menu_name_vi ?: $m->menu_name));
            $nameEn = trim((string) $m->menu_name);
            $normVi = $stripAccents($nameVi);
            $normEn = $stripAccents($nameEn);
            // Strip parenthetical explanations like "(1 con)", "(500g)"
            $coreVi = trim(preg_replace('/\([^)]*\)/', '', $normVi));
            $tokens = array_values(array_filter(explode(' ', preg_replace('/[^a-z0-9\s]/', ' ', $coreVi)), fn($w) => strlen($w) >= 2));

            $rawAliases = trim((string) ($m->shorthand_aliases ?? ''));
            if ($rawAliases === '') {
                $rawAliases = $this->generateDefaultShorthand($nameVi);
            }
            $aliasList = array_values(array_filter(array_map(fn($a) => $stripAccents(trim($a)), explode(',', $rawAliases)), fn($a) => $a !== ''));

            $catalog[] = [
                'menu_id' => (int) $m->menu_id,
                'name_vi' => $nameVi,
                'name_en' => $nameEn,
                'price' => (float) $m->menu_price,
                'printer_station' => BambooPrintService::resolvePrinterStation($m, (object) ['printer_station' => $m->category_station ?? null]),
                'image_url' => $m->image_url ?: '/images/bamboo/bamboo-logo.png',
                'is_sold_out' => (int) ($m->is_sold_out ?? 0),
                'norm_vi' => $normVi,
                'core_vi' => $coreVi,
                'norm_en' => $normEn,
                'tokens' => $tokens,
                'aliases' => $aliasList,
            ];
        }

        // Known cooking/drink notes in Vietnamese + dynamic CMS quick modifiers
        $notePatterns = [
            'ít cay' => 'Ít cay',
            'it cay' => 'Ít cay',
            'không cay' => 'Không cay',
            'khong cay' => 'Không cay',
            'cay nhiều' => 'Cay nhiều',
            'cay nhieu' => 'Cay nhiều',
            'không hành' => 'Không hành',
            'khong hanh' => 'Không hành',
            'không tỏi' => 'Không tỏi',
            'khong toi' => 'Không tỏi',
            'ít đá' => 'Ít đá',
            'it da' => 'Ít đá',
            'nhiều đá' => 'Nhiều đá',
            'nhieu da' => 'Nhiều đá',
            'không đá' => 'Không đá',
            'khong da' => 'Không đá',
            'đá riêng' => 'Đá riêng',
            'da rieng' => 'Đá riêng',
            'ướp lạnh' => 'Ướp lạnh',
            'uop lanh' => 'Ướp lạnh',
            'lạnh sâu' => 'Lạnh sâu',
            'không đường' => 'Không đường',
            'khong duong' => 'Không đường',
            'ít đường' => 'Ít đường',
            'it duong' => 'Ít đường',
            'ít ngọt' => 'Ít ngọt',
            'it ngot' => 'Ít ngọt',
            'chín kỹ' => 'Chín kỹ',
            'chin ky' => 'Chín kỹ',
            'nướng kỹ' => 'Nướng kỹ',
            'nuong ky' => 'Nướng kỹ',
            'mang trước' => 'Mang ra trước',
            'mang truoc' => 'Mang ra trước',
            'ra trước' => 'Mang ra trước',
            'ra truoc' => 'Mang ra trước',
        ];
        foreach (['quick_modifiers_kitchen', 'quick_modifiers_bar'] as $modKey) {
            $modStr = (string) ($cms[$modKey] ?? '');
            foreach (explode(',', $modStr) as $rawMod) {
                $cleanMod = trim($rawMod);
                if ($cleanMod !== '') {
                    $normMod = $stripAccents($cleanMod);
                    $notePatterns[$normMod] = $cleanMod;
                }
            }
        }

        $vnNumbers = [
            'mười hai' => 12, 'muoi hai' => 12,
            'mười một' => 11, 'muoi mot' => 11,
            'mười' => 10, 'muoi' => 10, 'chục' => 10, 'chuc' => 10,
            'chín' => 9, 'chin' => 9,
            'tám' => 8, 'tam' => 8,
            'bảy' => 7, 'bay' => 7,
            'sáu' => 6, 'sau' => 6,
            'năm' => 5, 'nam' => 5,
            'bốn' => 4, 'bon' => 4, 'tư' => 4,
            'ba' => 3,
            'hai' => 2, 'đôi' => 2,
            'một' => 1, 'mot' => 1,
        ];

        // Normalize number words to digits in the raw text to split cleanly
        $working = mb_strtolower($transcript, 'UTF-8');
        // Remove polite prefixes like "cho bàn 1", "cho anh", "lấy thêm", "gọi"
        $working = preg_replace('/^(cho|lay|gọi|goi|order|them|thêm)\s+(bàn|ban)\s*\d+\s*/u', '', $working);

        // Split by comma, semicolon, "và", "với", "thêm", "rồi", or before number + classifier/dish
        $segments = preg_split('/(?:[,;+]|\s+và\s+|\s+với\s+|\s+thêm\s+|\s+rồi\s+|\s+cho\s+)/u', $working);

        // Further split any long segment that contains multiple number markers (e.g. "1 cá hồng 2 dừa tươi")
        $refinedSegments = [];
        foreach ($segments as $seg) {
            $seg = trim($seg);
            if ($seg === '') continue;
            // Replace Vietnamese number words at the start or middle with digits
            foreach ($vnNumbers as $word => $digit) {
                $seg = preg_replace('/(?<=^|\s)' . preg_quote($word, '/') . '(?=\s+(?:con|đĩa|dia|phần|phan|tô|to|bát|bat|ly|cốc|coc|chai|lon|trái|trai|quả|qua|suất|suat|cá|ca|tôm|tom|mực|muc|bạch|bach|hàu|hau|sò|so|ốc|oc|cơm|com|mì|mi|phở|pho|bún|bun|gỏi|goi|nem|khoai|gà|ga|bò|bo|heo|thịt|thit|sườn|suon|rau|canh|lẩu|lau|dừa|dua|bia|nước|nuoc|trà|tra|sinh|cocktail|rượu|ruou|kem))/u', (string) $digit, $seg);
            }
            $subParts = preg_split('/(?<=\S)\s+(?=\d+\s+[a-zàáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ])/u', $seg);
            foreach ($subParts as $sp) {
                if (trim($sp) !== '') {
                    $refinedSegments[] = trim($sp);
                }
            }
        }

        $matchedItems = [];

        foreach ($refinedSegments as $seg) {
            $normSeg = $stripAccents($seg);

            // 1. Extract cooking/drink notes from segment
            $extractedNotes = [];
            $cleanSegForMatch = $normSeg;
            foreach ($notePatterns as $pat => $label) {
                $normPat = $stripAccents($pat);
                if (preg_match('/(?<=^|\s)' . preg_quote($normPat, '/') . '(?=$|\s)/', $cleanSegForMatch)) {
                    if (!in_array($label, $extractedNotes, true)) {
                        $extractedNotes[] = $label;
                    }
                    $cleanSegForMatch = preg_replace('/(?<=^|\s)' . preg_quote($normPat, '/') . '(?=$|\s)/', ' ', $cleanSegForMatch);
                }
            }

            // 2. Extract quantity (default = 1)
            $qty = 1;
            if (preg_match('/(?:^|\s)(\d{1,2})(?:\s|$)/', $cleanSegForMatch, $mQty)) {
                $qty = max(1, min(50, (int) $mQty[1]));
                $cleanSegForMatch = preg_replace('/(?:^|\s)\d{1,2}(?:\s|$)/', ' ', $cleanSegForMatch, 1);
            } else {
                foreach ($vnNumbers as $w => $d) {
                    $nw = $stripAccents($w);
                    if (preg_match('/(?:^|\s)' . preg_quote($nw, '/') . '(?:\s|$)/', $cleanSegForMatch)) {
                        $qty = $d;
                        $cleanSegForMatch = preg_replace('/(?:^|\s)' . preg_quote($nw, '/') . '(?:\s|$)/', ' ', $cleanSegForMatch, 1);
                        break;
                    }
                }
            }

            // Strip common unit classifiers (phần, đĩa, con, trái, quả, ly, chai, lon, tô, bát, suất)
            $cleanSegForMatch = trim(preg_replace('/\b(phan|dia|con|trai|qua|ly|coc|chai|lon|to|bat|suat|cho|lay|goi|mon)\b/', ' ', $cleanSegForMatch));
            $cleanSegForMatch = trim(preg_replace('/\s+/', ' ', $cleanSegForMatch));

            if ($cleanSegForMatch === '') {
                continue;
            }

            $segTokens = array_values(array_filter(explode(' ', $cleanSegForMatch), fn($t) => strlen($t) >= 2));
            if (empty($segTokens)) {
                continue;
            }

            // 3. Score every dish in catalog
            $bestMenu = null;
            $bestScore = 0.0;

            foreach ($catalog as $dish) {
                $score = 0.0;
                $aliasMatched = false;
                if (!empty($dish['aliases'])) {
                    foreach ($dish['aliases'] as $al) {
                        if ($al === $cleanSegForMatch) {
                            $score = 99.0;
                            $aliasMatched = true;
                            break;
                        } elseif (strlen($al) >= 3 && (str_contains($cleanSegForMatch, $al) || str_contains($al, $cleanSegForMatch))) {
                            $score = max($score, 85.0);
                            $aliasMatched = true;
                        }
                    }
                }

                if ($aliasMatched && $score >= 95.0) {
                    // Exact shorthand or phonetic alias match
                } elseif ($dish['core_vi'] === $cleanSegForMatch || $dish['norm_vi'] === $cleanSegForMatch) {
                    $score = 100.0;
                } elseif (str_contains($dish['core_vi'], $cleanSegForMatch) && strlen($cleanSegForMatch) >= 4) {
                    $score = 80.0 + (strlen($cleanSegForMatch) / max(1, strlen($dish['core_vi']))) * 15.0;
                } elseif (str_contains($cleanSegForMatch, $dish['core_vi']) && strlen($dish['core_vi']) >= 4) {
                    $score = 78.0;
                } else {
                    $matchedTokenCount = 0;
                    foreach ($segTokens as $st) {
                        if (in_array($st, $dish['tokens'], true)) {
                            $matchedTokenCount += 1.0;
                        } else {
                            foreach ($dish['tokens'] as $dt) {
                                if (strlen($st) >= 3 && (str_starts_with($dt, $st) || str_starts_with($st, $dt))) {
                                    $matchedTokenCount += 0.7;
                                    break;
                                }
                            }
                        }
                    }
                    if ($matchedTokenCount > 0) {
                        $coverageSeg = $matchedTokenCount / count($segTokens);
                        $coverageDish = $matchedTokenCount / max(1, count($dish['tokens']));
                        // First word match bonus (main ingredient like ca, tom, muc, dua, bia, nem, com)
                        $firstTokenBonus = (!empty($dish['tokens']) && !empty($segTokens) && $dish['tokens'][0] === $segTokens[0]) ? 18.0 : 0.0;
                        $score = ($coverageSeg * 45.0) + ($coverageDish * 30.0) + $firstTokenBonus;
                    }
                }

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestMenu = $dish;
                }
            }

            if ($bestMenu && $bestScore >= 32.0) {
                $noteStr = implode(', ', $extractedNotes);
                $existingKey = null;
                foreach ($matchedItems as $k => $existing) {
                    if ($existing['menu_id'] === $bestMenu['menu_id'] && $existing['note'] === $noteStr) {
                        $existingKey = $k;
                        break;
                    }
                }

                if ($existingKey !== null) {
                    $matchedItems[$existingKey]['qty'] += $qty;
                    $matchedItems[$existingKey]['subtotal'] = $matchedItems[$existingKey]['qty'] * $matchedItems[$existingKey]['price'];
                } else {
                    $matchedItems[] = [
                        'menu_id' => $bestMenu['menu_id'],
                        'name_vi' => $bestMenu['name_vi'],
                        'name_en' => $bestMenu['name_en'],
                        'price' => $bestMenu['price'],
                        'qty' => $qty,
                        'subtotal' => $bestMenu['price'] * $qty,
                        'note' => $noteStr,
                        'printer_station' => $bestMenu['printer_station'],
                        'image_url' => $bestMenu['image_url'],
                        'confidence' => round(min(99, $bestScore)),
                        'raw_segment' => $seg,
                    ];
                }
            }
        }

        $totalAmount = collect($matchedItems)->sum('subtotal');
        $totalQty = collect($matchedItems)->sum('qty');

        return response()->json([
            'ok' => true,
            'transcript' => $transcript,
            'matched_count' => count($matchedItems),
            'total_qty' => $totalQty,
            'total_amount' => $totalAmount,
            'items' => $matchedItems,
            'message' => count($matchedItems) > 0
                ? "AI đã nhận diện chính xác {$totalQty} phần (" . count($matchedItems) . " món) từ giọng nói!"
                : 'Chưa nhận diện được tên món trong thực đơn. Vui lòng nói rõ tên món (VD: "1 cá hồng nướng, 2 dừa tươi").',
        ]);
    }
}
