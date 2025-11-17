<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    /**
     * Membuat pesanan baru dari user yang sedang login.
     * Ini mengimplementasikan Database Transaction.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'shipping_address' => 'required|string',
            'items' => 'required|array', // items harus berupa array
            'items.*.product_id' => 'required|integer|exists:products,id', // setiap item harus punya product_id yang valid
            'items.*.quantity' => 'required|integer|min:1', // setiap item harus punya quantity minimal 1
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $user = $request->user();
        $validatedData = $validator->validated();

        try {
            // --- MULAI DATABASE TRANSACTION ---
            $order = DB::transaction(function () use ($user, $validatedData) {
                $totalPrice = 0;

                // 1. Hitung total harga dan cek ketersediaan stok
                foreach ($validatedData['items'] as $item) {
                    $product = Product::find($item['product_id']);
                    if ($product->stock < $item['quantity']) {
                        // Jika stok tidak cukup, batalkan transaksi dengan melempar Exception
                        throw new \Exception('Stok produk ' . $product->name . ' tidak mencukupi.');
                    }
                    $totalPrice += $product->price * $item['quantity'];
                }

                // 2. Buat record di tabel 'orders'
                $order = Order::create([
                    'user_id' => $user->id,
                    'total_price' => $totalPrice,
                    'shipping_address' => $validatedData['shipping_address'],
                    'status' => 'pending',
                ]);

                // 3. Buat record di tabel 'order_items' dan kurangi stok produk
                foreach ($validatedData['items'] as $item) {
                    $product = Product::find($item['product_id']);
                    $order->items()->create([
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $product->price, // Simpan harga produk saat itu
                    ]);

                    // Kurangi stok produk
                    $product->decrement('stock', $item['quantity']);
                }

                return $order;
            });
            // --- AKHIR DATABASE TRANSACTION ---

            return response()->json(['message' => 'Pesanan berhasil dibuat!', 'data' => $order->load('items.product')], 201);

        } catch (\Exception $e) {
            // Jika terjadi error di dalam transaction, kembalikan pesan error
            return response()->json(['message' => 'Gagal membuat pesanan: ' . $e->getMessage()], 400);
        }
    }
}
