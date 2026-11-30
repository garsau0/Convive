<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trusted_adults', function (Blueprint $table) {
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // 1 = persona de confianza principal, la que recibe el aviso si el alumno no elige
            $table->unsignedSmallInteger('position');
            $table->primary(['student_id', 'user_id']);
            $table->unique(['student_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trusted_adults');
    }
};
