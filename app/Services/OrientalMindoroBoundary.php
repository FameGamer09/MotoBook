<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use RuntimeException;

class OrientalMindoroBoundary
{
    public const LOCATION_ERROR_MESSAGE = 'Choose a location inside Oriental Mindoro, Philippines.';

    /**
     * @var array<int, array<int, array<int, array{0: float, 1: float}>>>|null
     */
    private ?array $polygons = null;

    public function contains(float $latitude, float $longitude): bool
    {
        foreach ($this->polygons() as $polygon) {
            if (! $this->isInsideRing($longitude, $latitude, $polygon[0])) {
                continue;
            }

            foreach (array_slice($polygon, 1) as $hole) {
                if ($this->isInsideRing($longitude, $latitude, $hole)) {
                    continue 2;
                }
            }

            return true;
        }

        return false;
    }

    public function assertContains(float $latitude, float $longitude, string $errorKey = 'latitude'): void
    {
        if (! $this->contains($latitude, $longitude)) {
            throw ValidationException::withMessages([
                $errorKey => self::LOCATION_ERROR_MESSAGE,
            ]);
        }
    }

    /**
     * @return array<int, array<int, array<int, array{0: float, 1: float}>>>
     */
    private function polygons(): array
    {
        if ($this->polygons !== null) {
            return $this->polygons;
        }

        $boundaryJson = file_get_contents(public_path('data/oriental-mindoro-boundary.geojson'));

        if ($boundaryJson === false) {
            throw new RuntimeException('The Oriental Mindoro boundary data could not be read.');
        }

        $boundary = json_decode($boundaryJson, true, 512, JSON_THROW_ON_ERROR);
        $geometry = $boundary['features'][0]['geometry'] ?? null;

        if (! is_array($geometry) || ! in_array($geometry['type'] ?? null, ['Polygon', 'MultiPolygon'], true)
            || ! is_array($geometry['coordinates'] ?? null)) {
            throw new RuntimeException('The Oriental Mindoro boundary data is invalid.');
        }

        $polygons = $geometry['type'] === 'Polygon'
            ? [$geometry['coordinates']]
            : $geometry['coordinates'];

        foreach ($polygons as $polygon) {
            if (! is_array($polygon[0] ?? null) || count($polygon[0]) < 4) {
                throw new RuntimeException('The Oriental Mindoro boundary data is invalid.');
            }
        }

        return $this->polygons = $polygons;
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $ring
     */
    private function isInsideRing(float $longitude, float $latitude, array $ring): bool
    {
        $inside = false;
        $previousIndex = count($ring) - 1;

        for ($currentIndex = 0; $currentIndex < count($ring); $currentIndex++) {
            [$currentLongitude, $currentLatitude] = $ring[$currentIndex];
            [$previousLongitude, $previousLatitude] = $ring[$previousIndex];

            $crossProduct = ($longitude - $currentLongitude) * ($previousLatitude - $currentLatitude)
                - ($latitude - $currentLatitude) * ($previousLongitude - $currentLongitude);

            if (abs($crossProduct) <= 1.0e-10
                && $longitude >= min($currentLongitude, $previousLongitude) - 1.0e-10
                && $longitude <= max($currentLongitude, $previousLongitude) + 1.0e-10
                && $latitude >= min($currentLatitude, $previousLatitude) - 1.0e-10
                && $latitude <= max($currentLatitude, $previousLatitude) + 1.0e-10) {
                return true;
            }

            if (($currentLatitude > $latitude) !== ($previousLatitude > $latitude)
                && $longitude < ($previousLongitude - $currentLongitude) * ($latitude - $currentLatitude)
                    / ($previousLatitude - $currentLatitude) + $currentLongitude) {
                $inside = ! $inside;
            }

            $previousIndex = $currentIndex;
        }

        return $inside;
    }
}
