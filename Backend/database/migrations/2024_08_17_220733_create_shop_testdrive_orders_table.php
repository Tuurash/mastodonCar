<?php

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
        Schema::create('shop_testdrive_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32);
            $table->unsignedBigInteger('shop_customer_id')->nullable();
            $table->string('name');
            $table->string('nid', 20)->nullable();
            $table->string('phone', 15);
            $table->string('email')->nullable();
            $table->date('order_date')->nullable();
            $table->time('start_time');
            $table->unsignedBigInteger('shop_product_id');
            $table->unsignedBigInteger('testdrive_id');
            //$table->date('package_date');
            $table->time('time_from')->nullable();
            $table->time('time_to')->nullable();
            $table->unsignedTinyInteger('duration');
            $table->decimal('testdrive_price', 8, 2);
            $table->unsignedBigInteger('addon_id')->nullable();
            $table->unsignedTinyInteger('extra_persons')->nullable();
            $table->decimal('price_per_person')->nullable();
            $table->decimal('price_per_meal')->nullable();
            $table->decimal('addon_total_price')->nullable()->default(0);
            $table->decimal('total_price', 8, 2);
            $table->string('currency')->default('bdt');
            $table->enum('status', ['new', 'processing', 'shipped', 'delivered', 'cancelled'])->default('new');
            $table->string('payment_type', 30)->nullable()->default('AmarPay');
            $table->boolean('payment_status')->default(false);
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shop_testdrive_orders');
    }
};
