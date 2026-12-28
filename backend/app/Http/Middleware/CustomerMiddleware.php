<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CustomerMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth('web')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Authentication required.'], 401);
            }

            return redirect()->route('customer.login.form')
                ->with('error', 'Please log in to continue.');
        }

        return $next($request);
    }
}
