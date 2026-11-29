<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_periods', function (Blueprint $table) {
            $table->id();
            $table->string('group_name', 80)->default('Umum');
            $table->string('name', 80);
            $table->unsignedTinyInteger('period_number')->nullable();
            $table->enum('type', ['lesson', 'break'])->default('lesson');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('duration_minutes')->default(35);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['group_name', 'sort_order']);
        });

        Schema::create('school_holidays', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('type', ['national', 'religious', 'school'])->default('national');
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->string('schedule_group', 80)->default('Umum')->after('capacity');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE schedules MODIFY COLUMN day_of_week ENUM('sabtu', 'ahad', 'senin', 'selasa', 'rabu', 'kamis', 'jumat') NOT NULL");
            Schema::table('schedules', function (Blueprint $table) {
                $table->unsignedTinyInteger('period_start')->default(1)->after('day_of_week');
                $table->unsignedTinyInteger('period_count')->default(1)->after('period_start');
                $table->string('room', 80)->nullable()->after('end_time');
            });
        } else {
            Schema::disableForeignKeyConstraints();
            Schema::create('schedules_new', function (Blueprint $table) {
                $table->id();
                $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
                $table->enum('day_of_week', ['sabtu', 'ahad', 'senin', 'selasa', 'rabu', 'kamis', 'jumat']);
                $table->unsignedTinyInteger('period_start')->default(1);
                $table->unsignedTinyInteger('period_count')->default(1);
                $table->time('start_time');
                $table->time('end_time');
                $table->string('room', 80)->nullable();
                $table->timestamps();
            });
            DB::statement('INSERT INTO schedules_new (id, class_id, subject_id, teacher_id, day_of_week, start_time, end_time, created_at, updated_at) SELECT id, class_id, subject_id, teacher_id, day_of_week, start_time, end_time, created_at, updated_at FROM schedules');
            Schema::drop('schedules');
            Schema::rename('schedules_new', 'schedules');
            Schema::enableForeignKeyConstraints();
        }

        Schema::create('teacher_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('period_start')->default(1);
            $table->unsignedTinyInteger('period_count')->default(1);
            $table->enum('status', ['hadir', 'izin', 'sakit', 'alpa', 'digantikan'])->default('hadir');
            $table->foreignId('substitute_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->string('teaching_topic', 255)->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['schedule_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_attendances');
        Schema::table('classes', function (Blueprint $table) {
            $table->dropColumn('schedule_group');
        });
        Schema::dropIfExists('school_holidays');
        Schema::dropIfExists('lesson_periods');
    }
};
