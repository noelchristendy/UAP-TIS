<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, $role)
    {
        // Pastikan user sudah login
        if (!Auth::guard('api')->check()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Cek apakah role user sesuai dengan yang diizinkan (admin)
        if (Auth::guard('api')->user()->role !== $role) {
            return response()->json(['message' => 'Forbidden. Anda tidak memiliki hak akses.'], 403);
        }

        return $next($request);
    }
}