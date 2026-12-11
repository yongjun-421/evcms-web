<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bookmark extends Model
{
    //
    protected $fillable = [
        'member_id',
        'station_id',
        'ocpi_location_id',
        'partner_snapshot',
    ];
    protected $casts = ['partner_snapshot' => 'array'];
    public function ocpiLocation() { return $this->belongsTo(OcpiCatalogObject::class, 'ocpi_location_id'); }

    public function station()
    {
        return $this->belongsTo(Station::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
