@props(['status'])
@php
    $map = ['paid' => 'success', 'executed' => 'success', 'issued' => 'primary', 'used' => 'success', 'approved' => 'info', 'requested' => 'warning',
        'pending' => 'warning', 'awaiting_verification' => 'warning', 'failed' => 'danger', 'rejected' => 'danger', 'cancelled' => 'danger',
        'reissued' => 'secondary', 'void' => 'secondary', 'open' => 'success', 'closed' => 'secondary', 'completed' => 'info', 'active' => 'success',
        'inactive' => 'secondary', 'blacklisted' => 'danger', 'installed' => 'success', 'planned' => 'info', 'not_installed' => 'secondary', 'sandbox' => 'warning'];
    $labels = ['awaiting_verification' => 'menunggu verifikasi', 'not_installed' => 'not installed'];
@endphp
@if ($status instanceof \App\Domain\Reservation\BookingStatus)
    <span {{ $attributes->merge(['class' => 'badge badge-soft-'.$status->badge()]) }}>{{ $status->label() }}</span>
@else
    <span {{ $attributes->merge(['class' => 'badge badge-soft-'.($map[$status] ?? 'secondary')]) }}>{{ ucfirst($labels[$status] ?? str_replace('_', ' ', (string) $status)) }}</span>
@endif
