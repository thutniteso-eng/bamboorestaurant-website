<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bamboo_payment_corrections')) {
            Schema::create('bamboo_payment_corrections', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('session_id')->index();
                $table->string('from_method', 32);
                $table->string('to_method', 32);
                $table->unsignedBigInteger('admin_user_id')->nullable()->index();
                $table->string('reason', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bamboo_payment_corrections');
    }
};
