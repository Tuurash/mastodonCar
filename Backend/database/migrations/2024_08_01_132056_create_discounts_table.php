<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDiscountsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100);
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('type')->default(1);
            $table->double('amount', 8, 2)->nullable();
            $table->boolean('use_percentage')->default(0);
            $table->double('percentage', 5, 2)->nullable();
            $table->double('max_amount', 8, 2)->nullable();
            $table->string('code', 30)->unique()->nullable()->comment('unique coupon code');
            //$table->unsignedMediumInteger('min_order_qty')->nullable();
            //$table->double('min_order_amount', 8, 2)->nullable();
            //$table->unsignedTinyInteger('district_id')->comment('districts.id');
            //$table->unsignedTinyInteger('sub_district_id')->nullable()->comment('sub_districts.id');
            //$table->unsignedTinyInteger('thana_id')->nullable()->comment('thanas.id');
            //$table->unsignedBigInteger('resource_id')->nullable()->comment('resources from storage server or local db');
            $table->timestamp('active_from', 0)->nullable();
            $table->timestamp('expire_at', 0)->nullable();
            $table->boolean('is_valid')->default(1);
            $table->unsignedTinyInteger('usage_type')->default(1)->comment('1=unlimited,2=n times only, 3=n times per customer');
            //$table->unsignedMediumInteger('limitation_times')->nullable();
            //$table->string('image')->nullable();
            $table->boolean('is_active')->default(1);
            $table->unsignedBigInteger('created_by')->nullable()->comment('users.id');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('users.id');
            $table->unsignedBigInteger('deleted_by')->nullable()->comment('users.id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('discounts');
    }
}
