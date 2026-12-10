<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Inventory\InventoryService;
use App\Domain\Support\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $inventories = Inventory::query()->with('schedule.service')
            ->whereHas('schedule', fn ($q) => $q->where('starts_at', '>=', now()->startOfDay())
                ->when($request->filled('service'), fn ($x) => $x->where('service_id', $request->service)))
            ->join('schedules', 'schedules.id', '=', 'inventories.schedule_id')->orderBy('schedules.starts_at')
            ->select('inventories.*')->paginate(30)->withQueryString();

        return view('inventory.index', ['inventories' => $inventories, 'services' => Service::query()->orderBy('name')->get()]);
    }

    public function show(Inventory $inventory)
    {
        return view('inventory.show', [
            'inventory' => $inventory->load('schedule.service'),
            'transactions' => $inventory->transactions()->latest('id')->paginate(30),
        ]);
    }

    public function adjust(Request $request, Inventory $inventory, InventoryService $service)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['block', 'unblock', 'set_total'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        DB::transaction(function () use ($inventory, $service, $data) {
            $locked = $service->lock($inventory->schedule_id);
            match ($data['action']) {
                'block' => $service->block($locked, $data['quantity'], $data['notes'] ?? ''),
                'unblock' => $service->unblock($locked, $data['quantity'], $data['notes'] ?? ''),
                'set_total' => $service->adjustTotal($locked, $data['quantity'], $data['notes'] ?? ''),
            };
        });
        AuditLogger::log('inventory.'.$data['action'], $inventory, [], $data);

        return back()->with('success', 'Inventori diperbarui.');
    }
}
