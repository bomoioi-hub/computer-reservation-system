@extends('layouts.app', ['title' => 'General Settings'])
@section('content')
<x-page-head title="General Settings" subtitle="Identitas aplikasi & perusahaan. Tidak ada identitas yang di-hardcode di template." />
@include('admin.settings._tabs')
<form method="POST" action="{{ route('admin.settings.update', 'general') }}">@csrf @method('PUT')
<div class="row g-3">
    <div class="col-lg-6"><div class="card"><div class="card-header">Identitas</div><div class="card-body row g-3">
        <div class="col-12"><label class="form-label">Application Name</label><input name="app_name" value="{{ old('app_name', $s->get('app_name')) }}" class="form-control" required></div>
        <div class="col-12"><label class="form-label">Company Name</label><input name="company_name" value="{{ old('company_name', $s->get('company_name')) }}" class="form-control" required></div>
        <div class="col-12"><label class="form-label">Application Description</label><input name="app_description" value="{{ old('app_description', $s->get('app_description')) }}" class="form-control"></div>
        <div class="col-12"><label class="form-label">Company Address</label><textarea name="company_address" rows="2" class="form-control">{{ old('company_address', $s->get('company_address')) }}</textarea></div>
        <div class="col-md-6"><label class="form-label">Company Phone</label><input name="company_phone" value="{{ old('company_phone', $s->get('company_phone')) }}" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Company Email</label><input type="email" name="company_email" value="{{ old('company_email', $s->get('company_email')) }}" class="form-control"></div>
        <div class="col-12"><label class="form-label">Website</label><input type="url" name="company_website" value="{{ old('company_website', $s->get('company_website')) }}" class="form-control" placeholder="https://"></div>
        <div class="col-12"><label class="form-label">Footer Information</label><input name="footer_text" value="{{ old('footer_text', $s->get('footer_text')) }}" class="form-control"><div class="form-text">Token: {year} {company} {app}</div></div>
    </div></div></div>
    <div class="col-lg-6">
        <div class="card mb-3"><div class="card-header">Regional</div><div class="card-body row g-3">
            <div class="col-md-4"><label class="form-label">Currency</label><input name="currency" maxlength="3" value="{{ old('currency', $s->get('currency')) }}" class="form-control text-uppercase" required></div>
            <div class="col-md-8"><label class="form-label">Timezone</label><select name="timezone" class="form-select">@foreach (timezone_identifiers_list() as $tz)<option @selected($s->get('timezone') === $tz)>{{ $tz }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Date Format</label><select name="date_format" class="form-select">@foreach (['d M Y', 'd/m/Y', 'Y-m-d', 'm/d/Y', 'd-m-Y'] as $f)<option value="{{ $f }}" @selected($s->get('date_format') === $f)>{{ now()->format($f) }} ({{ $f }})</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Language</label><select name="language" class="form-select"><option value="id" @selected($s->get('language') === 'id')>Bahasa Indonesia</option><option value="en" @selected($s->get('language') === 'en')>English (atribut lang)</option></select></div>
        </div></div>
        <div class="card"><div class="card-header">Format Penomoran</div><div class="card-body row g-3">
            <div class="col-12 small text-muted">Token: <span class="mono">{Y} {y} {m} {d} {H} {RAND:n} {SEQ:n}</span></div>
            <div class="col-12"><label class="form-label">Reservation Number Format</label><input name="reservation_number_format" value="{{ old('reservation_number_format', $s->get('reservation_number_format')) }}" class="form-control mono"></div>
            <div class="col-12"><label class="form-label">Ticket Number Format</label><input name="ticket_number_format" value="{{ old('ticket_number_format', $s->get('ticket_number_format')) }}" class="form-control mono"></div>
            <div class="col-12"><label class="form-label">Invoice Number Format</label><input name="invoice_number_format" value="{{ old('invoice_number_format', $s->get('invoice_number_format')) }}" class="form-control mono"></div>
        </div></div>
    </div>
</div>
<div class="mt-3"><button class="btn btn-primary">Simpan Pengaturan</button></div>
</form>
@endsection
