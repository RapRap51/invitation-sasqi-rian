<?php

namespace App\Http\Controllers;

use App\Models\Wish;
use App\Support\Search;
use Illuminate\Http\Request;

/**
 * Menu "Ucapan": admin melihat semua ucapan tamu dan menghapus yang tidak pantas.
 * Ucapan yang dihapus langsung hilang dari semua undangan.
 */
class WishModerationController extends Controller
{
    public function index(Request $request)
    {
        $search = Search::normalize($request->query('q'));

        $wishes = Search::apply(Wish::query(), ['name', 'message'], $search)
            ->with('guest')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $total = Wish::count();

        return view('admin.wishes.index', compact('wishes', 'search', 'total'));
    }

    public function destroy(Request $request, Wish $wish)
    {
        $wish->delete();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'total' => Wish::count()]);
        }

        return back()->with('success', 'Ucapan dari ' . $wish->name . ' dihapus.');
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:200'],
            'ids.*' => ['integer'],
        ]);

        $deleted = Wish::whereIn('id', $data['ids'])->delete();

        if ($request->expectsJson()) {
            return response()->json(['deleted' => $deleted, 'total' => Wish::count()]);
        }

        return back()->with('success', $deleted . ' ucapan dihapus.');
    }
}
