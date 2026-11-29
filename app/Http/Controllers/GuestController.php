<?php

namespace App\Http\Controllers;

use App\Exports\GuestsExport;
use App\Imports\GuestsImport;
use App\Exports\GuestTemplateExport;
use App\Models\Guest;
use App\Models\WaTemplate;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class GuestController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('wa');
        $search = trim((string) $request->query('q'));

        $guests = Guest::query()
            ->when($filter === 'sent', fn ($q) => $q->whereNotNull('wa_sent_at'))
            ->when($filter === 'unsent', fn ($q) => $q->whereNull('wa_sent_at'))
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('unique_code', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $templates = WaTemplate::ordered()->get();

        // Teks pesan per template untuk tiap tamu di halaman ini: [guest_id => [template_id => teks]]
        $messages = $guests->mapWithKeys(fn (Guest $guest) => [
            $guest->id => $templates->mapWithKeys(fn (WaTemplate $template) => [
                $template->id => WhatsApp::render($template->body, $guest),
            ])->all(),
        ])->all();

        $waCounts = [
            'all' => Guest::count(),
            'sent' => Guest::whereNotNull('wa_sent_at')->count(),
        ];

        return view('admin.guests.index', compact('guests', 'templates', 'messages', 'filter', 'search', 'waCounts'));
    }

    /**
     * Tandai tamu sudah / belum dikirimi undangan WhatsApp.
     * Dipanggil otomatis saat tombol "Kirim" diklik, atau manual lewat checklist.
     */
    public function markWa(Request $request, Guest $guest)
    {
        $data = $request->validate([
            'sent' => ['required', 'boolean'],
            'template_id' => ['nullable', 'integer'],
        ]);

        if ($data['sent']) {
            $template = isset($data['template_id']) ? WaTemplate::find($data['template_id']) : null;

            $guest->update([
                'wa_sent_at' => now(),
                'wa_sent_as' => $template?->name ?? $guest->wa_sent_as,
            ]);
        } else {
            $guest->update(['wa_sent_at' => null, 'wa_sent_as' => null]);
        }

        return response()->json([
            'sent' => $guest->wa_sent_at !== null,
            'sent_at' => $guest->wa_sent_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
            'sent_as' => $guest->wa_sent_as,
        ]);
    }

    public function importForm()
    {
        return view('admin.import-guests');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv',
                'max:5120',
            ],
        ]);

        Excel::import(
            new GuestsImport,
            $request->file('file')
        );

        return redirect()
            ->route('admin.guests.index')
            ->with('success', 'Data tamu berhasil diimport.');
    }

    public function export()
    {
        return Excel::download(
            new GuestsExport,
            'daftar-tamu-sasqia-rian.xlsx'
        );
    }

    public function edit(Guest $guest)
    {
        return view(
            'admin.guests.edit',
            compact('guest')
        );
    }

    public function update(
        Request $request,
        Guest $guest
    ) {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'invitation_count' => [
                'required',
                'integer',
                'min:1',
                'max:20',
            ],
        ]);

        $guest->update($validated);

        return redirect()
            ->route('admin.guests.index')
            ->with(
                'success',
                'Data tamu berhasil diperbarui.'
            );
    }

    public function destroy(Guest $guest)
    {
        $guest->delete();

        return redirect()
            ->route('admin.guests.index')
            ->with(
                'success',
                'Data tamu berhasil dihapus.'
            );
    }

    public function template()
    {
    return Excel::download(
        new GuestTemplateExport,
        'template-import-tamu-sasqia-rian.xlsx'
    );
    }
}