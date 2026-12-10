<?php

namespace App\Domain\Extensions\Modules;

class BusExtension extends PlannedExtension
{
    public function code(): string
    {
        return 'ext-bus';
    }

    public function name(): string
    {
        return 'Bus CRS Module';
    }

    public function description(): string
    {
        return 'Reservasi bus: operator, terminal, armada, kursi, manifest penumpang.';
    }

    public function plannedEntities(): array
    {
        return [
            'bus_operators',
            'terminals',
            'bus_routes',
            'fleets',
            'bus_seats',
            'departures',
            'passenger_manifests',
            'boarding_validations',
        ];
    }
}
