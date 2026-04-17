@extends('layouts.backend')

@section('title', 'Detail Permintaan Obat')

@section('header')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Detail Permintaan Obat</h1>
        <div>
            <a href="{{ route('permintaan-obat.index') }}"
                class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                <i class="fas fa-arrow-left mr-2"></i> Kembali
            </a>
        </div>
    </div>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-6">
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Informasi Permintaan</h3>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-500">Obat</label>
                        <p class="mt-1 text-sm text-gray-900 font-semibold">{{ $permintaan->obat->name }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-500">No. Batch / Kadaluwarsa</label>
                        <p class="mt-1 text-sm text-gray-900">
                            @if($permintaan->batchObat)
                                <span class="inline-flex items-center gap-1 bg-teal-100 text-teal-800 text-xs font-semibold px-2.5 py-0.5 rounded">
                                    <i class="fas fa-box-open"></i>
                                    {{ $permintaan->batchObat->batch_number }}
                                    @if($permintaan->batchObat->expiry_date)
                                        &mdash; Exp: {{ \Carbon\Carbon::parse($permintaan->batchObat->expiry_date)->format('d M Y') }}
                                    @endif
                                </span>
                            @else
                                <span class="text-gray-500">-</span>
                            @endif
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500">Jumlah</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $permintaan->quantity }} {{ $permintaan->obat->unit->symbol }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-500">Status</label>
                        <div class="mt-1">
                            @if ($permintaan->status === 'pending')
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                            @elseif($permintaan->status === 'approved')
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Disetujui</span>
                            @else
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Ditolak</span>
                            @endif
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500">Peminta</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $permintaan->user->name }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-500">Tanggal Permintaan</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $permintaan->created_at->format('d M Y, H:i') }}</p>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-500">Alasan Permintaan</label>
                    <div class="mt-1 p-3 bg-gray-50 rounded-md text-sm text-gray-900">
                        {{ $permintaan->reason }}
                    </div>
                </div>

                @if($permintaan->status === 'rejected' && $permintaan->rejection_reason)
                    <div class="mt-4">
                        <label class="block text-sm font-medium text-red-500">Alasan Penolakan</label>
                        <div class="mt-1 p-3 bg-red-50 rounded-md text-sm text-red-900">
                            {{ $permintaan->rejection_reason }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
        
        @if (auth()->user()->isAdmin() && $permintaan->status === 'pending')
            <div class="flex gap-4">
                <form action="{{ route('permintaan-obat.approve', $permintaan->id) }}" method="POST">
                    @csrf
                    <button type="submit" onclick="return confirm('Apakah Anda yakin ingin menyetujui permintaan ini? Stok akan otomatis dikurangi.')"
                        class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700">
                        <i class="fas fa-check mr-2"></i> Setujui Permintaan
                    </button>
                </form>

                <button type="button" onclick="document.getElementById('reject-form-container').classList.toggle('hidden')"
                    class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700">
                    <i class="fas fa-times mr-2"></i> Tolak Permintaan
                </button>
            </div>

            <div id="reject-form-container" class="hidden bg-white rounded-lg shadow-md p-6">
                <form action="{{ route('permintaan-obat.reject', $permintaan->id) }}" method="POST">
                    @csrf
                    <div>
                        <label for="rejection_reason" class="block text-sm font-medium text-gray-700">Alasan Penolakan</label>
                        <textarea name="rejection_reason" id="rejection_reason" rows="3" required
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm"></textarea>
                    </div>
                    <div class="mt-4 flex justify-end">
                        <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700">
                            Konfirmasi Penolakan
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
@endsection
