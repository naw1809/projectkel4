@extends('layouts.backend')

@section('title', 'Buat Permintaan Barang Baru')

@section('header')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Buat Permintaan Barang Baru</h1>
        <div>
            <a href="{{ route('permintaan-obat.index') }}"
                class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                <i class="fas fa-arrow-left mr-2"></i> Kembali
            </a>
        </div>
    </div>
@endsection

@section('content')
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-6">
            <form action="{{ route('permintaan-obat.store') }}" method="POST">
                @csrf
                <div class="space-y-6">
                    {{-- Pilih Obat --}}
                    <div>
                        <label for="obat_id" class="block text-sm font-medium text-gray-700 mb-1">Obat</label>
                        <select name="obat_id" id="obat_id" required
                            class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                            <option value="">Pilih Obat</option>
                            @foreach ($obatList as $obat)
                                <option value="{{ $obat->id }}" 
                                    data-total-stock="{{ $obat->stock }}"
                                    data-has-batches="{{ $obat->batches->count() > 0 }}"
                                    data-batches='@json($obat->batches)'
                                    {{ old('obat_id') == $obat->id ? 'selected' : '' }}>
                                    {{ $obat->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('obat_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Pilih Batch Obat (Dinamis) --}}
                    <div id="batch-container" class="hidden">
                        <label for="batch_obat_id" class="block text-sm font-medium text-gray-700 mb-1">Batch Obat</label>
                        <select name="batch_obat_id" id="batch_obat_id"
                            class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:text-sm">
                            <option value="">Pilih Batch</option>
                            {{-- Option diisi via JS --}}
                        </select>
                        @error('batch_obat_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Jumlah --}}
                    <div>
                        <label for="quantity" class="block text-sm font-medium text-gray-700 mb-1">Jumlah</label>
                        <input type="number" name="quantity" id="quantity" required value="{{ old('quantity', 1) }}"
                            min="1"
                            class="mt-1 focus:ring-primary-500 focus:border-primary-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md px-3 py-2 border">
                        @error('quantity')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        
                        {{-- Info Stok --}}
                        <p class="mt-2 text-sm text-gray-500">
                            Stok tersedia: <span id="available-stock" class="font-bold text-gray-800">0</span>
                        </p>
                    </div>

                    <div>
                        <label for="reason" class="block text-sm font-medium text-gray-700 mb-1">Alasan Permintaan</label>
                        <textarea name="reason" id="reason" rows="3" required
                            class="mt-1 focus:ring-primary-500 focus:border-primary-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md px-3 py-2 border">{{ old('reason') }}</textarea>
                        @error('reason')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" id="submit-btn"
                            class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                            <i class="fas fa-paper-plane mr-2"></i> Kirim Permintaan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const obatSelect     = document.getElementById('obat_id');
            const batchSelect    = document.getElementById('batch_obat_id');
            const batchContainer = document.getElementById('batch-container');
            const quantityInput  = document.getElementById('quantity');
            const stockDisplay   = document.getElementById('available-stock');
            const submitBtn      = document.getElementById('submit-btn');

            let currentMaxStock = 0;

            // Reset saat halaman dimuat
            handleObatChange();

            // Event Listeners
            obatSelect.addEventListener('change', handleObatChange);
            batchSelect.addEventListener('change', handleBatchChange);
            quantityInput.addEventListener('input', validateQuantity);

            function handleObatChange() {
                const selectedOption = obatSelect.options[obatSelect.selectedIndex];

                // Reset Batch Dropdown
                batchSelect.innerHTML = '<option value="">Pilih Batch</option>';
                batchContainer.classList.add('hidden');
                batchSelect.removeAttribute('required');
                currentMaxStock = 0;
                stockDisplay.innerText = '0';

                if (selectedOption && selectedOption.value) {
                    const hasBatches = selectedOption.getAttribute('data-has-batches') == '1';

                    if (hasBatches) {
                        // Jika obat punya batch — tampilkan dropdown batch
                        batchContainer.classList.remove('hidden');
                        batchSelect.setAttribute('required', 'required');

                        const batches = JSON.parse(selectedOption.getAttribute('data-batches'));
                        batches.forEach(batch => {
                            const opt      = document.createElement('option');
                            const expiry   = batch.expiry_date ? ` | Exp: ${batch.expiry_date}` : '';
                            opt.value      = batch.id;
                            opt.text       = `${batch.batch_number}${expiry} | Stok: ${batch.stock}`;
                            opt.setAttribute('data-stock', batch.stock);
                            batchSelect.appendChild(opt);
                        });

                        stockDisplay.innerText = '— (Pilih Batch)';
                    } else {
                        // Obat tanpa batch — pakai stok total
                        currentMaxStock = parseInt(selectedOption.getAttribute('data-total-stock'));
                        stockDisplay.innerText = currentMaxStock;
                    }
                }
                validateQuantity();
            }

            function handleBatchChange() {
                const selectedOption = batchSelect.options[batchSelect.selectedIndex];
                if (selectedOption && selectedOption.value) {
                    currentMaxStock = parseInt(selectedOption.getAttribute('data-stock'));
                    stockDisplay.innerText = currentMaxStock;
                } else {
                    currentMaxStock = 0;
                    stockDisplay.innerText = '-';
                }
                validateQuantity();
            }

            function validateQuantity() {
                const qty = parseInt(quantityInput.value) || 0;

                if (qty > currentMaxStock || currentMaxStock === 0) {
                    quantityInput.classList.add('border-red-500', 'text-red-600');
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
                } else {
                    quantityInput.classList.remove('border-red-500', 'text-red-600');
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            }
        });
    </script>
@endsection
