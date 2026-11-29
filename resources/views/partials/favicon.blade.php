{{-- Ikon tab browser (logo nodetone) untuk semua halaman. --}}
@php($iconVersion = @filemtime(public_path('favicon.ico')))
<link rel="icon" href="{{ asset('favicon.ico') }}?v={{ $iconVersion }}" sizes="48x48">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/brand/icon/favicon-32.png') }}?v={{ $iconVersion }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('img/brand/icon/favicon-192.png') }}?v={{ $iconVersion }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('img/brand/icon/apple-touch-icon.png') }}?v={{ $iconVersion }}">
