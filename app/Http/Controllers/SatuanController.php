<?php

namespace App\Http\Controllers;

use App\Models\Satuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CONTROLLER SATUAN (SIAP)
 * 
 * Menangani operasi CRUD untuk satuan obat.
 */
class SatuanController extends Controller
{
    public function index(): View
    {
        $satuanList = Satuan::all();
        return view('backend.satuan.index', compact('satuanList'));
    }

    public function create(): View
    {
        return view('backend.satuan.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:satuan',
            'symbol' => 'required|string|max:10|unique:satuan',
        ]);

        Satuan::create($request->all());

        return redirect()
            ->route('satuan.index')
            ->with('success', 'Satuan berhasil ditambahkan.');
    }

    public function edit(Satuan $satuan): View
    {
        return view('backend.satuan.edit', compact('satuan'));
    }

    public function update(Request $request, Satuan $satuan): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:satuan,name,' . $satuan->id,
            'symbol' => 'required|string|max:10|unique:satuan,symbol,' . $satuan->id,
        ]);

        $satuan->update($request->all());

        return redirect()
            ->route('satuan.index')
            ->with('success', 'Satuan berhasil diperbarui.');
    }

    public function destroy(Satuan $satuan): RedirectResponse
    {
        if ($satuan->obat()->count() > 0) {
            return back()->with('error', 'Satuan tidak bisa dihapus karena masih memiliki obat terkait.');
        }

        $satuan->delete();

        return redirect()
            ->route('satuan.index')
            ->with('success', 'Satuan berhasil dihapus.');
    }
}
