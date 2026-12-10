<!DOCTYPE html><html><head><meta charset="utf-8"><style>
body { font-family: DejaVu Sans, sans-serif; font-size: 9px; } h1 { font-size: 14px; margin: 0; } .muted { color: #666; }
table { width: 100%; border-collapse: collapse; margin-top: 10px; } th, td { border-bottom: 1px solid #ddd; padding: 4px; text-align: left; } th { background: #f3f4f6; }
</style></head><body>
<h1>{{ $title }} — {{ $s->appName() }}</h1>
<div class="muted">{{ $s->get('company_name') }} · Periode {{ crs_date($from) }} – {{ crs_date($to) }} · Dicetak {{ crs_date(now(), true) }}</div>
<table><thead><tr>@foreach ($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead><tbody>
@foreach ($rows as $row)<tr>@foreach ($row as $v)<td>{{ is_float($v) ? number_format($v, 0, ',', '.') : $v }}</td>@endforeach</tr>@endforeach
</tbody></table>
<div class="muted" style="margin-top:8px">Total baris: {{ $rows->count() }}</div>
</body></html>
