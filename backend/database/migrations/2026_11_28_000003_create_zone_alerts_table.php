<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zone_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained()->restrictOnDelete();
            $table->string('status')->default('pending');
            $table->timestampTz('triggered_at');
            $table->foreignId('claimed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('claimed_at')->nullable();
            $table->timestampTz('resolved_at')->nullable();
            // button: el botón fijo de la zona (POST /zone-alerts, anónimo). panel: el simulador de la web
            $table->string('source')->default('button');
            // Pulsaciones agrupadas en este aviso (menos de 2 minutos entre una y otra)
            $table->unsignedInteger('presses')->default(1);
            $table->timestampTz('last_pressed_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestampsTz();
            $table->index(['zone_id', 'triggered_at']);
            $table->index(['status', 'triggered_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zone_alerts');
    }
};
