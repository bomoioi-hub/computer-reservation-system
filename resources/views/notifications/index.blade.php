@extends('layouts.app', ['title' => 'Notifikasi'])
@section('content')
<x-page-head title="Notifikasi"><form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-light">Tandai semua dibaca</button></form></x-page-head>
<div class="card"><ul class="list-group list-group-flush">
@forelse ($notifications as $n)<li class="list-group-item bg-transparent {{ $n->read_at ? '' : 'fw-semibold' }}"><div class="d-flex justify-content-between"><span>{{ $n->title }}</span><small class="text-muted fw-normal">{{ $n->created_at->diffForHumans() }}</small></div><div class="small text-muted fw-normal">{{ $n->message }}</div></li>
@empty<li class="list-group-item"><x-empty text="Belum ada notifikasi." icon="bell" /></li>@endforelse
</ul>@if ($notifications->hasPages())<div class="card-body border-top">{{ $notifications->links() }}</div>@endif</div>
@endsection
