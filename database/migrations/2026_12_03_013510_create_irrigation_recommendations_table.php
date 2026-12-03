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
        Schema::create('irrigation_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained('farm_locations')->cascadeOnDelete();
            $table->string('recommendation');
            $table->text('reason');
            $table->string('status')->default('pending');
            $table->timestamps();

            $table->index(['location_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('irrigation_recommendations');
    }
};
