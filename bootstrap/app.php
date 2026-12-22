<?php

use App\Http\Middleware\AuditRequests;
use App\Http\Middleware\AuthorizeRbacRoute;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureCanManageCredentials;
use App\Http\Middleware\EnsureCanManageSettings;
use App\Http\Middleware\EnsureRbacAdmin;
use App\Http\Middleware\RequireRbacPermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(AuditRequests::class);
        $middleware->alias([
            'credentials.manage' => EnsureCanManageCredentials::class,
            'settings.manage' => EnsureCanManageSettings::class,
            'account.active' => EnsureActiveUser::class,
            'rbac.admin' => EnsureRbacAdmin::class,
            'rbac.route' => AuthorizeRbacRoute::class,
            'rbac.permission' => RequireRbacPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
