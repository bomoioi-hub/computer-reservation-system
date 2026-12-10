<!DOCTYPE html><html><head><meta charset="utf-8"><style>
body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
.ticket { border: 1px solid #ccc; border-radius: 8px; padding: 14px; margin-bottom: 14px; page-break-inside: avoid; }
.head { border-bottom: 1px dashed #bbb; padding-bottom: 8px; margin-bottom: 8px; }
.brand { font-size: 14px; font-weight: bold; color: {{ $crs->appearance('primary_color') }}; }
.mono { font-family: DejaVu Sans Mono, monospace; }
td { vertical-align: top; padding: 2px 6px 2px 0; }
.muted { color: #666; }
</style></head><body>
@php $logo = $crs->appearance('logo_invoice') ?: $crs->appearance('logo_main'); $logoPath = $logo && ! str_ends_with($logo, '.svg') ? storage_path('app/private/'.$logo) : null; @endphp
@foreach ($docs as $d)
@php $doc = $d['doc']; $item = $doc->item; $isTicket = $doc instanceof \App\Models\Ticket; @endphp
<div class="ticket"><table width="100%"><tr>
    <td width="72%">
        <div class="head"><table width="100%"><tr><td>@if ($logoPath && file_exists($logoPath))<img src="{{ $logoPath }}" style="max-height:28px">@else<span class="brand">{{ $crs->appName() }}</span>@endif</td>
            <td style="text-align:right" class="muted">{{ $isTicket ? 'E-TICKET' : 'E-VOUCHER' }}</td></tr></table></div>
        <div style="font-size:15px;font-weight:bold">{{ $item->schedule->service->name }}</div>
        <table><tr><td class="muted">Nomor</td><td class="mono"><b>{{ $isTicket ? $doc->number : $doc->code }}</b></td></tr>
            <tr><td class="muted">{{ $isTicket ? 'Pemegang' : 'Jumlah' }}</td><td>{{ $isTicket ? $doc->holder_name : $doc->pax.' pax' }}</td></tr>
            <tr><td class="muted">Jadwal</td><td>{{ crs_date($item->schedule->starts_at, true) }} ({{ $item->schedule->duration_minutes }} menit)</td></tr>
            <tr><td class="muted">Lokasi</td><td>{{ $item->schedule->location?->name ?? $item->service->location?->name ?? '-' }}</td></tr>
            <tr><td class="muted">Booking</td><td class="mono">{{ $booking->reference }} · {{ $booking->customer->name }}</td></tr></table>
        <div class="muted" style="margin-top:6px">Tunjukkan QR ini kepada petugas. Satu QR hanya dapat dipakai satu kali.</div>
    </td>
    <td width="28%" style="text-align:right"><img src="{{ $d['qr'] }}" style="width:130px;height:130px"></td>
</tr></table></div>
@endforeach
<div class="muted">{{ $crs->get('company_name') }} · {{ $crs->get('company_phone') }} · {{ $crs->get('company_email') }}</div>
</body></html>
