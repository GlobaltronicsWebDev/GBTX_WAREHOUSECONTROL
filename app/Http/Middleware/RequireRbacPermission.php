<?php

namespace App\Http\Middleware;

use App\Support\RbacPermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRbacPermission
{
    public function __construct(private readonly RbacPermissionService $permissions) {}

    public function handle(Request $request, Closure $next, string $moduleSlug, string $action): Response
    {
        $user = $request->user();
        if ($user === null || ! $this->permissions->can($user, $moduleSlug, $action)) {
            abort(403);
        }

        return $next($request);
    }
}
