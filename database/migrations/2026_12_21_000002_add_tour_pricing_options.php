<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->json('pricing_options')->nullable();
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->string('selected_pricing_option', 36)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('leads', fn (Blueprint $table) => $table->dropColumn('selected_pricing_option'));
        Schema::table('tours', fn (Blueprint $table) => $table->dropColumn('pricing_options'));
    }
};
