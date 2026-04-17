<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Subscription;
use App\Models\StoreOrder;
use App\Models\StoreOrderItem;
use App\Models\WalletTransaction;
use App\Models\User;
use App\Models\Obat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * COMMAND PROSES LANGGANAN - SIAP (Pharmacare)
 * 
 * Mengecek langganan obat yang jatuh tempo, mendebit saldo dompet pelanggan,
 * dan membuat pesanan pengiriman otomatis.
 */
class ProcessSubscriptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'siap:process-subscriptions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Proses langganan obat yang jatuh tempo dan debit saldo dompet (SIAP)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Mengecek langganan yang jatuh tempo...');

        $dueSubscriptions = Subscription::where('status', 'active')
            ->where('next_delivery_date', '<=', now())
            ->with(['user', 'obat'])
            ->get();

        if ($dueSubscriptions->isEmpty()) {
            $this->comment('Tidak ada langganan yang jatuh tempo hari ini.');
            return;
        }

        foreach ($dueSubscriptions as $sub) {
            $this->processSubscription($sub);
        }

        $this->info('Selesai memproses langganan.');
    }

    private function processSubscription(Subscription $sub)
    {
        $user = $sub->user;
        $obat = $sub->obat;

        if (!$user || !$obat) {
            $sub->update(['status' => 'error']);
            return;
        }

        // Hitung harga dengan diskon langganan
        $unitPrice = $obat->price * (1 - ($sub->discount_percentage / 100));
        $shippingCost = 10000; // Layanan Reguler untuk auto-subs
        $grandTotal = ($unitPrice * $sub->quantity) + $shippingCost;

        // Cek Saldo Dompet
        if ($user->wallet_balance < $grandTotal) {
            $this->error("Saldo tidak cukup untuk User ID {$user->id} (Sub ID {$sub->id})");
            // Opsional: Kirim notifikasi ke sistem
            return;
        }

        // Cek Stok
        if ($obat->stock < $sub->quantity) {
            $this->error("Stok obat tidak cukup untuk Obat ID {$obat->id}");
            return;
        }

        try {
            DB::transaction(function() use ($sub, $user, $obat, $unitPrice, $grandTotal, $shippingCost) {
                // 1. Potong Saldo Dompet
                $user->decrement('wallet_balance', $grandTotal);
                WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => -$grandTotal,
                    'type' => 'payment',
                    'description' => "Otomatis SIAP: Perpanjangan langganan {$obat->name}",
                ]);

                // 2. Buat Pesanan Baru
                $orderNumber = 'SUB-' . strtoupper(uniqid());
                // Ambil alamat utama user
                $address = $user->addresses()->where('is_primary', true)->first();
                
                $order = StoreOrder::create([
                    'user_id' => $user->id,
                    'order_number' => $orderNumber,
                    'address_id' => $address ? $address->id : null,
                    'shipping_method' => 'regular',
                    'payment_method' => 'wallet',
                    'payment_status' => 'paid',
                    'order_status' => 'paid',
                    'sub_total' => $unitPrice * $sub->quantity,
                    'shipping_cost' => $shippingCost,
                    'grand_total' => $grandTotal,
                    'notes' => 'Pesanan otomatis dari layanan langganan SIAP.'
                ]);

                StoreOrderItem::create([
                    'store_order_id' => $order->id,
                    'obat_id'        => $obat->id,
                    'quantity'       => $sub->quantity,
                    'price'          => $unitPrice,
                    'sub_total'      => $unitPrice * $sub->quantity,
                ]);

                // 3. Update Stok Obat
                $obat->decrement('stock', $sub->quantity);

                // 4. Update Tanggal Pengiriman Berikutnya
                $sub->update([
                    'next_delivery_date' => now()->addDays($sub->interval_days)
                ]);

                $this->info("Berhasil memproses langganan untuk User {$user->name} (Order: {$orderNumber})");
            });

        } catch (\Exception $e) {
            Log::error("Gagal memproses langganan ID {$sub->id}: " . $e->getMessage());
            $this->error("Error: " . $e->getMessage());
        }
    }
}
