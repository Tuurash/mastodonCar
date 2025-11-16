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
        Schema::table('shipping_charges', function (Blueprint $table) {
            $table->unsignedTinyInteger('type')->nullable()->change();
            $table->string('title', 50)->nullable()->change();
            $table->decimal('charge', 10, 2)->nullable()->change();
            $table->decimal('inside_dhaka', 10, 2)->after('charge');
            $table->decimal('outside_dhaka', 10, 2)->after('inside_dhaka');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipping_charges', function (Blueprint $table) {
            $table->unsignedTinyInteger('type')->change();
            $table->string('title', 50)->change();
            $table->decimal('charge', 10, 2)->change();

            $table->dropColumn(['inside_dhaka', 'outside_dhaka']);
        });
    }
};
