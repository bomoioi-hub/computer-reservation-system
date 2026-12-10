@extends('layouts.app', ['title' => 'Booking '.$booking->reference])
@php
    use App\Domain\Reservation\BookingStatus as S;
    $st = $booking->status;
    $openPayment = $booking->payments->first(fn ($p) => $p->isOpen());
    $isStaff = auth()->user()->can('bookings.view_all');
    $u = auth()->user();
    $canCancel = in_array($st, [S::PendingPayment, S::PaymentVerification, S::Confirmed, S::Ticketed]) && $u->can('bookings.cancel');
    $canReschedule = in_array($st, [S::PendingPayment, S::Confirmed, S::Ticketed]) && $alternatives->isNotEmpty() && $u->can('bookings.reschedule');
    $canComplete = $st === S::CheckedIn && $u->can('bookings.checkin');
@endphp
@section('content')
<x-page-head :title="$booking->reference">
    <x-status :status="$st" class="fs-6 align-self-center" />
    @if (in_array($st, [S::Ticketed, S::CheckedIn, S::Completed]) && ($booking->tickets->where('status', 'issued')->count() || $booking->vouchers->where('status', 'issued')->count()))
        @can('tickets.view')<a href="{{ route('tickets.pdf', $booking) }}" class="btn btn-outline-primary"><i class="bi bi-filetype-pdf me-1"></i>Unduh Tiket PDF</a>@endcan
    @endif
</x-page-head>

@if ($st === S::PendingPayment && $booking->expires_at)
    <div class="alert alert-warning d-flex align-items-center gap-2"><i class="bi bi-alarm"></i> Selesaikan pembayaran sebelum <strong>{{ crs_date($booking->expires_at, true) }}</strong>. Booking yang melewati batas waktu otomatis kedaluwarsa dan kapasitas dilepas.</div>
