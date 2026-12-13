<?php

namespace App\Http\Controllers\User;

use App\Exceptions\StripeConfigurationException;
use App\Http\Controllers\Controller;
use App\Models\Exchange;
use App\Models\Payment;
use App\Services\StripePaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class StripePaymentController extends Controller
{
    public function checkout(Request $request, Exchange $exchange, StripePaymentService $stripe)
    {
        if ($exchange->requester_id !== $request->user()->id) {
            abort(403);
        }

        $payment = Payment::query()->where('exchange_id', $exchange->id)->firstOrFail();
        if ($payment->status === Payment::PAID) {
            throw ValidationException::withMessages(['payment' => 'This exchange has already been paid.']);
        }

        if (trim((string) config('services.stripe.secret')) === '') {
            return back()->with('error', 'Payments are not configured yet. Add a valid Stripe test secret key to the server environment.');
        }

        try {
            $session = $stripe->createCheckoutSession($payment);
        } catch (StripeConfigurationException $exception) {
            Log::error('Stripe Checkout could not start because configuration is missing.', [
                'payment_id' => $payment->id,
            ]);

            return back()->with('error', 'Stripe rejected the configured API key. Replace STRIPE_SECRET with a valid key from your Stripe account.');
        }

        return redirect()->away($session->url);
    }

    public function success(Request $request)
    {
        return view('dashboard.payments.status', [
            'title' => 'Payment submitted',
            'message' => 'Your payment is awaiting Stripe verification. It will not be approved until Stripe confirms it.',
            'type' => 'pending',
        ]);
    }

    public function cancel(Request $request)
    {
        return view('dashboard.payments.status', [
            'title' => 'Payment cancelled',
            'message' => 'Checkout was cancelled. No payment has been marked as successful.',
            'type' => 'cancelled',
        ]);
    }
}
