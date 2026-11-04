<?php

namespace App\Services\Geocoding;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

final class NominatimReverseGeocoder
{
    public function addressFor(float $latitude, float $longitude): ?string
    {
        $cacheKey = sprintf('reverse-geocode:%.5f,%.5f', $latitude, $longitude);

        $cached = Cache::get($cacheKey);

        if (is_string($cached)) {
            return $cached;
        }

        try {
            $response = Http::withHeaders([
                'Accept-Language' => 'id',
                'User-Agent' => (string) config('attendance.geocoding.user_agent'),
            ])
                ->connectTimeout(3)
                ->timeout((int) config('attendance.geocoding.timeout_seconds'))
                ->get((string) config('attendance.geocoding.endpoint'), [
                    'format' => 'jsonv2',
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'zoom' => 18,
                ]);
        } catch (Throwable $exception) {
            Log::warning('Reverse geocoding request failed.', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Reverse geocoding returned an unsuccessful response.', [
                'status' => $response->status(),
            ]);

            return null;
        }

        $address = $response->json('display_name');

        if (! is_string($address) || trim($address) === '') {
            return null;
        }

        $address = Str::limit(Str::squish($address), 255, '');

        Cache::put(
            $cacheKey,
            $address,
            now()->addDays((int) config('attendance.geocoding.cache_days'))
        );

        return $address;
    }
}
