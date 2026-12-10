<?php

namespace App\Domain\Extensions\Modules;

use App\Domain\Extensions\Contracts\DomainExtension;

/**
 * Basis extension yang statusnya masih Planned: tidak memiliki route, menu, atau tabel.
 * Ditampilkan di Module Manager sebagai "Planned" dan tidak dapat diaktifkan.
 */
abstract class PlannedExtension implements DomainExtension
{
    public function status(): string
    {
        return 'planned';
    }

    public function migrationPath(): ?string
    {
        return null;
    }

    public function boot(): void
    {
        // Sengaja kosong: modul belum diimplementasikan.
    }
}
