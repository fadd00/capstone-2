<?php

namespace App\Services;

class GeolocationService
{
    public const PESANTREN_LAT = -7.8348119;

    public const PESANTREN_LNG = 110.3516904;

    public const DEFAULT_RADIUS_METERS = 150.0;

    public const EARTH_RADIUS_METERS = 6371000.0;

    /**
     * 5 titik lokasi PPTQ Muhammadiyah Ibnu Juraimi (radius 150m per titik).
     *
     * @var array<int, array{lat: float, lng: float}>
     */
    public const GEOFENCE_POINTS = [
        ['lat' => -7.8348119, 'lng' => 110.3516904], // Unit II — Jl. Bantul No.107, Kweni, Sewon
        ['lat' => -7.8307908, 'lng' => 110.3986816], // Unit 4 Putra — Cokroyudan, Purbayan, Kotagede
        ['lat' => -7.8281375, 'lng' => 110.3984219], // Unit 4 Putri — Sayangan, Jagalan, Banguntapan
        ['lat' => -7.7764775, 'lng' => 110.3542437], // Ma'had Ibnu Juraimi — Jl. Jatimulyo Baru No.A-2, Kricak
        ['lat' => -7.7736027, 'lng' => 110.3568729], // PPTQ Ibnu Juraimi — Jl. Jatimulyo No.2 No.817, Kricak
    ];

    /**
     * @return array<int, array{lat: float, lng: float}>
     */
    public function geofencePoints(): array
    {
        return self::GEOFENCE_POINTS;
    }

    /**
     * @param  array<int, array{lat: float, lng: float}>|null  $points
     */
    public function nearestDistance(float $lat, float $lng, ?array $points = null): float
    {
        return min(array_map(
            fn (array $point): float => $this->calculateDistance($point['lat'], $point['lng'], $lat, $lng),
            $points ?? self::GEOFENCE_POINTS
        ));
    }

    public function calculateDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        if ($lat1 === $lat2 && $lng1 === $lng2) {
            return 0.0;
        }

        $latFrom = deg2rad($lat1);
        $lngFrom = deg2rad($lng1);
        $latTo = deg2rad($lat2);
        $lngTo = deg2rad($lng2);

        $latDelta = $latTo - $latFrom;
        $lngDelta = $lngTo - $lngFrom;

        $angle = 2 * asin(sqrt(
            sin($latDelta / 2) ** 2 +
            cos($latFrom) * cos($latTo) * (sin($lngDelta / 2) ** 2)
        ));

        return $angle * self::EARTH_RADIUS_METERS;
    }

    public function isWithinRadius(float $lat1, float $lng1, float $lat2, float $lng2, float $radiusMeters = self::DEFAULT_RADIUS_METERS): bool
    {
        return $this->calculateDistance($lat1, $lng1, $lat2, $lng2) <= $radiusMeters;
    }

    public function determineStatus(float $distance, float $radiusMeters = self::DEFAULT_RADIUS_METERS): string
    {
        return $distance <= $radiusMeters ? 'valid' : 'invalid';
    }
}
