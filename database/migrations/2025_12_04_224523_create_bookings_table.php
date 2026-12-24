<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('users');
            $table->foreignId('apartment_id')->constrained('apartments');

            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('total_price', 10, 2);

            $table->string('payment_method')->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('location_info')->nullable();


            $table->enum('status', ['pending_owner_approval', 'confirmed', 'cancelled', 'completed', 'modified_pending_owner'])->default('pending_owner_approval');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
