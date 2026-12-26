<?php

namespace App\Http\Middleware;

use App\Services\EntitlementService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePremiumFeature
{
    public function __construct(private EntitlementService $entitlements)
    {
    }

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();

        if (! $user) {
            return $request->expectsJson()
                ? response()->json(['error' => 'Authentication required.'], 401)
                : redirect()->route('user.login');
        }

        if ($this->entitlements->canAccessFeature($user, $feature)) {
            return $next($request);
        }

        $message = match ($feature) {
            EntitlementService::FEATURE_AI_ASSISTANT => 'AI Assistant tools require an active Premium plan.',
            EntitlementService::FEATURE_AI_CAPTION => 'AI captions require an active Premium plan.',
            EntitlementService::FEATURE_STEM_SPLITTING => 'AI audio stem splitting requires an active Premium plan.',
            EntitlementService::FEATURE_WORKSPACE_COLLAB => 'Workspace collaboration requires an active Premium plan.',
            EntitlementService::FEATURE_SPOTIFY_BULK => 'Spotify bulk tools require an active Premium plan.',
            default => 'This feature requires an active Premium plan.',
        };

        if ($request->expectsJson()) {
            return response()->json([
                'error' => $message,
                'code' => 'premium_required',
                'feature' => $feature,
                'upgrade_url' => route('user.upgrade'),
            ], 403);
        }

        abort(403, $message);
    }
}
