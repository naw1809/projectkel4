@extends('layouts.backend')

@section('title', 'Tambah Mutasi Stok')

@section('header')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Tambah Mutasi Stok</h1>
        <div>
            <a href="{{ route('transactions.index') }}"
                class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                <i class="fas fa-arrow-left mr-2"></i> Kembali
            </a>
        </div>
    </div>
@endsection

@section('content')
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-6">
            <form action="{{ route('transactions.store') }}" method="POST">
                @csrf
                <div class="space-y-6">
                    <div>
                        <label for="obat_id" class="block text-sm font-medium text-gray-700 mb-1">Obat / Produk</label>
                        <select name="obat_id" id="obat_id" required
                            class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                            <option value="">Pilih Obat</option>
                            @foreach ($obatList as $obat)
                                <option value="{{ $obat->id }}" {{ old('obat_id') == $obat->id ? 'selected' : '' }}
                                    data-unit-symbol="{{ $obat->satuan->symbol ?? '' }}">
                                    {{ $obat->name }} ({{ $obat->code }})
                                </option>
                            @endforeach
                        </select>
                        @error('obat_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 mb-1">Jenis Mutasi</label>
                        <select name="type" id="type" required
                            class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                            <option value="">Pilih Jenis</option>
                            <option value="in" {{ old('type') == 'in' ? 'selected' : '' }}>Masuk (Tambah stok gudang)</option>
                            <option value="out" {{ old('type') == 'out' ? 'selected' : '' }}>Keluar (Kurangi stok gudang)</option>
                        </select>
                        @error('type')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="batch-section" style="{{ old('obat_id') ? '' : 'display: none;' }}">
                        <label for="batch_obat_id" class="block text-sm font-medium text-gray-700 mb-1">Batch Obat</label>
                        <select name="batch_obat_id" id="batch_obat_id" required
                            class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                            <option value="">Pilih Batch</option>
                        </select>
                        <p class="mt-1 text-xs text-gray-500" id="stock-info"></p>
                        @error('batch_obat_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="quantity" class="block text-sm font-medium text-gray-700 mb-1">Jumlah Mutasi</label>
                        <input type="number" name="quantity" id="quantity" required value="{{ old('quantity', 1) }}" min="1"
                            class="mt-1 focus:ring-primary-500 focus:border-primary-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md px-3 py-2 border">
                        @error('quantity')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-sm text-red-600 hidden" id="stock-error-message"></p>
                    </div>

                    <div>
                        <label for="date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Transaksi</label>
                        <input type="date" name="date" id="date" required value="{{ old('date', date('Y-m-d')) }}"
                            class="mt-1 focus:ring-primary-500 focus:border-primary-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md px-3 py-2 border">
                        @error('date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="note" class="block text-sm font-medium text-gray-700 mb-1">Catatan Tambahan</label>
                        <textarea name="note" id="note" rows="3" placeholder="Contoh: Stok masuk dari supplier / Retur barang rusak"
                            class="mt-1 focus:ring-primary-500 focus:border-primary-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md px-3 py-2 border">{{ old('note') }}</textarea>
                        @error('note')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" id="submit-button"
                            class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                            <i class="fas fa-save mr-2"></i> Catat Mutasi
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const obatSelect = document.getElementById('obat_id');
            const typeSelect = document.getElementById('type');
            const batchSelect = document.getElementById('batch_obat_id');
            const quantityInput = document.getElementById('quantity');
            const stockInfo = document.getElementById('stock-info');
            const batchSection = document.getElementById('batch-section');
            const stockErrorMessage = document.getElementById('stock-error-message');
            const submitButton = document.getElementById('submit-button');

            const allObat = {!! json_encode($obatList) !!};
            let currentUnitSymbol = '';

            function populateBatchDropdown() {
                const obatId = obatSelect.value;
                batchSelect.innerHTML = '<option value="">Pilih Batch</option>';
                stockInfo.innerText = '';
                
                if (obatId) {
                    const selectedObat = allObat.find(o => o.id == obatId);
                    currentUnitSymbol = selectedObat.satuan ? selectedObat.satuan.symbol : '';

                    if (selectedObat && selectedObat.batches && selectedObat.batches.length > 0) {
                        batchSection.style.display = 'block';
                        batchSelect.required = true;

                        selectedObat.batches.forEach(batch => {
                            const option = document.createElement('option');
                            option.value = batch.id;
                            option.innerText = `Batch: ${batch.batch_number} (Stok: ${batch.stock} ${currentUnitSymbol}) - Exp: ${batch.expiry_date}`;
                            option.setAttribute('data-stock', batch.stock);

                            if ('{{ old('batch_obat_id') }}' == batch.id) {
                                option.selected = true;
                            }
                            batchSelect.appendChild(option);
                        });
                    } else {
                        batchSection.style.display = 'none';
                        batchSelect.required = false;
                        stockInfo.innerText = 'Obat ini belum memiliki data batch stok.';
                    }
                } else {
                    batchSection.style.display = 'none';
                    batchSelect.required = false;
                }

                validateStock();
            }

            function validateStock() {
                const selectedBatchOption = batchSelect.options[batchSelect.selectedIndex];
                const type = typeSelect.value;
                const quantity = parseInt(quantityInput.value);
                
                stockErrorMessage.classList.add('hidden');
                submitButton.disabled = false;

                if (selectedBatchOption && selectedBatchOption.value !== '') {
                    const currentStock = parseInt(selectedBatchOption.getAttribute('data-stock'));
                    stockInfo.innerText = `Stok Batch saat ini: ${currentStock} ${currentUnitSymbol}`;

                    if (type === 'out') {
                        if (quantity > currentStock) {
                            stockErrorMessage.innerText = `Stok batch tidak mencukupi! Tersedia: ${currentStock} ${currentUnitSymbol}.`;
                            stockErrorMessage.classList.remove('hidden');
                            submitButton.disabled = true;
                        }
                    }
                } else if (obatSelect.value) {
                    const selectedObat = allObat.find(o => o.id == obatSelect.value);
                    if (selectedObat && selectedObat.batches && selectedObat.batches.length > 0) {
                        stockErrorMessage.innerText = `Harap pilih Batch Obat.`;
                        stockErrorMessage.classList.remove('hidden');
                        submitButton.disabled = true;
                    }
                }
            }

            obatSelect.addEventListener('change', populateBatchDropdown);
            typeSelect.addEventListener('change', validateStock);
            batchSelect.addEventListener('change', validateStock);
            quantityInput.addEventListener('input', validateStock);

            populateBatchDropdown();
        });
    </script>
@endsection
@endsection
