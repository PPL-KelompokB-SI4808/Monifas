<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Support\Rbac\RolePermissionMatrix;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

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
     * Get the role associated with the user.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Get the addresses for the user.
     *
     * @return HasMany<UserAddress, $this>
     */
    public function userAddresses(): HasMany
    {
        return $this->hasMany(UserAddress::class);
    }

    /**
     * Get the notifications for the user.
     *
     * @return HasMany<Notification, $this>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Get the maintenance officer profile associated with the user.
     *
     * @return HasOne<MaintenanceOfficer, $this>
     */
    public function maintenanceOfficer(): HasOne
    {
        return $this->hasOne(MaintenanceOfficer::class);
    }

    /**
     * Check if the user has a specific role.
     */
    public function hasRole(UserRole $role): bool
    {
        return $this->role?->slug === $role->value;
    }

    /**
     * Check if the user has any of the given roles.
     */
    public function hasAnyRole(UserRole ...$roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the user holds the given permission.
     */
    public function hasPermission(Permission|string $permission): bool
    {
        return RolePermissionMatrix::hasPermission($this, $permission);
    }

    /**
     * Resolve the default dashboard route name for this user's role.
     */
    public function defaultDashboardRoute(): string
    {
        return RolePermissionMatrix::defaultDashboardRouteFor($this);
    }

    /**
     * Determine whether this user has unrestricted read access across all reports.
     */
    public function canViewAllReports(): bool
    {
        return $this->hasPermission(Permission::ReportingReportsViewAll)
            || $this->hasPermission(Permission::ReportingReportsManageAll)
            || $this->hasAnyRole(UserRole::Admin, UserRole::Supervisor);
    }
}
