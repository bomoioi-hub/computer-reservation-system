@props(['title', 'subtitle' => null])
<div class="page-head">
    <div><h1>{{ $title }}</h1>@if ($subtitle)<p>{{ $subtitle }}</p>@endif</div>
    <div class="d-flex flex-wrap gap-2">{{ $slot }}</div>
</div>
