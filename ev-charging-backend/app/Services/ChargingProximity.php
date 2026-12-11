<?php
namespace App\Services;

use Illuminate\Support\Facades\Validator;

class ChargingProximity {
    public const RADIUS_METRES = 100;
    public static function rules(): array {
        return [
            'driver_location' => 'required|array:latitude,longitude,accuracy,timestamp',
            'driver_location.latitude' => 'required|numeric|between:-90,90',
            'driver_location.longitude' => 'required|numeric|between:-180,180',
            'driver_location.accuracy' => 'required|numeric|between:0,50',
            'driver_location.timestamp' => 'required|integer|min:0',
        ];
    }
    public function assertNearby(array $fix, mixed $latitude, mixed $longitude): void {
        Validator::make(['driver_location' => $fix], self::rules())->validate();
        abort_unless(is_numeric($latitude) && is_numeric($longitude) && is_finite((float) $latitude) && is_finite((float) $longitude)
            && abs((float) $latitude) <= 90 && abs((float) $longitude) <= 180, 422,
            'The charger location is unavailable. Choose another charger.');
        $age = now()->getTimestampMs() - (int) $fix['timestamp'];
        abort_unless($age >= -5000 && $age <= 15000, 422, 'Your location reading is out of date. Check your current location and try again.');
        $lat = deg2rad((float) $fix['latitude']); $targetLat = deg2rad((float) $latitude);
        $a = sin(($targetLat - $lat) / 2) ** 2
            + cos($lat) * cos($targetLat) * sin(deg2rad((float) $longitude - (float) $fix['longitude']) / 2) ** 2;
        $distance = 12742000 * asin(sqrt(max(0, min(1, $a))));
        abort_unless($distance <= self::RADIUS_METRES, 422, 'You must be within 100 metres of this charger to start charging.');
    }
}
