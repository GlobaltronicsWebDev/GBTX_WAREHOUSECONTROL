<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\SrfRequisition;
use App\Models\TransactionNotification;
use App\Models\User;
use App\Models\WarehouseLocation;
use App\Observers\AuditObserver;
use App\Support\AuditCascade;
use App\Support\RbacPermissionService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(AuditCascade::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (config('audit.models') as $model) {
            $model::observe(AuditObserver::class);
        }

        Event::listen([Login::class, Logout::class, Failed::class], function (Login|Logout|Failed $event): void {
            if (! config('audit.enabled')) {
                return;
            }

            $userId = $event->user?->getAuthIdentifier();
            if ($event instanceof Logout && app()->bound('request')) {
                request()->attributes->set('audit.actor_id', $userId);
            }
            AuditLog::query()->create([
                'subject_type' => User::class,
                'subject_id' => (string) ($userId ?? 'unknown'),
                'event' => match (true) {
                    $event instanceof Login => 'login',
                    $event instanceof Logout => 'logout',
                    default => 'login_failed',
                },
                'actor_id' => $event instanceof Failed ? null : $userId,
            ]);
        });

        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Globaltronics WMS - Password Reset Authorization')
                ->greeting('Hello '.$notifiable->name.',')
                ->line('You are receiving this email because a password reset request was initiated for your Globaltronics Warehouse Management System account.')
                ->action('Reset Account Password', $url)
                ->line('This password reset link will expire in '.config('auth.passwords.users.expire', 60).' minutes.')
                ->line('If you did not request a password reset, no further action is required.')
                ->salutation("Best regards,\nGlobaltronics Security Operations");
        });

        View::composer('*', function ($view) {
            if (Auth::check()) {
                try {
                    $userId = Auth::id();
                    $notifications = TransactionNotification::where(function ($q) use ($userId) {
                        $q->whereNull('user_id')->orWhere('user_id', $userId);
                    })
                        ->latest()
                        ->take(15)
                        ->get();

                    $unreadCount = TransactionNotification::where(function ($q) use ($userId) {
                        $q->whereNull('user_id')->orWhere('user_id', $userId);
                    })
                        ->where('is_read', false)
                        ->count();
                    $unreadSrfCount = TransactionNotification::where(function ($q) use ($userId) {
                        $q->whereNull('user_id')->orWhere('user_id', $userId);
                    })
                        ->where('type', 'like', 'srf_%')
                        ->where('is_read', false)
                        ->count();
                    $srfNotifications = TransactionNotification::where(function ($q) use ($userId) {
                        $q->whereNull('user_id')->orWhere('user_id', $userId);
                    })
                        ->where('type', 'like', 'srf_%')
                        ->latest()
                        ->take(10)
                        ->get();
                    $assemblyNotifications = TransactionNotification::where('user_id', $userId)
                        ->where('type', 'assembly_released')
                        ->latest()
                        ->take(10)
                        ->get();
                    $unreadAssemblyCount = TransactionNotification::where('user_id', $userId)
                        ->where('type', 'assembly_released')
                        ->where('is_read', false)
                        ->count();
                    $stockNotifications = TransactionNotification::where('user_id', $userId)
                        ->whereIn('type', ['stock_in', 'stock_out'])
                        ->latest()
                        ->take(10)
                        ->get();
                    $unreadStockCount = TransactionNotification::where('user_id', $userId)
                        ->whereIn('type', ['stock_in', 'stock_out'])
                        ->where('is_read', false)
                        ->count();
                    $user = Auth::user();
                    $permissions = app(RbacPermissionService::class);
                    $canReviewSrfs = $user instanceof User
                        && ($permissions->can($user, 'approved_srfs', 'approve')
                            || $permissions->can($user, 'approved_srfs', 'edit'));
                    $pendingSrfQuery = SrfRequisition::whereIn('status', ['pending', 'for_approval']);
                    if ($user instanceof User && $permissions->scope($user, 'approved_srfs') === 'OWN') {
                        $pendingSrfQuery->where('user_id', $user->id);
                    }
                    $pendingSrfApprovals = $canReviewSrfs
                        ? $pendingSrfQuery->latest()->get()->unique('srf_number')->take(5)->values()
                        : collect();

                    $threshold = now()->subMinutes(5)->timestamp;
                    $onlineUsersCount = max(1, (int) DB::table('sessions')
                        ->whereNotNull('user_id')
                        ->where('last_activity', '>=', $threshold)
                        ->distinct('user_id')
                        ->count('user_id'));

                    $view->with([
                        'headerNotifications' => $notifications,
                        'unreadNotificationCount' => $unreadCount,
                        'unreadSrfNotificationCount' => $unreadSrfCount,
                        'headerSrfNotifications' => $srfNotifications,
                        'headerAssemblyNotifications' => $assemblyNotifications,
                        'unreadAssemblyNotificationCount' => $unreadAssemblyCount,
                        'headerStockNotifications' => $stockNotifications,
                        'unreadStockNotificationCount' => $unreadStockCount,
                        'pendingSrfApprovals' => $pendingSrfApprovals,
                        'onlineUsersCount' => $onlineUsersCount,
                    ]);
                } catch (\Throwable $e) {
                    $view->with([
                        'headerNotifications' => collect(),
                        'unreadNotificationCount' => 0,
                        'unreadSrfNotificationCount' => 0,
                        'headerSrfNotifications' => collect(),
                        'pendingSrfApprovals' => collect(),
                        'onlineUsersCount' => 1,
                    ]);
                }
            } else {
                $view->with([
                    'headerNotifications' => collect(),
                    'unreadNotificationCount' => 0,
                    'unreadSrfNotificationCount' => 0,
                    'headerSrfNotifications' => collect(),
                    'pendingSrfApprovals' => collect(),
                    'onlineUsersCount' => 0,
                ]);
            }
        });

        View::composer('layouts.operations-dashboard', function ($view) {
            $user = Auth::user();
            $locationIds = $user instanceof User
                ? app(RbacPermissionService::class)->accessibleWarehouseLocationIds($user, 'warehouse_branches')
                : [];

            $view->with(
                'warehouseNavigationLocations',
                WarehouseLocation::query()
                    ->where('is_active', true)
                    ->where('navigation_enabled', true)
                    ->when($locationIds !== null, fn ($query) => $query->whereIn('id', $locationIds))
                    ->orderBy('id')
                    ->get(),
            );
        });
    }
}
