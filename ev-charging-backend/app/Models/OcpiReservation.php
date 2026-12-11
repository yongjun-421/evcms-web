<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class OcpiReservation extends Model {
    use HasUuids;
    protected $guarded = [];
    protected $dateFormat = 'Y-m-d H:i:s.uP';
    protected $casts = ['starts_at'=>'immutable_datetime','ends_at'=>'immutable_datetime','snapshot'=>'array'];
    public function scopeUnreleased($query) { return $query->where('status','scheduled')->where('ends_at','>',now()->toIso8601String()); }
    public function scopeActive($query) { return $query->where('status','scheduled')->where('starts_at','<=',now()->toIso8601String())->where('ends_at','>',now()->toIso8601String()); }
}
