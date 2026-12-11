<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class OcpiChargeRecord extends Model {
    use HasUuids;
    protected $guarded = [];
    protected function casts(): array { return ['payload' => 'array', 'breakdown' => 'array', 'demo_paid_at' => 'datetime', 'paid_at' => 'datetime']; }
    public function payment() { return $this->belongsTo(Payment::class); }
    public function isPaid(): bool { return $this->paid_at !== null || $this->demo_paid_at !== null; }
    public function paymentSummary(): array {
        return ['status' => $this->isPaid() ? 'paid' : 'unpaid',
            'method' => $this->paid_at ? 'wallet' : ($this->demo_paid_at ? 'legacy_demo' : null),
            'reference' => $this->paid_at ? $this->payment?->transaction_id : null,
            'paid_at' => ($this->paid_at ?? $this->demo_paid_at)?->toIso8601String()];
    }
}
