<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pemeliharaan</title>
<link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet"></head>
<body class="bg-light d-grid" style="min-height:100vh;place-items:center"><div class="text-center p-4" style="max-width:480px">
<div class="display-6 mb-3">🛠️</div><h1 class="h4">{{ app(\App\Domain\Support\SettingsService::class)->appName() }}</h1><p class="text-muted">{{ $message }}</p>
<a href="{{ url('/login') }}" class="small">Masuk sebagai administrator</a></div></body></html>
