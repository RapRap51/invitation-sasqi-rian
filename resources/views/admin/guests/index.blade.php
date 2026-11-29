@extends('layouts.admin')

@section('title', 'Daftar Tamu - Sasqia & Rian')

@section('content')

<div class="admin-page-header">

    <div>
        <h2>Daftar Tamu</h2>

        <p>
            Kelola seluruh undangan Sasqia & Rian.
        </p>
    </div>

    <div class="admin-page-actions">

        <a
            href="{{ route('admin.guests.import.form') }}"
            class="admin-btn"
        >
            ＋ Import Excel
        </a>

        <a
            href="{{ route('admin.guests.template') }}"
            class="admin-btn admin-btn-secondary"
        >
            Template
        </a>

        <a
            href="{{ route('admin.guests.export') }}"
            class="admin-btn admin-btn-secondary"
        >
            Export Excel
        </a>

    </div>

</div>


{{-- Ringkasan jumlah orang: sesuai undangan vs yang menyatakan hadir lewat RSVP --}}
<div class="people-summary">
    <div class="people-chip" data-people-invited="{{ $people['invited'] }}">
        <span>Orang diundang</span>
        <strong>{{ $people['invited'] }}</strong>
    </div>
    <div class="people-chip people-chip-rsvp" data-people-rsvp="{{ $people['rsvp'] }}">
        <span>Orang hadir (RSVP)</span>
        <strong>{{ $people['rsvp'] }}</strong>
    </div>
    @if ($people['extra'] > 0)
        <div class="people-chip people-chip-extra">
            <span>Tambahan di luar undangan</span>
            <strong>+{{ $people['extra'] }}</strong>
        </div>
    @endif
</div>


{{-- Panel kirim undangan via WhatsApp --}}
<div class="admin-card wa-panel" id="waPanel" data-csrf="{{ csrf_token() }}">

    <div class="wa-progress">
        <div class="wa-panel-head">
            <div class="wa-progress-text">
                <strong>Undangan WA terkirim</strong>
                <span><b id="waSentCount">{{ $waCounts['sent'] }}</b> dari <span id="waTotalCount">{{ $waCounts['all'] }}</span> tamu</span>
            </div>
            <a href="{{ route('admin.wa-templates.index') }}" class="wa-template-link">✎ Edit template pesan</a>
        </div>
        <div class="wa-progress-bar" aria-hidden="true">
            <span id="waSentBar" style="width: {{ $waCounts['all'] ? round($waCounts['sent'] / $waCounts['all'] * 100) : 0 }}%"></span>
        </div>
    </div>

    @if ($templates->isEmpty())

        <p class="wa-empty">
            Belum ada template WA. Buat dulu di
            <a href="{{ route('admin.wa-templates.create') }}">menu Template WA</a>
            supaya tombol Kirim bisa dipakai.
        </p>

    @else

        <div class="wa-controls">

            <label class="wa-control">
                <span class="admin-label">Kirim sebagai</span>
                <select class="admin-select" id="waTemplate">
                    @foreach ($templates as $template)
                        <option value="{{ $template->id }}">{{ $template->name }}</option>
                    @endforeach
                </select>
            </label>

            <div class="wa-control">
                <span class="admin-label">Buka di</span>
                <div class="wa-segment" role="radiogroup" aria-label="Buka WhatsApp di">
                    <button type="button" class="wa-segment-btn" data-mode="app" role="radio">Aplikasi WhatsApp</button>
                    <button type="button" class="wa-segment-btn" data-mode="web" role="radio">WhatsApp Web</button>
                </div>
            </div>

            <div class="wa-control wa-control-queue">
                <span class="admin-label">Kirim berurutan</span>
                <button type="button" class="admin-btn wa-queue-btn" id="waQueueBtn" disabled>
                    Centang tamu dulu
                </button>
            </div>

        </div>

        <p class="admin-help wa-note">
            Tombol <b>Kirim WA</b> membuka WhatsApp dengan pesan yang sudah terisi, lalu Anda tinggal menekan kirim.
            Tamu otomatis ditandai <b>Terkirim</b>; kalau batal, hilangkan centang di kolom WhatsApp.
        </p>

    @endif

</div>


{{-- Filter & pencarian --}}
<form method="GET" action="{{ route('admin.guests.index') }}" class="wa-filter" id="guestFilter" role="search">

    <div class="wa-tabs" id="guestTabs">
        @php
            $tabs = [
                null => 'Semua (' . $waCounts['all'] . ')',
                'unsent' => 'Belum dikirim (' . ($waCounts['all'] - $waCounts['sent']) . ')',
                'sent' => 'Sudah dikirim (' . $waCounts['sent'] . ')',
            ];
        @endphp
        @foreach ($tabs as $value => $label)
            <a
                href="{{ route('admin.guests.index', array_filter(['wa' => $value, 'q' => $search ?: null])) }}"
                class="wa-tab {{ ($filter ?: null) === ($value ?: null) ? 'is-active' : '' }}"
                data-wa="{{ $value }}"
            >{{ $label }}</a>
        @endforeach
    </div>

    <input type="hidden" name="wa" value="{{ $filter }}" id="guestWa">

    <div class="wa-search">
        <span class="wa-search-icon" aria-hidden="true">⌕</span>
        <input
            type="search"
            name="q"
            id="guestSearch"
            value="{{ $search }}"
            class="admin-input"
            placeholder="Cari nama, no HP, atau kode"
            aria-label="Cari tamu"
            autocomplete="off"
        >
        <span class="wa-search-spinner" aria-hidden="true"></span>
        <noscript><button type="submit" class="admin-btn admin-btn-secondary">Cari</button></noscript>
    </div>

