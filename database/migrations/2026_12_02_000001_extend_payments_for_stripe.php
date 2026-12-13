<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('exchange_id')->nullable()->after('exchange_session_id')->constrained('exchanges')->nullOnDelete();
            $table->string('stripe_checkout_session_id')->nullable()->unique()->after('transaction_id');
            $table->string('stripe_payment_intent_id')->nullable()->index()->after('stripe_checkout_session_id');
            $table->string('stripe_refund_id')->nullable()->unique()->after('stripe_payment_intent_id');
            $table->string('admin_review_status', 30)->default('pending')->after('status');
            $table->string('refund_status', 30)->default('not_requested')->after('admin_review_status');
            $table->foreignId('admin_id')->nullable()->after('refund_status')->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->unique('exchange_id');
        });

        Schema::create('stripe_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('event_type');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_webhook_events');
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['exchange_id']);
            $table->dropConstrainedForeignId('admin_id');
            $table->dropConstrainedForeignId('exchange_id');
            $table->dropUnique(['stripe_checkout_session_id']);
            $table->dropUnique(['stripe_refund_id']);
            $table->dropColumn([
                'stripe_checkout_session_id', 'stripe_payment_intent_id', 'stripe_refund_id',
                'admin_review_status', 'refund_status', 'rejection_reason',
                'approved_at', 'rejected_at', 'refunded_at',
            ]);
        });
    }
};
