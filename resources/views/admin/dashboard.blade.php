@extends('layouts.admin')

@section('title', 'Dashboard - Sasqia & Rian')

@section('content')

<div class="admin-page-header">

    <div>
        <h2>Dashboard</h2>

        <p>
            Selamat datang,
            <strong>{{ auth()->user()->name }}</strong>
        </p>
    </div>

</div>


<div class="admin-stat-grid">

    <div class="admin-stat-card">
        <div class="admin-stat-icon">👥</div>

        <div>
            <div class="admin-stat-label">
                Total Undangan
            </div>

            <div class="admin-stat-number">
                {{ $totalGuests }}
            </div>
        </div>
    </div>


    <div class="admin-stat-card">
        <div class="admin-stat-icon">🧑‍🤝‍🧑</div>

        <div>
            <div class="admin-stat-label">
                Orang Diundang
            </div>

            <div class="admin-stat-number">
                {{ $totalPeople }}
            </div>

            <div class="admin-stat-note">Sesuai daftar tamu</div>
        </div>
    </div>


    {{-- Jumlah orang yang benar-benar dipilih tamu di form RSVP (boleh lebih dari undangan). --}}
    <div class="admin-stat-card admin-stat-success">
        <div class="admin-stat-icon">🙋</div>

        <div>
            <div class="admin-stat-label">
                Orang Hadir (RSVP)
            </div>

            <div class="admin-stat-number">
                {{ $people['rsvp'] }}
            </div>

            <div class="admin-stat-note">
                @if ($people['extra'] > 0)
                    +{{ $people['extra'] }} di luar undangan
                @else
                    Dari {{ $confirmed }} tamu yang konfirmasi
                @endif
            </div>
        </div>
    </div>


    <div class="admin-stat-card admin-stat-success">
        <div class="admin-stat-icon">✓</div>

        <div>
            <div class="admin-stat-label">
                Tamu RSVP Hadir
            </div>

            <div class="admin-stat-number">
                {{ $confirmed }}
            </div>
        </div>
    </div>


    <div class="admin-stat-card admin-stat-arrived">
        <div class="admin-stat-icon">🎉</div>

        <div>
            <div class="admin-stat-label">
                Check-in
            </div>

            <div class="admin-stat-number">
                {{ $arrived }}
            </div>
        </div>
    </div>


    <div class="admin-stat-card admin-stat-arrived">
        <div class="admin-stat-icon">❤️</div>

        <div>
            <div class="admin-stat-label">
                Orang Sudah Hadir
            </div>

            <div class="admin-stat-number">
                {{ $arrivedPeople }}
            </div>
        </div>
    </div>


    <div class="admin-stat-card admin-stat-warning">
        <div class="admin-stat-icon">⏳</div>

        <div>
            <div class="admin-stat-label">
                Orang Belum Hadir
            </div>

            <div class="admin-stat-number">
                {{ $totalPeople - $arrivedPeople }}
            </div>
        </div>
    </div>

</div>


{{-- Pemantauan kirim undangan WhatsApp --}}
@php($waPercent = $totalGuests ? round($waSent / $totalGuests * 100) : 0)
<div class="admin-card wa-dashboard">
    <div class="wa-dashboard-head">
        <div>
            <div class="admin-stat-label">Undangan WA Terkirim</div>
            <div class="admin-stat-number">{{ $waSent }} / {{ $totalGuests }}</div>
        </div>
        <div class="wa-dashboard-percent">{{ $waPercent }}%</div>
    </div>
    <div class="wa-progress-bar" aria-hidden="true"><span style="width: {{ $waPercent }}%"></span></div>
    @if (auth()->user()->role === 'admin')
        <div class="wa-dashboard-links">
            <a href="{{ route('admin.guests.index', ['wa' => 'unsent']) }}">Lihat {{ $totalGuests - $waSent }} tamu yang belum dikirimi →</a>
            <a href="{{ route('admin.wa-templates.index') }}">Template WA</a>
        </div>
    @endif
</div>


<h2 class="admin-section-title">
    Menu Panitia
</h2>


<div class="admin-menu-grid">

    {{-- KELOLA AKUN: HANYA ADMIN --}}
    @if (auth()->user()->role === 'admin')

        <a
            href="{{ route('admin.users.index') }}"
            class="admin-menu-card admin-menu-purple"
        >

            <div class="admin-menu-icon">
                👤
            </div>

            <div>

                <h3>
                    Kelola Akun
                </h3>

                <p>
                    Tambah dan kelola akun admin
                    serta petugas.
                </p>

            </div>

        </a>

    @endif


    {{-- SCANNER --}}
    <a
        href="{{ route('admin.checkin.scanner') }}"
        class="admin-menu-card admin-menu-green"
    >

        <div class="admin-menu-icon">
            📷
        </div>

        <div>

            <h3>
                Scanner QR
            </h3>

            <p>
                Scan QR Code tamu untuk check-in.
            </p>

        </div>

    </a>


    {{-- CHECK-IN MANUAL --}}
    <a
        href="{{ route('admin.checkin.manual') }}"
        class="admin-menu-card admin-menu-brown"
    >

        <div class="admin-menu-icon">
            ✍️
        </div>

        <div>

            <h3>
                Check-in Manual
            </h3>

            <p>
                Cari nama atau nomor HP tamu.
            </p>

        </div>

    </a>


    {{-- DAFTAR TAMU: HANYA ADMIN --}}
    @if (auth()->user()->role === 'admin')

        <a
            href="{{ route('admin.guests.index') }}"
            class="admin-menu-card admin-menu-gold"
        >

            <div class="admin-menu-icon">
                👥
            </div>

            <div>

                <h3>
                    Daftar Tamu
                </h3>

                <p>
                    Kelola data undangan.
                </p>

            </div>

        </a>


        {{-- KELOLA UCAPAN: HANYA ADMIN --}}
        <a
            href="{{ route('admin.wishes.index') }}"
            class="admin-menu-card admin-menu-purple"
        >

            <div class="admin-menu-icon">
                💬
            </div>

            <div>

                <h3>
                    Ucapan
                </h3>

                <p>
                    Lihat dan hapus ucapan yang tidak pantas.
                </p>

            </div>

        </a>


        {{-- IMPORT EXCEL: HANYA ADMIN --}}
        <a
            href="{{ route('admin.guests.import.form') }}"
            class="admin-menu-card admin-menu-blue"
        >

            <div class="admin-menu-icon">
                📊
            </div>

            <div>

                <h3>
                    Import Excel
                </h3>

                <p>
                    Tambahkan data melalui Excel.
                </p>

            </div>

        </a>

    @endif

</div>

@endsection