<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_id')->constrained('tables')->onDelete('cascade');
            $table->string('order_mode')->default('Dine-in');
            $table->decimal('total_price', 10, 2)->default(0.00);
            $table->string('status')->default('Pending'); // Pending, Preparing, Completed
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
