<?php

namespace App\Services\V1;

use App\Models\PaymentCard;
use App\Models\Member;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\Payment;
use App\Services\PromotionService;
use Illuminate\Support\Facades\DB;
use App\Services\V1\Member\VoucherService;
use App\Services\V1\MembershipPlanService;
use App\Services\V1\MembershipTierService;
use App\Services\V1\Member\PointService;
use Stripe\Stripe;
use Stripe\Customer;
use Stripe\SetupIntent;
use Stripe\PaymentIntent;

class PaymentService
{
    public function __construct(
        protected VoucherService $voucherService,
        protected MembershipPlanService $membershipPlanService,
        protected MembershipTierService $membershipTierService,
        protected PointService $pointService,
        protected PromotionService $promotionService
    ) {
        Stripe::setApiKey(env('STRIPE_SECRET'));
    }

    public function createSetupIntent(Member $member)
    {
        $this->ensureStripeCustomer($member);

        $intent = SetupIntent::create([
            'customer' => $member->stripe_customer_id,
            'payment_method_types' => ['card'],
            'usage' => 'off_session',
        ]);

        return [
            'client_secret' => $intent->client_secret,
            'customer_id'   => $member->stripe_customer_id
        ];
    }

    //Save card
    public function saveCard(Member $member, string $paymentMethodId)
    {
        $this->ensureStripeCustomer($member);

        // 1. Retrieve from Stripe to validate details
        $stripePm = \Stripe\PaymentMethod::retrieve($paymentMethodId);
        $fingerprint = $stripePm->card->fingerprint;

        // 2. Attach to Customer (if not already)
        if ($stripePm->customer !== $member->stripe_customer_id) {
            $stripePm->attach(['customer' => $member->stripe_customer_id]);
        }

        // 3. Prevent Duplicates
        $existingCard = PaymentCard::where('member_id', $member->id)
            ->where('fingerprint', $fingerprint)
            ->first();

        if ($existingCard)
            throw new \Exception('This card has already been added to your wallet.');

        // 4. Save
        $isFirst = !PaymentCard::where('member_id', $member->id)->exists();

        $card = PaymentCard::create([
            'member_id'         => $member->id,
            'payment_method_id' => $stripePm->id,
            'card_type'         => $stripePm->card->brand,
            'card_no'           => $stripePm->card->last4,
            'exp_month'         => $stripePm->card->exp_month,
            'exp_year'          => $stripePm->card->exp_year,
            'fingerprint'       => $fingerprint,
            'is_default'        => $isFirst,
            'status'            => 'active'
        ]);

        return $card;
    }


    public function getWallet($memberId)
    {
        return DB::transaction(function () use ($memberId) {
            Member::whereKey($memberId)->lockForUpdate()->firstOrFail();
            return Wallet::firstOrCreate(['member_id' => $memberId],
                ['balance' => 0.00, 'currency' => 'MYR', 'status' => 'active']);
        });
    }

