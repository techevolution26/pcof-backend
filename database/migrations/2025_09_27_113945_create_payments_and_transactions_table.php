<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * payments: higher-level record
 * transactions: raw gateway responses, reconciliation
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->string('type')->default('donation'); // donation, tithe, event_fee, other
            $table->string('payment_method')->nullable(); // card, mpesa, bank, cash
            $table->decimal('amount', 14, 2);
            $table->string('currency', 8)->default('KES');
            $table->string('status')->default('pending'); // pending, succeeded, failed
            $table->string('reference')->nullable()->index();
            $table->string('description')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['church_id', 'type', 'status']);
            $table->index(['event_id', 'member_id']);
            $table->index(['approved_at']);
            $table->index(['approved_by']);

        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->string('gateway')->nullable();
            $table->string('gateway_reference')->nullable();
            $table->json('payload')->nullable(); // raw gateway payload
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('payments');
    }
};
