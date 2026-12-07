<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A user signed in with a temporary password may only read their own session,
 * change that password, or sign out. Everything else waits until the password
 * has been replaced.
 */
class EnsurePasswordChanged
{
    /** Routes that stay reachable while must_change_password is set. */
    private const ALLOWED = [
        'api/auth/user',
        'api/auth/password',
        'api/auth/logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password && ! in_array($request->route()?->getName(), self::ALLOWED, true)
            && ! in_array($request->path(), ['api/auth/user', 'api/auth/password', 'api/auth/logout'], true)) {
            return response()->json([
                'message' => 'Replace the temporary password before continuing.',
                'code' => 'password_change_required',
            ], 409);
        }

        return $next($request);
    }
}