    public function processPayment(
        int $memberId,
        float $grossAmount,
        string $method,
        ?int $cardId = null,
        ?int $voucherClaimId = null,
        string $description = "Payment",
        $relatedObject = null,
        ?string $existingHoldId = null
    ) {
        return DB::transaction(function () use ($memberId, $grossAmount, $method, $cardId, $voucherClaimId, $description, $relatedObject, $existingHoldId) {

            // 1. Calculate Discount
            $tierRate = 0;
            $planRate = 0;
            $pointRate = 1.0;

            // Fetch Tier
            $tierRecord = $this->membershipTierService->getTierForMember($memberId);
            if ($tierRecord && $tierRecord->tier) {
                $tierRate = (float) $tierRecord->tier->discount_rate;
            }

            // Fetch Plan
            $planRecord = $this->membershipPlanService->getPlanForMember($memberId);
            if ($planRecord) {
                $planRate = (float) $planRecord->extra_discount;
                $pointRate = (float) $planRecord->point_rate;
            }

            $totalRate = $tierRate + $planRate;
            $memberDiscountAmount = $grossAmount * ($totalRate / 100);

            $voucherDiscountAmount = 0;
            $voucherDesc = "";

            if ($voucherClaimId) {
                $claim = $this->voucherService->redeemVoucher($memberId, $voucherClaimId);

                if ($claim->claimed_discount_type === 'percentage') {
                    $voucherDiscountAmount = $memberDiscountAmount * ($claim->claimed_discount_value / 100);
                    if ($claim->claimed_discount_cap) {
                        $voucherDiscountAmount = min($voucherDiscountAmount, $claim->claimed_discount_cap);
                    }
                } else {
                    $voucherDiscountAmount = $claim->claimed_discount_value;
                }

                $voucherDesc = " (Voucher: {$claim->claimed_voucher_code})";
            }

            $totalDiscount = $memberDiscountAmount + $voucherDiscountAmount;
            $netAmount = max(0, $grossAmount - $totalDiscount);
            $netAmount = round($netAmount, 2);

            $walletCreditBack = 0;
            $finalChargeAmount = $netAmount;

            // 2. Process Charge
            if ($netAmount > 0) {
                if ($method === 'wallet') {
                    if ($existingHoldId) {
                        try {
                            \Stripe\PaymentIntent::retrieve($existingHoldId)->cancel();
                        } catch (\Exception $e) {
                        }
                    }
                    $this->chargeWallet($memberId, $netAmount, $description . $voucherDesc, $relatedObject);
                } elseif ($method === 'card') {
                    $minStripeCharge = 2.00;
                    if ($netAmount < $minStripeCharge) {
                        $finalChargeAmount = $minStripeCharge;
                        $walletCreditBack = $minStripeCharge - $netAmount;
                    }
                    if ($existingHoldId) {
                        $this->captureHold($memberId, $existingHoldId, $finalChargeAmount, $relatedObject, $description . $voucherDesc);
                    } else {
                        $this->chargeCard($memberId, $cardId, $finalChargeAmount, $relatedObject);
                    }
                    if ($walletCreditBack > 0) {
                        $this->creditBalance(
                            $memberId,
                            $walletCreditBack,
                            "Change returned from minimum card charge (RM {$minStripeCharge})"
                        );
                    }
                } else {
                    throw new \Exception("Invalid payment method.");
                }
            } else {
                if ($existingHoldId) {
                    try {
                        \Stripe\PaymentIntent::retrieve($existingHoldId)->cancel();
                    } catch (\Exception $e) {
                    }
                }
                Payment::create([
                    'member_id' => $memberId,
                    'amount' => 0,
                    'payment_method' => $method,
                    'status' => 'succeeded',
                    'description' => "Fully covered by discounts/voucher",
                    'payable_type' => $relatedObject ? get_class($relatedObject) : null,
                    'payable_id' => $relatedObject ? $relatedObject->id : null,
                ]);
            }

            $pointsEarned = 0;
            if ($netAmount > 0) {
                $pointsEarned = floor($netAmount * $pointRate); // Round down to nearest integer

                if ($pointsEarned > 0) {
                    $this->pointService->earnPoints(
                        $memberId,
                        $pointsEarned,
                        "Earned from Session #{$relatedObject->id}"
                    );
                }
            }

            $this->promotionService->handleTrigger('ON_X_CHARGES', Member::find($memberId));
            return [
                'status' => 'paid',
                'gross_amount' => $grossAmount,
                'member_discount_amount' => $memberDiscountAmount,
                'voucher_discount_amount' => $voucherDiscountAmount,
                'total_discount' => $totalDiscount,
                'net_amount' => $netAmount,
                'points_earned' => $pointsEarned,
            ];
        });
    }

