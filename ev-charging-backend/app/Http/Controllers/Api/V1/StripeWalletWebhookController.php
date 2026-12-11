<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WalletTopUp;
use App\Services\Payments\StripeWallet;
use Illuminate\Http\Request;

class StripeWalletWebhookController extends Controller {
    public function __invoke(Request $request, StripeWallet $wallet) {
        $secret = config('services.stripe.webhook_secret');
        abort_unless(is_string($secret) && str_starts_with($secret, 'whsec_'), 503, 'Stripe webhook is not configured.');
        try { $event = \Stripe\Webhook::constructEvent($request->getContent(), $request->header('Stripe-Signature', ''), $secret); }
        catch (\UnexpectedValueException | \Stripe\Exception\SignatureVerificationException $e) { abort(400, 'Invalid Stripe signature.'); }
        abort_unless($event->livemode === false, 400, 'Only test payment events are accepted.');
        if ($event->type === 'payment_intent.succeeded') {
            $row = WalletTopUp::where('stripe_intent_id', $event->data->object->id)->first();
            if ($row) $wallet->check($row);
        }
        return response()->json(['received' => true]);
    }
}
