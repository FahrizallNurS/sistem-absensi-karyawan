<?php

namespace App\Support\Mock;

use InvalidArgumentException;

final class OfficeLocationData
{
    private const SESSION_KEY = 'presensi.mock.office_locations';

    private const DEFAULT_LOCATIONS = [
        [
            'id' => 1,
            'name' => 'CROG International',
            'address' => 'Jl. Padma No.22, Panggung Sari, Sariharjo, Kec. Ngaglik, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55581',
            'radius_meters' => 100,
            'latitude' => null,
            'longitude' => null,
            'is_active' => true,
        ],
        [
            'id' => 2,
            'name' => 'Cyber Olympus',
            'address' => 'Jl. Padma No.22, Panggung Sari, Sariharjo, Kec. Ngaglik, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55581',
            'radius_meters' => 100,
            'latitude' => null,
            'longitude' => null,
            'is_active' => false,
        ],
    ];

    public static function all(): array
    {
        return session()->get(
            self::SESSION_KEY,
            self::DEFAULT_LOCATIONS
        );
    }

    public static function find(int $id): ?array
    {
        foreach (self::all() as $location) {
            if ($location['id'] === $id) {
                return $location;
            }
        }

        return null;
    }

    public static function active(): ?array
    {
        foreach (self::all() as $location) {
            if ($location['is_active']) {
                return $location;
            }
        }

        return null;
    }

    public static function nameExists(
        string $name,
        ?int $exceptId = null
    ): bool {
        foreach (self::all() as $location) {
            if (
                $location['id'] !== $exceptId
                && mb_strtolower(trim($location['name']))
                    === mb_strtolower(trim($name))
            ) {
                return true;
            }
        }

        return false;
    }

    public static function save(
        ?int $id,
        array $data
    ): int {
        $locations = self::all();

        if ($id === null) {
            $id = max(
                array_column($locations, 'id') ?: [0]
            ) + 1;

            $locations[] = array_merge([
                'id' => $id,
                'is_active' => false,
            ], $data);
        } else {
            $index = array_search(
                $id,
                array_column($locations, 'id'),
                true
            );

            if ($index === false) {
                throw new InvalidArgumentException(
                    'Lokasi kantor tidak ditemukan.'
                );
            }

            $locations[$index] = array_merge(
                $locations[$index],
                $data
            );
        }

        session()->put(self::SESSION_KEY, $locations);

        return $id;
    }

    public static function activate(int $id): bool
    {
        $locations = self::all();

        if (! in_array(
            $id,
            array_column($locations, 'id'),
            true
        )) {
            return false;
        }

        foreach ($locations as &$location) {
            $location['is_active'] =
                $location['id'] === $id;
        }

        unset($location);

        session()->put(self::SESSION_KEY, $locations);

        return true;
    }
}
