<?php

namespace App\Domain\Extensions\Modules;

class AirlineExtension extends PlannedExtension
{
    public function code(): string
    {
        return 'ext-airline';
    }

    public function name(): string
    {
        return 'Airline CRS Module';
    }

    public function description(): string
    {
        return 'Reservasi penerbangan: PNR, e-ticket, flight coupon, check-in, boarding pass. Adapter GDS/NDC disiapkan sebagai pengembangan lanjutan.';
    }

    public function plannedEntities(): array
    {
        return [
            'airlines',
            'airports',
            'aircraft',
            'aircraft_seats',
            'routes',
            'flight_schedules',
            'fare_classes',
            'fare_basis',
            'fare_rules',
            'pnrs (Passenger Name Record)',
            'e_tickets',
            'flight_coupons',
            'check_ins',
            'boarding_passes',
            'ancillary_services',
            'baggage_allowances',
        ];
    }
}
