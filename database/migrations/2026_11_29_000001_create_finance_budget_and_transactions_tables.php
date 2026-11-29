<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Expand invoices.type to include 'sumbangan'
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE invoices MODIFY COLUMN type ENUM('spp', 'gedung', 'sumbangan', 'seragam', 'kegiatan', 'lainnya') NOT NULL DEFAULT 'spp'");
        } elseif (DB::getDriverName() === 'sqlite') {
            Schema::disableForeignKeyConstraints();
            Schema::create('invoices_new', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->string('invoice_number', 50)->unique();
                $table->string('title', 200);
                $table->enum('type', ['spp', 'gedung', 'sumbangan', 'seragam', 'kegiatan', 'lainnya'])->default('spp');
                $table->decimal('amount', 12, 2);
                $table->date('due_date');
                $table->enum('status', ['unpaid', 'pending_verification', 'paid', 'canceled'])->default('unpaid');
                $table->timestamps();
            });
            DB::statement('INSERT INTO invoices_new SELECT * FROM invoices');
            Schema::drop('invoices');
            Schema::rename('invoices_new', 'invoices');
            Schema::enableForeignKeyConstraints();
        }

        Schema::create('budget_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('title', 200);
            $table->enum('type', ['income', 'expense'])->default('expense');
            $table->enum('category', ['bos', 'komite', 'operasional', 'sarpras', 'kegiatan', 'gaji_honor', 'lainnya'])->default('operasional');
            $table->decimal('planned_amount', 14, 2)->default(0);
            $table->enum('status', ['draft', 'approved'])->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_year_id', 'code']);
        });

        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('budget_plan_id')->nullable()->constrained('budget_plans')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->unique()->constrained('payments')->nullOnDelete();
            $table->enum('type', ['income', 'expense'])->default('expense');
            $table->string('category', 80)->default('operasional');
            $table->string('title', 200);
            $table->decimal('amount', 14, 2);
            $table->date('transaction_date');
            $table->string('reference_number', 80)->nullable();
            $table->string('proof_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
        Schema::dropIfExists('budget_plans');
    }
};
