@extends('layouts.admin')

@section('title', ($template->exists ? 'Edit' : 'Tambah') . ' Template WA - Sasqia & Rian')

@section('content')

<div class="admin-page-header">

    <div>
        <h2>{{ $template->exists ? 'Edit Template WA' : 'Tambah Template WA' }}</h2>

        <p>
            Tulis pesan seperti di WhatsApp: <b>*tebal*</b>, <i>_miring_</i>. Kode isian diganti otomatis untuk tiap tamu.
        </p>
    </div>

    <div class="admin-page-actions">
        <a href="{{ route('admin.wa-templates.index') }}" class="admin-btn admin-btn-secondary">Kembali</a>
    </div>

</div>


<form
    method="POST"
    action="{{ $template->exists ? route('admin.wa-templates.update', $template) : route('admin.wa-templates.store') }}"
    class="wa-editor"
>
    @csrf
    @if ($template->exists)
        @method('PUT')
    @endif

    <div class="admin-card admin-form-card wa-editor-form">

        <div class="admin-form-group">
            <label class="admin-label" for="waName">Kirim sebagai</label>
            <input
                id="waName"
                type="text"
                name="name"
                class="admin-input"
                value="{{ old('name', $template->name) }}"
                placeholder="Contoh: Pengantin, Orang Tua Sasqia, Saudara"
                maxlength="100"
                required
            >
        </div>

        <div class="admin-form-group">
            <label class="admin-label" for="waBody">Isi pesan</label>

            <div class="wa-chips" aria-label="Sisipkan kode isian">
                @foreach ($placeholders as $code => $label)
                    <button type="button" class="wa-chip" data-insert="{{ $code }}" title="{{ $label }}">{{ $code }}</button>
                @endforeach
            </div>

            <textarea
                id="waBody"
                name="body"
                class="admin-textarea wa-body"
                rows="18"
                maxlength="5000"
                required
            >{{ old('body', $template->body) }}</textarea>

            <span class="admin-help">
                @foreach ($placeholders as $code => $label)
                    <b>{{ $code }}</b> = {{ strtolower($label) }}@if (! $loop->last) · @endif
                @endforeach
            </span>
        </div>

        <div class="admin-form-actions">
            <button type="submit" class="admin-btn">Simpan Template</button>
            <a href="{{ route('admin.wa-templates.index') }}" class="admin-btn admin-btn-secondary">Batal</a>
        </div>

    </div>

    <aside class="wa-preview" aria-label="Pratinjau pesan">
        <p class="admin-label">Pratinjau untuk <b>{{ $sample['{nama}'] }}</b></p>
        <div class="wa-preview-screen">
            <div class="wa-bubble wa-bubble-out" id="waPreview"></div>
        </div>
    </aside>

</form>

@endsection


@push('scripts')
<script>
(() => {
    const body = document.getElementById("waBody");
    const preview = document.getElementById("waPreview");
    const sample = @json($sample);

    const escape = s => s.replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));

    // Format WhatsApp sederhana: *tebal*, _miring_, ~coret~.
    const format = text => escape(text)
        .replace(/\*([^*\n]+)\*/g, "<b>$1</b>")
        .replace(/(^|[\s(])_([^_\n]+)_/g, "$1<i>$2</i>")
        .replace(/~([^~\n]+)~/g, "<s>$1</s>");

    function render() {
        let text = body.value;
        for (const [code, value] of Object.entries(sample)) text = text.split(code).join(value);
        preview.innerHTML = format(text) || '<span class="wa-muted">Pesan masih kosong.</span>';
    }

    document.querySelectorAll(".wa-chip").forEach(chip => chip.addEventListener("click", () => {
        const code = chip.dataset.insert;
        const start = body.selectionStart, end = body.selectionEnd;
        body.setRangeText(code, start, end, "end");
        body.focus();
        render();
    }));

    body.addEventListener("input", render);
    render();
})();
</script>
@endpush
