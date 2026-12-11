<?php
namespace App\Services\Payments;

use App\Models\{Member, WalletTopUp};
use Illuminate\Support\Facades\DB;
use Stripe\StripeClient;

class StripeGateway {
    public function enabled(): void {
        abort_unless(config('services.stripe.wallet_enabled') && str_starts_with((string) config('services.stripe.secret'), 'sk_test_'),
            503, 'Stripe test payments are not configured yet. Your wallet has not been charged.');
    }
    private function client(): StripeClient {
        $this->enabled();
        return new StripeClient(['api_key' => config('services.stripe.secret'), 'max_network_retries' => 1]);
    }
    public function create(WalletTopUp $topUp): array {
        return $this->client()->paymentIntents->create(['amount' => $topUp->amount_cents, 'currency' => 'myr',
            'payment_method_types' => ['card'], 'description' => 'EV Charger test wallet top-up',
            ...($topUp->stripe_customer_id ? ['customer' => $topUp->stripe_customer_id] : []),
            'metadata' => ['wallet_top_up_id' => $topUp->id]], ['idempotency_key' => 'wallet-top-up:'.$topUp->id])->toArray();
    }
    public function customer(Member $member): string {
        return DB::transaction(function () use ($member) {
            $owner = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $client = $this->client();
            $customer = $owner->stripe_customer_id ? $client->customers->retrieve($owner->stripe_customer_id)
                : $client->customers->create(['description' => 'EV Charger wallet'],
                    ['idempotency_key' => 'wallet-customer:'.hash_hmac('sha256', (string) $owner->id, config('app.key'))]);
            abort_unless(!($customer->deleted ?? false) && $customer->livemode === false && str_starts_with((string) $customer->id, 'cus_'),
                409, 'Saved cards are not available for this wallet. Please check your wallet payment methods.');
            if (!$owner->stripe_customer_id) $owner->forceFill(['stripe_customer_id' => $customer->id])->save();
            $member->stripe_customer_id = $customer->id;
            return $customer->id;
        });
    }
    public function customerSession(string $customerId): string {
        $session = $this->client()->customerSessions->create(['customer' => $customerId,
            'components' => ['mobile_payment_element' => ['enabled' => true, 'features' => [
                'payment_method_redisplay' => 'enabled', 'payment_method_allow_redisplay_filters' => ['always', 'limited', 'unspecified'],
                'payment_method_save' => 'disabled', 'payment_method_remove' => 'disabled',
            ]]]]);
        abort_unless($session->customer === $customerId && is_string($session->client_secret) && $session->client_secret !== '',
            409, 'The saved-card payment screen could not be verified.');
        return $session->client_secret;
    }
    public function retrieve(string $id): array { return $this->client()->paymentIntents->retrieve($id)->toArray(); }
    public function cancel(string $id): array { return $this->client()->paymentIntents->cancel($id)->toArray(); }
}
