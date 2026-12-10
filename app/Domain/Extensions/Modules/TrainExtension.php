<?php

namespace App\Domain\Extensions\Modules;

class TrainExtension extends PlannedExtension
{
    public function code(): string
    {
        return 'ext-train';
    }

    public function name(): string
    {
        return 'Train CRS Module';
    }

    public function description(): string
    {
        return 'Reservasi kereta: stasiun, rangkaian/gerbong, kelas tarif, kursi.';
    }

    public function plannedEntities(): array
    {
        return [
            'train_operators',
            'stations',
            'train_routes',
            'train_schedules',
            'coaches',
            'train_seats',
            'train_fare_classes',
            'boarding_validations',
        ];
    }
}
