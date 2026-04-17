<?php

namespace App\Http\Controllers;

use App\Models\Obat;
use App\Models\BatchObat;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * CONTROLLER TRANSAKSI (MUTASI) - SIAP
 * 
 * Menangani semua operasi transaksi obat (masuk dan keluar) di apotek.
 */
class TransactionController extends Controller
{
    /**
     * FUNGSI INDEX: Menampilkan daftar riwayat mutasi stok
     * 
     * @return View
     */
    public function index(): View
    {
        $transactions = Transaction::with(['obat', 'user', 'batchObat'])->latest()->paginate(10);
        return view('backend.transactions.index', compact('transactions'));
    }

    /**
     * FUNGSI CREATE: Menampilkan form mutasi stok baru
     * 
     * @return View
     */
    public function create(): View
    {
        // EAGER LOADING: Muat data obat beserta satuan dan batches
        $obatList = Obat::with('satuan', 'batches')->get();

        return view('backend.transactions.create', compact('obatList'));
    }

    /**
     * FUNGSI STORE: Menyimpan mutasi stok baru
     * 
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        // VALIDASI INPUT
        $request->validate([
            'obat_id'      => 'required|exists:obat,id',
            'batch_obat_id' => 'required|exists:batch_obat,id',
            'type'         => 'required|in:in,out',
            'quantity'     => 'required|integer|min:1',
            'date'         => 'required|date',
            'note'         => 'nullable|string',
        ]);

        $batch = BatchObat::findOrFail($request->batch_obat_id);
        $obat  = $batch->obat;

        // VALIDASI STOK: Jika mutasi KELUAR
        if ($request->type === 'out' && $batch->stock < $request->quantity) {
            return back()
                ->withInput()
                ->with('error', 'Stok batch ' . $batch->batch_number . ' tidak mencukupi (Sisa: ' . $batch->stock . ')');
        }

        // SIMPAN TRANSAKSI
        Transaction::create([
            'obat_id'      => $request->obat_id,
            'batch_obat_id' => $request->batch_obat_id,
            'user_id'      => auth()->id(),
            'type'         => $request->type,
            'quantity'     => $request->quantity,
            'date'         => $request->date,
            'note'         => $request->note,
        ]);

        // UPDATE STOK (Batch & Total)
        if ($request->type === 'in') {
            $batch->increment('stock', $request->quantity);
            $obat->increment('stock', $request->quantity);
        } else {
            $batch->decrement('stock', $request->quantity);
            $obat->decrement('stock', $request->quantity);
        }

        // Clear Store Cache
        for ($i = 1; $i <= 5; $i++) {
            Cache::forget('store_catalog_page_' . $i);
        }
        Cache::forget('store_item_' . $obat->id);

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Mutasi stok berhasil dicatat.');
    }
}