<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zones', function (Blueprint $table) {
            // Clave del botón fijo de la zona (D27), con HMAC de APP_KEY
            $table->string('alert_key_hash')->nullable()->after('nearest_help');
        });
    }

    public function down(): void
    {
        Schema::table('zones', function (Blueprint $table) {
            $table->dropColumn('alert_key_hash');
        });
    }
};
