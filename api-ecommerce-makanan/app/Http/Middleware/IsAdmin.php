<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Cek apakah user sudah login DAN rolenya adalah 'admin'
        if (auth()->user() && auth()->user()->role === 'admin') {
            // Jika ya, izinkan request untuk melanjutkan ke controller
            return $next($request);
        }

        // Jika tidak, tolak request dengan pesan error
        return response()->json(['message' => 'Akses ditolak. Hanya untuk Admin.'], 403); // 403 = Forbidden
    }
}
