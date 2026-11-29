@extends('layouts.admin')

@section('title', 'Edit Tamu - Sasqia & Rian')

@section('content')

<div class="admin-page-header">

    <div>
        <h2>Edit Tamu</h2>

        <p>
            Ubah data undangan <strong>{{ $guest->name }}</strong>.
        </p>
    </div>

    <div class="admin-page-actions">
        <a href="{{ route('admin.guests.index') }}" class="admin-btn admin-btn-secondary">← Daftar Tamu</a>
    </div>

</div>


<div class="guest-edit">

    <div class="admin-card admin-form-card">

        <form
            method="POST"
            action="{{ route('admin.guests.update', $guest) }}"
        >

            @csrf
            @method('PUT')

            <div class="admin-form-group">
                <label class="admin-label" for="guestName">Nama</label>
                <input
                    id="guestName"
                    type="text"
                    name="name"
                    class="admin-input"
                    value="{{ old('name', $guest->name) }}"
                    maxlength="255"
                    required
                >
            </div>

            <div class="admin-form-group">
                <label class="admin-label" for="guestPhone">No HP / WhatsApp</label>
                <input
                    id="guestPhone"
                    type="tel"
                    name="phone"
                    class="admin-input"
                    value="{{ old('phone', $guest->phone) }}"
                    maxlength="30"
                    inputmode="tel"
                >
                <span class="admin-help">Contoh: 0812 3456 7890. Boleh dikosongkan.</span>
            </div>

            <div class="admin-form-group">
                <label class="admin-label" for="guestCount">Jumlah Undangan</label>
                <input
                    id="guestCount"
                    type="number"
                    name="invitation_count"
                    class="admin-input guest-edit-count"
                    min="1"
                    max="20"
                    value="{{ old('invitation_count', $guest->invitation_count) }}"
                    required
                >
                <span class="admin-help">Jumlah orang yang boleh hadir (1–20).</span>
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-btn">Simpan Perubahan</button>
                <a href="{{ route('admin.guests.index') }}" class="admin-btn admin-btn-secondary">Batal</a>
            </div>

        </form>

    </div>


    <aside class="admin-card guest-edit-info" aria-label="Info undangan">

        <h3>Info Undangan</h3>

        <dl class="mc-info">
            <div><dt>Kode</dt><dd><span class="admin-code">{{ $guest->short_code }}</span></dd></div>
            <div><dt>RSVP</dt><dd><span class="admin-badge {{ $guest->rsvp_status }}">{{ $guest->rsvp_status }}</span></dd></div>
            <div>
                <dt>Check-in</dt>
                <dd>
                    @if ($guest->checkin_status === 'arrived')
                        <span class="admin-badge arrived">Hadir</span>
                    @else
                        <span class="admin-badge pending">Belum</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt>WhatsApp</dt>
                <dd>
                    @if ($guest->wa_sent_at)
                        <span class="admin-badge confirmed">Terkirim {{ $guest->wa_sent_at->timezone('Asia/Jakarta')->translatedFormat('d M Y') }}</span>
                    @else
                        <span class="admin-badge pending">Belum</span>
                    @endif
                </dd>
            </div>
        </dl>

        <div class="guest-edit-links">
            <a href="{{ route('invitation.show', $guest->short_code) }}" target="_blank" rel="noopener" class="admin-action">Buka undangan ↗</a>
            <a href="{{ route('admin.guests.qr', $guest) }}" class="admin-action">Lihat QR</a>
        </div>

    </aside>

</div>

@endsection
