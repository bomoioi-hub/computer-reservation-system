<?php

namespace App\Domain\Extensions\Modules;

class HotelExtension extends PlannedExtension
{
    public function code(): string
    {
        return 'ext-hotel';
    }

    public function name(): string
    {
        return 'Hotel CRS Module';
    }

    public function description(): string
    {
        return 'Reservasi kamar hotel: tipe kamar, rate plan, harga per malam, check-in/check-out.';
    }

    public function plannedEntities(): array
    {
        return [
            'hotels',
            'room_types',
            'rooms',
            'room_inventories (per malam)',
            'rate_plans',
            'nightly_prices',
            'stays (check-in/out)',
            'guests',
        ];
    }
}
