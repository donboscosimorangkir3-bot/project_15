<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Product; // Import model Product
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB; // Import DB Facade untuk aggregate function

class ProductController extends Controller
{
    /**
     * Menampilkan semua produk beserta kategorinya.
     * Menerapkan Eager Loading (pengganti JOIN Clause yang efisien).
     */
    public function index()
    {
        // Mengambil semua produk dan data kategori terkait dalam satu query efisien
        $products = Product::with('category')->latest()->get();
        return response()->json(['data' => $products]);
    }

    /**
     * Menyimpan produk baru. (Untuk Admin)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'category_id' => 'required|integer|exists:categories,id', // Validasi category_id harus ada di tabel categories
            'image_url' => 'nullable|string|url',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $product = Product::create($validator->validated());

        return response()->json(['message' => 'Produk berhasil dibuat', 'data' => $product], 201);
    }

    /**
     * Menampilkan satu produk spesifik beserta kategori dan rata-rata rating.
     * Menerapkan Eager Loading dan Aggregate Function (AVG).
     */
    public function show(string $id)
    {
        // Mengambil produk beserta data kategori
        $product = Product::with('category')->find($id);

        if (!$product) {
            return response()->json(['message' => 'Produk tidak ditemukan'], 404);
        }

        // Menerapkan Aggregate Function untuk menghitung rata-rata rating
        $averageRating = DB::table('product_reviews')
                            ->where('product_id', $id)
                            ->avg('rating');

        // Menambahkan hasil agregasi ke dalam data produk
        $product->average_rating = round($averageRating, 2) ?? 0; // Bulatkan 2 desimal, jika null beri 0

        return response()->json(['data' => $product]);
    }

    /**
     * Memperbarui produk. (Untuk Admin)
     */
    public function update(Request $request, string $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Produk tidak ditemukan'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'category_id' => 'required|integer|exists:categories,id',
            'image_url' => 'nullable|string|url',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $product->update($validator->validated());

        // Memuat ulang relasi kategori agar data yang dikembalikan ter-update
        $product->load('category');

        return response()->json(['message' => 'Produk berhasil diperbarui', 'data' => $product]);
    }

    /**
     * Menghapus produk. (Untuk Admin)
     */
    public function destroy(string $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Produk tidak ditemukan'], 404);
        }

        $product->delete();

        return response()->json(['message' => 'Produk berhasil dihapus'], 200);
    }
}
