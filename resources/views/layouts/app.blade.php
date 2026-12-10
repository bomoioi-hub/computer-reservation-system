<!DOCTYPE html>
<html lang="{{ $crs->get('language', 'id') }}" data-bs-theme="{{ $crs->appearance('theme') }}">
<head>
    @include('partials.head')
    @stack('head')
</head>
<body>
@php
    $user = auth()->user();
    $menu = \App\Support\Menu::for($user);
    $sidebarLogo = $crs->logoUrl('logo_sidebar');
    $unread = \App\Models\AppNotification::query()->where('user_id', $user->id)->where('channel', 'database')->whereNull('read_at')->count();
@endphp
<aside class="crs-sidebar" aria-label="Navigasi utama">
    <a href="{{ route('dashboard') }}" class="crs-brand text-reset text-decoration-none">
        @if ($sidebarLogo)
            <img src="{{ $sidebarLogo }}" alt="{{ $crs->appName() }}">
        @else
            <span class="mark"><i class="bi bi-calendar2-check"></i></span><span>{{ $crs->appName() }}</span>
        @endif
    </a>
    <nav class="crs-nav">
        @foreach ($menu as $section => $items)
            @if ($section !== '')<div class="section">{{ $section }}</div>@endif
            @foreach ($items as $item)
                <a href="{{ \App\Support\Menu::url($item) }}" class="{{ \App\Support\Menu::active($item) ? 'active' : '' }}" title="{{ $item[0] }}">
                    <i class="bi bi-{{ $item[1] }}"></i><span>{{ $item[0] }}</span>
                </a>
            @endforeach
        @endforeach
    </nav>
</aside>
<div class="crs-main">
    <header class="crs-topbar">
        <button class="btn btn-sm btn-light border-0" type="button" data-sidebar-toggle aria-label="Ciutkan sidebar"><i class="bi bi-layout-sidebar"></i></button>
        <div class="text-muted small d-none d-md-block">{{ $crs->get('company_name') }}</div>
        <div class="ms-auto d-flex align-items-center gap-2">
            @if ($crs->bool('maintenance_mode'))<span class="badge badge-soft-warning"><i class="bi bi-cone-striped"></i> Maintenance</span>@endif
            <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-light border-0 position-relative" aria-label="Notifikasi">
                <i class="bi bi-bell"></i>
                @if ($unread)<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.6rem">{{ $unread }}</span>@endif
            </a>
            <div class="dropdown">
                <button class="btn btn-sm btn-light border-0 d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                    <span class="rounded-circle bg-primary text-white d-grid" style="width:28px;height:28px;place-items:center;font-size:.75rem">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <span class="d-none d-md-inline text-start lh-sm"><span class="d-block fw-semibold small">{{ $user->name }}</span><span class="d-block text-muted" style="font-size:.7rem">{{ $user->primaryRoleName() }}</span></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button></form></li>
                </ul>
            </div>
        </div>
    </header>
    <main class="crs-content">
        @yield('content')
    </main>
    <footer class="crs-footer d-flex flex-wrap justify-content-between gap-2">
        <span>{{ $crs->footer() }}</span>
        <span>v{{ config('crs.version') }}</span>
    </footer>
</div>
@include('partials.scripts')
@stack('scripts')
</body>
</html>