    protected function captureHold($memberId, $paymentIntentId, $amount, $relatedObject = null, $description = "Payment Capture")
    {
        try {
            $stripe = new \Stripe\StripeClient(env('STRIPE_SECRET'));

            // Capture the specific amount
            $intent = $stripe->paymentIntents->capture($paymentIntentId, [
                'amount_to_capture' => $amount * 100, // Cents
            ]);

            Payment::create([
                'member_id' => $memberId,
                'amount' => $amount,
                'payment_method' => 'card',
                'transaction_id' => $intent->id,
                'status' => 'succeeded',
                'payable_type' => $relatedObject ? get_class($relatedObject) : null,
                'payable_id' => $relatedObject ? $relatedObject->id : null,
                'description' => $description,
            ]);
        } catch (\Exception $e) {
            throw new \Exception("Failed to capture payment: " . $e->getMessage());
        }
    }

    protected function chargeCard($memberId, $cardId, $amount, $relatedObject = null)
    {
        $member = Member::find($memberId);
        $savedCard = PaymentCard::where('member_id', $memberId)->where('id', $cardId)->firstOrFail();

        try {
            $intent = PaymentIntent::create([
                'amount' => $amount * 100,
                'currency' => 'myr',
                'customer' => $member->stripe_customer_id,
                'payment_method' => $savedCard->payment_method_id,
                'off_session' => true,
                'confirm' => true,
            ]);

            Payment::create([
                'member_id' => $memberId,
                'amount' => $amount,
                'payment_method' => 'card',
                'transaction_id' => $intent->id,
                'status' => 'succeeded',
                'payable_type' => $relatedObject ? get_class($relatedObject) : null,
                'payable_id' => $relatedObject ? $relatedObject->id : null,
                'description' => 'Card Payment',
            ]);
        } catch (\Exception $e) {
            throw new \Exception("Card declined: " . $e->getMessage());
        }
    }

    protected function chargeWallet($memberId, $amount, $description, $relatedObject = null)
    {
        $wallet = Wallet::where('member_id', $memberId)->lockForUpdate()->first();

        if (!$wallet || $wallet->balance < $amount) {
            throw new \Exception("Insufficient wallet balance.");
        }

        $before = $wallet->balance;
        $after = $wallet->balance - $amount;

        $wallet->update(['balance' => $after]);

        WalletTransaction::create([
            'wallet_id' => $wallet->id,
            'type' => 'payment',
            'amount' => -$amount,
            'balance_before' => $before,
            'balance_after' => $after,
            'description' => $description,
            'status' => 'confirmed',
            'reference_type' => $relatedObject ? get_class($relatedObject) : null,
            'reference_id' => $relatedObject ? $relatedObject->id : null,
        ]);
        Payment::create([
            'member_id' => $memberId,
            'amount' => $amount,
            'payment_method' => 'wallet',
            'transaction_id' => 'WAL-' . uniqid(), // Internal ref
            'status' => 'succeeded',
            'payable_type' => get_class($relatedObject),
            'payable_id' => $relatedObject->id,
            'description' => 'Paid via Wallet',
        ]);
    }

    public function topUpWallet($memberId, $amount, $paymentMethodId)
    {
        $member = Member::find($memberId);
        $this->ensureStripeCustomer($member);

        try {
            $intent = PaymentIntent::create([
                'amount' => $amount * 100,
                'currency' => 'myr',
                'customer' => $member->stripe_customer_id,
                'payment_method' => $paymentMethodId,
                'off_session' => true,
                'confirm' => true,
            ]);
        } catch (\Exception $e) {
            throw new \Exception("Top-up failed: " . $e->getMessage());
        }

        $walletTransaction = $this->creditBalance($memberId, $amount, "Wallet Top-up");

        Payment::create([
            'member_id' => $memberId,
            'amount' => $amount,
            'payment_method' => 'card',
            'transaction_id' => $intent->id,
            'status' => 'succeeded',
            'payable_type' => WalletTransaction::class,
            'payable_id' => $walletTransaction->id,
            'description' => 'Wallet Top Up',
        ]);

        return $walletTransaction->wallet;
    }

    protected function creditBalance($memberId, $amount, $description)
    {
        $wallet = $this->getWallet($memberId);

        $before = $wallet->balance;
        $after = $wallet->balance + $amount;

        $wallet->update(['balance' => $after]);

        $transaction = WalletTransaction::create([
            'wallet_id' => $wallet->id,
            'type' => 'deposit',
            'amount' => $amount,
            'balance_before' => $before,
            'balance_after' => $after,
            'description' => $description,
            'status' => 'confirmed'
        ]);

        return $transaction;
    }

