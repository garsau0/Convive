<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('witness_reports', function (Blueprint $table) {
            $table->id();
            // Sin usuario ni IP: el aviso del testigo tiene que ser anónimo de verdad
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('what');
            $table->string('when_label')->nullable();
            $table->text('description')->nullable();
            $table->string('status')->default('new');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('witness_reports');
    }
};
