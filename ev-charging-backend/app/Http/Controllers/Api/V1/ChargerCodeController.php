<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\{Charger, OcpiCatalogObject};
use App\Services\Ocpi\MobileCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ChargerCodeController extends Controller
{
    public function __invoke(Request $request, MobileCatalog $catalog)
    {
        $data = $request->validate(['code' => 'required|string|max:512']);
        $code = trim($data['code']);
        if (preg_match('/[\x00-\x1f\x7f]/', $code)) $this->unsupported();

        // This is an application demo label, not a universal OCPI QR format.
        if (str_starts_with($code, 'FYP-OCPI:')) {
            $parts = explode(':', $code);
            if (!in_array(count($parts), [4, 6], true) || !preg_match('/^[A-Z]{2}$/D', $parts[1])
                || !preg_match('/^[A-Z0-9]{3}$/D', $parts[2])) $this->unsupported();
            foreach (array_slice($parts, 3) as $part) {
                if (!preg_match('/^[A-Za-z0-9_.-]{1,36}$/D', $part)) $this->unsupported();
            }
            $row = OcpiCatalogObject::with('partner')->where('kind', 'locations')->where('present', true)
                ->where('country_code', $parts[1])->where('party_id', $parts[2])->where('external_id', $parts[3])
                ->whereHas('partner', fn ($q) => $q->where('role', 'CPO')->where('is_simulated', true))->first();
            abort_unless($row && $catalog->visible($row), 404, 'This simulated charger is not in the current catalog. Refresh partner information and try again.');
            $connectorId = null;
            if (count($parts) === 6) {
                $evse = collect($row->payload['evses'])->first(fn ($e) => $e['uid'] === $parts[4] && $e['status'] !== 'REMOVED');
                abort_unless($evse && collect($evse['connectors'])->contains(fn ($c) => $c['id'] === $parts[5]),
                    404, 'The scanned connector is no longer listed at this charger.');
                $connectorId = $catalog->connectorKey($row, $parts[4], $parts[5]);
            }
            return response()->json(['data' => ['source' => 'ocpi', 'station' => $catalog->summary($row), 'connector_id' => $connectorId]]);
        }

        // Preserve local charger numbers and legacy URLs ending in a number.
        // Never visit a scanned URL or send credentials to its host.
        if (preg_match('~^https?://~i', $code)) {
            $path = parse_url($code, PHP_URL_PATH);
            $code = is_string($path) ? basename(rtrim($path, '/')) : '';
        }
        if (!preg_match('/^[1-9][0-9]{0,14}$/D', $code)) $this->unsupported();
        $charger = Charger::whereNotNull('station_id')->find($code);
        abort_unless($charger, 404, 'This local charger could not be found. Check its number and try again.');
        return response()->json(['data' => ['source' => 'local', 'charger_id' => (string) $charger->id]]);
    }

    private function unsupported(): never
    {
        throw ValidationException::withMessages(['code' => 'Use a local charger number or an FYP simulated charger QR code.']);
    }
}
