<?php

namespace App\Domain\Extensions;

use App\Domain\Extensions\Contracts\DomainExtension;
use App\Models\Module;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Registri domain extension. Kelas extension didaftarkan di config/crs.php ('extensions').
 * Extension hanya di-boot bila statusnya 'installed' DAN diaktifkan Super Admin di tabel modules.
 */
class ExtensionRegistry
{
    /** @return Collection<string, DomainExtension> */
    public function all(): Collection
    {
        return collect(config('crs.extensions', []))
            ->map(fn (string $class) => app($class))
            ->keyBy(fn (DomainExtension $e) => $e->code());
    }

    public function find(string $code): ?DomainExtension
    {
        return $this->all()->get($code);
    }

    public function bootEnabled(): void
    {
        try {
            if (! Schema::hasTable('modules')) {
                return;
            }
            $enabled = Module::query()->where('type', 'extension')->where('status', 'installed')
                ->where('is_enabled', true)->pluck('code')->all();
        } catch (Throwable) {
            return;
        }

        $this->all()->filter(fn (DomainExtension $e) => $e->status() === 'installed' && in_array($e->code(), $enabled, true))
            ->each(fn (DomainExtension $e) => $e->boot());
    }
}
