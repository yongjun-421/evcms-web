<?php
namespace App\Services\Payments;

use App\Models\{Member, Wallet, WalletTransaction, Payment};

class WalletLedger {
    public static function cents(mixed $value): int {
        abort_unless(is_numeric($value) && is_finite((float) $value) && $value >= 0
            && $value <= 99999999.99 && abs((float) $value * 100 - round((float) $value * 100)) < 0.00001,
            409, 'The wallet or bill amount could not be verified.');
        return (int) round((float) $value * 100);
    }
    public static function decimal(int $cents): string {
        return ($cents < 0 ? '-' : '').intdiv(abs($cents), 100).'.'.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT);
    }
    // Call inside a transaction. Lock the member before creating or accessing its wallet.
    public function lock(int $memberId): Wallet {
        Member::whereKey($memberId)->lockForUpdate()->firstOrFail();
        $wallets = Wallet::where('member_id', $memberId)->orderBy('id')->lockForUpdate()->get();
        abort_if($wallets->count() > 1, 409, 'Your wallet needs review before making a payment.');
        $wallet = $wallets->first() ?? Wallet::create(['member_id' => $memberId, 'balance' => '0.00', 'currency' => 'MYR', 'status' => 'active']);
        abort_unless(strtolower(trim((string) $wallet->status)) === 'active' && $wallet->currency === 'MYR',
            409, 'Your MYR wallet is not available.');
        return $wallet;
    }
    public function post(Wallet $wallet, int $change, string $reference, string $description, $payable): Payment {
        $before = self::cents($wallet->balance); $after = $before + $change;
        abort_if($after < 0, 409, 'Insufficient wallet balance. Top up your wallet, then return to this bill.');
        abort_if($after > 9999999999, 409, 'The wallet balance limit would be exceeded.');
        $wallet->update(['balance' => self::decimal($after)]);
        $transaction = WalletTransaction::create(['wallet_id' => $wallet->id, 'type' => $change > 0 ? 'deposit' : 'payment',
            'amount' => self::decimal($change), 'balance_before' => self::decimal($before), 'balance_after' => self::decimal($after),
            'description' => $description, 'status' => 'confirmed', 'external_reference' => $reference]);
        $payment = new Payment(['member_id' => $wallet->member_id, 'amount' => self::decimal(abs($change)),
            'currency' => 'MYR', 'payment_method' => $change > 0 ? 'card' : 'wallet', 'status' => 'succeeded',
            'transaction_id' => $reference, 'description' => $description,
            'metadata' => ['environment' => 'test', 'source_type' => get_class($payable), 'source_id' => $payable->getKey()]]);
        // The inherited polymorphic payable ID is numeric. Keep it linked to the
        // wallet transaction; the source tables hold the payment FK for UUID records.
        $payment->payable()->associate($transaction); $payment->save();
        $transaction->update(['reference_id' => $payment->id, 'reference_type' => Payment::class]);
        return $payment;
    }
}
