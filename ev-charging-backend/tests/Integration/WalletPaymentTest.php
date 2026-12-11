<?php
namespace Tests\Integration;

use App\Models\{Admin, Member, OcpiPartner, OcpiCatalogObject, OcpiChargingSession, OcpiChargeRecord, Wallet, WalletTransaction, WalletTopUp, Payment};
use App\Services\Payments\{StripeGateway, WalletLedger};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FakeWalletStripe extends StripeGateway {
    public array $intents = [];
    public int $creates = 0;
    public bool $offline = false;
    public bool $loseCreateResponse = false;
    public array $customerSessions = [];
    public function customer(Member $member): string { return 'cus_member'.$member->id; }
    public function customerSession(string $customerId): string {
        $this->customerSessions[] = $customerId;
        return 'cuss_fixture_secret_fixture';
    }
    public function create(WalletTopUp $row): array {
        $this->creates++;
        $intent = $this->intents[$row->id] ??= ['id' => 'pi_'.str_replace('-', '', $row->id), 'amount' => $row->amount_cents,
            'amount_received' => 0, 'currency' => 'myr', 'livemode' => false, 'metadata' => ['wallet_top_up_id' => $row->id],
            'customer' => $row->stripe_customer_id,
            'status' => 'requires_payment_method', 'client_secret' => 'pi_test_secret_test'];
        if ($this->loseCreateResponse) { $this->loseCreateResponse = false; throw new \RuntimeException('Lost response'); }
        return $intent;
    }
    public function retrieve(string $id): array {
        if ($this->offline) throw new \RuntimeException('Offline');
        foreach ($this->intents as $key => $row) if ('pi_'.str_replace('-', '', $key) === $id) return $row;
        throw new \RuntimeException('Unknown intent');
    }
    public function cancel(string $id): array {
        foreach ($this->intents as $key => $row) if ($row['id'] === $id) {
            if ($row['status'] !== 'succeeded') $this->intents[$key]['status'] = 'canceled';
            return $this->intents[$key];
        }
        throw new \RuntimeException('Unknown intent');
    }
}

class WalletPaymentTest extends TestCase {
    use DatabaseTransactions;
    private Member $member;
    private Wallet $wallet;
    private FakeWalletStripe $stripe;
    protected function setUp(): void {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        config(['ocpi.enabled' => true, 'services.stripe.wallet_enabled' => true, 'services.stripe.secret' => 'sk_test_fixture',
            'services.stripe.webhook_secret' => 'whsec_fixture']);
        Http::preventStrayRequests();
        $this->member = $this->member(); Sanctum::actingAs($this->member);
        $this->wallet = Wallet::create(['member_id' => $this->member->id, 'balance' => '20.00', 'currency' => 'MYR', 'status' => 'active']);
        $this->stripe = new FakeWalletStripe(); $this->app->instance(StripeGateway::class, $this->stripe);
    }
    private function member(): Member {
        return Member::create(['full_name' => 'Payment test', 'email' => Str::uuid().'@example.test', 'phone_no' => '',
            'refer_code' => Str::random(8), 'password' => 'unused', 'status' => 'active']);
    }
    private function bill(float $total = 6.36): OcpiChargeRecord {
        $p = OcpiPartner::create(['name' => 'Wallet test', 'country_code' => 'MY', 'party_id' => 'WAL', 'role' => 'CPO', 'status' => 'connected',
            'is_simulated' => true, 'allowed_origin' => 'http://127.0.0.1:9000']);
        $l = OcpiCatalogObject::create(['ocpi_partner_id' => $p->id, 'kind' => 'locations', 'country_code' => 'MY', 'party_id' => 'WAL',
            'external_id' => Str::uuid(), 'payload' => [], 'present' => true, 'source_updated_at' => now()]);
        $s = OcpiChargingSession::create(['member_id' => $this->member->id, 'ocpi_partner_id' => $p->id, 'location_id' => $l->id,
            'evse_uid' => 'test', 'connector_id' => '1', 'evse_key' => hash('sha256', Str::uuid()), 'token_uid' => 'unused',
            'snapshot' => ['station' => 'Charger A'], 'pricing_snapshot' => [], 'status' => 'completed',
            'command_id' => Str::uuid(), 'command_type' => 'STOP_SESSION', 'external_session_id' => Str::uuid(),
            'payload' => ['kwh' => 1, 'start_date_time' => now()->subHour()->toIso8601String(), 'end_date_time' => now()->toIso8601String()]]);
        return OcpiChargeRecord::create(['ocpi_charging_session_id' => $s->id, 'ocpi_partner_id' => $p->id,
            'external_id' => Str::uuid(), 'payload' => [], 'payload_hash' => hash('sha256', 'test'),
            'breakdown' => ['currency' => 'MYR', 'subtotal' => $total, 'tax' => 0, 'total' => $total, 'lines' => []]]);
    }
    private function pay(OcpiChargeRecord $record, array $extra = []) {
        return $this->postJson('/api/mobile/roaming/sessions/'.$record->ocpi_charging_session_id.'/bill/payment',
            [...$extra, 'payment_method' => 'wallet', 'record_id' => $record->external_id]);
    }
    private function start(?string $id = null, int $amount = 20) {
        return $this->postJson('/api/mobile/wallet/top-ups', ['request_id' => $id ?? Str::uuid()->toString(), 'amount' => $amount]);
    }
    private function check(string $id, string $action = 'check') { return $this->postJson('/api/mobile/wallet/top-ups/'.$id.'/'.$action); }
    private function succeed(string $id): void { $this->stripe->intents[$id]['status'] = 'succeeded'; $this->stripe->intents[$id]['amount_received'] = $this->stripe->intents[$id]['amount']; }

