<?php

namespace App\Http\Middleware;

use App\Services\SetupStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps everyone except the system administrator out until first-time setup is
 * complete. The sign-in endpoint applies the same rule, so a non-administrator
 * cannot start a session either.
 */
class EnsureSetupComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->is_system_admin) {
            return $next($request);
        }

        if (! app(SetupStatus::class)->isComplete()) {
            return response()->json([
                'message' => 'System is not ready yet. Please contact IT.',
            ], 403);
        }

        return $next($request);
    }
}
