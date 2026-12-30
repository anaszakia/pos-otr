<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jastip_session_id')->constrained('jastip_sessions')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedBigInteger('price');
            $table->boolean('is_stock_limited')->default(false);
            $table->unsignedInteger('stock_quantity')->nullable();
            $table->boolean('is_available')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_menus');
    }
};
