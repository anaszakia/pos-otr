<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_sessions', function (Blueprint $table) {
            $table->dateTime('order_start_at')->nullable()->after('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_sessions', function (Blueprint $table) {
            $table->dropColumn('order_start_at');
        });
    }
};
