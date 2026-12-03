<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Columns the irrigation engine needs: planned run and water per recommendation (for savings),
     * a schedule's last run (no double runs), and what started each watering.
     */
    public function up(): void
    {
        Schema::table('irrigation_recommendations', function (Blueprint $table) {
            $table->unsignedInteger('duration_seconds')->nullable()->after('reason');
            $table->decimal('water_liters', 8, 2)->nullable()->after('duration_seconds');
        });

        Schema::table('watering_schedules', function (Blueprint $table) {
            $table->timestamp('last_run_at')->nullable()->after('enabled');
        });

        Schema::table('watering_logs', function (Blueprint $table) {
            $table->string('trigger', 20)->nullable()->after('mode');
        });
    }

    public function down(): void
    {
        Schema::table('irrigation_recommendations', fn (Blueprint $table) => $table->dropColumn(['duration_seconds', 'water_liters']));
        Schema::table('watering_schedules', fn (Blueprint $table) => $table->dropColumn('last_run_at'));
        Schema::table('watering_logs', fn (Blueprint $table) => $table->dropColumn('trigger'));
    }
};
