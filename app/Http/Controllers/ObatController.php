<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Obat;
use App\Models\BatchObat;
use App\Models\Satuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * CONTROLLER OBAT (SIAP)
 * 
 * Menangani operasi CRUD untuk obat-obatan dan alat kesehatan.
 */
class ObatController extends Controller
{
    /**
     * FUNGSI INDEX: Menampilkan daftar semua obat dengan fitur pencarian
     * 
     * @param Request $request - Request yang mungkin berisi parameter search
     * @return View
     */
    public function index(Request $request): View
    {
        // EAGER LOADING: Muat relasi kategori, satuan, dan batches sekaligus
        $query = Obat::with(['kategori', 'satuan', 'batches']);

        // FITUR PENCARIAN
        if ($request->has('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                    ->orWhere('code', 'like', "%$search%")
                    ->orWhere('generic_name', 'like', "%$search%")
                    ->orWhere('manufacturer', 'like', "%$search%");
            })
                ->orWhereHas('kategori', function ($q) use ($search) {
                    $q->where('name', 'like', "%$search%");
                });
        }

        $obatList = $query->paginate(10);

        return view('backend.obat.index', compact('obatList'));
    }

    /**
     * FUNGSI CREATE: Menampilkan form untuk membuat obat baru
     * 
     * @return View
     */
    public function create(): View
    {
        $kategoriList = Kategori::all();
        $satuanList = Satuan::all();

        return view('backend.obat.create', compact('kategoriList', 'satuanList'));
    }

    /**
     * FUNGSI STORE: Menyimpan obat baru beserta batch-nya
     * 
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:obat',
            'name' => 'required|string|max:255',
            'generic_name' => 'nullable|string|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'kategori_id' => 'required|exists:kategori,id',
            'satuan_id' => 'required|exists:satuan,id',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'batch_numbers' => 'nullable|array',
            'batch_numbers.*' => 'required|string',
            'expiry_dates' => 'nullable|array',
            'expiry_dates.*' => 'required|date',
            'stocks' => 'nullable|array',
            'stocks.*' => 'required|integer|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $totalStock = 0;
            $batchSummary = null;

            if ($request->has('batch_numbers') && is_array($request->batch_numbers)) {
                $totalStock = array_sum($request->stocks ?? []);
                $batchSummary = implode(', ', $request->batch_numbers);
            }

            $obat = Obat::create([
                'code' => $request->code,
                'name' => $request->name,
                'generic_name' => $request->generic_name,
                'manufacturer' => $request->manufacturer,
                'kategori_id' => $request->kategori_id,
                'satuan_id' => $request->satuan_id,
                'price' => $request->price,
                'description' => $request->description,
                'stock' => $totalStock,
                'size' => $batchSummary,
            ]);

            if ($request->has('batch_numbers')) {
                foreach ($request->batch_numbers as $index => $batchNum) {
                    if (!empty($batchNum)) {
                        BatchObat::create([
                            'obat_id' => $obat->id,
                            'batch_number' => $batchNum,
                            'expiry_date' => $request->expiry_dates[$index],
                            'stock' => $request->stocks[$index] ?? 0,
                        ]);
                    }
                }
            }
        });

        // Clear Store Cache
        for ($i = 1; $i <= 5; $i++) {
            Cache::forget('store_catalog_page_' . $i);
        }

        return redirect()
            ->route('obat.index')
            ->with('success', 'Obat berhasil ditambahkan.');
    }

    /**
     * FUNGSI SHOW: Menampilkan detail obat
     * 
     * @param Obat $obat
     * @return View
     */
    public function show(Obat $obat): View
    {
        $obat->load('batches');
        return view('backend.obat.show', compact('obat'));
    }

    /**
     * FUNGSI EDIT: Menampilkan form edit
     * 
     * @param Obat $obat
     * @return View
     */
    public function edit(Obat $obat): View
    {
        $kategoriList = Kategori::all();
        $satuanList = Satuan::all();
        $obat->load('batches');

        return view('backend.obat.edit', compact('obat', 'kategoriList', 'satuanList'));
    }

    /**
     * FUNGSI UPDATE: Memperbarui data obat
     * 
     * @param Request $request
     * @param Obat $obat
     * @return RedirectResponse
     */
    public function update(Request $request, Obat $obat): RedirectResponse
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:obat,code,' . $obat->id,
            'name' => 'required|string|max:255',
            'generic_name' => 'nullable|string|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'kategori_id' => 'required|exists:kategori,id',
            'satuan_id' => 'required|exists:satuan,id',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'batch_numbers' => 'nullable|array',
            'expiry_dates' => 'nullable|array',
            'stocks' => 'nullable|array',
        ]);

        DB::transaction(function () use ($request, $obat) {
            $totalStock = 0;
            $batchSummary = null;

            if ($request->has('batch_numbers') && is_array($request->batch_numbers)) {
                $totalStock = array_sum($request->stocks ?? []);
                $batchSummary = implode(', ', $request->batch_numbers);
            }

            $obat->update([
                'code' => $request->code,
                'name' => $request->name,
                'generic_name' => $request->generic_name,
                'manufacturer' => $request->manufacturer,
                'kategori_id' => $request->kategori_id,
                'satuan_id' => $request->satuan_id,
                'price' => $request->price,
                'description' => $request->description,
                'stock' => $totalStock,
                'size' => $batchSummary,
            ]);

            $obat->batches()->delete();

            if ($request->has('batch_numbers')) {
                foreach ($request->batch_numbers as $index => $batchNum) {
                    if (!empty($batchNum)) {
                        BatchObat::create([
                            'obat_id' => $obat->id,
                            'batch_number' => $batchNum,
                            'expiry_date' => $request->expiry_dates[$index],
                            'stock' => $request->stocks[$index] ?? 0,
                        ]);
                    }
                }
            }
        });

        // Clear Store Cache
        for ($i = 1; $i <= 5; $i++) {
            Cache::forget('store_catalog_page_' . $i);
        }
        Cache::forget('store_item_' . $obat->id);

        return redirect()
            ->route('obat.index')
            ->with('success', 'Obat berhasil diperbarui.');
    }

    /**
     * FUNGSI DESTROY: Menghapus obat
     * 
     * @param Obat $obat
     * @return RedirectResponse
     */
    public function destroy(Obat $obat): RedirectResponse
    {
        $obat->delete();

        for ($i = 1; $i <= 5; $i++) {
            Cache::forget('store_catalog_page_' . $i);
        }
        Cache::forget('store_item_' . $obat->id);

        return redirect()
            ->route('obat.index')
            ->with('success', 'Obat berhasil dihapus.');
    }
}
