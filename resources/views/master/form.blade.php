@extends('layouts.app', ['title' => $def['title']])
@section('content')
<x-page-head :title="($item->exists ? 'Ubah ' : 'Tambah ').$def['title']"><a href="{{ route('master.index', $resource) }}" class="btn btn-light">Kembali</a></x-page-head>
<form method="POST" action="{{ $item->exists ? route('master.update', [$resource, $item->id]) : route('master.store', $resource) }}" class="card" style="max-width:760px">
    @csrf @if ($item->exists) @method('PUT') @endif
    <div class="card-body row g-3">
    @foreach ($def['fields'] as $f)
        @php
            $type = $f['type'] ?? 'text';
            $value = isset($f['virtual']) ? implode("\n", $item->{$f['virtual']} ?? []) : $item->{$f['name']};
            $value = old($f['name'], $value);
            $options = isset($f['options']) ? (is_callable($f['options']) ? $f['options']() : $f['options']) : [];
        @endphp
        @if ($type === 'checkbox')
            <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="{{ $f['name'] }}" value="1" id="f_{{ $f['name'] }}" @checked($value)><label class="form-check-label" for="f_{{ $f['name'] }}">{{ $f['label'] }}</label></div></div>
        @else
            <div class="{{ $type === 'textarea' ? 'col-12' : 'col-md-6' }}">
                <label class="form-label" for="f_{{ $f['name'] }}">{{ $f['label'] }}</label>
                @if ($type === 'textarea')
                    <textarea id="f_{{ $f['name'] }}" name="{{ $f['name'] }}" rows="3" class="form-control @error($f['name']) is-invalid @enderror">{{ $value }}</textarea>
                @elseif ($type === 'select')
                    <select id="f_{{ $f['name'] }}" name="{{ $f['name'] }}" class="form-select @error($f['name']) is-invalid @enderror">
                        @if (! in_array('required', $f['rules'] ?? []))<option value="">-</option>@endif
                        @foreach ($options as $k => $label)<option value="{{ $k }}" @selected((string) $value === (string) $k)>{{ $label }}</option>@endforeach
                    </select>
                @else
                    <input id="f_{{ $f['name'] }}" type="{{ $type }}" @if ($type === 'number') step="any" @endif name="{{ $f['name'] }}" value="{{ $value }}" class="form-control @error($f['name']) is-invalid @enderror">
                @endif
                @error($f['name'])<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endif
    @endforeach
    </div>
    <div class="card-body border-top"><button class="btn btn-primary">Simpan</button></div>
</form>
@endsection
