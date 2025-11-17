<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController; // <-- Tambahkan ini
use App\Http\Controllers\API\CategoryController; // <-- Tambahkan ini
use App\Http\Controllers\API\ProductController;  // <-- Tambahkan ini

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Rute untuk Autentikasi
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);


// Endpoint yang bisa diakses publik (tanpa login)
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{id}', [CategoryController::class, 'show']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);


// Endpoint yang HANYA BOLEH diakses setelah login (terproteksi)
Route::middleware('auth:sanctum')->group(function () {
    // Rute untuk user yang sudah login
    Route::post('/orders', [OrderController::class, 'store']);
    // Rute default untuk mendapatkan data user yang sedang login
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Endpoint khusus Admin
    // Disarankan untuk menambahkan middleware 'isAdmin' di sini nanti
    Route::middleware('isAdmin')->group(function () {
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

    Route::post('/products', [ProductController::class, 'store']);
    Route::put('/products/{id}', [ProductController::class, 'update']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);
    });

    // Nanti di sini kita akan tambahkan rute untuk membuat pesanan, dll.
});