</form>


<div class="admin-card" id="guestResults" aria-live="polite">

    <div class="admin-table-wrapper">

        <table class="admin-table">

            <thead>

                <tr>
                    <th class="wa-col-select">
                        <input type="checkbox" id="waSelectAll" aria-label="Pilih semua tamu yang belum dikirimi">
                    </th>
                    <th>No</th>
                    <th>Nama</th>
                    <th>No HP</th>
                    <th>Jumlah</th>
                    <th>Kode</th>
                    <th>RSVP</th>
                    <th>Check-in</th>
                    <th>WhatsApp</th>
                    <th>Aksi</th>
                </tr>

            </thead>

            <tbody>

                @forelse ($guests as $guest)

                    @php($phone = \App\Support\WhatsApp::normalizePhone($guest->phone))

                    <tr
                        class="wa-row"
                        data-name="{{ $guest->name }}"
                        data-phone="{{ $phone }}"
                        data-mark-url="{{ route('admin.guests.wa', $guest) }}"
                        data-messages='@json($messages[$guest->id] ?? [])'
                    >

                        <td class="wa-col-select">
                            <input type="checkbox" class="wa-select" aria-label="Pilih {{ $guest->name }}">
                        </td>

                        <td>
                            {{ $loop->iteration + ($guests->currentPage() - 1) * $guests->perPage() }}
                        </td>

                        <td>
                            <strong>
                                {{ $guest->name }}
                            </strong>
                        </td>

                        <td>
                            @if ($phone)
                                {{ $guest->phone }}
                            @else
                                <span class="wa-muted" title="WhatsApp akan meminta Anda memilih kontak">— pilih kontak</span>
                            @endif
                        </td>

                        <td>
                            {{ $guest->invitation_count }}
                            @if ($guest->rsvp && $guest->rsvp->attendance === 'Hadir')
                                <small class="rsvp-count {{ $guest->rsvp->quantity > $guest->invitation_count ? 'is-extra' : '' }}"
                                    title="Jumlah yang dipilih tamu saat RSVP">RSVP {{ $guest->rsvp->quantity }} orang</small>
                            @endif
                        </td>

                        <td>
                            <span class="admin-code">
                                {{ $guest->short_code }}
                            </span>
                        </td>

                        <td>
                            <span
                                class="admin-badge
                                {{ $guest->rsvp_status }}"
                            >
                                {{ $guest->rsvp_status }}
                            </span>
                        </td>

                        <td>

                            @if ($guest->checkin_status === 'arrived')

                                <span class="admin-badge arrived">
                                    Hadir
                                </span>

                            @else

                                <span class="admin-badge pending">
                                    Belum
                                </span>

                            @endif

                        </td>

                        <td>
                            <label class="wa-status {{ $guest->wa_sent_at ? 'is-sent' : '' }}">
                                <input
                                    type="checkbox"
                                    class="wa-sent-toggle"
                                    {{ $guest->wa_sent_at ? 'checked' : '' }}
                                >
                                <span class="wa-status-text">
                                    @if ($guest->wa_sent_at)
                                        Terkirim
                                        <small>{{ $guest->wa_sent_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }}@if ($guest->wa_sent_as) · {{ $guest->wa_sent_as }}@endif</small>
                                    @else
                                        Belum
                                    @endif
                                </span>
                            </label>
                        </td>

                        <td>

                            <div class="admin-table-actions">

                                <button
                                    type="button"
                                    class="admin-action wa-send"
                                    {{ $templates->isEmpty() ? 'disabled' : '' }}
                                >
                                    Kirim WA
                                </button>

                                <a
                                    href="{{ route('admin.guests.qr', $guest) }}"
                                    class="admin-action"
                                >
                                    QR
                                </a>

                                <a
                                    href="{{ route('admin.guests.edit', $guest) }}"
                                    class="admin-action"
                                >
                                    Edit
                                </a>

                                <form
                                    action="{{ route('admin.guests.destroy', $guest) }}"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus tamu ini?')"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="admin-action admin-action-danger"
                                    >
                                        Hapus
                                    </button>
                                </form>

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td
                            colspan="10"
                            class="admin-empty"
                        >
                            @if ($filter || $search)
                                Tidak ada tamu yang cocok dengan filter ini.
                                <a href="{{ route('admin.guests.index') }}">Tampilkan semua</a>
                            @else
                                Belum ada data tamu.
                            @endif
                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>


    <div class="admin-pagination">
        {{ $guests->links() }}
    </div>

</div>

@endsection


@push('scripts')
<script src="{{ asset('js/admin-whatsapp.js') }}?v={{ @filemtime(public_path('js/admin-whatsapp.js')) }}"></script>
@endpush
