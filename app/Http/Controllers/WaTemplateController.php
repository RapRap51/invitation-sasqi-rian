<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\WaTemplate;
use App\Support\WhatsApp;
use Illuminate\Http\Request;

/**
 * Menu "Template WA": template pesan undangan per pengirim (kirim sebagai).
 */
class WaTemplateController extends Controller
{
    public function index()
    {
        $templates = WaTemplate::ordered()->get();

        return view('admin.wa-templates.index', compact('templates'));
    }

    public function create()
    {
        return $this->form(new WaTemplate());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['sort_order'] = (int) WaTemplate::max('sort_order') + 1;

        WaTemplate::create($data);

        return redirect()
            ->route('admin.wa-templates.index')
            ->with('success', 'Template "' . $data['name'] . '" berhasil ditambahkan.');
    }

    public function edit(WaTemplate $waTemplate)
    {
        return $this->form($waTemplate);
    }

    public function update(Request $request, WaTemplate $waTemplate)
    {
        $waTemplate->update($this->validated($request));

        return redirect()
            ->route('admin.wa-templates.index')
            ->with('success', 'Template "' . $waTemplate->name . '" berhasil disimpan.');
    }

    public function destroy(WaTemplate $waTemplate)
    {
        $waTemplate->delete();

        return redirect()
            ->route('admin.wa-templates.index')
            ->with('success', 'Template "' . $waTemplate->name . '" dihapus.');
    }

    private function form(WaTemplate $template)
    {
        // Contoh tamu untuk pratinjau pesan.
        $sample = Guest::first() ?? new Guest([
            'name' => 'Budi Santoso',
            'invitation_count' => 2,
            'unique_code' => Guest::fullCode('ABC123'),
        ]);

        return view('admin.wa-templates.form', [
            'template' => $template,
            'placeholders' => WhatsApp::PLACEHOLDERS,
            'sample' => [
                '{nama}' => $sample->name,
                '{link}' => route('invitation.show', $sample->short_code),
                '{jumlah}' => (string) $sample->invitation_count,
                '{kode}' => $sample->short_code,
            ],
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'body' => ['required', 'string', 'max:5000'],
        ], [], [
            'name' => 'nama pengirim',
            'body' => 'isi pesan',
        ]);
    }
}
