<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CONTROLLER KATEGORI (SIAP)
 * 
 * Menangani operasi CRUD untuk kategori obat.
 */
class KategoriController extends Controller
{
    public function index(): View
    {
        $kategoriList = Kategori::all();
        return view('backend.kategori.index', compact('kategoriList'));
    }

    public function create(): View
    {
        return view('backend.kategori.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:kategori',
            'description' => 'nullable|string',
        ]);

        Kategori::create($request->all());

        return redirect()
            ->route('kategori.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Kategori $kategori): View
    {
        return view('backend.kategori.edit', compact('kategori'));
    }

    public function update(Request $request, Kategori $kategori): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:kategori,name,' . $kategori->id,
            'description' => 'nullable|string',
        ]);

        $kategori->update($request->all());

        return redirect()
            ->route('kategori.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        if ($kategori->obat()->count() > 0) {
            return back()->with('error', 'Kategori tidak bisa dihapus karena masih memiliki obat terkait.');
        }

        $kategori->delete();

        return redirect()
            ->route('kategori.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }
}
