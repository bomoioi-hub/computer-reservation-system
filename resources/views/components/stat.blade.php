@props(['label', 'value', 'icon' => null, 'hint' => null])
<div class="card h-100"><div class="stat">
    <div class="label">@if ($icon)<i class="bi bi-{{ $icon }}"></i>@endif {{ $label }}</div>
    <div class="value">{{ $value }}</div>
    @if ($hint)<div class="hint">{{ $hint }}</div>@endif
</div></div>
