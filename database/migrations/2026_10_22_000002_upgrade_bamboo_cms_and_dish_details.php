<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('menus')) {
            Schema::table('menus', function (Blueprint $table) {
                if (!Schema::hasColumn('menus', 'ingredients_vi')) {
                    $table->text('ingredients_vi')->nullable()->after('menu_description_vi');
                }
                if (!Schema::hasColumn('menus', 'ingredients_en')) {
                    $table->text('ingredients_en')->nullable()->after('ingredients_vi');
                }
                if (!Schema::hasColumn('menus', 'prep_time_minutes')) {
                    $table->unsignedInteger('prep_time_minutes')->default(15)->after('ingredients_en');
                }
                if (!Schema::hasColumn('menus', 'serving_size_vi')) {
                    $table->string('serving_size_vi', 120)->nullable()->after('prep_time_minutes');
                }
                if (!Schema::hasColumn('menus', 'serving_size_en')) {
                    $table->string('serving_size_en', 120)->nullable()->after('serving_size_vi');
                }
                if (!Schema::hasColumn('menus', 'highlight_tag_vi')) {
                    $table->string('highlight_tag_vi', 120)->nullable()->after('serving_size_en');
                }
                if (!Schema::hasColumn('menus', 'highlight_tag_en')) {
                    $table->string('highlight_tag_en', 120)->nullable()->after('highlight_tag_vi');
                }
            });
        }

        if (!Schema::hasTable('bamboo_reservations')) {
            Schema::create('bamboo_reservations', function (Blueprint $table) {
                $table->id();
                $table->string('reservation_code', 32)->unique();
                $table->string('customer_name', 120);
                $table->string('customer_phone', 40);
                $table->string('customer_email', 120)->nullable();
                $table->unsignedInteger('guest_count')->default(2);
                $table->date('reservation_date')->index();
                $table->string('reservation_time', 16);
                $table->string('preferred_zone', 32)->default('indoor'); // indoor, beach
                $table->unsignedBigInteger('assigned_table_id')->nullable()->index();
                $table->text('notes')->nullable();
                $table->string('status', 32)->default('pending')->index(); // pending, confirmed, seated, cancelled
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('bamboo_cms_settings')) {
            Schema::create('bamboo_cms_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->longText('value')->nullable();
                $table->string('group', 50)->default('general');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bamboo_cms_settings');
        Schema::dropIfExists('bamboo_reservations');
    }
};
