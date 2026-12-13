<?php

namespace Tests\Feature;

use App\Exceptions\StripeConfigurationException;
use App\Models\Exchange;
use App\Models\Payment;
use App\Models\SkillListing;
use App\Models\User;
use App\Services\StripePaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Stripe\Refund;
use Tests\TestCase;

class StripePaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_stripe_amount_uses_jod_fils_precision(): void
    {
        $this->assertSame(10000, StripePaymentService::amountInMinorUnits('10.000', 'JOD'));
        $this->assertSame(1000, StripePaymentService::amountInMinorUnits('10.00', 'USD'));
    }

    public function test_checkout_shows_configuration_message_when_stripe_secret_is_missing(): void
    {
        config(['services.stripe.secret' => '']);
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();

        $this->actingAs($payer)
            ->from(route('exchanges.show', $exchange))
            ->post(route('payments.checkout', $exchange))
            ->assertRedirect(route('exchanges.show', $exchange))
            ->assertSessionHas('error', 'Payments are not configured yet. Add a valid Stripe test secret key to the server environment.');

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
    }

    public function test_checkout_handles_stripe_rejecting_the_configured_key(): void
    {
        config(['services.stripe.secret' => 'sk_test_invalid']);
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $stripe = \Mockery::mock(StripePaymentService::class);
        $stripe->shouldReceive('createCheckoutSession')
            ->once()
            ->andThrow(new StripeConfigurationException('Stripe rejected the configured API key.'));
        $this->app->instance(StripePaymentService::class, $stripe);

        $this->actingAs($payer)
            ->from(route('exchanges.show', $exchange))
            ->post(route('payments.checkout', $exchange))
            ->assertRedirect(route('exchanges.show', $exchange))
            ->assertSessionHas('error', 'Stripe rejected the configured API key. Replace STRIPE_SECRET with a valid key from your Stripe account.');

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
    }

    private function createPaidExchange(): array
    {
        $owner = User::factory()->create();
        $payer = User::factory()->create();
        $listing = SkillListing::factory()->for($owner)->create();
        $exchange = Exchange::factory()->create([
            'listing_id' => $listing->id,
            'requester_id' => $payer->id,
            'recipient_id' => $owner->id,
        ]);
        $payment = Payment::create([
            'payer_id' => $payer->id,
            'receiver_id' => $owner->id,
            'exchange_id' => $exchange->id,
            'amount' => 10,
            'currency' => 'USD',
            'payment_provider' => 'stripe',
            'status' => Payment::PENDING,
            'admin_review_status' => Payment::ADMIN_PENDING,
            'refund_status' => Payment::REFUND_NOT_REQUESTED,
            'stripe_checkout_session_id' => 'cs_test_'.$exchange->id,
        ]);

        return [$owner, $payer, $exchange, $payment];
    }

    public function test_rejects_invalid_webhook_signature(): void
    {
        $this->postJson('/api/stripe/webhook', [])
            ->assertStatus(400);
    }

    public function test_completed_webhook_marks_paid_and_admin_review_once(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $payload = json_encode([
            'id' => 'evt_completed_'.$exchange->id,
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id' => $payment->stripe_checkout_session_id,
                'payment_intent' => 'pi_test_'.$exchange->id,
                'metadata' => [
                    'payment_id' => (string) $payment->id,
                    'exchange_id' => (string) $exchange->id,
                    'user_id' => (string) $payer->id,
                ],
            ]],
        ], JSON_THROW_ON_ERROR);
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test');
        $header = 't='.$timestamp.',v1='.$signature;

        $this->call('POST', '/api/stripe/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $header], $payload)
            ->assertOk();
        $this->withHeader('Stripe-Signature', $header)
            ->call('POST', '/api/stripe/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $header], $payload)
            ->assertOk();

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
        $this->assertSame('pending_admin_review', $exchange->fresh()->status);
        $this->assertDatabaseCount('stripe_webhook_events', 1);
    }

    public function test_admin_approve_and_reject_require_paid_payment(): void
    {
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.payments.approve', $payment))
            ->assertSessionHasErrors('payment');

        $payment->update(['status' => Payment::PAID, 'paid_at' => now()]);
        $this->actingAs($admin)
            ->patch(route('admin.payments.approve', $payment))
            ->assertRedirect();
        $this->assertSame(Payment::ADMIN_APPROVED, $payment->fresh()->admin_review_status);
        $this->assertSame(Exchange::PENDING, $exchange->fresh()->status);

        $this->actingAs($owner)
            ->patch(route('exchanges.accept', $exchange))
            ->assertRedirect();
        $this->assertSame(Exchange::ACTIVE, $exchange->fresh()->status);

        $this->actingAs($owner)
            ->patch(route('exchanges.complete', $exchange))
            ->assertRedirect();
        $this->assertSame(Exchange::COMPLETED, $exchange->fresh()->status);
        $this->actingAs($payer)
            ->get(route('exchanges.show', $exchange))
            ->assertOk()
            ->assertSee('class="skillbridge-rating"', false);
    }

    public function test_unpaid_admin_payment_page_explains_webhook_wait_and_hides_actions(): void
    {
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.payments.show', $payment))
            ->assertOk()
            ->assertSee('Waiting for Stripe confirmation')
            ->assertDontSee('Approve</button>', false)
            ->assertDontSee('Reject and refund');
    }

    public function test_admin_reject_initiates_only_one_refund(): void
    {
        [$owner, $payer, $exchange, $payment] = $this->createPaidExchange();
        $payment->update([
            'status' => Payment::PAID,
            'paid_at' => now(),
            'stripe_payment_intent_id' => 'pi_test',
        ]);
        $admin = User::factory()->admin()->create();
        $refund = new Refund('re_test');
        $refund->status = 'pending';

        $stripe = \Mockery::mock(StripePaymentService::class);
        $stripe->shouldReceive('refund')->once()->andReturn($refund);
        $this->app->instance(StripePaymentService::class, $stripe);

        $this->actingAs($admin)
            ->patch(route('admin.payments.reject', $payment), ['rejection_reason' => 'The exchange does not meet the review criteria.'])
            ->assertRedirect();

        $payment->refresh();
        $this->assertSame(Payment::ADMIN_REJECTED, $payment->admin_review_status);
        $this->assertSame(Payment::REFUND_PENDING, $payment->refund_status);
        $this->assertSame('re_test', $payment->stripe_refund_id);
    }
}
