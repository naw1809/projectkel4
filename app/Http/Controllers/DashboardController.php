<?php

namespace App\Http\Controllers;

use App\Models\Obat;
use App\Models\PermintaanObat;
use App\Models\BatchObat;
use App\Models\StoreOrder;
use App\Models\StoreOrderItem;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\View\View;

/**
 * CONTROLLER DASHBOARD - SIAP
 * 
 * Menangani tampilan dashboard utama aplikasi farmasi.
 * Dashboard menampilkan ringkasan statistik penting untuk monitoring stok dan permintaan.
 */
class DashboardController extends Controller
{
    /**
     * FUNGSI INDEX: Menampilkan halaman dashboard dengan statistik farmasi
     * 
     * Dashboard menampilkan metrik utama:
     * 1. Total obat yang terdaftar
     * 2. Antrian permintaan obat yang pending
     * 3. Obat segera kadaluwarsa (EWS 30 hari)
     * 4. Obat sudah kadaluwarsa
     * 
     * @return View
     */
    public function index(): View
    {
        // METRIK 1: Hitung total semua obat yang terdaftar
        $totalItems = Obat::count();

        // METRIK 2: Hitung jumlah permintaan obat yang statusnya 'pending'
        $pendingRequests = PermintaanObat::where('status', 'pending')->count();

        // METRIK 3: Produk Segera Kadaluwarsa (EWS)
        // Menghitung batch obat yang akan kadaluwarsa dalam 30 hari ke depan
        $expiringSoonCount = BatchObat::where('expiry_date', '>', now())
            ->where('expiry_date', '<=', now()->addDays(30))
            ->count();

        // METRIK 4: Produk Sudah Kadaluwarsa
        $expiredCount = BatchObat::where('expiry_date', '<=', now())->count();

        // PENDAPATAN 30 HARI TERAKHIR (Pharmacare Side)
        $thirtyDaysAgo = Carbon::now()->subDays(30);
        
        $totalIncome = StoreOrder::whereIn('order_status', ['paid', 'processing', 'completed'])
            ->where('created_at', '>=', $thirtyDaysAgo)
            ->sum('grand_total');

        // TOP 5 OBAT TERLARIS (30 Hari Terakhir)
        $topItems = StoreOrderItem::selectRaw('obat_id, sum(quantity) as total_qty, sum(sub_total) as total_sales')
            ->whereHas('order', function($q) use ($thirtyDaysAgo) {
                $q->whereIn('order_status', ['paid', 'processing', 'completed'])
                  ->where('created_at', '>=', $thirtyDaysAgo);
            })
            ->with('obat')
            ->groupBy('obat_id')
            ->orderBy('total_qty', 'desc')
            ->take(5)
            ->get();

        // GRAFIK PENJUALAN HARIAN (30 Hari Terakhir)
        $dailySalesRaw = StoreOrder::selectRaw('DATE(created_at) as date, SUM(grand_total) as daily_total')
            ->whereIn('order_status', ['paid', 'processing', 'completed'])
            ->where('created_at', '>=', $thirtyDaysAgo)
            ->groupBy('date')
            ->pluck('daily_total', 'date');

        // Isi hari yang kosong dengan 0
        $dates = [];
        $salesData = [];
        $currentDate = $thirtyDaysAgo->copy();
        
        while ($currentDate <= now()) {
            $dateString = $currentDate->format('Y-m-d');
            $dates[] = $currentDate->format('d M');
            $salesData[] = $dailySalesRaw->get($dateString) ?? 0;
            $currentDate->addDay();
        }

        // 10 LOG TRANSAKSI TERAKHIR (Store Orders)
        $latestStoreTransactions = StoreOrder::with(['user', 'address'])
            ->latest()
            ->take(10)
            ->get();

        // Kirim semua metrik ke view dashboard
        return view('backend.dashboard', compact(
            'totalItems', 'pendingRequests', 'expiringSoonCount', 'expiredCount',
            'totalIncome', 'topItems', 'dates', 'salesData', 'latestStoreTransactions'
        ));
    }
}