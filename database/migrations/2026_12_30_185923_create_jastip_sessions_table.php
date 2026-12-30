<?php

use App\Enums\JastipSessionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jastip_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->dateTime('scheduled_at');
            $table->dateTime('order_deadline_at');
            $table->text('description')->nullable();
            $table->string('status')->default(JastipSessionStatus::Draft->value)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jastip_sessions');
    }
};
