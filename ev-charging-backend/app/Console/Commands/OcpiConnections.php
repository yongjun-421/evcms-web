<?php

namespace App\Console\Commands;

use App\Models\OcpiPartner;
use Illuminate\Console\Command;

class OcpiConnections extends Command
{
    protected $signature = 'ocpi:connections';
    protected $description = 'Show OCPI connection metadata without exposing credentials';

    public function handle(): int
    {
        $this->table(['Partner', 'Role', 'Status', 'Connected at', 'Modules'], OcpiPartner::all()->map(fn ($p) => [
            $p->country_code.'-'.$p->party_id, $p->role, $p->status, $p->connected_at?->toIso8601String() ?? '-',
            implode(', ', array_column($p->endpoints ?? [], 'identifier')),
        ])->all());
        return self::SUCCESS;
    }
}
