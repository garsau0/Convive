<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pairing_codes', function (Blueprint $table) {
            $table->boolean('reusable')->default(false)->after('code_hash');
            $table->index(['code_hash', 'used_at']);
        });

        Schema::table('devices', function (Blueprint $table) {
            // Al revocar el token de la pulsera se borra también su fila en devices
            $table->foreignId('personal_access_token_id')->nullable()->after('student_id')
                ->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('personal_access_token_id');
        });

        Schema::table('pairing_codes', function (Blueprint $table) {
            $table->dropIndex(['code_hash', 'used_at']);
            $table->dropColumn('reusable');
        });
    }
};
