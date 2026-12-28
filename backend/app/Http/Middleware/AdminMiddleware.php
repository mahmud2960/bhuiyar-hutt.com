<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next, $role = null)
    {
        // This project's admin login uses custom Laravel sessions.
        // The session must actually be available on this route.
        if (!$request->hasSession()) {
            return $this->deny($request);
        }

        $adminId = $request->session()->get('id');

        if (!$adminId || !ctype_digit((string) $adminId)) {
            return $this->deny($request);
        }

        // Do not trust the session ID alone.
        // Confirm the admin still exists in the database.
        $admin = Admin::find((int) $adminId);

        if (!$admin) {
            $request->session()->forget(['id', 'name']);

            return $this->deny($request);
        }

        // Reject explicitly inactive accounts.
        if (
            $admin->is_active !== null &&
            (int) $admin->is_active === 0
        ) {
            $request->session()->forget(['id', 'name']);

            return $this->deny($request);
        }

        // Optional super-admin-only restriction.
        // Example: middleware('isAdmin:super')
        //
        // The current project identifies the primary admin
        // by the account name "admin".
        // A database role/permission model would be stronger.
        if ($role === 'super' && $admin->name !== 'admin') {
            return $this->forbidden($request);
        }

        // Make the verified account available to controllers.
        $request->attributes->set('verified_admin', $admin);

        return $next($request);
    }

    private function deny(Request $request)
    {
        if (
            $request->expectsJson() ||
            $request->is('api/*')
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Admin authentication required.',
            ], 401);
        }

        return redirect('/admin/login/panel')
            ->with('error', 'Invalid admin login');
    }

    private function forbidden(Request $request)
    {
        if (
            $request->expectsJson() ||
            $request->is('api/*')
        ) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to perform this action.',
            ], 403);
        }

        abort(403, 'Unauthorized action.');
    }
}
