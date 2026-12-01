<?php

use App\Enums\OrderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('checkout_token', 64)->nullable()->unique();
            $table->enum(
                'status',
                array_column(OrderStatus::cases(), 'value')
            )->default(OrderStatus::Processing->value);
            $table->unsignedBigInteger('total')->nullable();
            $table->json('items')->nullable();
            $table->json('stock_shortage')->nullable();
            $table->string('invoice')->nullable()->unique();
            $table->string('address');
            $table->string('phone', 10);
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->string('payment_status')->nullable();

            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('dispatcher_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('delivery_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
