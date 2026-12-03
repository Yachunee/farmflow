<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hourly Open-Meteo fields used by the irrigation engine; one row per farm per hour (UTC).
     */
    public function up(): void
    {
        Schema::table('weather_records', function (Blueprint $table) {
            $table->decimal('et0_mm', 5, 2)->nullable()->after('rain_probability');
            $table->unsignedSmallInteger('weather_code')->nullable()->after('et0_mm');
            $table->decimal('wind_speed', 5, 1)->nullable()->after('weather_code');
            $table->unique(['farm_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::table('weather_records', function (Blueprint $table) {
            $table->dropUnique(['farm_id', 'recorded_at']);
            $table->dropColumn(['et0_mm', 'weather_code', 'wind_speed']);
        });
    }
};