@endif
@if ($st === S::Expired && (float) $booking->paid_total > 0)
    <div class="alert alert-danger">Pembayaran diterima setelah booking kedaluwarsa (Rp {{ number_format($booking->paid_total, 0, ',', '.') }}). Hubungi Finance untuk pengembalian dana.</div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-header">Rincian Layanan</div>
            <div class="table-responsive"><table class="table">
                <thead><tr><th>Layanan</th><th>Jadwal</th><th>Qty</th><th class="text-end">Harga Satuan</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                @foreach ($booking->items as $item)
                    <tr><td><div class="fw-medium">{{ $item->service->name }}</div><div class="small text-muted">Kapasitas: <span class="mono">{{ $item->inventory_state }}</span></div></td>
                        <td>{{ crs_date($item->schedule->starts_at, true) }}<div class="small text-muted mono">{{ $item->schedule->code }}</div></td>
                        <td>{{ $item->quantity }}</td><td class="text-end">{{ crs_money($item->unit_price, $booking->currency) }}</td><td class="text-end">{{ crs_money($item->line_total, $booking->currency) }}</td></tr>
                @endforeach
                </tbody>
                <tfoot class="small">
                    <tr><td colspan="4" class="text-end text-muted">Subtotal</td><td class="text-end">{{ crs_money($booking->subtotal, $booking->currency) }}</td></tr>
                    @if ((float) $booking->discount_total)<tr><td colspan="4" class="text-end text-muted">Diskon @if ($booking->promo_code)(<span class="mono">{{ $booking->promo_code }}</span>)@endif</td><td class="text-end text-success">− {{ crs_money($booking->discount_total, $booking->currency) }}</td></tr>@endif
                    @if ((float) $booking->fee_total)<tr><td colspan="4" class="text-end text-muted">Biaya</td><td class="text-end">{{ crs_money($booking->fee_total, $booking->currency) }}</td></tr>@endif
                    @if ((float) $booking->tax_total)<tr><td colspan="4" class="text-end text-muted">Pajak</td><td class="text-end">{{ crs_money($booking->tax_total, $booking->currency) }}</td></tr>@endif
                    <tr><td colspan="4" class="text-end fw-semibold">Grand Total</td><td class="text-end fw-semibold">{{ crs_money($booking->grand_total, $booking->currency) }}</td></tr>
                    <tr><td colspan="4" class="text-end text-muted">Dibayar / Refund</td><td class="text-end">{{ crs_money($booking->paid_total, $booking->currency) }} / {{ crs_money($booking->refunded_total, $booking->currency) }}</td></tr>
                </tfoot>
            </table></div>
            <div class="card-body border-top small text-muted"><i class="bi bi-lock"></i> Harga tersimpan sebagai snapshot pada {{ crs_date($booking->created_at, true) }}; perubahan aturan harga tidak memengaruhi booking ini.</div>
        </div>

        {{-- PEMBAYARAN --}}
        <div class="card mb-3"><div class="card-header d-flex justify-content-between"><span>Pembayaran</span><span class="small text-muted fw-normal">Sisa tagihan: <strong>{{ crs_money($booking->outstanding(), $booking->currency) }}</strong></span></div>
            <div class="table-responsive"><table class="table">
                <thead><tr><th>Referensi</th><th>Metode</th><th>Status</th><th class="text-end">Nominal</th><th></th></tr></thead>
                <tbody>
                @forelse ($booking->payments as $p)
                    <tr><td class="mono">{{ $p->reference }}<div class="small text-muted">{{ crs_date($p->created_at, true) }}</div></td>
                        <td>{{ $gateways->for($p->method)->label() }} @if ($gateways->for($p->method)->isSandbox())<span class="badge badge-soft-warning">SANDBOX</span>@endif</td>
                        <td><x-status :status="$p->status" /></td><td class="text-end">{{ crs_money($p->amount, $p->currency) }}</td>
                        <td class="text-end text-nowrap">
                            @if ($p->proof_path)<a href="{{ route('payments.proof.show', $p) }}" target="_blank" class="btn btn-sm btn-light">Bukti</a>@endif
                            @if ($p->status === 'awaiting_verification')
                                @can('payments.verify')
                                <form method="POST" action="{{ route('payments.verify', $p) }}" class="d-inline" data-confirm="Setujui pembayaran ini?">@csrf<input type="hidden" name="decision" value="approve"><button class="btn btn-sm btn-success">Setujui</button></form>
                                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#reject{{ $p->id }}">Tolak</button>
                                @endcan
                            @endif
                        </td></tr>
                    @if ($p->status === 'awaiting_verification')
                        @can('payments.verify')
                        <tr class="collapse" id="reject{{ $p->id }}"><td colspan="5"><form method="POST" action="{{ route('payments.verify', $p) }}" class="d-flex gap-2">@csrf<input type="hidden" name="decision" value="reject"><input name="notes" class="form-control form-control-sm" placeholder="Alasan penolakan" required><button class="btn btn-sm btn-danger">Tolak</button></form></td></tr>
                        @endcan
                    @endif
                    @if ($p->isOpen() && $p->instructions)
                        <tr><td colspan="5" class="small" style="background:var(--crs-bg)">
                            @foreach ($p->instructions as $k => $v)
                                @if (! is_array($v) && ! in_array($k, ['sandbox', 'redirect_url']))<div><span class="text-muted">{{ str_replace('_', ' ', $k) }}:</span> <span class="{{ in_array($k, ['va_number', 'qr_string']) ? 'mono' : '' }}">{{ $v }}</span></div>@endif
                            @endforeach
                            @if ($p->status === 'pending' && $gateways->for($p->method)->isSandbox() && $crs->get('payment_gateway_mode') === 'sandbox')
                                <a href="{{ route('sandbox.pay', $p->external_reference) }}" class="btn btn-sm btn-warning mt-2"><i class="bi bi-cone-striped"></i> Buka simulator pembayaran (sandbox)</a>
                            @endif
                            @if ($p->status === 'pending' && $gateways->for($p->method)->requiresManualVerification())
                                @can('payments.create')
                                <form method="POST" action="{{ route('payments.proof', $p) }}" enctype="multipart/form-data" class="d-flex gap-2 mt-2">@csrf
                                    <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="form-control form-control-sm" required><button class="btn btn-sm btn-primary text-nowrap">Unggah bukti</button></form>
                                @endcan
                            @endif
                        </td></tr>
                    @endif
                @empty
                    <tr><td colspan="5"><x-empty text="Belum ada pembayaran." icon="credit-card" /></td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if ($st === S::PendingPayment && ! $openPayment && (float) $booking->outstanding() > 0)
                @can('payments.create')
                <div class="card-body border-top">
                    <form method="POST" action="{{ route('payments.store', $booking) }}" class="row g-2 align-items-end">@csrf
                        <input type="hidden" name="idempotency_key" value="">
                        <div class="col-md-5"><label class="form-label">Metode</label><select name="method" class="form-select" required>
                            @foreach ($methods as $code => $label)
                                @if ($code !== 'cash' || $isStaff)<option value="{{ $code }}">{{ $gateways->for($code)->label() }}</option>@endif
                            @endforeach</select></div>
                        <div class="col-md-4"><label class="form-label">Nominal</label><input type="number" step="0.01" min="1" max="{{ $booking->outstanding() }}" name="amount" value="{{ $booking->outstanding() }}" class="form-control"></div>
                        <div class="col-md-3"><button class="btn btn-primary w-100">Bayar</button></div>
                    </form>
                </div>
                @endcan
            @endif
        </div>

        {{-- TIKET --}}
        @if ($booking->tickets->count() || $booking->vouchers->count() || $st === S::Confirmed)
        <div class="card mb-3"><div class="card-header d-flex justify-content-between align-items-center"><span>Tiket & Voucher</span>
            @if ($st === S::Confirmed)
                @can('tickets.issue')<form method="POST" action="{{ route('tickets.issue', $booking) }}" data-confirm="Terbitkan tiket/voucher untuk booking ini?">@csrf<button class="btn btn-sm btn-primary"><i class="bi bi-ticket-perforated me-1"></i>Terbitkan</button></form>@endcan
            @endif</div>
            <div class="table-responsive"><table class="table">
                <thead><tr><th>Nomor</th><th>Pemegang</th><th>Status</th><th>Diterbitkan</th><th></th></tr></thead><tbody>
                @foreach ($booking->tickets->sortByDesc('id') as $t)
                    <tr class="{{ $t->status !== 'issued' && $t->status !== 'used' ? 'text-muted' : '' }}"><td class="mono">{{ $t->number }}</td><td>{{ $t->holder_name }}</td><td><x-status :status="$t->status" /></td><td class="small">{{ crs_date($t->issued_at, true) }}</td>
                        <td class="text-end">@if ($t->status === 'issued')@can('tickets.reissue')<form method="POST" action="{{ route('tickets.reissue', $t) }}" class="d-inline" data-confirm="Terbitkan ulang tiket ini? Tiket lama menjadi tidak berlaku.">@csrf<button class="btn btn-sm btn-light">Reissue</button></form>@endcan @endif</td></tr>
                @endforeach
                @foreach ($booking->vouchers->sortByDesc('id') as $v)
                    <tr><td class="mono">{{ $v->code }}</td><td>Voucher {{ $v->pax }} pax</td><td><x-status :status="$v->status" /></td><td class="small">{{ crs_date($v->issued_at, true) }}</td><td></td></tr>
                @endforeach
                @if ($booking->tickets->isEmpty() && $booking->vouchers->isEmpty())<tr><td colspan="5"><x-empty text="Tiket belum diterbitkan." icon="ticket" /></td></tr>@endif
            </tbody></table></div></div>
        @endif

        {{-- REFUND --}}
        @if ($booking->cancellation || $booking->refunds->count())
        <div class="card mb-3"><div class="card-header">Pembatalan & Refund</div><div class="card-body">
            @if ($c = $booking->cancellation)
                <dl class="kv mb-3"><dt>Alasan</dt><dd>{{ $c->reason }}</dd><dt>Dibayar</dt><dd>{{ crs_money($c->paid_amount) }}</dd><dt>Biaya pembatalan</dt><dd>{{ crs_money($c->fee) }}</dd><dt>Dapat direfund</dt><dd class="fw-semibold">{{ crs_money($c->refundable_amount) }}</dd></dl>
            @endif
            @foreach ($booking->refunds as $r)
                <div class="d-flex justify-content-between border rounded-3 p-2 mb-2"><span><span class="mono">{{ $r->reference }}</span> · {{ crs_money($r->amount_approved ?? $r->amount_requested) }} @if ($r->decision_notes)<div class="small text-muted">{{ $r->decision_notes }}</div>@endif</span><x-status :status="$r->status" /></div>
            @endforeach
            @if ($st === S::Cancelled && (float) $refundable > 0)
                @can('refunds.request')
                <form method="POST" action="{{ route('refunds.store', $booking) }}" class="row g-2 mt-2">@csrf
                    <div class="col-md-4"><input type="number" step="0.01" min="1" max="{{ $refundable }}" name="amount" value="{{ $refundable }}" class="form-control"></div>
                    <div class="col-md-5"><input name="reason" class="form-control" placeholder="Keterangan (opsional)"></div>
                    <div class="col-md-3"><button class="btn btn-primary w-100">Ajukan Refund</button></div>
                </form>
                @endcan
            @endif
        </div></div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-header">Pelanggan</div><div class="card-body">
            <div class="fw-semibold">{{ $booking->customer->name }}</div>
            <div class="small text-muted">{{ $booking->customer->email }} · {{ $booking->customer->phone }}</div>
            @can('customers.view')<a href="{{ route('customers.show', $booking->customer) }}" class="small">Lihat profil & riwayat</a>@endcan
            <hr>
            <dl class="kv small" style="grid-template-columns:110px 1fr">
                <dt>Kanal</dt><dd>{{ $booking->channel }}</dd>
                <dt>Cabang</dt><dd>{{ $booking->branch?->name ?? '-' }}</dd>
                <dt>Agen</dt><dd>{{ $booking->agent?->name ?? '-' }} @if ($booking->commission)<span class="text-muted">({{ crs_money($booking->commission->amount) }}, {{ $booking->commission->status }})</span>@endif</dd>
                <dt>Dibuat oleh</dt><dd>{{ $booking->creator?->name ?? '-' }}</dd>
                @if ($booking->notes)<dt>Catatan</dt><dd>{{ $booking->notes }}</dd>@endif
            </dl>
        </div></div>

        <div class="card mb-3"><div class="card-header">Tindakan</div><div class="card-body d-grid gap-2">
            @if (in_array($st, [S::PendingPayment, S::PaymentVerification, S::Confirmed, S::Ticketed]))
                @can('bookings.cancel')
                <button class="btn btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#cancelBox"><i class="bi bi-x-circle me-1"></i>Batalkan Booking</button>
                <form method="POST" action="{{ route('bookings.cancel', $booking) }}" id="cancelBox" class="collapse" data-confirm="Batalkan booking ini? Kapasitas akan dilepas dan tiket dibatalkan.">@csrf
                    <textarea name="reason" class="form-control mb-2" rows="2" placeholder="Alasan pembatalan" required></textarea><button class="btn btn-danger w-100">Konfirmasi Pembatalan</button></form>
                @endcan
            @endif
            @if (in_array($st, [S::PendingPayment, S::Confirmed, S::Ticketed]) && $alternatives->isNotEmpty())
                @can('bookings.reschedule')
                <button class="btn btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#rescheduleBox"><i class="bi bi-calendar2-range me-1"></i>Reschedule</button>
                <form method="POST" action="{{ route('bookings.reschedule', $booking) }}" id="rescheduleBox" class="collapse" data-confirm="Pindahkan ke jadwal terpilih?">@csrf
                    <select name="booking_item_id" class="form-select mb-2">@foreach ($booking->items as $i)<option value="{{ $i->id }}">{{ $i->service->name }} ({{ crs_date($i->schedule->starts_at, true) }})</option>@endforeach</select>
                    <select name="schedule_id" class="form-select mb-2" required>@foreach ($alternatives as $alt)<option value="{{ $alt->id }}">{{ crs_date($alt->starts_at, true) }} — sisa {{ $alt->inventory?->available() }}</option>@endforeach</select>
                    <input name="reason" class="form-control mb-2" placeholder="Alasan (opsional)">
                    <div class="small text-muted mb-2">Kebijakan: harga terkunci sesuai snapshot. Biaya reschedule: {{ crs_money($crs->get('reschedule_fee')) }}.</div>
                    <button class="btn btn-primary w-100">Proses Reschedule</button></form>
                @endcan
            @endif
            @if ($st === S::CheckedIn)
                @can('bookings.checkin')<form method="POST" action="{{ route('bookings.complete', $booking) }}" data-confirm="Tandai layanan selesai?">@csrf<button class="btn btn-success w-100"><i class="bi bi-flag me-1"></i>Tandai Selesai</button></form>@endcan
            @endif
            @if (! $canCancel && ! $canReschedule && ! $canComplete)<div class="text-muted small text-center">Tidak ada tindakan yang tersedia untuk status ini atau peran Anda.</div>@endif
        </div></div>

        <div class="card"><div class="card-header">Riwayat Status</div><div class="card-body">
            <ul class="timeline">
            @foreach ($booking->histories as $h)
                <li><div class="fw-medium small">{{ \App\Domain\Reservation\BookingStatus::from($h->to_status)->label() }}</div>
                    <div class="small text-muted">{{ crs_date($h->created_at, true) }} · {{ $h->user?->name ?? 'Sistem' }}</div>
                    @if ($h->reason)<div class="small">{{ $h->reason }}</div>@endif</li>
            @endforeach
            </ul>
            @foreach ($booking->reschedules as $r)
                <div class="small text-muted border-top pt-2">Reschedule: {{ crs_date($r->fromSchedule->starts_at, true) }} → {{ crs_date($r->toSchedule->starts_at, true) }}</div>
            @endforeach
        </div></div>
    </div>
</div>
@endsection
