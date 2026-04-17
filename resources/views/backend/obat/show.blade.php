@extends('layouts.backend')

@section('title', 'Detail Obat')

@section('header')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Detail Obat</h1>
        <div>
            <a href="{{ route('obat.index') }}"
                class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                <i class="fas fa-arrow-left mr-2"></i> Kembali
            </a>
        </div>
    </div>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Informasi Utama -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 bg-gray-50/50">
                    <h3 class="text-lg font-bold text-gray-900">Informasi Dasar</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Nama Obat</label>
                            <p class="mt-1 text-base font-black text-gray-900">{{ $obat->name }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Kode Obat</label>
                            <p class="mt-1 text-base font-mono font-bold text-primary-600">{{ $obat->code }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Nama Generik</label>
                            <p class="mt-1 text-sm text-gray-700">{{ $obat->generic_name ?? '-' }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Produsen / Pabrik</label>
                            <p class="mt-1 text-sm text-gray-700">{{ $obat->manufacturer ?? '-' }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Kategori</label>
                            <p class="mt-1">
                                <span class="px-2 py-1 text-xs font-bold rounded-md bg-primary-100 text-primary-700">
                                    {{ $obat->kategori->name ?? 'Uncategorized' }}
                                </span>
                            </p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Status Stok</label>
                            <p class="mt-1 text-base font-black {{ $obat->stock <= 5 ? 'text-red-600' : 'text-emerald-600' }}">
                                {{ $obat->stock }} {{ $obat->satuan->symbol ?? 'unit' }}
                            </p>
                        </div>
                    </div>
                    <div class="mt-6">
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Deskripsi / Indikasi</label>
                        <div class="mt-2 text-sm text-gray-600 leading-relaxed bg-gray-50 p-4 rounded-xl border border-gray-100 italic">
                            {{ $obat->description ?? 'Tidak ada deskripsi tambahan.' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Daftar Batch -->
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 bg-gray-50/50 flex justify-between items-center">
                    <h3 class="text-lg font-bold text-gray-900">Daftar Batch & Kadaluwarsa</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead class="bg-gray-50/80">
                            <tr>
                                <th class="px-6 py-3 text-left font-bold text-gray-400 uppercase tracking-widest text-[10px]">Nomor Batch</th>
                                <th class="px-6 py-3 text-left font-bold text-gray-400 uppercase tracking-widest text-[10px]">Kadaluwarsa</th>
                                <th class="px-6 py-3 text-left font-bold text-gray-400 uppercase tracking-widest text-[10px]">Sisa Stok</th>
                                <th class="px-6 py-3 text-left font-bold text-gray-400 uppercase tracking-widest text-[10px]">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @forelse($obat->batches as $batch)
                                @php
                                    $isExpired = $batch->expiry_date < date('Y-m-d');
                                    $isSoon = !$isExpired && $batch->expiry_date < date('Y-m-d', strtotime('+30 days'));
                                @endphp
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="px-6 py-4 font-mono font-bold text-gray-900">{{ $batch->batch_number }}</td>
                                    <td class="px-6 py-4">
                                        {{ \Carbon\Carbon::parse($batch->expiry_date)->format('d M Y') }}
                                    </td>
                                    <td class="px-6 py-4 font-bold text-gray-700">{{ $batch->stock }}</td>
                                    <td class="px-6 py-4">
                                        @if($isExpired)
                                            <span class="px-2 py-1 text-[10px] font-black uppercase rounded bg-red-100 text-red-700">Expired</span>
                                        @elseif($isSoon)
                                            <span class="px-2 py-1 text-[10px] font-black uppercase rounded bg-orange-100 text-orange-700">Near Expired</span>
                                        @else
                                            <span class="px-2 py-1 text-[10px] font-black uppercase rounded bg-emerald-100 text-emerald-700">Aman</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-8 text-center text-gray-400 italic">Belum ada data batch untuk obat ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Sidebar Aksi -->
        <div class="space-y-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-sm font-black text-gray-900 uppercase tracking-widest mb-4">Aksi Cepat</h3>
                <div class="flex flex-col gap-3">
                    <a href="{{ route('obat.edit', $obat->id) }}"
                        class="inline-flex items-center justify-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 transition-all">
                        <i class="fas fa-edit mr-2"></i> Edit Data Obat
                    </a>
                    <form action="{{ route('obat.destroy', $obat->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus obat ini? Tindakan ini tidak dapat dibatalkan.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="w-full inline-flex items-center justify-center px-4 py-2 border border-red-200 rounded-lg shadow-sm text-sm font-bold text-red-600 bg-red-50 hover:bg-red-100 transition-all">
                            <i class="fas fa-trash-alt mr-2"></i> Hapus Obat
                        </button>
                    </form>
                </div>
            </div>

            <div class="bg-primary-600 rounded-lg shadow-lg p-6 text-white overflow-hidden relative">
                <i class="fas fa-prescription-bottle-alt absolute -right-4 -bottom-4 text-7xl opacity-10"></i>
                <h3 class="font-black text-xs uppercase tracking-widest mb-2 opacity-80">Catatan Inventaris</h3>
                <p class="text-sm leading-relaxed font-bold">Pastikan untuk selalu mengecek nomor batch dan tanggal kadaluwarsa saat melakukan mutasi stok.</p>
            </div>
        </div>
    </div>
@endsection
