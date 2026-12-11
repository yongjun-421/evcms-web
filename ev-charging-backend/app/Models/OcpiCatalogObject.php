<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class OcpiCatalogObject extends Model
{
    use HasUuids;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['payload' => 'array', 'present' => 'boolean', 'source_updated_at' => 'datetime'];
    }
    public function partner() { return $this->belongsTo(OcpiPartner::class, 'ocpi_partner_id'); }
}
