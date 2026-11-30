<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->timestamp('occurred_at');
            $table->enum('type', ['absence', 'late_arrival']);
            $table->enum('justification', ['justified', 'unjustified', 'unknown'])->nullable();
            $table->string('source')->default('manual');
            $table->string('fixture_key')->nullable()->unique();
            $table->timestamps();
            $table->index(['student_id', 'occurred_at']);
        });

        Schema::create('behavior_warnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->timestamp('occurred_at');
            $table->enum('category', ['respect', 'coexistence', 'care']);
            $table->string('description', 240);
            $table->string('source')->default('manual');
            $table->string('fixture_key')->nullable()->unique();
            $table->timestamps();
            $table->index(['student_id', 'occurred_at']);
            $table->index(['category', 'occurred_at']);
        });

        Schema::create('school_context_coverages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->enum('data_type', ['attendance', 'warnings']);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->enum('status', ['available', 'partial', 'unavailable']);
            $table->string('source')->default('manual');
            $table->string('fixture_key')->nullable()->unique();
            $table->timestamps();
            $table->index(['student_id', 'data_type', 'starts_on', 'ends_on']);
        });

        // SQLite no admite ALTER TABLE ... ADD CONSTRAINT; en PostgreSQL (CI y servidor) sí se crean
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE attendance_records ADD CONSTRAINT attendance_justification_matches_type CHECK ((type = 'absence' AND justification IS NOT NULL) OR (type = 'late_arrival' AND justification IS NULL))");
            DB::statement('ALTER TABLE school_context_coverages ADD CONSTRAINT school_context_coverage_dates_valid CHECK (starts_on <= ends_on)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_context_coverages');
        Schema::dropIfExists('behavior_warnings');
        Schema::dropIfExists('attendance_records');
    }
};
