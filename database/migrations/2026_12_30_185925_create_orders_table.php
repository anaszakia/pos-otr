<?php

use App\Enums\OrderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('source')->index();
            $table->foreignId('jastip_session_id')->nullable()->constrained('jastip_sessions')->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_whatsapp', 30)->nullable();
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->string('status')->default(OrderStatus::PendingPayment->value)->index();
            $table->text('notes')->nullable();
            $table->dateTime('ordered_at')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
