<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Support\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::query()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('email', 'like', '%'.$request->q.'%')))
            ->orderBy('name')->paginate(min(100, (int) $request->input('per_page', 20)), ['id', 'code', 'name', 'email', 'phone', 'status']);

        return response()->json($customers);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], 'email' => ['nullable', 'email', 'max:150'], 'phone' => ['nullable', 'string', 'max:30']]);
        $customer = Customer::query()->create($data + ['code' => 'CUS-'.strtoupper(Str::random(6))]);
        AuditLogger::log('customers.created', $customer, [], $data);

        return response()->json(['data' => $customer->only(['id', 'code', 'name', 'email', 'phone', 'status'])], 201);
    }
}
