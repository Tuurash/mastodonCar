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
        Schema::create('shop_testdrive_addons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('testdrive_id');
            $table->unsignedBigInteger('shop_product_id')->nullable();
            //$table->enum('name', ['Extra Person', 'Meal Combo']);
            $table->decimal('price_per_person', 8, 2);
            $table->unsignedTinyInteger('max_persons');
            $table->decimal('price_per_meal', 8, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shop_testdrive_addons');
    }
};
