@extends('layouts.admin')

@section('title', 'Template WA - Sasqia & Rian')

@section('content')

<div class="admin-page-header">

    <div>
        <h2>Template WA</h2>

        <p>
            Pesan undangan WhatsApp untuk tiap pengirim. Dipilih lewat "Kirim sebagai" di Daftar Tamu.
        </p>
    </div>

    <div class="admin-page-actions">
        <a href="{{ route('admin.wa-templates.create') }}" class="admin-btn">＋ Tambah Template</a>
        <a href="{{ route('admin.guests.index') }}" class="admin-btn admin-btn-secondary">Ke Daftar Tamu</a>
    </div>

</div>


<div class="wa-template-grid">

    @forelse ($templates as $template)

        <article class="admin-card wa-template-card">
            <header>
                <h3>{{ $template->name }}</h3>
                <span class="admin-help">Diubah {{ $template->updated_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }}</span>
            </header>

            <pre class="wa-bubble">{{ $template->body }}</pre>

            <div class="admin-table-actions">
                <a href="{{ route('admin.wa-templates.edit', $template) }}" class="admin-action">Edit</a>

                <form
                    action="{{ route('admin.wa-templates.destroy', $template) }}"
                    method="POST"
                    onsubmit="return confirm('Hapus template {{ addslashes($template->name) }}? Status tamu yang sudah dikirim tidak berubah.')"
                >
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="admin-action admin-action-danger">Hapus</button>
                </form>
            </div>
        </article>

    @empty

        <div class="admin-card admin-empty">
            Belum ada template.
            <a href="{{ route('admin.wa-templates.create') }}">Buat template pertama</a>
            supaya undangan bisa dikirim lewat WhatsApp.
        </div>

    @endforelse

</div>

@endsection
