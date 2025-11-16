<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOtpVerificationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('otp_verifications', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('phone_verification');
            $table->unsignedBigInteger('user_id')->nullable()->comment('users.id');
            $table->string('phone', 15);
            $table->string('otp');
            $table->timestamps();
            $table->softDeletes($column = 'deleted_at', $precision = 0);
            $table->timestamp('expired_at')->nullable();
            $table->boolean('status')->default(0)->comment('1=verified');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('otp_verifications');
    }
}
