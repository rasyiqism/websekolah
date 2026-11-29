<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ppdb_registrations', function (Blueprint $table) {
            if (! Schema::hasColumn('ppdb_registrations', 'latitude')) {
                $table->decimal('latitude', 10, 8)->nullable()->after('address');
            }
            if (! Schema::hasColumn('ppdb_registrations', 'longitude')) {
                $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'status')) {
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->after('payment_proof_path');
            }
            if (! Schema::hasColumn('payments', 'rejection_reason')) {
                $table->string('rejection_reason', 255)->nullable()->after('notes');
            }
        });

        if (! Schema::hasTable('parent_student')) {
            Schema::create('parent_student', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['user_id', 'student_id']);
            });
        }

        if (! Schema::hasTable('agendas')) {
            Schema::create('agendas', function (Blueprint $table) {
                $table->id();
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->date('event_date');
                $table->string('location', 150)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('testimonials')) {
            Schema::create('testimonials', function (Blueprint $table) {
                $table->id();
                $table->string('author_name', 150);
                $table->string('author_role', 150);
                $table->text('content');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('discipline_rules')) {
            Schema::create('discipline_rules', function (Blueprint $table) {
                $table->id();
                $table->string('name', 200);
                $table->enum('type', ['violation', 'achievement'])->default('violation');
                $table->integer('points');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('discipline_records')) {
            Schema::create('discipline_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('discipline_rule_id')->constrained('discipline_rules')->cascadeOnDelete();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->date('occurred_at');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('discipline_records');
        Schema::dropIfExists('discipline_rules');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('agendas');
        Schema::dropIfExists('parent_student');

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['status', 'rejection_reason']);
        });

        Schema::table('ppdb_registrations', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
