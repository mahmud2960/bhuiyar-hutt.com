<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SupplierMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth('supplier')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Supplier authentication required.'], 401);
            }

            return redirect()->route('vendor.login.form')
                ->with('error', 'Please log in to continue.');
        }

        return $next($request);
    }
}
