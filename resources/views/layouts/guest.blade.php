<!DOCTYPE html>
<html lang="{{ $crs->get('language', 'id') }}" data-bs-theme="{{ $crs->appearance('theme') }}">
<head>@include('partials.head')</head>
<body>
@php $loginLogo = $crs->logoUrl('logo_login'); $centered = $crs->appearance('login_layout') === 'centered'; @endphp
<div class="auth-wrap {{ $centered ? 'centered' : '' }}">
    @unless ($centered)
    <section class="auth-aside">
        <div class="d-flex align-items-center gap-2 position-relative" style="z-index:1">
            <span class="mark rounded-3 bg-primary d-grid text-white" style="width:36px;height:36px;place-items:center"><i class="bi bi-calendar2-check"></i></span>
            <strong>{{ $crs->appName() }}</strong>
        </div>
        <div class="position-relative" style="z-index:1">
            <h2>{{ $crs->appearance('login_headline') }}</h2>
            <p class="opacity-75 mb-0" style="max-width:420px">{{ $crs->get('app_description') }}</p>
        </div>
        <small class="opacity-50 position-relative" style="z-index:1">{{ $crs->footer() }}</small>
    </section>
    @endunless
    <section class="auth-form">
        <div class="auth-card">
            <div class="mb-4">
                @if ($loginLogo)
                    <img src="{{ $loginLogo }}" alt="{{ $crs->appName() }}" style="max-height:48px;max-width:220px" class="mb-3">
                @elseif ($centered)
                    <h4 class="fw-bold mb-1">{{ $crs->appName() }}</h4>
                @endif
                @yield('heading')
            </div>
            @yield('content')
        </div>
    </section>
</div>
@include('partials.scripts')
</body>
</html>
