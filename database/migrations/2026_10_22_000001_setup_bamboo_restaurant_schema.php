<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('categories')) {
            Schema::table('categories', function (Blueprint $table) {
                if (!Schema::hasColumn('categories', 'name_vi')) {
                    $table->string('name_vi')->nullable()->after('name');
                }
                if (!Schema::hasColumn('categories', 'description_vi')) {
                    $table->text('description_vi')->nullable()->after('description');
                }
                if (!Schema::hasColumn('categories', 'printer_station')) {
                    $table->string('printer_station', 32)->default('kitchen')->after('status');
                }
            });
        }

        if (Schema::hasTable('menus')) {
            Schema::table('menus', function (Blueprint $table) {
                if (!Schema::hasColumn('menus', 'menu_name_vi')) {
                    $table->string('menu_name_vi')->nullable()->after('menu_name');
                }
                if (!Schema::hasColumn('menus', 'menu_description_vi')) {
                    $table->text('menu_description_vi')->nullable()->after('menu_description');
                }
                if (!Schema::hasColumn('menus', 'printer_station')) {
                    $table->string('printer_station', 32)->nullable()->after('menu_status');
                }
                if (!Schema::hasColumn('menus', 'image_url')) {
                    $table->string('image_url')->nullable()->after('printer_station');
                }
            });
        }

        if (Schema::hasTable('dining_tables')) {
            Schema::table('dining_tables', function (Blueprint $table) {
                if (!Schema::hasColumn('dining_tables', 'table_code')) {
                    $table->string('table_code', 32)->nullable()->index()->after('name');
                }
                if (!Schema::hasColumn('dining_tables', 'qr_token')) {
                    $table->string('qr_token', 64)->nullable()->index()->after('table_code');
                }
                if (!Schema::hasColumn('dining_tables', 'zone_code')) {
                    $table->string('zone_code', 32)->default('indoor')->index()->after('qr_token');
                }
                if (!Schema::hasColumn('dining_tables', 'zone_name')) {
                    $table->string('zone_name', 64)->default('Trong Nhà')->after('zone_code');
                }
                if (!Schema::hasColumn('dining_tables', 'current_status')) {
                    $table->string('current_status', 32)->default('available')->after('zone_name');
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (!Schema::hasColumn('orders', 'dining_table_id')) {
                    $table->unsignedBigInteger('dining_table_id')->nullable()->index()->after('location_id');
                }
                if (!Schema::hasColumn('orders', 'table_session_id')) {
                    $table->unsignedBigInteger('table_session_id')->nullable()->index()->after('dining_table_id');
                }
                if (!Schema::hasColumn('orders', 'order_source')) {
                    $table->string('order_source', 32)->default('web')->after('order_type');
                }
                if (!Schema::hasColumn('orders', 'round_number')) {
                    $table->unsignedInteger('round_number')->default(1)->after('order_source');
                }
            });
        }

        if (!Schema::hasTable('bamboo_table_sessions')) {
            Schema::create('bamboo_table_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('dining_table_id')->index();
                $table->string('session_code', 64)->unique();
                $table->string('status', 32)->default('open')->index(); // open, billing, closed
                $table->unsignedInteger('guest_count')->default(2);
                $table->unsignedInteger('total_rounds')->default(0);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('discount_amount', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->string('payment_method', 32)->nullable(); // cash, bank_transfer, card
                $table->string('payment_status', 32)->default('unpaid'); // unpaid, paid
                $table->decimal('cash_received', 15, 2)->nullable();
                $table->decimal('change_due', 15, 2)->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('opened_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('bamboo_service_calls')) {
            Schema::create('bamboo_service_calls', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('dining_table_id')->index();
                $table->unsignedBigInteger('table_session_id')->nullable()->index();
                $table->string('call_type', 32)->default('waiter'); // waiter, ice_utensils, bill, other
                $table->string('message')->nullable();
                $table->string('status', 32)->default('pending')->index(); // pending, acknowledged, completed
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('bamboo_print_jobs')) {
            Schema::create('bamboo_print_jobs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->unsignedBigInteger('dining_table_id')->nullable()->index();
                $table->string('station', 32)->index(); // kitchen, bar, receipt, proforma
                $table->string('paper_width', 16)->default('80mm'); // 80mm, 58mm
                $table->string('connection_type', 32)->default('relay'); // lan, wifi, usb, bluetooth, sunmi, relay
                $table->string('printer_target')->nullable(); // IP:Port or device name
                $table->json('payload');
                $table->string('status', 32)->default('pending')->index(); // pending, printed, failed
                $table->unsignedInteger('attempts')->default(0);
                $table->timestamp('printed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bamboo_print_jobs');
        Schema::dropIfExists('bamboo_service_calls');
        Schema::dropIfExists('bamboo_table_sessions');
    }
};
