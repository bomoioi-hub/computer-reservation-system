<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembayaran, tiket/voucher, pembatalan, reschedule, refund, dan komisi.
 * Catatan: tidak ada transaksi yang dihapus; perubahan dicatat sebagai baris baru/perubahan status.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('method', 30); // cash|bank_transfer|virtual_account|qris|payment_gateway
            $table->string('gateway', 40);
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('IDR');
            // pending|awaiting_verification|paid|failed|cancelled|expired
            $table->string('status', 30)->index();
            $table->string('idempotency_key', 100)->unique();
            $table->string('external_reference', 100)->nullable()->index();
            $table->json('instructions')->nullable();
            $table->string('proof_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 20); // approved|rejected
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // initiate|capture|callback|refund
            $table->decimal('amount', 15, 2);
            $table->string('status', 30);
            $table->string('external_reference', 100)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('booking_item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('sequence');
            $table->unsignedInteger('generation')->default(1);
            $table->string('holder_name')->nullable();
            $table->string('qr_token', 64)->unique();
            $table->string('status', 20)->index(); // issued|used|cancelled|reissued
            $table->foreignId('reissued_from_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            // Mencegah tiket ganda: satu kursi/slot (sequence) per generasi per item.
            $table->unique(['booking_item_id', 'sequence', 'generation']);
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('booking_item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('generation')->default(1);
            $table->string('qr_token', 64)->unique();
            $table->unsignedInteger('pax');
            $table->string('status', 20)->index(); // issued|used|cancelled|reissued
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['booking_item_id', 'generation']);
        });

        Schema::create('cancellations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->string('previous_status', 30);
            $table->string('reason');
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('fee', 15, 2)->default(0);
            $table->decimal('refundable_amount', 15, 2)->default(0);
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('reschedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('booking_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('from_schedule_id')->constrained('schedules')->restrictOnDelete();
            $table->foreignId('to_schedule_id')->constrained('schedules')->restrictOnDelete();
            $table->decimal('fee', 15, 2)->default(0);
            $table->string('reason')->nullable();
            $table->string('status', 20)->default('completed');
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('cancellation_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount_requested', 15, 2);
            $table->decimal('amount_approved', 15, 2)->nullable();
            $table->string('status', 20)->index(); // requested|approved|rejected|executed
            $table->string('reason')->nullable();
            $table->string('decision_notes')->nullable();
            $table->string('execution_reference', 100)->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained()->restrictOnDelete();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('base_amount', 15, 2);
            $table->decimal('rate', 5, 2);
            $table->decimal('amount', 15, 2);
            $table->string('status', 20)->default('pending'); // pending|approved|paid|void
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commissions');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('reschedules');
        Schema::dropIfExists('cancellations');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('payment_verifications');
        Schema::dropIfExists('payments');
    }
};
