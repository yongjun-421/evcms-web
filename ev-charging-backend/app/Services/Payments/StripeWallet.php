<?php
namespace App\Services\Payments;

use App\Models\{Member, WalletTopUp};
use Illuminate\Support\Facades\DB;
use Throwable;

class StripeWallet {
    public function __construct(private StripeGateway $stripe, private WalletLedger $ledger) {}
    public function create(Member $member, string $id, int $cents): array {
        $this->stripe->enabled();
        try {
            $topUp = DB::transaction(function () use ($member, $id, $cents) {
                $this->ledger->lock($member->id);
                $row = WalletTopUp::find($id);
                if ($row) {
                    abort_unless($row->member_id === $member->id && $row->amount_cents === $cents, 409, 'This top-up request does not match.');
                    return $row;
                }
                abort_if(WalletTopUp::where('member_id', $member->id)->where('status', 'pending')->exists(),
                    409, 'There is an unfinished top-up. Recheck or cancel it before starting another.');
                return WalletTopUp::create(['id' => $id, 'member_id' => $member->id, 'amount_cents' => $cents, 'status' => 'pending',
                    'stripe_customer_id' => $this->stripe->customer($member)]);
            });
            $result = $this->check($topUp, true);
            if ($result['status'] === 'pending' && $topUp->stripe_customer_id) {
                $result['customer_id'] = $topUp->stripe_customer_id;
                $result['customer_session_client_secret'] = $this->stripe->customerSession($topUp->stripe_customer_id);
            }
            return $result;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { throw $e; }
        catch (Throwable $e) { abort(503, 'Could not open your saved-card payment screen. Try this top-up again.'); }
    }
    public function check(WalletTopUp $topUp, bool $create = false, bool $cancel = false): array {
        if ($topUp->status !== 'pending') return $this->view($topUp);
        $this->stripe->enabled();
        try {
            return DB::transaction(function () use ($topUp, $create, $cancel) {
                $wallet = $this->ledger->lock($topUp->member_id);
                $row = WalletTopUp::whereKey($topUp->id)->lockForUpdate()->firstOrFail();
                if ($row->status !== 'pending') return $this->view($row);
                if (!$row->stripe_intent_id) {
                    abort_unless($create && $row->created_at->gt(now()->subHours(23)), 409,
                        'This top-up needs payment verification. No additional top-up has been created.');
                    $intent = $this->stripe->create($row);
                    $this->validate($row, $intent);
                    $row->update(['stripe_intent_id' => $intent['id']]);
                } else $intent = $this->stripe->retrieve($row->stripe_intent_id);
                $this->validate($row, $intent);
                if ($cancel && $intent['status'] !== 'succeeded' && $intent['status'] !== 'canceled') {
                    try { $intent = $this->stripe->cancel($row->stripe_intent_id); }
                    catch (\Stripe\Exception\InvalidRequestException $e) { $intent = $this->stripe->retrieve($row->stripe_intent_id); }
                    $this->validate($row, $intent);
                }
                if ($intent['status'] === 'succeeded') {
                    abort_unless(($intent['amount_received'] ?? null) === $row->amount_cents, 409, 'The received payment amount does not match.');
                    $payment = $this->ledger->post($wallet, $row->amount_cents, $intent['id'], 'Stripe test wallet top-up', $row);
                    $row->update(['payment_id' => $payment->id, 'status' => 'succeeded', 'verified_at' => now()]);
                } elseif ($intent['status'] === 'canceled') $row->update(['status' => 'cancelled']);
                return $this->view($row, $intent['client_secret'] ?? null);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { throw $e; }
        catch (Throwable $e) {
            // Do not expose Stripe errors, credentials, card data or client secrets in logs/responses.
            abort(503, 'The top-up could not be verified. Recheck this top-up before starting another.');
        }
    }
    private function validate(WalletTopUp $row, array $intent): void {
        abort_unless(is_string($intent['id'] ?? null) && str_starts_with($intent['id'], 'pi_')
            && (!$row->stripe_intent_id || $row->stripe_intent_id === $intent['id'])
            && ($intent['livemode'] ?? null) === false && ($intent['currency'] ?? null) === 'myr'
            && ($intent['amount'] ?? null) === $row->amount_cents
            && ($intent['metadata']['wallet_top_up_id'] ?? null) === $row->id
            && ($intent['customer'] ?? null) === $row->stripe_customer_id
            && in_array($intent['status'] ?? null, ['requires_payment_method', 'requires_confirmation', 'requires_action', 'processing', 'succeeded', 'canceled'], true),
            409, 'The Stripe test payment does not match this top-up. The wallet was not credited.');
    }
    public function view(WalletTopUp $row, ?string $secret = null): array {
        return ['id' => $row->id, 'amount' => $row->amount_cents / 100, 'currency' => 'MYR', 'status' => $row->status,
            'client_secret' => $row->status === 'pending' ? $secret : null,
            'reference' => $row->status === 'succeeded' ? $row->stripe_intent_id : null,
            'verified_at' => $row->verified_at?->toIso8601String()];
    }
}
