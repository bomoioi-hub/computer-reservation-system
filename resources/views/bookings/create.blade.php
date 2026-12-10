@extends('layouts.app', ['title' => 'Booking Baru'])
@section('content')
<x-page-head title="Booking Baru" subtitle="1. Cari layanan · 2. Cek ketersediaan · 3. Pilih jadwal · 4. Hitung harga · 5. Data pelanggan · 6. Buat booking" />
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3"><div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4"><label class="form-label">Kategori</label><select name="category" class="form-select"><option value="">Semua</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label">Layanan</label><select name="service" class="form-select"><option value="">Semua</option>@foreach ($services as $s)<option value="{{ $s->id }}" @selected(request('service') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label">Tanggal</label><input type="date" name="date" value="{{ request('date') }}" min="{{ now()->toDateString() }}" class="form-control"></div>
                <div class="col-md-1"><label class="form-label">Pax</label><input type="number" name="qty" min="1" value="{{ request('qty', 1) }}" class="form-control"></div>
                <div class="col-md-1"><button class="btn btn-outline-primary w-100" title="Cari"><i class="bi bi-search"></i></button></div>
            </form>
        </div></div>
        <div class="d-grid gap-2">
            @forelse ($schedules as $s)
                @php $avail = $s->inventory->available(); $pct = $s->inventory->total_capacity ? 100 - round($avail / $s->inventory->total_capacity * 100) : 100; @endphp
                <a href="{{ request()->fullUrlWithQuery(['schedule' => $s->id]) }}" class="slot text-reset text-decoration-none {{ $selected?->id === $s->id ? 'selected' : '' }}">
                    <div>
                        <div class="fw-semibold">{{ $s->service->name }}</div>
                        <div class="small text-muted"><i class="bi bi-calendar3"></i> {{ crs_date($s->starts_at, true) }} · {{ $s->duration_minutes }} mnt @if ($s->location) · <i class="bi bi-geo-alt"></i> {{ $s->location->name }} @endif</div>
                        <div class="progress mt-2" style="width:180px"><div class="progress-bar" style="width:{{ $pct }}%"></div></div>
                    </div>
                    <div class="text-end"><div class="fw-semibold">{{ crs_money($s->service->base_price) }}</div><div class="small {{ $avail <= 3 ? 'text-danger' : 'text-muted' }}">{{ $avail }} tersedia</div></div>
                </a>
            @empty
                <div class="card"><x-empty text="Tidak ada jadwal tersedia untuk filter ini." icon="calendar-x" /></div>
            @endforelse
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card position-sticky" style="top:80px">
            <div class="card-header">Detail Pemesanan</div>
            <div class="card-body">
            @if (! $selected)
                <x-empty text="Pilih jadwal di sebelah kiri untuk mulai memesan." icon="hand-index" />
            @else
                <form method="POST" action="{{ route('bookings.store') }}" id="bookingForm">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="">
                    <input type="hidden" name="schedule_id" value="{{ $selected->id }}">
                    <div class="mb-3 p-3 rounded-3" style="background:var(--crs-bg)">
                        <div class="fw-semibold">{{ $selected->service->name }}</div>
                        <div class="small text-muted">{{ crs_date($selected->starts_at, true) }} · sisa {{ $selected->inventory->available() }}</div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-5"><label class="form-label">Jumlah (pax)</label><input type="number" name="quantity" id="qty" min="1" max="{{ min($selected->service->max_per_booking, $selected->inventory->available()) }}" value="{{ old('quantity', request('qty', 1)) }}" class="form-control" required></div>
                        <div class="col-7"><label class="form-label">Kode promo</label><input name="promo_code" id="promo" value="{{ old('promo_code') }}" class="form-control text-uppercase"></div>
                    </div>
                    @if ($customers->count() === 1 && auth()->user()->customer && ! auth()->user()->can('customers.view'))
                        <input type="hidden" name="customer_id" value="{{ $customers->first()->id }}">
                    @else
                        <div class="mb-2"><label class="form-label">Pelanggan</label>
                            <select name="customer_id" class="form-select"><option value="">— Pelanggan baru —</option>
                                @foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->name }} ({{ $c->code }})</option>@endforeach
                            </select></div>
                        @can('customers.manage')
                        <div class="row g-2 mb-3" id="newCustomer">
                            <div class="col-12"><input name="new_customer_name" value="{{ old('new_customer_name') }}" class="form-control form-control-sm" placeholder="Nama pelanggan baru"></div>
                            <div class="col-6"><input name="new_customer_email" type="email" value="{{ old('new_customer_email') }}" class="form-control form-control-sm" placeholder="Email"></div>
                            <div class="col-6"><input name="new_customer_phone" value="{{ old('new_customer_phone') }}" class="form-control form-control-sm" placeholder="Telepon"></div>
                        </div>
                        @endcan
                    @endif
                    @if ($agents->isNotEmpty() && ! auth()->user()->agent)
                        <div class="mb-3"><label class="form-label">Agen (opsional)</label><select name="agent_id" class="form-select"><option value="">—</option>@foreach ($agents as $a)<option value="{{ $a->id }}">{{ $a->name }} ({{ $a->commission_rate }}%)</option>@endforeach</select></div>
                    @endif
                    <div class="mb-3"><label class="form-label">Nama peserta (opsional, satu per tiket)</label><div id="participants"></div></div>
                    <div class="mb-3"><label class="form-label">Catatan</label><textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea></div>
                    <div class="border rounded-3 p-3 mb-3 small" id="quoteBox"><div class="text-muted">Menghitung harga…</div></div>
                    <button class="btn btn-primary w-100"><i class="bi bi-check2-circle me-1"></i>Buat Booking</button>
                </form>
            @endif
            </div>
        </div>
    </div>
