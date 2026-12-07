<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_destinations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('normalized_name')->unique();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        DB::table('tours')->select('id', 'planning_details')->chunkById(200, function ($tours) {
            $destinations = [];
            foreach ($tours as $tour) {
                $name = trim((string) (json_decode($tour->planning_details ?? '{}', true)['destination'] ?? ''));
                if ($name !== '') {
                    $key = Str::lower($name);
                    $destinations[$key] = ['name' => $name, 'normalized_name' => $key, 'created_at' => now(), 'updated_at' => now()];
                }
            }
            if ($destinations !== []) {
                DB::table('tour_destinations')->insertOrIgnore(array_values($destinations));
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_destinations');
    }
};
