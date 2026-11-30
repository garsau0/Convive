<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_activity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->timestamp('last_access_at')->nullable();
            $table->unsignedInteger('assignments_due')->default(0);
            $table->unsignedInteger('assignments_submitted')->default(0);
            $table->decimal('grade_percent', 5, 2)->nullable();
            $table->timestamp('synced_at');
            $table->timestamps();
            $table->unique(['student_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_activity');
    }
};