</div>
@endsection
@if ($selected)
@push('scripts')
<script>
(function () {
    const qty = document.getElementById('qty'), promo = document.getElementById('promo'), box = document.getElementById('quoteBox'), parts = document.getElementById('participants');
    const currency = @json($crs->get('currency'));
    let timer;
    function renderParticipants() {
        const n = Math.min(Number(qty.value || 1), 20), current = parts.querySelectorAll('input').length;
        for (let i = current; i < n; i++) { const el = document.createElement('input'); el.name = 'participants[' + i + '][name]'; el.className = 'form-control form-control-sm mb-1'; el.placeholder = 'Peserta ' + (i + 1); parts.appendChild(el); }
        while (parts.querySelectorAll('input').length > n) parts.lastElementChild.remove();
    }
    function quote() {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            const res = await fetch(@json(route('bookings.quote')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify({ schedule_id: {{ $selected->id }}, quantity: Number(qty.value || 1), promo_code: promo.value || null }) });
            if (!res.ok) { box.innerHTML = '<span class="text-danger">Tidak dapat menghitung harga.</span>'; return; }
            const q = await res.json();
            const row = (l, v, cls) => '<div class="d-flex justify-content-between ' + (cls || '') + '"><span>' + l + '</span><span>' + v + '</span></div>';
            let html = row('Harga satuan', crsMoney(q.unit_price, currency)) + row('Subtotal (' + q.quantity + ' pax)', crsMoney(q.subtotal, currency));
            if (Number(q.discount) > 0) html += row('Diskon/Promo', '− ' + crsMoney(q.discount, currency), 'text-success');
            if (Number(q.fee) > 0) html += row('Biaya layanan', crsMoney(q.fee, currency));
            if (Number(q.tax) > 0) html += row('Pajak', crsMoney(q.tax, currency));
            html += '<hr class="my-2">' + row('<strong>Total</strong>', '<strong>' + crsMoney(q.total, currency) + '</strong>');
            if (q.lines.length) html += '<div class="mt-2 text-muted">' + q.lines.map(l => '• ' + l.name).join('<br>') + '</div>';
            box.innerHTML = html;
        }, 250);
    }
    qty.addEventListener('input', () => { renderParticipants(); quote(); });
    promo.addEventListener('input', quote);
    renderParticipants(); quote();
})();
</script>
@endpush
@endif