    public function test_payment_debits_exact_bill_once_and_returns_a_saved_receipt(): void {
        $record = $this->bill();
        $result = $this->pay($record, ['amount' => 0.01])->assertOk()->assertJsonPath('data.payment.status', 'paid')->assertJsonPath('data.payment.method', 'wallet');
        $reference = $result->json('data.payment.reference'); $this->assertStringStartsWith('OCPI-', $reference);
        $this->pay($record)->assertOk()->assertJsonPath('data.payment.reference', $reference);
        $this->assertSame('13.64', $this->wallet->fresh()->balance);
        $payment = Payment::where('transaction_id', $reference)->sole();
        $this->assertSame($record->id, $payment->metadata['source_id']); $this->assertSame(WalletTransaction::class, $payment->payable_type);
        $tx = WalletTransaction::where('wallet_id', $this->wallet->id)->sole();
        $this->assertEquals($tx->id, $payment->payable_id);
        $this->assertSame('-6.36', $tx->amount); $this->assertSame('20.00', $tx->balance_before); $this->assertSame('13.64', $tx->balance_after);
        $this->getJson('/api/mobile/charging/history')->assertOk()->assertJsonPath('data.0.payment_status', 'paid');
        Http::assertNothingSent();
    }
    public function test_insufficient_or_frozen_wallet_never_marks_a_bill_paid(): void {
        $record = $this->bill(20.01);
        $this->pay($record)->assertConflict(); $this->assertNull($record->fresh()->paid_at);
        $this->wallet->update(['status' => 'frozen']); $this->pay($record)->assertConflict();
        $this->assertSame('20.00', $this->wallet->fresh()->balance); $this->assertNull($record->fresh()->payment_id);
        $this->assertSame(0, WalletTransaction::where('wallet_id', $this->wallet->id)->count());
    }
    public function test_legacy_active_wallet_status_supports_payments_and_top_ups_without_reactivating_frozen_wallets(): void {
        $this->wallet->update(['status' => 'Active']);
        $id = $this->start()->assertOk()->assertJsonPath('data.status', 'pending')->json('data.id');
        $record = $this->bill(); $this->pay($record)->assertOk()->assertJsonPath('data.payment.status', 'paid');
        $this->assertSame('13.64', $this->wallet->fresh()->balance);
        $this->assertSame('Active', $this->wallet->fresh()->status);
        $this->wallet->update(['status' => 'Frozen']);
        $this->check($id)->assertConflict(); $this->assertSame('13.64', $this->wallet->fresh()->balance);
        $this->assertSame('Frozen', $this->wallet->fresh()->status);
    }
    public function test_failed_ledger_write_rolls_back_the_debit_and_receipt(): void {
        $record = $this->bill(); $dispatcher = Payment::getEventDispatcher();
        Payment::setEventDispatcher(clone $dispatcher);
        Payment::creating(fn () => throw new \RuntimeException('Simulated database failure'));
        try { $this->pay($record)->assertStatus(500); }
        finally { Payment::setEventDispatcher($dispatcher); }
        $this->assertSame('20.00', $this->wallet->fresh()->balance); $this->assertNull($record->fresh()->paid_at);
        $this->assertNull($record->fresh()->payment_id);
        $this->assertSame(0, WalletTransaction::where('wallet_id', $this->wallet->id)->count());
    }
    public function test_legacy_confirmations_are_not_debited_and_old_clients_cannot_pay_silently(): void {
        $record = $this->bill();
        $this->postJson('/api/mobile/roaming/sessions/'.$record->ocpi_charging_session_id.'/bill/payment')->assertUnprocessable();
        $record->update(['demo_paid_at' => now()]);
        $this->pay($record)->assertOk()->assertJsonPath('data.payment.method', 'legacy_demo')->assertJsonPath('data.payment.reference', null);
        $this->assertSame('20.00', $this->wallet->fresh()->balance); $this->assertNull($record->fresh()->payment_id);
    }
    public function test_other_members_and_admins_cannot_pay_or_access_top_ups(): void {
        $record = $this->bill(); $id = $this->start()->assertOk()->json('data.id');
        Sanctum::actingAs($this->member()); $this->pay($record)->assertNotFound(); $this->check($id)->assertNotFound(); $this->check($id, 'cancel')->assertNotFound();
        Sanctum::actingAs(new Admin()); $this->start()->assertForbidden(); $this->getJson('/api/mobile/wallet')->assertForbidden(); $this->pay($record)->assertForbidden();
    }
    public function test_stripe_pending_or_declined_payments_never_credit_and_success_is_idempotent(): void {
        $id = $this->start()->assertOk()->assertJsonPath('data.status', 'pending')->json('data.id');
        $this->check($id)->assertOk()->assertJsonPath('data.status', 'pending');
        $this->stripe->intents[$id]['status'] = 'requires_action'; $this->check($id)->assertJsonPath('data.status', 'pending');
        $this->stripe->intents[$id]['status'] = 'processing'; $this->check($id)->assertJsonPath('data.status', 'pending');
        $this->assertSame('20.00', $this->wallet->fresh()->balance);
        $this->succeed($id); $reference = $this->check($id)->assertOk()->assertJsonPath('data.status', 'succeeded')->json('data.reference');
        $this->check($id)->assertJsonPath('data.reference', $reference);
        $this->start($id)->assertJsonPath('data.reference', $reference);
        $this->assertSame('40.00', $this->wallet->fresh()->balance);
        $this->assertSame(1, Payment::where('transaction_id', $reference)->count());
        $this->assertSame(1, WalletTransaction::where('wallet_id', $this->wallet->id)->count());
    }
    public function test_saved_card_access_and_payment_intent_share_only_the_owning_customers_identity(): void {
        $id = Str::uuid()->toString();
        $body = ['request_id' => $id, 'amount' => 20, 'customer_id' => 'cus_untrusted'];
        $this->postJson('/api/mobile/wallet/top-ups', $body)->assertOk()
            ->assertJsonPath('data.customer_id', 'cus_member'.$this->member->id)
            ->assertJsonPath('data.customer_session_client_secret', 'cuss_fixture_secret_fixture');
        $row = WalletTopUp::findOrFail($id);
        $this->assertSame('cus_member'.$this->member->id, $row->stripe_customer_id);
        $this->assertSame($row->stripe_customer_id, $this->stripe->intents[$id]['customer']);
        $this->check($id)->assertOk()->assertJsonMissingPath('data.customer_session_client_secret');
        $this->start($id)->assertOk(); $this->assertSame(1, $this->stripe->creates);
        $sessionsBefore = count($this->stripe->customerSessions);
        Sanctum::actingAs($this->member()); $this->start($id)->assertConflict();
        $this->assertSame($sessionsBefore, count($this->stripe->customerSessions));
    }
    public function test_an_older_anonymous_pending_top_up_can_finish_without_changing_its_stripe_parameters(): void {
        $id = Str::uuid()->toString();
        WalletTopUp::create(['id' => $id, 'member_id' => $this->member->id, 'amount_cents' => 2000, 'status' => 'pending']);
        $this->start($id)->assertOk()->assertJsonMissingPath('data.customer_id');
        $this->assertNull($this->stripe->intents[$id]['customer']);
        $this->assertSame([], $this->stripe->customerSessions);
        $this->succeed($id); $this->check($id)->assertOk()->assertJsonPath('data.status', 'succeeded');
        $this->assertSame('40.00', $this->wallet->fresh()->balance);
    }
    public function test_retries_outages_and_cancellation_keep_one_recoverable_top_up(): void {
        $id = Str::uuid()->toString(); $this->stripe->loseCreateResponse = true;
        $this->start($id)->assertStatus(503); $this->getJson('/api/mobile/wallet/top-ups/pending')->assertJsonPath('data.id', $id);
        $this->check($id)->assertOk(); $this->assertSame(1, WalletTopUp::where('member_id', $this->member->id)->count());
        $this->start()->assertConflict(); $this->start($id, 30)->assertConflict();
        $this->stripe->offline = true; $this->check($id)->assertStatus(503); $this->stripe->offline = false;
        $this->check($id, 'cancel')->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertSame('20.00', $this->wallet->fresh()->balance); $this->start()->assertOk();
    }
    public function test_mismatched_live_or_unreceived_stripe_payments_never_credit(): void {
        $id = $this->start()->assertOk()->json('data.id'); $original = $this->stripe->intents[$id];
        foreach (['livemode' => true, 'amount' => 2001, 'currency' => 'usd', 'metadata.wallet_top_up_id' => 'other', 'id' => 'pi_other', 'customer' => 'cus_other'] as $key => $bad) {
            $this->stripe->intents[$id] = $original; data_set($this->stripe->intents[$id], $key, $bad);
            $this->check($id)->assertConflict();
        }
        $this->stripe->intents[$id] = [...$original, 'status' => 'succeeded', 'amount_received' => 1999]; $this->check($id)->assertConflict();
        $this->assertSame('20.00', $this->wallet->fresh()->balance);
        config(['services.stripe.secret' => 'sk_live_rejected']); $this->check($id)->assertStatus(503);
    }
    public function test_cancelling_on_back_preserves_uncertain_requests_and_credits_completed_payments_once(): void {
        $id = $this->start()->assertOk()->json('data.id');
        $this->stripe->offline = true; $this->check($id, 'cancel')->assertStatus(503);
        $this->assertSame('pending', WalletTopUp::findOrFail($id)->status);
        $this->assertSame('20.00', $this->wallet->fresh()->balance);
        $this->stripe->offline = false; $this->succeed($id);
        $reference = $this->check($id, 'cancel')->assertOk()->assertJsonPath('data.status', 'succeeded')->json('data.reference');
        $this->check($id, 'cancel')->assertOk()->assertJsonPath('data.reference', $reference);
        $this->assertSame('40.00', $this->wallet->fresh()->balance);
        $this->assertSame(1, Payment::where('transaction_id', $reference)->count());
    }
    public function test_signed_webhooks_credit_once_and_reject_invalid_signatures(): void {
        $id = $this->start()->assertOk()->json('data.id'); $this->succeed($id);
        $payload = json_encode(['id' => 'evt_test', 'object' => 'event', 'livemode' => false, 'type' => 'payment_intent.succeeded',
            'data' => ['object' => $this->stripe->intents[$id]]]);
        $time = time(); $signature = 't='.$time.',v1='.hash_hmac('sha256', $time.'.'.$payload, 'whsec_fixture');
        $send = fn ($sig) => $this->call('POST', '/api/mobile/wallet/stripe-webhook', [], [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $sig], $payload);
        $send('invalid')->assertStatus(400); $send($signature)->assertOk(); $send($signature)->assertOk();
        $this->assertSame('40.00', $this->wallet->fresh()->balance);
        $this->assertSame(1, WalletTransaction::where('wallet_id', $this->wallet->id)->count());
    }
    public function test_real_sdk_adapter_sends_the_frozen_amount_and_idempotency_key_without_network_access(): void {
        $transport = new class implements \Stripe\HttpClient\ClientInterface {
            public array $calls = [];
            public function request($method, $url, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null) {
                $this->calls[] = compact('method', 'url', 'headers', 'params');
                return [json_encode(['id' => 'pi_sdk', 'object' => 'payment_intent', 'amount' => 2000, 'currency' => 'myr',
                    'livemode' => false, 'status' => 'requires_payment_method', 'metadata' => $params['metadata']]), 200, []];
            }
        };
        $previous = \Stripe\ApiRequestor::httpClient(); \Stripe\ApiRequestor::setHttpClient($transport);
        $row = new WalletTopUp(['id' => Str::uuid()->toString(), 'amount_cents' => 2000]);
        try { $result = (new StripeGateway())->create($row); }
        finally { \Stripe\ApiRequestor::setHttpClient($previous); }
        $this->assertSame('pi_sdk', $result['id']); $this->assertSame(2000, $transport->calls[0]['params']['amount']);
        $this->assertSame($row->id, $transport->calls[0]['params']['metadata']['wallet_top_up_id']);
        $this->assertContains('Idempotency-Key: wallet-top-up:'.$row->id, $transport->calls[0]['headers']);
    }
    public function test_sdk_customer_session_uses_existing_wallet_customer_and_can_redisplay_older_saved_cards(): void {
        $this->member->forceFill(['stripe_customer_id' => 'cus_existing'])->save();
        $transport = new class implements \Stripe\HttpClient\ClientInterface {
            public array $calls = [];
            public function request($method, $url, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null) {
                $this->calls[] = compact('method', 'url', 'params');
                $result = str_contains($url, '/customer_sessions')
                    ? ['id' => 'cuss_session', 'object' => 'customer_session', 'customer' => 'cus_existing', 'client_secret' => 'cuss_fixture_secret_fixture']
                    : ['id' => 'cus_existing', 'object' => 'customer', 'livemode' => false];
                return [json_encode($result), 200, []];
            }
        };
        $previous = \Stripe\ApiRequestor::httpClient(); \Stripe\ApiRequestor::setHttpClient($transport);
        try {
            $gateway = new StripeGateway();
            $this->assertSame('cus_existing', $gateway->customer($this->member));
            $this->assertSame('cuss_fixture_secret_fixture', $gateway->customerSession('cus_existing'));
        } finally { \Stripe\ApiRequestor::setHttpClient($previous); }
        $this->assertSame('get', $transport->calls[0]['method']);
        $this->assertSame('cus_existing', $transport->calls[1]['params']['customer']);
        $features = $transport->calls[1]['params']['components']['mobile_payment_element']['features'];
        $this->assertSame('enabled', $features['payment_method_redisplay']);
        $this->assertContains('unspecified', $features['payment_method_allow_redisplay_filters']);
        $this->assertSame('disabled', $features['payment_method_save']);
    }
}