    protected function ensureStripeCustomer(Member $member)
    {
        // Card setup and wallet top-ups must share the same locked customer identity.
        $member->stripe_customer_id = app(\App\Services\Payments\StripeGateway::class)->customer($member);
    }

    //WEBVIEW LOGIC
    public function creditWallet($user, $amount, $stripeTransactionId)
    {
        $wallet = Wallet::firstOrCreate(
            ['member_id' => $user->id],
            ['balance' => 0, 'currency' => 'MYR', 'status' => 'active']
        );

        $before = $wallet->balance;
        $after = $wallet->balance + $amount;

        $wallet->update(['balance' => $after]);

        $walletTransaction = WalletTransaction::create([
            'wallet_id'      => $wallet->id,
            'type'           => 'deposit',
            'amount'         => $amount,
            'balance_before' => $before,
            'balance_after'  => $after,
            'description'    => "Wallet Top-up",
            'status'         => 'confirmed'
        ]);

        Payment::create([
            'member_id'      => $user->id,
            'amount'         => $amount,
            'payment_method' => 'card',
            'transaction_id' => $stripeTransactionId,
            'status'         => 'succeeded',
            'payable_type'   => WalletTransaction::class,
            'payable_id'     => $walletTransaction->id,
            'description'    => 'Wallet Top Up',
        ]);

        return $wallet;
    }


    public function processSubscriptionPayment(
        int $memberId,
        float $amount,
        string $method,
        ?int $cardId = null,
        string $description = "Subscription Payment",
        $relatedObject = null
    ) {
        return DB::transaction(function () use ($memberId, $amount, $method, $cardId, $description, $relatedObject) {


            if ($amount <= 0) {
                throw new \Exception("Invalid payment amount.");
            }


            if ($method === 'wallet') {
                $this->chargeWallet($memberId, $amount, $description, $relatedObject);
            } elseif ($method === 'card') {
                $this->chargeCard($memberId, $cardId, $amount, $relatedObject);
            } else {
                throw new \Exception("Invalid payment method.");
            }


            return [
                'status' => 'paid',
                'gross_amount' => $amount,
                'net_amount' => $amount, // No discounts for subscriptions
                'total_discount' => 0
            ];
        });
    }

    public function setDefaultCard(Member $member, int $cardId)
    {
        return DB::transaction(function () use ($member, $cardId) {
            // 1. Verify card belongs to member
            $card = PaymentCard::where('member_id', $member->id)
                ->where('id', $cardId)
                ->firstOrFail();

            // 2. Set all other cards to false
            PaymentCard::where('member_id', $member->id)
                ->update(['is_default' => false]);

            // 3. Set this card to true
            $card->update(['is_default' => true]);

            // Optional: Update Stripe Customer default_payment_method
            try {
                $stripe = new \Stripe\StripeClient(env('STRIPE_SECRET'));
                $stripe->customers->update($member->stripe_customer_id, [
                    'invoice_settings' => ['default_payment_method' => $card->payment_method_id]
                ]);
            } catch (\Exception $e) {
                // Log error but don't fail the local update
                \Illuminate\Support\Facades\Log::error("Stripe default update failed: " . $e->getMessage());
            }

            return $card;
        });
    }

    public function deleteCard(Member $member, int $cardId)
    {
        $card = PaymentCard::where('member_id', $member->id)
            ->where('id', $cardId)
            ->firstOrFail();

        try {
            $stripe = new \Stripe\StripeClient(env('STRIPE_SECRET'));
            $stripe->paymentMethods->detach($card->payment_method_id);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("Stripe detach failed: " . $e->getMessage());
        }

        $card->delete();

        if ($card->is_default) {
            $newDefault = PaymentCard::where('member_id', $member->id)->latest()->first();
            if ($newDefault) {
                $newDefault->update(['is_default' => true]);
            }
        }

        return true;
    }
}
