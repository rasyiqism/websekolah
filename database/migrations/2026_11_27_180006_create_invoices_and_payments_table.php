<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('invoice_number', 50)->unique();
            $table->string('title', 200);
            $table->enum('type', ['spp', 'gedung', 'seragam', 'kegiatan', 'lainnya'])->default('spp');
            $table->decimal('amount', 12, 2);
            $table->date('due_date');
            $table->enum('status', ['unpaid', 'pending_verification', 'paid', 'canceled'])->default('unpaid');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->string('payment_number', 50)->unique();
            $table->enum('payment_method', ['cash', 'bank_transfer', 'qris_static'])->default('qris_static');
            $table->decimal('amount_paid', 12, 2);
            $table->string('payment_proof_path')->nullable();
            $table->timestamp('paid_at');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
    }
};
