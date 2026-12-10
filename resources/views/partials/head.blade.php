@php
    $ap = $crs->appearance();
    $hex = ltrim($ap['primary_color'], '#');
    $dark = sprintf('#%02x%02x%02x', ...array_map(fn ($c) => max(0, hexdec($c) - 28), str_split($hex, 2)));
    $sidebarLight = $ap['sidebar_style'] === 'light';
    $font = $ap['font_family'];
    $favicon = $crs->logoUrl('favicon', null);
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ trim(($title ?? '').' · '.$crs->appName(), ' ·') }}</title>
@if ($favicon)<link rel="icon" href="{{ $favicon }}">@endif
<link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
@if ($font !== 'system-ui')
<link href="{{ asset('vendor/fonts/'.\Illuminate\Support\Str::slug($font).'/'.\Illuminate\Support\Str::slug($font).'.css') }}" rel="stylesheet">
@endif
<link href="{{ asset('css/crs.css') }}?v={{ config('crs.version') }}" rel="stylesheet">
<style>
:root {
    --crs-primary: {{ $ap['primary_color'] }};
    --crs-primary-dark: {{ $dark }};
    --crs-secondary: {{ $ap['secondary_color'] }};
    --crs-font: "{{ $font }}";
    --crs-header: {{ $ap['theme'] === 'dark' ? '#12151b' : $ap['header_color'] }};
    --crs-sidebar: {{ $sidebarLight ? '#ffffff' : $ap['sidebar_color'] }};
    --crs-sidebar-text: {{ $sidebarLight ? '#111827' : '#f8fafc' }};
    --crs-sidebar-border: {{ $sidebarLight ? '#e7e9ee' : 'transparent' }};
    --crs-sidebar-hover: {{ $sidebarLight ? 'rgba(17,24,39,.05)' : 'rgba(255,255,255,.07)' }};
    --crs-sidebar-active: {{ $sidebarLight ? 'color-mix(in srgb, '.$ap['primary_color'].' 12%, transparent)' : 'rgba(255,255,255,.12)' }};
}
</style>
