<?php

namespace App\Http\Middleware;

use App\Support\RbacPermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRbacAdmin
{
    public function __construct(private readonly RbacPermissionService $permissions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null || ! $this->permissions->isAdmin($user)) {
            abort(403);
        }

        return $next($request);
    }
}
