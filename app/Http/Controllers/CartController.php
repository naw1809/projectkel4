<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Obat;
use App\Models\CartItem;

/**
 * CONTROLLER KERANJANG - SIAP (Pharmacare)
 * 
 * Mengelola keranjang belanja obat bagi pelanggan.
 * Mendukung sinkronisasi antara Session (Guest) dan Database (Logged-in).
 */
class CartController extends Controller
{
    /**
     * Tampilkan isi keranjang
     */
    public function index()
    {
        $this->syncFromDatabase();
        $cart = session()->get('cart', []);
        $items = [];
        $grandTotal = 0;

        foreach ($cart as $key => $details) {
            $item = Obat::find($details['id']);
            if ($item) {
                // Apply 10% discount ONLY if it's a subscription
                $unitPrice = $item->price;
                if ($details['type'] === 'subscription') {
                    $unitPrice = $unitPrice * 0.9;
                }

                $subtotal = $unitPrice * $details['qty'];
                $grandTotal += $subtotal;
                
                $items[] = [
                    'id'                   => $item->id,
                    'key'                  => $key,
                    'name'                 => $item->name,
                    'price'                => $unitPrice,
                    'original_price'       => $item->price,
                    'qty'                  => $details['qty'],
                    'type'                 => $details['type'],
                    'interval'             => $details['interval'],
                    'subtotal'             => $subtotal,
                    'requires_prescription'=> $item->requires_prescription,
                    'image_path'           => $item->image_path,
                ];
            }
        }

        return view('frontend.cart.index', compact('items', 'grandTotal'));
    }

    /**
     * Tambahkan item ke keranjang
     */
    public function add(Request $request, $itemId)
    {
        if (!auth()->check()) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Silakan login terlebih dahulu.', 'action' => 'login_required'], 401);
            }
            return redirect()->route('store.login')->with('warning', 'Silakan login terlebih dahulu.');
        }

        $item = Obat::findOrFail($itemId);
        $qty = (int) $request->input('qty', 1);
        $type = $request->input('type', 'once'); // once or subscription
        $interval = (int) $request->input('interval', 30);
        
        if ($qty < 1) $qty = 1;

        $cart = session()->get('cart', []);
        
        if (isset($cart[$itemId])) {
            $cart[$itemId]['qty'] += $qty;
            $cart[$itemId]['type'] = $type;
            $cart[$itemId]['interval'] = $interval;
        } else {
            $cart[$itemId] = [
                'id' => $itemId,
                'qty' => $qty,
                'type' => $type,
                'interval' => $interval
            ];
        }

        session()->put('cart', $cart);

        if (auth()->check()) {
            CartItem::updateOrCreate(
                ['user_id' => auth()->id(), 'obat_id' => $itemId],
                ['qty' => $cart[$itemId]['qty'], 'type' => $type, 'interval_days' => $interval]
            );
        }

        if ($request->expectsJson()) {
            return $this->summary();
        }

        return back()->with('success', $item->name . ' ditambahkan ke keranjang.');
    }

    /**
     * Update kuantitas
     */
    public function update(Request $request, $itemId)
    {
        $qty = (int) $request->input('qty', 1);
        $cart = session()->get('cart', []);

        $found = false;
        foreach ($cart as $key => $details) {
            if ($details['id'] == $itemId) {
                if ($qty < 1) {
                    unset($cart[$key]);
                } else {
                    $cart[$key]['qty'] = $qty;
                }
                $found = true;
                break;
            }
        }

        session()->put('cart', $cart);

        if (auth()->check()) {
            if ($qty < 1) {
                CartItem::where('user_id', auth()->id())->where('obat_id', $itemId)->delete();
            } else {
                CartItem::where('user_id', auth()->id())->where('obat_id', $itemId)->update(['qty' => $qty]);
            }
        }

        if ($request->expectsJson()) {
            return $this->summary();
        }

        return redirect()->route('cart.index')->with('success', 'Keranjang diperbarui.');
    }

    /**
     * Hapus item
     */
    public function remove($itemId)
    {
        $itemId = intval($itemId);
        $cart = session()->get('cart', []);
        
        foreach ($cart as $key => $details) {
            if (intval($details['id']) === $itemId) {
                unset($cart[$key]);
            }
        }

        if (auth()->check()) {
            CartItem::where('user_id', auth()->id())
                ->where('obat_id', $itemId)
                ->delete();
        }

        if (auth()->check()) {
            $this->syncFromDatabase();
        }

        request()->session()->save();

        if (request()->expectsJson()) {
            return response()->json(array_merge(['success' => true], $this->getCartData()));
        }

        return redirect()->route('cart.index')->with('success', 'Item dihapus.');
    }

    /**
     * Kosongkan keranjang
     */
    public function clear()
    {
        session()->forget('cart');
        if (auth()->check()) {
            CartItem::where('user_id', auth()->id())->delete();
        }
        return redirect()->route('store.index')->with('success', 'Keranjang dikosongkan.');
    }

    /**
     * Get Cart Summary for AJAX
     */
    public function summary()
    {
        if (auth()->check()) {
            $this->syncFromDatabase();
        }
        
        return response()->json(array_merge(['success' => true], $this->getCartData()));
    }

    /**
     * Helper to get structured cart data for response
     */
    private function getCartData()
    {
        $cart = session()->get('cart', []);
        $items = [];
        $grandTotal = 0;
        $count = 0;

        foreach ($cart as $id => $details) {
            $item = Obat::find($details['id']);
            if ($item) {
                $unitPrice = $item->price;
                if ($details['type'] === 'subscription') {
                    $unitPrice = $unitPrice * 0.9;
                }
                $subtotal = $unitPrice * $details['qty'];
                $grandTotal += $subtotal;
                $count += $details['qty'];
                $items[] = [
                    'id'         => $item->id,
                    'name'       => $item->name,
                    'price'      => $unitPrice,
                    'qty'        => $details['qty'],
                    'type'       => $details['type'],
                    'subtotal'   => $subtotal,
                    'image_path' => $item->image_path,
                    'requires_prescription' => $item->requires_prescription,
                ];
            }
        }

        return [
            'items'       => $items,
            'grand_total' => $grandTotal,
            'cart_count'  => $count,
        ];
    }

    /**
     * Sinkronkan keranjang dari database ke session (Hanya jika login)
     */
    private function syncFromDatabase()
    {
        if (auth()->check()) {
            $dbItems = CartItem::where('user_id', auth()->id())->get();
            $cart = []; 
            foreach ($dbItems as $item) {
                $cart[$item->obat_id] = [
                    'id' => $item->obat_id,
                    'qty' => $item->qty,
                    'type' => $item->type,
                    'interval' => $item->interval_days
                ];
            }
            session()->put('cart', $cart);
        }
    }
}
