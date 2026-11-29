<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('wave_id')->constrained('ppdb_waves')->restrictOnDelete();
            $table->string('registration_number', 50)->unique();
            $table->enum('entry_track', ['zonasi', 'prestasi', 'afirmasi', 'mutasi']);
            $table->string('full_name');
            $table->string('nisn', 20);
            $table->string('nik', 20);
            $table->enum('gender', ['L', 'P']);
            $table->string('birth_place', 100);
            $table->date('birth_date');
            $table->string('religion', 50);
            $table->text('address');
            $table->decimal('distance_to_school', 8, 2)->nullable();
            $table->string('previous_school_name', 200);
            $table->string('previous_school_npsn', 20)->nullable();
            $table->decimal('average_report_score', 5, 2)->nullable();
            $table->string('father_name', 150)->nullable();
            $table->string('father_job', 100)->nullable();
            $table->string('mother_name', 150)->nullable();
            $table->string('mother_job', 100)->nullable();
            $table->string('parent_phone', 30);
            $table->enum('status', ['pending', 'verified', 'passed', 'reserve', 'rejected'])->default('pending');
            $table->decimal('final_score', 6, 2)->default(0);
            $table->text('verification_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_registrations');
    }
};
