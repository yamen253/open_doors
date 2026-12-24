<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {


    Schema::create('apartments', function (Blueprint $table) {
        $table->id();
        $table->foreignId('owner_id')->constrained('users')->onDelete('cascade');
        $table->string('province');
        $table->string('city');
        $table->integer('price_per_night');
        $table->text('description');
        $table->string('image')->nullable();
        $table->decimal('average_rating', 3, 2)->default(0);
        $table->integer('ratings_count')->default(0);
        $table->unsignedSmallInteger('number_of_rooms')->default(1);
        $table->json('other_specifications')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });


    }

    public function down(): void
    {
        Schema::dropIfExists('apartments');
    }
};
