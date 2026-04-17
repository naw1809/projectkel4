<?php

namespace App\Http\Controllers;

use App\Models\Obat;
use App\Models\PermintaanObat;
use App\Models\BatchObat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PermintaanObatController extends Controller
{
    public function index(Request $request)
    {
        $query = PermintaanObat::with(['obat', 'user', 'processedBy']);

        if (auth()->user()->isStaff()) {
            $query->where('user_id', auth()->id());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $permintaanList = $query->latest()->paginate(10);
        return view('backend.permintaan-obat.index', compact('permintaanList'));
    }

    public function create()
    {
        $obatList = Obat::all();
        return view('backend.permintaan-obat.create', compact('obatList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'obat_id'      => 'required|exists:obat,id',
            'quantity'     => 'required|integer|min:1',
            'reason'       => 'required|string',
            'batch_obat_id' => 'nullable|exists:batch_obat,id',
        ]);

        $obat   = Obat::findOrFail($request->obat_id);
        $batchId = $request->filled('batch_obat_id') ? $request->batch_obat_id : null;

        // Validasi stok sesuai batch yang dipilih
        if ($batchId) {
            $batch = $obat->batches()->findOrFail($batchId);

            if ($request->quantity > $batch->stock) {
                return back()->withInput()->with('error', "Stok batch {$batch->batch_number} tidak cukup (Sisa: {$batch->stock})");
            }
        } else {
            if ($request->quantity > $obat->stock) {
                return back()->withInput()->with('error', 'Jumlah permintaan melebihi stok tersedia.');
            }
        }

        PermintaanObat::create([
            'obat_id'      => $request->obat_id,
            'user_id'      => auth()->id(),
            'batch_obat_id' => $batchId,
            'quantity'     => $request->quantity,
            'reason'       => $request->reason,
            'status'       => 'pending',
        ]);

        return redirect()->route('permintaan-obat.index')->with('success', 'Permintaan berhasil dikirim.');
    }

    /**
     * FUNGSI APPROVE: Menyetujui permintaan obat dari staff
     * 
     * @param PermintaanObat $permintaan
     * @return RedirectResponse
     */
    public function approve(PermintaanObat $permintaan)
    {
        if ($permintaan->status !== 'pending') {
            return back()->with('error', 'Permintaan ini sudah diproses sebelumnya.');
        }

        $obat = $permintaan->obat;

        // VALIDASI Stok
        if ($permintaan->batch_obat_id) {
            $batch = BatchObat::find($permintaan->batch_obat_id);
            if (!$batch || $batch->stock < $permintaan->quantity) {
                return back()->with('error', 'Stok batch ini sudah habis atau tidak mencukupi.');
            }
        } else {
            if ($obat->stock < $permintaan->quantity) {
                return back()->with('error', 'Stok total tidak mencukupi.');
            }
        }

        DB::transaction(function () use ($permintaan, $obat) {
            // Update status
            $permintaan->update([
                'status' => 'approved',
                'processed_by' => auth()->id(),
                'processed_at' => now(),
            ]);

            // Buat transaksi keluar otomatis
            $batchNote = $permintaan->batchObat ? " (Batch: {$permintaan->batchObat->batch_number})" : '';
            $obat->transaksi()->create([
                'user_id'      => $permintaan->user_id,
                'batch_obat_id' => $permintaan->batch_obat_id,
                'type'         => 'out',
                'quantity'     => $permintaan->quantity,
                'date'         => now(),
                'note'         => 'Disetujui permintaan #' . $permintaan->id . $batchNote,
            ]);

            // Kurangi stok batch
            if ($permintaan->batch_obat_id) {
                $batch = BatchObat::find($permintaan->batch_obat_id);
                if ($batch) {
                    $batch->decrement('stock', $permintaan->quantity);
                }
            }

            // Kurangi stok total
            $obat->decrement('stock', $permintaan->quantity);
        });

        return redirect()->route('permintaan-obat.index')->with('success', 'Permintaan disetujui & stok berhasil dikurangi.');
    }

    /**
     * FUNGSI SHOW: Menampilkan detail permintaan obat
     * 
     * @param PermintaanObat $permintaan
     * @return View
     */
    public function show(PermintaanObat $permintaan)
    {
        if (auth()->user()->isStaff() && $permintaan->user_id != auth()->id()) {
            abort(403);
        }

        return view('backend.permintaan-obat.show', compact('permintaan'));
    }

    /**
     * FUNGSI REJECT: Menolak permintaan obat dari staff
     * 
     * @param Request $request
     * @param PermintaanObat $permintaan
     * @return RedirectResponse
     */
    public function reject(Request $request, PermintaanObat $permintaan)
    {
        $request->validate([
            'rejection_reason' => 'required|string',
        ]);

        if ($permintaan->status !== 'pending') {
            return back()->with('error', 'Permintaan ini sudah diproses sebelumnya.');
        }

        $permintaan->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'processed_by' => auth()->id(),
            'processed_at' => now(),
        ]);

        return redirect()->route('permintaan-obat.index')->with('success', 'Permintaan berhasil ditolak.');
    }
}
