<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanManageSettings
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canManageSettings()) {
            if ($request->expectsJson()) {
                abort(403, 'Access denied: only IT Administrators and Executives may manage settings.');
            }

            return redirect()->route('admin.dashboard')
                ->withErrors(['error' => 'Access denied: only IT Administrators and Executives may manage settings, user accounts, and security roles.']);
        }

        return $next($request);
    }
}
