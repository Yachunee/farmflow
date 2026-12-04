<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Give devices a non-guessable public key for admin URLs; the integer id stays the internal key.
     */
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique()->after('id');
        });

        DB::table('devices')->whereNull('uuid')->orderBy('id')->each(function (object $device) {
            DB::table('devices')->where('id', $device->id)->update(['uuid' => (string) Str::uuid7()]);
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
            $table->dropColumn('uuid');
        });
    }
};
