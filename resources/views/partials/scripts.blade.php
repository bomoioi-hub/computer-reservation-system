<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('js/crs.js') }}?v={{ config('crs.version') }}"></script>
<script>
@if (session('success')) crsToast('success', @json(session('success'))); @endif
@if (session('error')) crsToast('error', @json(session('error'))); @endif
@if ($errors->any() && ! session('error')) crsToast('error', @json($errors->first())); @endif
</script>
