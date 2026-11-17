<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bamboo_printers')) {
            Schema::create('bamboo_printers', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('name', 120);
                $table->string('station', 32)->index(); // kitchen, bar, cashier
                $table->string('connection_type', 32)->default('lan'); // lan, usb_browser, bluetooth_rawbt
                $table->string('ip_address', 64)->nullable();
                $table->integer('port')->default(9100);
                $table->string('paper_width', 16)->default('80mm'); // 80mm, 58mm
                $table->integer('copies')->default(1);
                $table->boolean('auto_print')->default(true);
                $table->boolean('is_default')->default(true);
                $table->boolean('is_enabled')->default(true);
                $table->string('categories_summary', 255)->nullable();
                $table->string('location_note', 255)->nullable();
                $table->string('last_status', 120)->nullable();
                $table->timestamp('last_tested_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('bamboo_print_jobs')) {
            Schema::table('bamboo_print_jobs', function (Blueprint $table) {
                if (!Schema::hasColumn('bamboo_print_jobs', 'printer_id')) {
                    $table->unsignedBigInteger('printer_id')->nullable()->after('id');
                }
                if (!Schema::hasColumn('bamboo_print_jobs', 'printer_name')) {
                    $table->string('printer_name', 120)->nullable()->after('station');
                }
                if (!Schema::hasColumn('bamboo_print_jobs', 'copies')) {
                    $table->integer('copies')->default(1)->after('paper_width');
                }
            });
        }

        if (Schema::hasTable('bamboo_reservations')) {
            Schema::table('bamboo_reservations', function (Blueprint $table) {
                if (!Schema::hasColumn('bamboo_reservations', 'email_notified_to')) {
                    $table->string('email_notified_to', 150)->nullable()->after('status');
                }
                if (!Schema::hasColumn('bamboo_reservations', 'email_notified_at')) {
                    $table->timestamp('email_notified_at')->nullable()->after('email_notified_to');
                }
                if (!Schema::hasColumn('bamboo_reservations', 'email_status')) {
                    $table->string('email_status', 64)->nullable()->after('email_notified_at');
                }
            });
        }

        // Seed default 4 Printers for Bamboo Restaurant if empty
        if (DB::table('bamboo_printers')->count() === 0) {
            DB::table('bamboo_printers')->insert([
                [
                    'name' => 'Máy In Bếp Nóng #1 (Khai Vị & Hải Sản)',
                    'station' => 'kitchen',
                    'connection_type' => 'lan',
                    'ip_address' => '192.168.1.201',
                    'port' => 9100,
                    'paper_width' => '80mm',
                    'copies' => 1,
                    'auto_print' => 1,
                    'is_default' => 1,
                    'is_enabled' => 1,
                    'categories_summary' => 'Món Khai Vị (Starters), Hải Sản Phú Quốc (Seafood)',
                    'location_note' => 'Đặt tại kệ Bếp Nóng (Khu vực nướng củi & xào nấu)',
                    'last_status' => 'Sẵn sàng (LAN 80mm / Trình duyệt)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Máy In Quầy Bar #1 (Đồ Uống & Nước Ép)',
                    'station' => 'bar',
                    'connection_type' => 'lan',
                    'ip_address' => '192.168.1.202',
                    'port' => 9100,
                    'paper_width' => '80mm',
                    'copies' => 1,
                    'auto_print' => 1,
                    'is_default' => 1,
                    'is_enabled' => 1,
                    'categories_summary' => 'Đồ Uống & Bia (Drinks), Nước Ép & Trái Cây (Fresh Juice)',
                    'location_note' => 'Đặt tại Quầy Bar & Pha Chế (Gần tủ bia & máy ép)',
                    'last_status' => 'Sẵn sàng (LAN 80mm / Trình duyệt)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Máy In Hóa Đơn Thu Ngân (Quầy Chính 80mm)',
                    'station' => 'cashier',
                    'connection_type' => 'usb_browser',
                    'ip_address' => '192.168.1.200',
                    'port' => 9100,
                    'paper_width' => '80mm',
                    'copies' => 1,
                    'auto_print' => 1,
                    'is_default' => 1,
                    'is_enabled' => 1,
                    'categories_summary' => 'Phiếu tạm tính & Hóa đơn thanh toán (Kèm mã VietQR)',
                    'location_note' => 'Kết nối USB/LAN với Laptop Quầy Thu Ngân khu Trong Nhà',
                    'last_status' => 'Sẵn sàng (USB / LAN 80mm)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Máy POS Cầm Tay Sunmi / Bluetooth (58mm)',
                    'station' => 'cashier',
                    'connection_type' => 'bluetooth_rawbt',
                    'ip_address' => '',
                    'port' => 9100,
                    'paper_width' => '58mm',
                    'copies' => 1,
                    'auto_print' => 0,
                    'is_default' => 0,
                    'is_enabled' => 1,
                    'categories_summary' => 'In hóa đơn 58mm lưu động qua RawBT trên máy Sunmi / Điện thoại Android',
                    'location_note' => 'Nhân viên cầm tay phục vụ khu Bãi Cát biển Ông Lang',
                    'last_status' => 'Sẵn sàng (RawBT 58mm)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        // Seed email notification setting in bamboo_cms_settings
        if (Schema::hasTable('bamboo_cms_settings')) {
            DB::table('bamboo_cms_settings')->updateOrInsert(
                ['key' => 'reservation_notify_email'],
                [
                    'value' => 'thutniteso@gmail.com',
                    'group' => 'reservation',
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bamboo_printers');
    }
};
