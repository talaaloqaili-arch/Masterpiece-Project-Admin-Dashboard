<?php

namespace App\Services;

use App\Exceptions\StripeConfigurationException;
use App\Models\Payment;
use Stripe\Checkout\Session;
use Stripe\Exception\AuthenticationException;
use Stripe\Refund;
use Stripe\StripeClient;

class StripePaymentService
{
    private ?StripeClient $stripe = null;

    public function createCheckoutSession(Payment $payment): Session
    {
        $currency = strtolower($payment->currency);
        $amount = self::amountInMinorUnits((string) $payment->amount, $currency);

        try {
            $session = $this->stripe()->checkout->sessions->create([
                'mode' => 'payment',
                'client_reference_id' => (string) $payment->payer_id,
                'customer_email' => $payment->payer->email,
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => $currency,
                        'unit_amount' => $amount,
                        'product_data' => [
                            'name' => 'SkillBridge exchange platform fee',
                            'description' => 'Exchange #'.$payment->exchange_id,
                        ],
                    ],
                ]],
                'metadata' => [
                    'payment_id' => (string) $payment->id,
                    'exchange_id' => (string) $payment->exchange_id,
                    'user_id' => (string) $payment->payer_id,
                ],
                'success_url' => route('payments.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('payments.cancel').'?session_id={CHECKOUT_SESSION_ID}',
            ]);
        } catch (AuthenticationException $exception) {
            throw new StripeConfigurationException('Stripe rejected the configured API key.', 0, $exception);
        }

        $payment->update([
            'stripe_checkout_session_id' => $session->id,
            'payment_method' => 'card',
            'status' => Payment::PROCESSING,
        ]);

        return $session;
    }

    public static function amountInMinorUnits(string $amount, string $currency): int
    {
        $currency = strtolower($currency);
        $precision = match ($currency) {
            'bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga', 'pyg', 'rwf', 'ugx', 'vnd', 'vuv', 'xaf', 'xof', 'xpf' => 0,
            'bhd', 'jod', 'kwd', 'omr', 'tnd' => 3,
            default => 2,
        };

        return (int) round((float) $amount * (10 ** $precision));
    }

    public function refund(Payment $payment): Refund
    {
        if (! $payment->stripe_payment_intent_id) {
            throw new \RuntimeException('No Stripe payment intent is available for refund.');
        }

        try {
            return $this->stripe()->refunds->create([
                'payment_intent' => $payment->stripe_payment_intent_id,
                'metadata' => [
                    'payment_id' => (string) $payment->id,
                    'exchange_id' => (string) $payment->exchange_id,
                ],
            ]);
        } catch (AuthenticationException $exception) {
            throw new StripeConfigurationException('Stripe rejected the configured API key.', 0, $exception);
        }
    }

    private function stripe(): StripeClient
    {
        if ($this->stripe) {
            return $this->stripe;
        }

        $secret = trim((string) config('services.stripe.secret'));
        if ($secret === '') {
            throw new StripeConfigurationException('STRIPE_SECRET is not configured.');
        }

        return $this->stripe = new StripeClient($secret);
    }
}
