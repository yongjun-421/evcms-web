<?php

namespace App\Services\Ocpi;

use App\Models\{Member, OcpiCatalogObject, OcpiChargingSession, OcpiReservation};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ChargingQueue
{
    private function waiting(string $key)
    {
        return DB::table('charging_waitlist')->where('evse_key', $key)->orderBy('id');
    }

    private function current(string $key)
    {
        return OcpiChargingSession::where('evse_key', $key)->whereNotIn('status', ['completed', 'failed'])->first();
    }

    // All mutations for a bay hold the same location lock as charging and reservations.
    private function advance(string $key): ?object
    {
        $head = $this->waiting($key)->first();
        if (!$head || $this->current($key)) return $head;
        $now = CarbonImmutable::now();
        while ($head) {
            $until = $head->expires_at ? CarbonImmutable::parse($head->expires_at) : $now->addMinutes(2);
            if ($until->gt($now)) {
                if (!$head->expires_at) {
                    $head->expires_at = $until->toIso8601String();
                    DB::table('charging_waitlist')->where('id', $head->id)->update(['expires_at' => $head->expires_at]);
                }
                return $head;
            }
            DB::table('charging_waitlist')->where('id', $head->id)->delete();
            $station = OcpiCatalogObject::findOrFail($head->location_id);
            $bay = collect($station->payload['evses'])->firstWhere('uid', $head->evse_uid);
            DB::table('missed_charging_turns')->insert([
                'ticket_id' => $head->id, 'member_id' => $head->member_id,
                'station' => $station->payload['name'] ?? $station->external_id,
                'bay' => $bay['physical_reference'] ?? $head->evse_uid,
                'passed_on' => $this->waiting($key)->exists(),
            ]);
            $head = $this->waiting($key)->first();
        }
        return null;
    }

    // Keep the two-minute window running even when every driver backgrounds the app.
    public function reconcileWaitingBays(): void
    {
        $bays = DB::table('charging_waitlist')->select('location_id', 'evse_key')->distinct()->get();
        foreach ($bays as $bay) {
            try {
                $active = $this->current($bay->evse_key);
                if ($active) {
                    app(ChargingFlow::class)->refresh($active);
                } else {
                    $this->advanceBay($bay->location_id, $bay->evse_key);
                }
            } catch (\Throwable $error) {
                report($error);
            }
        }
    }

    public function advanceBay(string $location, string $key): void
    {
        DB::transaction(function () use ($location, $key) {
            OcpiCatalogObject::lockForUpdate()->findOrFail($location);
            $this->advance($key);
        });
    }

    public function hasLine(OcpiCatalogObject $row, string $uid): bool
    {
        return $this->advance(hash('sha256', $row->id.':'.$uid)) !== null;
    }

    public function claim(Member $member, string $key, string $connector, ?int $ticketId = null): void
    {
        $head = $this->advance($key);
        if ($ticketId !== null) {
            abort_unless($head && $head->id === $ticketId && $head->member_id === $member->id, 409,
                'This queue turn is no longer available. Check Home for your current position.');
        }
        if ($head) {
            abort_unless($head->member_id === $member->id && $head->connector_key === $connector, 409,
                'This bay is held for the next driver. Open your queue on Home.');
        }
        $own = DB::table('charging_waitlist')->where('member_id', $member->id)->first();
        if ($own) {
            abort_unless($own->evse_key === $key, 409, 'Leave your other queue on Home before starting here.');
            DB::table('charging_waitlist')->where('id', $own->id)->delete();
        }
    }

    public function join(Member $member, string $location, string $connector): ?array
    {
        return DB::transaction(function () use ($member, $location, $connector) {
            Member::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $row = OcpiCatalogObject::where('kind', 'locations')->lockForUpdate()->findOrFail($location);
            $catalog = app(MobileCatalog::class);
            abort_unless($row->partner->is_simulated && $catalog->visible($row), 422, 'Choose a simulated station.');
            $bay = collect($row->payload['evses'])->first(fn ($bay) => collect($bay['connectors'])
                ->contains(fn ($c) => $catalog->connectorKey($row, $bay['uid'], $c['id']) === $connector));
            abort_unless($bay && in_array($bay['status'], ['AVAILABLE', 'CHARGING'], true), 409, 'Bay unavailable.');
            $key = hash('sha256', $row->id.':'.$bay['uid']);
            $head = $this->advance($key);
            $own = DB::table('charging_waitlist')->where('member_id', $member->id)->first();
            if ($own) {
                abort_unless($own->connector_key === $connector, 409, 'You already have a queue. Open Home to leave it.');
                return $this->view($row, $own);
            }
            abort_if(OcpiChargingSession::where('member_id', $member->id)->whereNotIn('status', ['completed','failed'])->exists(),
                409, 'Finish your current session before joining a queue.');
            abort_if(OcpiReservation::where('location_id', $location)->where('evse_uid', $bay['uid'])->unreleased()->exists(),
                409, 'This bay has a reservation.');
            abort_unless($head || $this->current($key), 409, 'No active demo session on this bay. Refresh the station.');
            $id = DB::table('charging_waitlist')->insertGetId(['member_id' => $member->id, 'location_id' => $location,
                'connector_key' => $connector, 'evse_key' => $key, 'evse_uid' => $bay['uid']]);
            return $this->view($row, DB::table('charging_waitlist')->find($id));
        });
    }

    public function mine(Member $member, ?int $leaveId = null): ?array
    {
        $entry = DB::table('charging_waitlist')->where('member_id', $member->id)->first();
        if (!$entry) return null;
        // Reconcile a provider auto-stop even when the previous driver closed the app.
        if (!$leaveId && ($session = $this->current($entry->evse_key))) {
            app(ChargingFlow::class)->refresh($session);
        }
        return DB::transaction(function () use ($entry, $leaveId) {
            $row = OcpiCatalogObject::lockForUpdate()->find($entry->location_id);
            if (!$row) return null;
            if ($entry->id === $leaveId) {
                $this->advance($entry->evse_key);
                DB::table('charging_waitlist')->where('id', $entry->id)->delete();
            }
            $this->advance($entry->evse_key);
            $fresh = DB::table('charging_waitlist')->find($entry->id);
            return $fresh ? $this->view($row, $fresh) : null;
        });
    }

    private function view(OcpiCatalogObject $row, object $entry): array
    {
        $ids = $this->waiting($entry->evse_key)->pluck('id');
        $catalog = app(MobileCatalog::class);
        $connector = collect($catalog->location($row)['connectors'])->firstWhere('id', $entry->connector_key);
        return ['id' => $entry->id, 'station' => $catalog->summary($row), 'connector_id' => $entry->connector_key,
            'label' => $connector['label'] ?? 'Bay unavailable', 'position' => $ids->search($entry->id) + 1,
            'count' => $ids->count(), 'expires_at' => $entry->expires_at ? CarbonImmutable::parse($entry->expires_at)->toIso8601String() : null, 'server_time' => now()->toIso8601String()];
    }
}
