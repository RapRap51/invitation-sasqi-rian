@extends('layouts.admin')

@section('title', 'Ucapan - Sasqia & Rian')

@section('content')

<div class="admin-page-header">

    <div>
        <h2>Ucapan</h2>

        <p>
            <b id="wishTotal">{{ $total }}</b> ucapan dari tamu. Hapus yang tidak pantas, dan ucapan itu langsung hilang dari semua undangan.
        </p>
    </div>

</div>


<form
    method="GET"
    action="{{ route('admin.wishes.index') }}"
    class="wa-filter wish-toolbar"
    id="wishFilter"
    role="search"
    data-csrf="{{ csrf_token() }}"
    data-bulk-url="{{ route('admin.wishes.bulk-destroy') }}"
>

    <div class="wish-bulk">
        <label class="wish-check-all">
            <input type="checkbox" id="wishSelectAll" aria-label="Pilih semua ucapan di halaman ini">
            <span>Pilih semua</span>
        </label>
        <button type="button" class="admin-btn admin-btn-danger wish-bulk-btn" id="wishBulkDelete" disabled>
            Hapus terpilih
        </button>
    </div>

    <div class="wa-search">
        <span class="wa-search-icon" aria-hidden="true">⌕</span>
        <input
            type="search"
            name="q"
            id="wishSearch"
            value="{{ $search }}"
            class="admin-input"
            placeholder="Cari nama atau isi ucapan"
            aria-label="Cari ucapan"
            autocomplete="off"
        >
        <span class="wa-search-spinner" aria-hidden="true"></span>
        <noscript><button type="submit" class="admin-btn admin-btn-secondary">Cari</button></noscript>
    </div>

</form>


<div id="wishResults" aria-live="polite">

    <div class="wish-list">

        @forelse ($wishes as $wish)

            <article class="admin-card wish-item" data-delete-url="{{ route('admin.wishes.destroy', $wish) }}" data-id="{{ $wish->id }}" data-name="{{ $wish->name }}">

                <input type="checkbox" class="wish-select" aria-label="Pilih ucapan dari {{ $wish->name }}">

                <div class="wish-body">
                    <header class="wish-meta">
                        <strong>{{ $wish->name }}</strong>
                        <span>
                            {{ $wish->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }}
                            @if ($wish->guest)
                                · undangan <span class="admin-code">{{ $wish->guest->short_code }}</span> ({{ $wish->guest->name }})
                            @endif
                        </span>
                    </header>
                    <p class="wish-text">{{ $wish->message }}</p>
                </div>

                <form method="POST" action="{{ route('admin.wishes.destroy', $wish) }}" class="wish-delete-form">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="admin-action admin-action-danger wish-delete">Hapus</button>
                </form>

            </article>

        @empty

            <div class="admin-card admin-empty">
                @if ($search)
                    Tidak ada ucapan yang cocok dengan "{{ $search }}".
                @else
                    Belum ada ucapan dari tamu.
                @endif
            </div>

        @endforelse

    </div>

    <div class="admin-pagination">
        {{ $wishes->links() }}
    </div>

</div>

@endsection


@push('scripts')
<script src="{{ asset('js/admin-wishes.js') }}?v={{ @filemtime(public_path('js/admin-wishes.js')) }}"></script>
@endpush
