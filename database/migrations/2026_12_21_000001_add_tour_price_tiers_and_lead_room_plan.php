<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->json('price_tiers')->nullable();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->json('room_plan')->nullable();
            $table->json('booking_price_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['room_plan', 'booking_price_snapshot']);
        });
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn('price_tiers');
        });
    }
};
