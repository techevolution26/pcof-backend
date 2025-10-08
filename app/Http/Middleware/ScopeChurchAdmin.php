<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ScopeChurchAdmin
{
    /**
     * If authenticated user is a church_admin, ensure requests are scoped.
     * - If request lacks church_id, inject user's church_id for convenience.
     * - If request specifies a different church_id, DENY (strict mode).
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // if unauthenticated: let auth middleware handle it upstream
        if (! $user) {
            return $next($request);
        }

        // superadmin: no scoping
        if ($user->role === 'superadmin') {
            return $next($request);
        }

        // only apply to church_admin role
        if ($user->role === 'church_admin') {
            // if no church id provided, inject the user's
            if (empty($request->get('church_id')) && ! empty($user->church_id)) {
                $request->merge(['church_id' => $user->church_id]);

                return $next($request);
            }

            // If a different church_id is provided in URL/body/query, block it (strict)
            if (! empty($request->get('church_id')) && $request->get('church_id') != $user->church_id) {
                return response()->json(['message' => 'Forbidden — cross-church access denied'], 403);
            }

            return $next($request);
        }

        // other roles: pass through (or block if you prefer)
        return $next($request);
    }
}
