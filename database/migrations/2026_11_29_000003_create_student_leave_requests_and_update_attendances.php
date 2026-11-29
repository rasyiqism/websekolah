<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_leave_requests')) {
            Schema::create('student_leave_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
                $table->enum('type', ['sakit', 'izin', 'dispen'])->default('sakit');
                $table->date('start_date');
                $table->date('end_date');
                $table->text('reason');
                $table->string('attachment_path')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_notes')->nullable();
                $table->timestamps();

                $table->index(['student_id', 'status']);
            });
        }

        if (DB::getDriverName() === 'mysql') {
            Schema::table('attendances', function (Blueprint $table) {
                if (! Schema::hasColumn('attendances', 'schedule_id')) {
                    $table->foreignId('schedule_id')->nullable()->after('class_id')->constrained('schedules')->nullOnDelete();
                }
                if (! Schema::hasColumn('attendances', 'period_start')) {
                    $table->unsignedTinyInteger('period_start')->default(0)->after('date');
                }
                if (! Schema::hasColumn('attendances', 'period_count')) {
                    $table->unsignedTinyInteger('period_count')->default(1)->after('period_start');
                }
                if (! Schema::hasColumn('attendances', 'leave_request_id')) {
                    $table->foreignId('leave_request_id')->nullable()->after('notes')->constrained('student_leave_requests')->nullOnDelete();
                }
            });

            // Add new unique index BEFORE dropping old one so MySQL FK on student_id keeps a backing index
            $indexes = collect(DB::select('SHOW INDEX FROM attendances'))->pluck('Key_name');
            if (! $indexes->contains('attendances_student_date_period_unique')) {
                Schema::table('attendances', function (Blueprint $table) {
                    $table->unique(['student_id', 'date', 'period_start'], 'attendances_student_date_period_unique');
                });
            }
            if ($indexes->contains('attendances_student_id_date_unique')) {
                Schema::table('attendances', function (Blueprint $table) {
                    $table->dropUnique('attendances_student_id_date_unique');
                });
            }
        } else {
            Schema::disableForeignKeyConstraints();
            Schema::create('attendances_new', function (Blueprint $table) {
                $table->id();
                $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
                $table->foreignId('schedule_id')->nullable()->constrained('schedules')->nullOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->date('date');
                $table->unsignedTinyInteger('period_start')->default(0);
                $table->unsignedTinyInteger('period_count')->default(1);
                $table->enum('status', ['hadir', 'sakit', 'izin', 'alpa']);
                $table->string('notes')->nullable();
                $table->foreignId('leave_request_id')->nullable()->constrained('student_leave_requests')->nullOnDelete();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['student_id', 'date', 'period_start'], 'attendances_student_date_period_unique');
            });
            DB::statement('INSERT INTO attendances_new (id, class_id, student_id, date, status, notes, recorded_by, created_at, updated_at) SELECT id, class_id, student_id, date, status, notes, recorded_by, created_at, updated_at FROM attendances');
            Schema::drop('attendances');
            Schema::rename('attendances_new', 'attendances');
            Schema::enableForeignKeyConstraints();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_leave_requests');
    }
};
