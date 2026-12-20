<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'company_id', 'branch_id', 'customer_id', 'name', 'email', 'password',
        'role', 'phone', 'locale', 'is_active',
        'allowed_project_ids', 'allowed_branch_ids', 'permissions_override',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'allowed_project_ids' => 'array',
            'allowed_branch_ids' => 'array',
            'permissions_override' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return list<string> */
    public function resolvedPermissions(): array
    {
        $enum = UserRole::tryFrom((string) $this->role);
        $base = $enum ? $enum->permissions() : [];
        $override = is_array($this->permissions_override) ? $this->permissions_override : [];

        return array_values(array_unique(array_merge($base, $override)));
    }

    public function hasPermission(string $permission): bool
    {
        $perms = $this->resolvedPermissions();

        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }

    public function canAccessProject(int $projectId): bool
    {
        if (in_array($this->role, ['super_admin', 'company_owner', 'admin', 'accountant'], true)) {
            return true;
        }
        if (empty($this->allowed_project_ids)) {
            return true;
        }

        return in_array($projectId, array_map('intval', $this->allowed_project_ids), true);
    }
}
