@extends('layouts.app', ['title' => 'System Settings'])
@php $sw = fn ($k, $label) => '<div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="'.$k.'" value="1" id="'.$k.'" '.($s->bool($k) ? 'checked' : '').'><label class="form-check-label" for="'.$k.'">'.e($label).'</label></div>'; @endphp
@section('content')
<x-page-head title="System Settings" subtitle="Setiap perubahan tercatat di audit log; nilai rahasia disimpan terenkripsi." />
@include('admin.settings._tabs')
<form method="POST" action="{{ route('admin.settings.update', 'system') }}">@csrf @method('PUT')
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card mb-3"><div class="card-header">Booking</div><div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label">Booking expiration (menit)</label><input type="number" name="booking_expiration_minutes" value="{{ $s->get('booking_expiration_minutes') }}" class="form-control" min="1"></div>
            <div class="col-md-6"><label class="form-label">Pajak global (%) jika tanpa aturan pajak</label><input type="number" step="0.01" name="tax_percent" value="{{ $s->get('tax_percent') }}" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Biaya pembatalan (%)</label><input type="number" step="0.01" name="cancellation_fee_percent" value="{{ $s->get('cancellation_fee_percent') }}" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Biaya reschedule</label><input type="number" step="0.01" name="reschedule_fee" value="{{ $s->get('reschedule_fee') }}" class="form-control"></div>
            <div class="col-12">{!! $sw('allow_customer_cancel', 'Pelanggan boleh membatalkan booking sendiri') !!}</div>
        </div></div>
        <div class="card mb-3"><div class="card-header">Security, Registrasi & Maintenance</div><div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label">Maks percobaan login / menit</label><input type="number" name="login_max_attempts" value="{{ $s->get('login_max_attempts') }}" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Panjang minimal password</label><input type="number" name="password_min_length" value="{{ $s->get('password_min_length') }}" class="form-control"></div>
            <div class="col-12">{!! $sw('registration_enabled', 'Registrasi pelanggan mandiri') !!}{!! $sw('maintenance_mode', 'Maintenance mode (hanya Super Admin yang dapat mengakses)') !!}</div>
            <div class="col-12"><label class="form-label">Pesan maintenance</label><input name="maintenance_message" value="{{ $s->get('maintenance_message') }}" class="form-control"></div>
        </div></div>
        <div class="card"><div class="card-header">API, Notifikasi & Backup</div><div class="card-body row g-3">
            <div class="col-md-6">{!! $sw('api_enabled', 'REST API aktif') !!}</div>
            <div class="col-md-6"><label class="form-label">Rate limit API / menit</label><input type="number" name="api_rate_limit_per_minute" value="{{ $s->get('api_rate_limit_per_minute') }}" class="form-control"></div>
            <div class="col-12">{!! $sw('notification_booking_created', 'Notifikasi booking dibuat') !!}{!! $sw('notification_payment_received', 'Notifikasi pembayaran diterima') !!}</div>
            <div class="col-md-6"><label class="form-label">Retensi backup (hari)</label><input type="number" name="backup_retention_days" value="{{ $s->get('backup_retention_days') }}" class="form-control"></div>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card mb-3"><div class="card-header d-flex justify-content-between"><span>Email SMTP</span><button form="testMail" class="btn btn-sm btn-light" @disabled(! $s->bool('mail_enabled'))>Kirim email uji</button></div><div class="card-body row g-3">
            <div class="col-12">{!! $sw('mail_enabled', 'Aktifkan pengiriman email') !!}</div>
            <div class="col-md-8"><label class="form-label">Host</label><input name="mail_host" value="{{ $s->get('mail_host') }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Port</label><input type="number" name="mail_port" value="{{ $s->get('mail_port') }}" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Username</label><input name="mail_username" value="{{ $s->get('mail_username') }}" class="form-control" autocomplete="off"></div>
            <div class="col-md-6"><label class="form-label">Password</label><input type="password" name="mail_password" class="form-control" placeholder="{{ $s->get('mail_password') ? '•••••• (tersimpan, kosongkan jika tidak diubah)' : '' }}" autocomplete="new-password"></div>
            <div class="col-md-4"><label class="form-label">Enkripsi</label><select name="mail_encryption" class="form-select">@foreach (['tls', 'ssl', 'none'] as $e)<option @selected($s->get('mail_encryption') === $e)>{{ $e }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">From address</label><input name="mail_from_address" value="{{ $s->get('mail_from_address') }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">From name</label><input name="mail_from_name" value="{{ $s->get('mail_from_name') }}" class="form-control"></div>
        </div></div>
        <div class="card"><div class="card-header">Pembayaran</div><div class="card-body row g-3">
            <div class="col-12"><label class="form-label">Metode aktif</label><div>@foreach ($methods as $k => $v)<div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="payment_methods_enabled[]" value="{{ $k }}" id="pm{{ $k }}" @checked(in_array($k, $s->json('payment_methods_enabled')))><label class="form-check-label" for="pm{{ $k }}">{{ $v }}</label></div>@endforeach</div></div>
            <div class="col-12"><label class="form-label">Rekening transfer bank (ditampilkan ke pelanggan)</label><textarea name="bank_transfer_accounts" rows="2" class="form-control">{{ $s->get('bank_transfer_accounts') }}</textarea></div>
            <div class="col-md-6"><label class="form-label">Mode gateway</label><select name="payment_gateway_mode" class="form-select"><option value="sandbox" @selected($s->get('payment_gateway_mode') === 'sandbox')>Sandbox (simulasi)</option><option value="production" @selected($s->get('payment_gateway_mode') === 'production')>Production</option></select><div class="form-text">VA/QRIS/Gateway bawaan adalah adapter sandbox. Production memerlukan adapter resmi (lihat Developer Manual).</div></div>
            <div class="col-md-6"><label class="form-label">Callback secret (HMAC)</label><input type="password" name="payment_callback_secret" class="form-control" placeholder="{{ $s->get('payment_callback_secret') ? '•••••• (tersimpan)' : 'min. 16 karakter' }}" autocomplete="new-password"></div>
        </div></div>
    </div>
</div>
<div class="mt-3"><button class="btn btn-primary">Simpan Pengaturan</button></div>
</form>
<form id="testMail" method="POST" action="{{ route('admin.settings.test-mail') }}">@csrf</form>
@endsection
