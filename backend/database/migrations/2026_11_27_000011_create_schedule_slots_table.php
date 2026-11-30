<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            // 1 = lunes … 7 = domingo (ISO-8601, como Carbon::dayOfWeekIso)
            $table->unsignedTinyInteger('weekday');
            $table->string('starts_at', 5);
            $table->string('ends_at', 5);
            $table->string('kind');
            $table->string('title');
            $table->string('pictogram_url')->nullable();
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['student_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_slots');
    }
};
