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
        Schema::table('shop_payments', function (Blueprint $table) {
            $table->dropColumn('order_id');

            $table->string('paymentable_type')->after('id');
            $table->unsignedBigInteger('paymentable_id')->after('paymentable_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shop_payments', function (Blueprint $table) {
            $table->dropColumn(['paymentable_type', 'paymentable_id']);

            $table->unsignedBigInteger('order_id')->after('id');
        });
    }
};
