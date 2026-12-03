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
        Schema::create('device_sensors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('farm_locations')->nullOnDelete();
            $table->string('sensor_type')->default('soil_moisture');
            $table->unsignedTinyInteger('channel_number');
            $table->unsignedSmallInteger('calibration_dry')->nullable();
            $table->unsignedSmallInteger('calibration_wet')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['device_id', 'channel_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_sensors');
    }
};
