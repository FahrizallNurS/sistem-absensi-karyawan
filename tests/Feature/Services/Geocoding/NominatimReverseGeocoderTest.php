<?php

namespace Tests\Feature\Services\Geocoding;

use App\Services\Geocoding\NominatimReverseGeocoder;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class NominatimReverseGeocoderTest extends TestCase
{
    public function test_it_returns_and_caches_reverse_geocoded_address(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'display_name' => '  Jalan  Malioboro,  Yogyakarta  ',
            ]),
        ]);

        $geocoder = app(NominatimReverseGeocoder::class);

        $first = $geocoder->addressFor(-7.8, 110.4);
        $second = $geocoder->addressFor(-7.8, 110.4);

        $this->assertSame('Jalan Malioboro, Yogyakarta', $first);
        $this->assertSame($first, $second);
        Http::assertSentCount(1);
    }

    public function test_it_limits_address_to_column_length(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'display_name' => str_repeat('a', 300),
            ]),
        ]);

        $address = app(NominatimReverseGeocoder::class)
            ->addressFor(-7.8, 110.4);

        $this->assertNotNull($address);
        $this->assertSame(255, mb_strlen($address));
    }

    public function test_it_returns_null_when_request_fails(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([], 503),
        ]);

        $address = app(NominatimReverseGeocoder::class)
            ->addressFor(-7.8, 110.4);

        $this->assertNull($address);
    }
}
