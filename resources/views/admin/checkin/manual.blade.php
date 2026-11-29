@extends('layouts.admin')

@section('title', 'Check-in Manual - Sasqia & Rian')

@section('content')

<div class="admin-page-header">

    <div>
        <h2>Check-in Manual</h2>

        <p>
            Cari tamu yang tidak membawa QR Code, lalu tandai hadir.
        </p>
    </div>

    <div class="admin-page-actions">
        <a href="{{ route('admin.checkin.scanner') }}" class="admin-btn admin-btn-secondary">📷 Scanner QR</a>
    </div>

</div>


<div class="admin-card mc-search-card">

    <form
        method="GET"
        action="{{ route('admin.checkin.manual.search') }}"
        class="mc-search"
        id="manualSearchForm"
        role="search"
        data-csrf="{{ csrf_token() }}"
        data-reset-url="{{ route('admin.checkin.manual') }}"
    >
        <span class="wa-search-icon" aria-hidden="true">⌕</span>

        <input
            type="search"
            name="search"
            value="{{ $search ?? '' }}"
            id="manualSearch"
            class="admin-input"
            placeholder="Ketik nama, nomor HP, atau kode undangan"
            autocomplete="off"
            aria-label="Cari tamu"
            required
            autofocus
        >

        <span class="wa-search-spinner" aria-hidden="true"></span>

        <noscript>
            <button type="submit" class="admin-btn">Cari</button>
        </noscript>
    </form>

</div>


<div id="manualToast" class="mc-toast" role="status" aria-live="polite" hidden></div>

<div id="manualResults" class="mc-results" aria-live="polite">

    @isset($guests)

        @forelse ($guests as $guest)

            <article class="admin-card mc-guest">

                <h3>{{ $guest->name }}</h3>

                <dl class="mc-info">
                    <div><dt>No HP</dt><dd>{{ $guest->phone ?: '-' }}</dd></div>
                    <div><dt>Jumlah</dt><dd>{{ $guest->invitation_count }} orang</dd></div>
                    <div><dt>Kode</dt><dd><span class="admin-code">{{ $guest->short_code }}</span></dd></div>
                </dl>

                <div class="mc-checkin">
                    @if ($guest->checkin_status === 'arrived')

                        <div class="mc-status is-arrived">✓ Sudah check-in</div>

                    @else

                        <div class="mc-status">Belum check-in</div>

                        <form
                            method="POST"
                            action="{{ route('admin.checkin.confirm', $guest) }}"
                            onsubmit="return confirm('Konfirmasi check-in {{ addslashes($guest->name) }}?')"
                        >
                            @csrf
                            <button type="submit" class="admin-btn admin-btn-success mc-checkin-btn">✓ Check-in</button>
                        </form>

                    @endif
                </div>

            </article>

        @empty

            <div class="admin-card admin-empty">
                Tidak ditemukan tamu dengan pencarian: <strong>{{ $search }}</strong>
            </div>

        @endforelse

    @else

        <p class="mc-hint">Ketik minimal 2 huruf untuk mencari tamu.</p>

    @endisset

</div>

@endsection


@push('scripts')
<script src="{{ asset('js/admin-checkin-manual.js') }}?v={{ @filemtime(public_path('js/admin-checkin-manual.js')) }}"></script>
@endpush
