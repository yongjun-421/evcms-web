<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WalletTopUp extends Model {
    use HasUuids;
    protected $guarded = [];
    protected function casts(): array { return ['amount_cents' => 'integer', 'verified_at' => 'datetime']; }
}
