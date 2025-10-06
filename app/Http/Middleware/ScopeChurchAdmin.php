<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ScopeChurchAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $user->role === 'church_admin') {
            // If user has church_id, inject it into the request when not specified.
            // This prevents church_admin reading all data across churches.
            if (empty($request->get('church_id')) && !empty($user->church_id)) {
                $request->merge(['church_id' => $user->church_id]);
            }
        }
        return $next($request);
    }
}
