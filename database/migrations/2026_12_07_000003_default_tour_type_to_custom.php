<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', fn (Blueprint $table) => $table->string('tour_type')->default('custom')->change());
    }

    public function down(): void
    {
        Schema::table('tours', fn (Blueprint $table) => $table->string('tour_type')->default('group_tour')->change());
    }
};
