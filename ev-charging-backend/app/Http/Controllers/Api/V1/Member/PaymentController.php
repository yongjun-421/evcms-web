<?php

namespace App\Http\Controllers\Api\V1\Member;

use App\Http\Controllers\Controller;
use App\Services\V1\PaymentService;
use App\Models\PaymentCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Stripe\Customer;
use Stripe\SetupIntent;

class PaymentController extends Controller
{
    //
    public function __construct(protected PaymentService $paymentService) {}

    public function setDefaultCard(Request $request, $id)
    {
        try {
            $this->paymentService->setDefaultCard($request->user(), $id);
            return response()->json(['message' => 'Default card updated successfully.']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to update card', 'error' => $e->getMessage()], 500);
        }
    }

    public function deleteCard(Request $request, $id)
    {
        try {
            $this->paymentService->deleteCard($request->user(), $id);
            return response()->json(['message' => 'Card removed successfully.']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to remove card', 'error' => $e->getMessage()], 500);
        }
    }

    public function getWallet(Request $request)
    {
        try {
            $wallet = $this->paymentService->getWallet(auth()->id());
            $wallet->load('transactions');
            return response()->json([
                'message' => 'success',
                'data' => $wallet,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function topUp(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:10', // Min RM10
            'card_id' => 'required|exists:payment_cards,id'
        ]);

        try {
            $card = $request->user()->paymentCards()->findOrFail($request->card_id);

            $wallet = $this->paymentService->topUpWallet(
                auth()->id(),
                $request->amount,
                $card->payment_method_id
            );

            return response()->json(['message' => 'Top up successful', 'data' => $wallet]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function getSetupIntent(Request $request)
    {
        try {
            $data = $this->paymentService->createSetupIntent($request->user());
            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function saveCard(Request $request)
    {
        $request->validate(['payment_method_id' => 'required|string']);

        try {
            $card = $this->paymentService->saveCard($request->user(), $request->payment_method_id);
            return response()->json(['message' => 'Card saved', 'data' => $card]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function listCards(Request $request)
    {
        $cards = $request->user()->paymentCards()
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'asc')->get();
        return response()->json(['data' => $cards]);
    }

    public function createHoldIntent(Request $request)
    {
        $amount = $request->input('amount') * 100;
        $pmId = $request->input('payment_method_id');
        $user = $request->user();

        if (!$user->stripe_customer_id) {
            $customer = \Stripe\Customer::create(['email' => $user->email]);
            $user->update(['stripe_customer_id' => $customer->id]);
        }

        $params = [
            'amount' => $amount,
            'currency' => 'myr',
            'capture_method' => 'manual', // Hold Logic
            'customer' => $user->stripe_customer_id,
            'confirm' => true,
        ];

        if ($pmId) {
            $params['payment_method'] = $pmId;
            $params['off_session'] = true;
        }

        try {
            \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
            $intent = \Stripe\PaymentIntent::create($params);

            return response()->json([
                'paymentIntentId' => $intent->id,
                'status' => $intent->status,
                'clientSecret' => $intent->client_secret
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function createTopUpSession(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:5', // Min RM 5
        ]);

        try {
            Stripe::setApiKey(env('STRIPE_SECRET'));
            $user = $request->user();

            // Ensure customer exists (Helper to create if missing)
            if (!$user->stripe_customer_id) {
                $customer = Customer::create(['email' => $user->email, 'name' => $user->name]);
                $user->update(['stripe_customer_id' => $customer->id]);
            }

            // Create Checkout Session
            $session = Session::create([
                'customer' => $user->stripe_customer_id,
                'payment_method_types' => ['card', 'fpx'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'myr',
                        'product_data' => [
                            'name' => 'Wallet Top-up',
                        ],
                        'unit_amount' => (int)($request->amount * 100), // Convert to cents
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => url('/api/mobile/payment/success?session_id={CHECKOUT_SESSION_ID}&mode=topup'),
                'cancel_url' => url('/api/mobile/payment/cancel'),
            ]);

            return response()->json([
                'url' => $session->url
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function createSetupSession(Request $request)
    {
        try {
            Stripe::setApiKey(env('STRIPE_SECRET'));
            $user = $request->user();

            // Ensure Stripe Customer exists
            if (!$user->stripe_customer_id) {
                $customer = Customer::create(['email' => $user->email, 'name' => $user->name]);
                $user->update(['stripe_customer_id' => $customer->id]);
            }

            $session = Session::create([
                'customer' => $user->stripe_customer_id,
                'payment_method_types' => ['card'],
                'mode' => 'setup',
                'currency' => 'myr',
                'success_url' => url('/api/mobile/payment/success?session_id={CHECKOUT_SESSION_ID}&mode=setup'),
                'cancel_url' => url('/api/mobile/payment/cancel'),
            ]);

            return response()->json([
                'url' => $session->url
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function createHoldSession(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:5',
        ]);

        try {
            Stripe::setApiKey(env('STRIPE_SECRET'));
            $user = $request->user();

            if (!$user->stripe_customer_id) {
                $customer = Customer::create(['email' => $user->email, 'name' => $user->name]);
                $user->update(['stripe_customer_id' => $customer->id]);
            }

            $session = Session::create([
                'customer' => $user->stripe_customer_id,
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'myr',
                        'product_data' => [
                            'name' => 'Security Deposit (Hold)',
                        ],
                        'unit_amount' => (int)($request->amount * 100),
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'payment_intent_data' => [
                    'capture_method' => 'manual',
                ],
                'success_url' => url('/api/mobile/payment/success?session_id={CHECKOUT_SESSION_ID}&mode=hold'),
                'cancel_url' => url('/api/mobile/payment/cancel'),
            ]);

            return response()->json([
                'url' => $session->url
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function getSessionDetails($sessionId)
    {
        try {
            \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
            $session = \Stripe\Checkout\Session::retrieve($sessionId);

            return response()->json([
                'payment_intent' => $session->payment_intent,
                'status' => $session->payment_status
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function paymentSuccess(Request $request)
    {
        $sessionId = $request->query('session_id');
        $mode = $request->query('mode'); // 'setup', 'topup', or 'hold'

        if (!$sessionId) {
            return response('Invalid Session', 400);
        }

        try {
            Stripe::setApiKey(env('STRIPE_SECRET'));
            $session = Session::retrieve($sessionId);

            if ($mode === 'setup') {
                $setupIntent = SetupIntent::retrieve($session->setup_intent);
                $paymentMethodId = $setupIntent->payment_method;

                $user = \App\Models\Member::where('stripe_customer_id', $session->customer)->first();

                if ($user && $paymentMethodId) {
                    $this->paymentService->saveCard($user, $paymentMethodId);
                }
            }

            if ($mode === 'topup') {
                // Redirects cannot grant wallet credit; only the verified top-up flow can.
                return response('Return to Wallet and recheck your top-up. This page does not credit your wallet.', 409);
            }

            if ($mode === 'hold') {
                if ($session->payment_intent) {

                    $paymentIntent = \Stripe\PaymentIntent::retrieve($session->payment_intent);

                    if ($paymentIntent->status === 'requires_capture') {
                    }
                }
            }

            return response('
                <!DOCTYPE html>
                <html>
                <head>
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Payment Successful</title>
                    <style>
                        body {
                            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                            display: flex;
                            flex-direction: column;
                            align-items: center;
                            justify-content: center;
                            height: 100vh;
                            margin: 0;
                            background-color: #f9f9f9;
                            text-align: center;
                        }
                        .icon {
                            color: #4CAF50;
                            font-size: 64px;
                            margin-bottom: 20px;
                        }
                        h1 { color: #333; margin-bottom: 10px; font-size: 24px; }
                        p { color: #666; font-size: 16px; margin: 0 20px; }
                    </style>
                </head>
                <body>
                    <div class="icon">✓</div>
                    <h1>Success!</h1>
                    <p>Your transaction has been completed securely.</p>
                    <p style="font-size: 14px; margin-top: 20px; color: #999;">Redirecting back to app...</p>
                </body>
                </html>
            ');
        } catch (\Exception $e) {
            Log::error("Payment Success Error: " . $e->getMessage());
            return response('
                <html><body>
                <h1 style="color:red; text-align:center; margin-top:50px;">Processing Error</h1>
                <p style="text-align:center;">Please contact support if the issue persists.</p>
                </body></html>
            ', 500);
        }
    }

    public function paymentCancel()
    {
        return response('Cancelled. Please return to the app.');
    }
}
