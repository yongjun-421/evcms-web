<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class OcpiChargingSession extends Model {
    use HasUuids;
    protected $guarded = [];
    protected $hidden = ['token_uid', 'pricing_snapshot'];
    protected function casts(): array { return ['snapshot' => 'array', 'pricing_snapshot' => 'array', 'payload' => 'array', 'command_deadline' => 'datetime', 'synced_at' => 'datetime']; }
    public function partner() { return $this->belongsTo(OcpiPartner::class, 'ocpi_partner_id'); }
    public function location() { return $this->belongsTo(OcpiCatalogObject::class, 'location_id'); }
    public function chargeRecord() { return $this->hasOne(OcpiChargeRecord::class, 'ocpi_charging_session_id'); }
}

