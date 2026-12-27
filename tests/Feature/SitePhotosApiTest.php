<?php

namespace Tests\Feature;

use App\Http\Controllers\Bamboo\BambooSystemController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SitePhotosApiTest extends TestCase
{
    private array $createdFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('admin_user_roles')) {
            Schema::create('admin_user_roles', function (Blueprint $table) {
                $table->increments('user_role_id');
                $table->string('name')->nullable();
                $table->string('code')->nullable();
            });
            DB::table('admin_user_roles')->insert(['user_role_id' => 1, 'name' => 'Manager', 'code' => 'manager']);
        }

        if (!Schema::hasTable('admin_users')) {
            Schema::create('admin_users', function (Blueprint $table) {
                $table->increments('user_id');
                $table->string('name');
                $table->string('username')->unique();
                $table->string('email')->nullable();
                $table->string('password')->nullable();
                $table->unsignedInteger('user_role_id')->default(1);
                $table->string('pos_role')->nullable();
                $table->tinyInteger('super_user')->default(0);
                $table->tinyInteger('status')->default(1);
                $table->string('api_token', 128)->nullable();
                $table->timestamp('api_token_expires_at')->nullable();
                $table->integer('pin_failed_attempts')->default(0);
                $table->timestamp('pin_locked_until')->nullable();
                $table->timestamps();
            });
            DB::table('admin_users')->insert([
                'user_id' => 1,
                'name' => 'Manager',
                'username' => 'admin_wq04',
                'password' => Hash::make('secret'),
                'user_role_id' => 1,
                'pos_role' => 'manager',
                'super_user' => 1,
                'status' => 1,
                'api_token' => 'mgr-token-wq04',
                'api_token_expires_at' => now()->addHours(16),
            ]);
        }

        if (!Schema::hasTable('bamboo_cms_settings')) {
            Schema::create('bamboo_cms_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->string('group')->default('general');
                $table->timestamps();
            });
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        parent::tearDown();
    }

    private function authHeaders(): array
    {
        return ['X-Bamboo-Token' => 'mgr-token-wq04'];
    }

    private function makePngDataUrl(int $w = 16, int $h = 12): string
    {
        $im = imagecreatetruecolor($w, $h);
        $bg = imagecolorallocate($im, 14, 124, 134);
        imagefill($im, 0, 0, $bg);
        ob_start();
        imagepng($im);
        $bin = ob_get_clean();
        imagedestroy($im);
        return 'data:image/png;base64,' . base64_encode($bin);
    }

    public function test_public_site_api_exposes_contact_and_only_changed_photos_with_strict_allowlist(): void
    {
        $this->assertCount(14, BambooSystemController::sitePhotoPlaces());

        DB::table('bamboo_cms_settings')->insert([
            ['key' => 'restaurant_phone', 'value' => '+84 911 222 333', 'group' => 'contact'],
            ['key' => 'restaurant_email', 'value' => 'hello@example.test', 'group' => 'contact'],
            ['key' => 'zalo_link', 'value' => 'https://zalo.me/0911222333', 'group' => 'contact'],
            ['key' => 'google_maps_directions_url', 'value' => 'https://maps.google.com/?q=test', 'group' => 'contact'],
            ['key' => 'bank_account', 'value' => 'SECRET_BANK_999', 'group' => 'bank'],
            ['key' => 'telegram_bot_token', 'value' => 'SECRET_TG_TOKEN', 'group' => 'telegram'],
            ['key' => 'smtp_password', 'value' => 'SECRET_SMTP_PASS', 'group' => 'smtp'],
            ['key' => 'gallery_items_json', 'value' => '[{"id":"gal-1"}]', 'group' => 'gallery'],
        ]);

        $res = $this->get('/api/public/v1/site');
        $res->assertStatus(200);
        $raw = $res->getContent();
        $this->assertStringNotContainsString('SECRET_BANK_999', $raw);
        $this->assertStringNotContainsString('SECRET_TG_TOKEN', $raw);
        $this->assertStringNotContainsString('SECRET_SMTP_PASS', $raw);
        $this->assertStringNotContainsString('gallery_items_json', $raw);

        $json = json_decode($raw, true);
        $this->assertSame('+84 911 222 333', $json['phone']);
        $this->assertSame('hello@example.test', $json['email']);
        $this->assertSame('https://zalo.me/0911222333', $json['zalo_link']);
        $this->assertSame('https://maps.google.com/?q=test', $json['google_maps_url']);
        $this->assertSame([], $json['photos']);
    }

    public function test_save_site_photo_validates_prunes_older_than_previous_and_resets(): void
    {
        $headers = $this->authHeaders();

        // Reject invalid place_key
        $this->withHeaders($headers)->postJson('/admin/bamboo-cms/action', [
            'action' => 'save_site_photo',
            'place_key' => 'not_allowed_place',
            'images' => ['640' => $this->makePngDataUrl(), '1280' => $this->makePngDataUrl(), '1920' => $this->makePngDataUrl()],
        ])->assertStatus(422);

        // Save 3 times -> v1 should be deleted, v2 (previous) & v3 (current) kept
        $savedUrls = [];
        for ($i = 1; $i <= 3; $i++) {
            usleep(50000);
            $r = $this->withHeaders($headers)->postJson('/admin/bamboo-cms/action', [
                'action' => 'save_site_photo',
                'place_key' => 'hall_sea_view',
                'alt_en' => 'Bamboo hall v' . $i,
                'images' => [
                    '640' => $this->makePngDataUrl(16, 12),
                    '1280' => $this->makePngDataUrl(20, 15),
                    '1920' => $this->makePngDataUrl(24, 18),
                ],
            ]);
            $r->assertStatus(200)->assertJson(['ok' => true, 'place_key' => 'hall_sea_view']);
            $entry = $r->json('entry');
            $savedUrls[$i] = [$entry['w640'], $entry['w1280'], $entry['w1920']];
            foreach ($savedUrls[$i] as $u) {
                $this->assertStringEndsWith('.png', $u);
                $this->createdFiles[] = public_path(ltrim($u, '/'));
            }
        }

        // v1 files pruned, v2 and v3 exist
        foreach ($savedUrls[1] as $u) {
            $this->assertFileDoesNotExist(public_path(ltrim($u, '/')));
        }
        foreach (array_merge($savedUrls[2], $savedUrls[3]) as $u) {
            $this->assertFileExists(public_path(ltrim($u, '/')));
        }

        // /api/public/v1/site exposes only hall_sea_view
        $siteRes = $this->get('/api/public/v1/site')->assertStatus(200);
        $siteJson = json_decode($siteRes->getContent(), true);
        $this->assertArrayHasKey('hall_sea_view', $siteJson['photos']);
        $this->assertCount(1, $siteJson['photos']);
        $this->assertSame('Bamboo hall v3', $siteJson['photos']['hall_sea_view']['alt_en']);
        $this->assertSame($savedUrls[3][0], $siteJson['photos']['hall_sea_view']['w640']);

        // Reset restores default and removes from /api/public/v1/site
        $this->withHeaders($headers)->postJson('/admin/bamboo-cms/action', [
            'action' => 'reset_site_photo',
            'place_key' => 'hall_sea_view',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $siteAfter = json_decode($this->get('/api/public/v1/site')->getContent(), true);
        $this->assertSame([], $siteAfter['photos']);

        // Wrong place_key on reset returns 422
        $this->withHeaders($headers)->postJson('/admin/bamboo-cms/action', [
            'action' => 'reset_site_photo',
            'place_key' => 'invalid_key',
        ])->assertStatus(422);
    }

    public function test_r3_alt_only_keeps_three_files_and_rejects_unchanged(): void
    {
        $headers = $this->authHeaders();

        // R3: alt_en only on unchanged place -> 422
        $this->withHeaders($headers)->postJson('/admin/bamboo-cms/action', [
            'action' => 'save_site_photo',
            'place_key' => 'sunbeds',
            'alt_en' => 'Should fail without photo',
        ])->assertStatus(422);

        // Save initial photo
        $init = $this->withHeaders($headers)->postJson('/admin/bamboo-cms/action', [
            'action' => 'save_site_photo',
            'place_key' => 'sunbeds',
            'alt_en' => 'Initial alt',
            'images' => [
                '640' => $this->makePngDataUrl(16, 12),
                '1280' => $this->makePngDataUrl(20, 15),
                '1920' => $this->makePngDataUrl(24, 18),
            ],
        ])->assertStatus(200);
        $entry1 = $init->json('entry');
        foreach (['w640', 'w1280', 'w1920'] as $k) {
            $this->createdFiles[] = public_path(ltrim($entry1[$k], '/'));
        }

        // R3: alt_en only on changed place keeps the 3 files and updates alt_en
        $altRes = $this->withHeaders($headers)->postJson('/admin/bamboo-cms/action', [
            'action' => 'save_site_photo',
            'place_key' => 'sunbeds',
            'alt_en' => 'Updated alt only',
        ])->assertStatus(200);
        $entry2 = $altRes->json('entry');
        $this->assertSame('Updated alt only', $entry2['alt_en']);
        $this->assertSame($entry1['w640'], $entry2['w640']);
        $this->assertSame($entry1['w1280'], $entry2['w1280']);
        $this->assertSame($entry1['w1920'], $entry2['w1920']);
    }

    public function test_r5_disk_full_guard_rolls_back_and_returns_500(): void
    {
        $headers = $this->authHeaders();
        $siteDir = public_path('images/bamboo/site');
        if (!is_dir($siteDir)) {
            @mkdir($siteDir, 0755, true);
        }
        $beforeFiles = glob($siteDir . '/beach_tables-*') ?: [];

        $this->app->bind(BambooSystemController::class, function () {
            return new class extends BambooSystemController {
                private int $writeCalls = 0;

                public function writeBinaryFileChecked(string $path, string $binary): bool
                {
                    $this->writeCalls++;
                    if ($this->writeCalls === 2) {
                        return false;
                    }
                    return parent::writeBinaryFileChecked($path, $binary);
                }
            };
        });

        $this->withHeaders($headers)->postJson('/admin/bamboo-cms/action', [
            'action' => 'save_site_photo',
            'place_key' => 'beach_tables',
            'alt_en' => 'Should rollback',
            'images' => [
                '640' => $this->makePngDataUrl(16, 12),
                '1280' => $this->makePngDataUrl(20, 15),
                '1920' => $this->makePngDataUrl(24, 18),
            ],
        ])->assertStatus(500);

        $afterFiles = glob($siteDir . '/beach_tables-*') ?: [];
        $this->assertSame($beforeFiles, $afterFiles);
        $this->assertNull(DB::table('bamboo_cms_settings')->where('key', 'site_photos_json')->value('value'));
    }
}
