<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('mobile_number')->unique();
            $table->enum('user_type', ['tenant', 'owner']);
            $table->string('first_name');
            $table->string('last_name');
            $table->string('personal_photo_path');
            $table->date('date_of_birth');
            $table->string('id_photo_path');
            $table->boolean('is_approved')->default(false);
            $table->string('password');
            $table->text('fcm_token')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');

    }

};
