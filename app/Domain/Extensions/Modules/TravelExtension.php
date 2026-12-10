<?php

namespace App\Domain\Extensions\Modules;

class TravelExtension extends PlannedExtension
{
    public function code(): string
    {
        return 'ext-travel';
    }

    public function name(): string
    {
        return 'Travel CRS Module';
    }

    public function description(): string
    {
        return 'Paket wisata: destinasi, jadwal tur, kuota, pemandu, harga paket, peserta.';
    }

    public function plannedEntities(): array
    {
        return [
            'travel_packages',
            'destinations',
            'tour_schedules',
            'tour_quotas',
            'tour_guides',
            'package_prices',
            'participants',
        ];
    }
}
