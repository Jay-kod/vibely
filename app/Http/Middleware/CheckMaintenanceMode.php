<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->is('up')
            || $request->is('webhooks/*')
            || $request->is('admin')
            || $request->is('admin/*')
        ) {
            return $next($request);
        }

        if ($request->user()?->isAdmin()) {
            return $next($request);
        }

        try {
            $enabled = SystemSetting::get('maintenance_mode', 'false') === 'true';
        } catch (\Throwable) {
            $enabled = false;
        }

        if (! $enabled) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'Vibely is temporarily undergoing maintenance. Please try again shortly.',
                'code' => 'maintenance_mode',
            ], 503);
        }

        return Inertia::render('Error', ['status' => 503])
            ->toResponse($request)
            ->setStatusCode(503);
    }
}
