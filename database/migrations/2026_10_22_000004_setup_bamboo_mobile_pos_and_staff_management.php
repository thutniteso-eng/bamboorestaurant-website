<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Enhance admin_users for Mobile POS Auth, RBAC, Quick PIN & Staff Management
        if (Schema::hasTable('admin_users')) {
            Schema::table('admin_users', function (Blueprint $table) {
                if (!Schema::hasColumn('admin_users', 'pin_code')) {
                    $table->string('pin_code', 12)->nullable()->index()->after('password');
                }
                if (!Schema::hasColumn('admin_users', 'pos_role')) {
                    $table->string('pos_role', 32)->default('waiter')->index()->after('user_role_id');
                }
                if (!Schema::hasColumn('admin_users', 'api_token')) {
                    $table->string('api_token', 128)->nullable()->index()->after('remember_token');
                }
                if (!Schema::hasColumn('admin_users', 'permissions_json')) {
                    $table->text('permissions_json')->nullable()->after('sale_permission');
                }
                if (!Schema::hasColumn('admin_users', 'avatar_color')) {
                    $table->string('avatar_color', 24)->default('#2D6A3E')->after('name');
                }
            });
        }

        // 2. Create bamboo_staff_shifts table for Check-in / Check-out tracking
        if (!Schema::hasTable('bamboo_staff_shifts')) {
            Schema::create('bamboo_staff_shifts', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id')->index();
                $table->string('staff_name', 120);
                $table->string('pos_role', 32)->default('waiter');
                $table->date('shift_date')->index();
                $table->timestamp('check_in_at')->nullable();
                $table->timestamp('check_out_at')->nullable();
                $table->decimal('opening_cash', 15, 2)->default(0);
                $table->decimal('closing_cash', 15, 2)->nullable();
                $table->integer('orders_handled')->default(0);
                $table->decimal('revenue_collected', 15, 2)->default(0);
                $table->string('device_info', 150)->nullable();
                $table->string('note', 255)->nullable();
                $table->string('status', 24)->default('open')->index(); // open, closed
                $table->timestamps();
            });
        }

        // 3. Enhance orders for Offline UUID deduplication, 4-stage POS status, and Staff tracking
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (!Schema::hasColumn('orders', 'client_order_uuid')) {
                    $table->string('client_order_uuid', 64)->nullable()->index()->after('hash');
                }
                if (!Schema::hasColumn('orders', 'pos_status')) {
                    // pending_confirm -> cooking -> ready -> completed
                    $table->string('pos_status', 32)->default('pending_confirm')->index()->after('status_id');
                }
                if (!Schema::hasColumn('orders', 'staff_user_id')) {
                    $table->unsignedBigInteger('staff_user_id')->nullable()->index()->after('assignee_id');
                }
                if (!Schema::hasColumn('orders', 'staff_name')) {
                    $table->string('staff_name', 120)->nullable()->after('staff_user_id');
                }
            });
        }

        // 4. Enhance order_menus for per-item Kitchen/Bar status tracking
        if (Schema::hasTable('order_menus')) {
            Schema::table('order_menus', function (Blueprint $table) {
                if (!Schema::hasColumn('order_menus', 'item_status')) {
                    $table->string('item_status', 32)->default('pending')->after('comment');
                }
                if (!Schema::hasColumn('order_menus', 'printer_station')) {
                    $table->string('printer_station', 32)->default('kitchen')->after('item_status');
                }
            });
        }

        // 5. Enhance bamboo_print_jobs for Sunmi Auto-Print device claiming & receipt auto-print
        if (Schema::hasTable('bamboo_print_jobs')) {
            Schema::table('bamboo_print_jobs', function (Blueprint $table) {
                if (!Schema::hasColumn('bamboo_print_jobs', 'job_type')) {
                    // kitchen_ticket, bar_ticket, customer_receipt
                    $table->string('job_type', 32)->default('station_ticket')->index()->after('station');
                }
                if (!Schema::hasColumn('bamboo_print_jobs', 'claimed_by_device')) {
                    $table->string('claimed_by_device', 120)->nullable()->after('status');
                }
            });
        }

        // 6. Seed default role permissions & sample staff accounts for Bamboo Restaurant
        $rolePermissions = [
            'manager' => [
                'can_view_tables' => true,
                'can_create_order' => true,
                'can_edit_qty' => true,
                'can_delete_sent_item' => true,
                'can_apply_discount' => true,
                'can_transfer_table' => true,
                'can_checkout_bill' => true,
                'can_reprint_bill' => true,
                'can_update_kds' => true,
                'can_view_reports' => true,
                'can_manage_staff' => true,
                'can_manage_printers' => true,
            ],
            'cashier' => [
                'can_view_tables' => true,
                'can_create_order' => true,
                'can_edit_qty' => true,
                'can_delete_sent_item' => true,
                'can_apply_discount' => true,
                'can_transfer_table' => true,
                'can_checkout_bill' => true,
                'can_reprint_bill' => true,
                'can_update_kds' => true,
                'can_view_reports' => true,
                'can_manage_staff' => false,
                'can_manage_printers' => true,
            ],
            'waiter' => [
                // Flexible permissions per owner preference: Waiter can also checkout & print bill on handheld Sunmi at table
                'can_view_tables' => true,
                'can_create_order' => true,
                'can_edit_qty' => true,
                'can_delete_sent_item' => false,
                'can_apply_discount' => false,
                'can_transfer_table' => true,
                'can_checkout_bill' => true,
                'can_reprint_bill' => true,
                'can_update_kds' => true,
                'can_view_reports' => false,
                'can_manage_staff' => false,
                'can_manage_printers' => false,
            ],
            'kitchen' => [
                'can_view_tables' => true,
                'can_create_order' => false,
                'can_edit_qty' => false,
                'can_delete_sent_item' => false,
                'can_apply_discount' => false,
                'can_transfer_table' => false,
                'can_checkout_bill' => false,
                'can_reprint_bill' => true,
                'can_update_kds' => true,
                'can_view_reports' => false,
                'can_manage_staff' => false,
                'can_manage_printers' => false,
            ],
        ];

        $randomPin = static fn (): string => str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        $seedDefaultPassword = env('BAMBOO_SEED_DEFAULT_PASSWORD') ?: Str::random(16);

        // Update existing admin user #1 without setting a predictable PIN
        $admin = DB::table('admin_users')->where('user_id', 1)->first();
        if ($admin) {
            DB::table('admin_users')->where('user_id', 1)->update([
                'name' => $admin->name ?: 'Quản Lý Bamboo',
                'telephone' => $admin->telephone ?: '0989259626',
                'pos_role' => 'manager',
                'pin_code' => $admin->pin_code ?: $randomPin(),
                'avatar_color' => '#1B432C',
                'permissions_json' => json_encode($rolePermissions['manager'], JSON_UNESCAPED_UNICODE),
                'api_token' => $admin->api_token ?: hash('sha256', 'bamboo-admin-token-' . Str::random(32)),
                'updated_at' => now(),
            ]);
        }

        // Seed default staff accounts if not already created (with non-predictable initial PINs/passwords)
        $defaultStaffs = [
            [
                'username' => 'thungan',
                'name' => 'Thu Ngân Quầy Chính',
                'email' => 'cashier@bamboorestaurant.vn',
                'telephone' => '0989259627',
                'user_role_id' => 2,
                'pos_role' => 'cashier',
                'pin_code' => $randomPin(),
                'avatar_color' => '#0F766E',
                'group_id' => 6,
                'permissions' => $rolePermissions['cashier'],
            ],
            [
                'username' => 'phucvu1',
                'name' => 'Phục Vụ Khu Nhà Tre',
                'email' => 'waiter.indoor@bamboorestaurant.vn',
                'telephone' => '0989259628',
                'user_role_id' => 3,
                'pos_role' => 'waiter',
                'pin_code' => $randomPin(),
                'avatar_color' => '#2D6A3E',
                'group_id' => 7,
                'permissions' => $rolePermissions['waiter'],
            ],
            [
                'username' => 'phucvu2',
                'name' => 'Phục Vụ Khu Bãi Cát',
                'email' => 'waiter.beach@bamboorestaurant.vn',
                'telephone' => '0989259629',
                'user_role_id' => 3,
                'pos_role' => 'waiter',
                'pin_code' => $randomPin(),
                'avatar_color' => '#B45309',
                'group_id' => 7,
                'permissions' => $rolePermissions['waiter'],
            ],
            [
                'username' => 'bepbar',
                'name' => 'Bếp Trưởng & Pha Chế',
                'email' => 'kitchen@bamboorestaurant.vn',
                'telephone' => '0989259630',
                'user_role_id' => 3,
                'pos_role' => 'kitchen',
                'pin_code' => $randomPin(),
                'avatar_color' => '#9E2A2B',
                'group_id' => 8,
                'permissions' => $rolePermissions['kitchen'],
            ],
        ];

        foreach ($defaultStaffs as $st) {
            $exists = DB::table('admin_users')->where('username', $st['username'])->first();
            if (!$exists) {
                $newUserId = DB::table('admin_users')->insertGetId([
                    'name' => $st['name'],
                    'email' => $st['email'],
                    'telephone' => $st['telephone'],
                    'user_role_id' => $st['user_role_id'],
                    'pos_role' => $st['pos_role'],
                    'status' => 1,
                    'sale_permission' => 1,
                    'username' => $st['username'],
                    'password' => Hash::make($seedDefaultPassword),
                    'pin_code' => $st['pin_code'],
                    'avatar_color' => $st['avatar_color'],
                    'permissions_json' => json_encode($st['permissions'], JSON_UNESCAPED_UNICODE),
                    'super_user' => 0,
                    'is_activated' => 1,
                    'activated_at' => now(),
                    'api_token' => hash('sha256', 'bamboo-staff-' . $st['username'] . '-' . Str::random(24)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if (Schema::hasTable('admin_users_groups')) {
                    DB::table('admin_users_groups')->insertOrIgnore([
                        'user_id' => $newUserId,
                        'user_group_id' => $st['group_id'],
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bamboo_staff_shifts');
    }
};
