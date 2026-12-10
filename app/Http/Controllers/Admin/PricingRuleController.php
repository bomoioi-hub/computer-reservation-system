<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Pricing\PricingEngine;
use App\Domain\Support\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\PricingRule;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PricingRuleController extends Controller
{
    public const TYPE_LABELS = [
        'category' => 'Harga kategori (harga satuan)', 'date_range' => 'Rentang tanggal (harga satuan)', 'seasonal' => 'Musiman (harga satuan)',
        'day_of_week' => 'Hari tertentu (harga satuan)', 'dynamic' => 'Dinamis berdasar okupansi (harga satuan)',
        'discount' => 'Diskon otomatis', 'promotion' => 'Promosi (kode promo)', 'service_fee' => 'Biaya layanan', 'tax' => 'Pajak',
    ];

    public function index()
    {
        $this->authorizePermission('pricing.view');

        return view('pricing.index', [
            'rules' => PricingRule::query()->with(['service', 'category'])->orderBy('type')->orderBy('priority')->get(),
            'labels' => self::TYPE_LABELS,
            'schedules' => Schedule::query()->with('service')->where('starts_at', '>', now())->where('status', 'open')->orderBy('starts_at')->limit(100)->get(),
        ]);
    }

    public function create()
    {
        $this->authorizePermission('pricing.manage');

        return view('pricing.form', ['rule' => new PricingRule(['adjustment' => 'percent', 'priority' => 100, 'is_active' => true]), 'labels' => self::TYPE_LABELS,
            'services' => Service::query()->orderBy('name')->get(), 'categories' => ServiceCategory::query()->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $this->authorizePermission('pricing.manage');
        $rule = PricingRule::query()->create($this->validated($request));
        AuditLogger::log('pricing_rule.created', $rule, [], $rule->toArray());

        return redirect()->route('pricing-rules.index')->with('success', 'Aturan harga dibuat.');
    }

    public function edit(PricingRule $rule)
    {
        $this->authorizePermission('pricing.manage');

        return view('pricing.form', ['rule' => $rule, 'labels' => self::TYPE_LABELS,
            'services' => Service::query()->orderBy('name')->get(), 'categories' => ServiceCategory::query()->orderBy('name')->get()]);
    }

    public function update(Request $request, PricingRule $rule)
    {
        $this->authorizePermission('pricing.manage');
        $old = $rule->toArray();
        $rule->update($this->validated($request));
        AuditLogger::log('pricing_rule.updated', $rule, $old, $rule->fresh()->toArray());

        return redirect()->route('pricing-rules.index')->with('success', 'Aturan harga diperbarui. Booking lama tetap memakai snapshot harga.');
    }

    public function destroy(PricingRule $rule)
    {
        $this->authorizePermission('pricing.manage');
        AuditLogger::log('pricing_rule.deleted', $rule, $rule->toArray());
        $rule->delete();

        return back()->with('success', 'Aturan harga dihapus.');
    }

    public function simulate(Request $request, PricingEngine $engine)
    {
        $data = $request->validate(['schedule_id' => ['required', 'exists:schedules,id'], 'quantity' => ['required', 'integer', 'min:1', 'max:100'], 'promo_code' => ['nullable', 'string', 'max:40']]);
        $quote = $engine->quote(Schedule::query()->with('service')->findOrFail($data['schedule_id']), (int) $data['quantity'], $data['promo_code'] ?? null);

        return back()->withInput()->with('quote', $quote->toArray());
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(PricingRule::TYPES)],
            'adjustment' => ['required', Rule::in(['percent', 'fixed', 'set'])],
            'value' => ['required', 'numeric', 'between:-100000000,100000000'],
            'service_id' => ['nullable', 'exists:services,id'],
            'service_category_id' => ['nullable', 'exists:service_categories,id'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'days_of_week' => ['nullable', 'array'], 'days_of_week.*' => ['integer', 'between:1,7'],
            'min_occupancy_percent' => ['nullable', 'required_if:type,dynamic', 'integer', 'between:0,100'],
            'promo_code' => ['nullable', 'required_if:type,promotion', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'priority' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);
        if ($data['adjustment'] === 'set' && ! in_array($data['type'], ['category', 'date_range', 'seasonal', 'day_of_week', 'dynamic'], true)) {
            abort(422, 'Penyesuaian "set" hanya untuk aturan harga satuan.');
        }
        $data['promo_code'] = isset($data['promo_code']) ? strtoupper($data['promo_code']) : null;
        $data['days_of_week'] = array_map('intval', $data['days_of_week'] ?? []) ?: null;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
