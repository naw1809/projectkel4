<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Obat;
use App\Models\Kategori;
use App\Models\Satuan;
use Illuminate\Support\Facades\Cache;

/**
 * CONTROLLER STORE - SIAP
 * 
 * Menangani tampilan etalase obat/produk untuk pelanggan (Pharmacare).
 * Dilengkapi dengan fitur caching untuk performa tinggi.
 */
class StoreController extends Controller
{
    /**
     * Display a listing of the items for the store front.
     * Optimized with Pagination & Caching for professional performance.
     */
    public function index()
    {
        // Cache data katalog selama 15 menit agar respon menu antar-halaman kilat
        $items = Cache::remember('store_catalog_page_' . request('page', 1), 900, function() {
            return Obat::with(['kategori:id,name', 'satuan:id,name'])
                ->select('id', 'name', 'price', 'satuan_id', 'image_path', 'requires_prescription', 'kategori_id', 'stock', 'code')
                ->latest()
                ->paginate(20);
        });

        if (request()->ajax()) {
            return view('frontend.store.partials.product-grid', compact('items'))->render();
        }

        // Fetch all curated wellness articles for the homepage highlight
        $wellnessArticles = Cache::remember('store_wellness_highlights_v2', 3600, function() {
            return \App\Models\HealthArticle::where('is_active', true)->latest()->get();
        });

        return view('frontend.store.index', compact('items', 'wellnessArticles'));
    }

    /**
     * Display the specified item details.
     */
    public function show($id)
    {
        $item = Cache::remember('store_item_' . $id, 3600, function() use ($id) {
            return Obat::with(['kategori:id,name', 'satuan:id,name', 'batches'])
                ->select('id', 'name', 'price', 'description', 'satuan_id', 'image_path', 'requires_prescription', 'kategori_id', 'stock', 'code')
                ->findOrFail($id);
        });
        
        return view('frontend.store.show', compact('item'));
    }

    /**
     * Get Item Data for Quick View Modal
     */
    public function quickView($id)
    {
        $item = Obat::with(['kategori', 'satuan'])->findOrFail($id);
        
        return response()->json([
            'id' => $item->id,
            'code' => $item->code,
            'name' => $item->name,
            'price' => $item->price,
            'description' => $item->description ?? 'Tidak ada deskripsi produk.',
            'category' => $item->kategori->name ?? 'Uncategorized',
            'unit' => $item->satuan->name ?? 'Kemasan',
            'image_url' => $item->image_path ? asset($item->image_path) : null,
            'requires_prescription' => $item->requires_prescription,
            'stock' => $item->stock,
        ]);
    }

    /**
     * AJAX Search for Autocomplete
     */
    public function searchAjax(Request $request)
    {
        $query = $request->get('q');
        
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $items = Obat::where('name', 'LIKE', "%{$query}%")
            ->orWhere('code', 'LIKE', "%{$query}%")
            ->select('id', 'name', 'price', 'image_path', 'code', 'requires_prescription')

            ->limit(10)
            ->get();

        return response()->json($items);
    }
}
