<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'username', 'department_id', 'company_id', 'role_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Roles associated with this user.
     *
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    /**
     * The user's single RBAC role.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Branches assigned to this user for branch-scoped permissions.
     *
     * @return BelongsToMany<Branch, $this>
     */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'user_branches')->withTimestamps();
    }

    public function scopeWarehouseNotificationRecipients(Builder $query, int $actorId): void
    {
        $query->where(function (Builder $query) use ($actorId): void {
            $query->whereKey($actorId)->orWhereHas('roles', fn (Builder $roles) => $roles->whereIn('slug', [
                'it-admin', 'warehouse-admin', 'admin', 'warehouse-staff', 'staff',
            ]));
        });
    }

    /**
     * The user's assigned department.
     *
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * The user's associated company.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Check if user has specific role(s) by slug.
     */
    public function hasRole(string|array $roles): bool
    {
        $roleList = (array) $roles;

        return $this->roles->pluck('slug')->intersect($roleList)->isNotEmpty();
    }

    /**
     * Determine if the user has an admin-level role.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole(['it-admin', 'warehouse-admin', 'admin']);
    }

    public function canDeleteInventoryItems(): bool
    {
        return $this->isAdmin();
    }

    /**
     * Determine if the user is an IT Administrator.
     */
    public function isItAdmin(): bool
    {
        return $this->hasRole('it-admin');
    }

    public function isExecutive(): bool
    {
        return $this->hasRole('executive');
    }

    /**
     * Determine whether the user has IT Administrator-only credential access.
     */
    public function canAccessAdminCredentials(): bool
    {
        return $this->isItAdmin();
    }

    public function canManageSettings(): bool
    {
        return $this->isItAdmin() || $this->isExecutive();
    }

    public function canManageProjects(): bool
    {
        return $this->isItAdmin() || $this->isWarehouseAdmin() || $this->isExecutive();
    }

    public function canManageImports(): bool
    {
        return $this->canManageProjects();
    }

    public function canReceiveImportShipments(): bool
    {
        return $this->canManageImports() || $this->isWarehouseStaff();
    }

    /**
     * Determine if the user is a Technical personnel.
     */
    public function isTechnical(): bool
    {
        return $this->hasRole(['technical', 'technical-staff']);
    }

    /**
     * Determine if the user is a Warehouse Admin.
     */
    public function isWarehouseAdmin(): bool
    {
        return $this->hasRole(['warehouse-admin', 'admin']);
    }

    /**
     * Determine if the user is a Warehouse Staff.
     */
    public function isWarehouseStaff(): bool
    {
        return $this->hasRole(['warehouse-staff', 'staff']);
    }

    /**
     * Determine if user should see full warehouse operations floor & SOP engine.
     * Only Warehouse Admin and Staff see the 5-stage warehouse operations engine.
     * Technical (Ariel Moro) and IT Admin do NOT see warehouse floor operations.
     */
    public function canViewWarehouseOperations(): bool
    {
        return $this->isWarehouseAdmin() || $this->isWarehouseStaff();
    }

    /**
     * Determine if user has permission to create, verify, or process SRF workflow actions.
     */
    public function canManageSrf(): bool
    {
        return $this->isItAdmin() || $this->isTechnical() || $this->canViewWarehouseOperations();
    }

    public function canApproveSrf(): bool
    {
        return $this->isItAdmin() || $this->isWarehouseAdmin() || $this->isExecutive();
    }

    public function canApproveProcurement(): bool
    {
        return $this->isItAdmin() || $this->isExecutive();
    }

    /**
     * Send the email verification notification and report transport failures without crashing the request.
     */
    public function trySendEmailVerificationNotification(): bool
    {
        try {
            $this->sendEmailVerificationNotification();

            return true;
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }
    }

    /**
     * Get the primary role for the user.
     */
    public function getPrimaryRoleAttribute(): ?Role
    {
        return $this->roles->first();
    }
}
