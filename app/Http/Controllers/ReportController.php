<?php

namespace App\Http\Controllers;

use App\Models\Obat;
use App\Models\PermintaanObat;
use App\Models\Transaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * CONTROLLER LAPORAN (REPORT) - SIAP
 * 
 * Menangani pembuatan dan download laporan farmasi dalam format PDF.
 */
class ReportController extends Controller
{
    // ========================================================================
    // LAPORAN STOK OBAT
    // ========================================================================

    /**
     * FUNGSI STOCK REPORT: Menampilkan halaman laporan stok obat
     * 
     * @return View
     */
    public function stockReport(): View
    {
        // Ambil semua obat dengan relasi kategori dan satuan
        $obatList = Obat::with(['kategori', 'satuan'])->get();

        return view('backend.reports.stock', compact('obatList'));
    }

    /**
     * FUNGSI DOWNLOAD STOCK REPORT: Generate PDF laporan stok
     * 
     * @return Response
     */
    public function downloadStockReport(): Response
    {
        $obatList = Obat::with(['kategori', 'satuan'])->get();

        $pdf = Pdf::loadView('reports.pdf.stock', compact('obatList'));

        return $pdf->download('laporan-stok-obat.pdf');
    }

    // ========================================================================
    // LAPORAN TRANSAKSI (MUTASI)
    // ========================================================================

    /**
     * FUNGSI TRANSACTION REPORT: Menampilkan laporan mutasi stok
     * 
     * @param Request $request
     * @return View
     */
    public function transactionReport(Request $request): View
    {
        $transactions = Transaction::with(['obat', 'user'])
            ->when($request->date_from, function ($query) use ($request) {
                $query->where('date', '>=', $request->date_from);
            })
            ->when($request->date_to, function ($query) use ($request) {
                $query->where('date', '<=', $request->date_to);
            })
            ->latest()
            ->paginate(10);

        return view('backend.reports.transaction', compact('transactions'));
    }

    /**
     * FUNGSI DOWNLOAD TRANSACTION REPORT: Generate PDF laporan transaksi
     * 
     * @param Request $request
     * @return Response
     */
    public function downloadTransactionReport(Request $request): Response
    {
        $transactions = Transaction::with(['obat', 'user'])
            ->when($request->date_from, function ($query) use ($request) {
                $query->where('date', '>=', $request->date_from);
            })
            ->when($request->date_to, function ($query) use ($request) {
                $query->where('date', '<=', $request->date_to);
            })
            ->latest()
            ->get();

        $pdf = Pdf::loadView('reports.pdf.transaction', compact('transactions'));

        return $pdf->download('laporan-transaksi-obat.pdf');
    }

    // ========================================================================
    // LAPORAN PERMINTAAN OBAT
    // ========================================================================

    /**
     * FUNGSI REQUEST REPORT: Menampilkan laporan permintaan obat
     * 
     * @param Request $request
     * @return View
     */
    public function requestReport(Request $request): View
    {
        $requests = PermintaanObat::with(['obat', 'user', 'processedBy'])
            ->when($request->status, function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->when($request->date_from, function ($query) use ($request) {
                $query->where('created_at', '>=', $request->date_from);
            })
            ->when($request->date_to, function ($query) use ($request) {
                $query->where('created_at', '<=', $request->date_to);
            })
            ->latest()
            ->paginate(10);

        return view('backend.reports.request', compact('requests'));
    }

    /**
     * FUNGSI DOWNLOAD REQUEST REPORT: Generate PDF laporan permintaan
     * 
     * @param Request $request
     * @return Response
     */
    public function downloadRequestReport(Request $request): Response
    {
        $requests = PermintaanObat::with(['obat', 'user', 'processedBy'])
            ->when($request->status, function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->when($request->date_from, function ($query) use ($request) {
                $query->where('created_at', '>=', $request->date_from);
            })
            ->when($request->date_to, function ($query) use ($request) {
                $query->where('created_at', '<=', $request->date_to);
            })
            ->latest()
            ->get();

        $pdf = Pdf::loadView('reports.pdf.request', compact('requests'));

        return $pdf->download('laporan-permintaan-obat.pdf');
    }
}