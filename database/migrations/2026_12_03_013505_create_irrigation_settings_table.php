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
        Schema::create('irrigation_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->unique()->constrained('farm_locations')->cascadeOnDelete();
            $table->decimal('dry_threshold', 5, 2)->default(40);
            $table->decimal('wet_threshold', 5, 2)->default(60);
            $table->unsignedInteger('max_runtime_seconds')->default(600);
            $table->boolean('weather_aware')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('irrigation_settings');
    }
};
