<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_ids', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            // Id interno de Moodle. Nunca el NIA ni el email
            $table->string('external_id');
            $table->morphs('entity');
            $table->timestamps();
            $table->unique(['source', 'entity_type', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_ids');
    }
};
