<?php

namespace App\Services\Location;

use App\Models\UserLocation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Optionally resolves coordinates from structured address using Google Geocoding API.
 * Enable with GOOGLE_MAPS_GEOCODING_API_KEY (Geocoding API must be enabled for the key).
 *
 * @see https://developers.google.com/maps/documentation/geocoding/requests-geocoding
 */
class GoogleMapsGeocodingService
{
    public function enrichIfConfigured(UserLocation $location): void
    {
        $key = trim((string) config('services.google_maps.geocoding_api_key', ''));
        if ($key === '') {
            return;
        }

        $location->loadMissing(['state', 'lga', 'country']);

        $parts = array_filter([
            $location->street_address,
            $location->area,
            $location->lga?->name ? $location->lga->name.' LGA' : null,
            $location->state?->name,
            $location->country?->name ?: 'Nigeria',
        ], fn ($v) => $v !== null && $v !== '');

        if ($parts === []) {
            return;
        }

        $address = implode(', ', $parts);

        try {
            $response = Http::timeout(12)
                ->get('https://maps.googleapis.com/maps/api/geocode/json', [
                    'address' => $address,
                    'key' => $key,
                    'region' => 'ng',
                ]);
        } catch (\Throwable $e) {
            Log::warning('Google geocoding request failed', ['error' => $e->getMessage()]);

            return;
        }

        $json = $response->json();
        if (! is_array($json)) {
            return;
        }

        $status = (string) ($json['status'] ?? '');
        if ($status !== 'OK' || empty($json['results']) || ! is_array($json['results'][0])) {
            Log::debug('Google geocoding no result', ['status' => $status, 'address' => $address]);

            return;
        }

        $result = $json['results'][0];
        $geom = $result['geometry']['location'] ?? null;
        if (! is_array($geom) || ! isset($geom['lat'], $geom['lng'])) {
            return;
        }

        $location->forceFill([
            'latitude' => (string) $geom['lat'],
            'longitude' => (string) $geom['lng'],
            'place_id' => isset($result['place_id']) ? (string) $result['place_id'] : null,
            'map_provider' => 'google_geocode',
            'location_accuracy_meters' => null,
        ])->saveQuietly();
    }
}
