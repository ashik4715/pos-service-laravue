<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    /**
     * Handle an incoming request.
     */
    public function handle($request, Closure $next)
    {
        // Skip tenant enforcement for auth routes
        if ($request->is('api/auth/*')) {
            return $next($request);
        }

        if (! $request->hasHeader('X-Tenant-ID')) {
            return response()->json([
                'message' => 'X-Tenant-ID header is required'
            ], 400);
        }

        $tenantId = $request->header('X-Tenant-ID');

        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            return response()->json([
                'message' => 'Invalid tenant'
            ], 404);
        }

        // Optional but STRONG: verify user belongs to tenant
        if ($request->user() && $request->user()->tenant_id != $tenant->id) {
            return response()->json([
                'message' => 'Tenant mismatch'
            ], 403);
        }

        app()->instance('tenant', $tenant);

        return $next($request);
    }
}
