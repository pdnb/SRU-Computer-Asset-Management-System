<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function assetMovements(): HasMany
    {
        return $this->hasMany(AssetMovement::class, 'moved_by');
    }

    public function movementRequestsSubmitted(): HasMany
    {
        return $this->hasMany(MovementRequest::class, 'requested_by');
    }

    public function movementRequestsApproved(): HasMany
    {
        return $this->hasMany(MovementRequest::class, 'approved_by');
    }

    public function disposalRequestsSubmitted(): HasMany
    {
        return $this->hasMany(DisposalRequest::class, 'requested_by');
    }

    public function disposalRequestsApproved(): HasMany
    {
        return $this->hasMany(DisposalRequest::class, 'approved_by');
    }

    public function repairTicketsReported(): HasMany
    {
        return $this->hasMany(RepairTicket::class, 'reported_by');
    }

    public function repairTicketsAssigned(): HasMany
    {
        return $this->hasMany(RepairTicket::class, 'assigned_to');
    }

    public function repairHistories(): HasMany
    {
        return $this->hasMany(RepairHistory::class, 'repaired_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isStaff(): bool
    {
        return $this->role === UserRole::Staff;
    }

    public function canManageStructure(): bool
    {
        return $this->role->canManageStructure();
    }

    public function canRepairAssets(): bool
    {
        return $this->role->canRepairAssets();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->isAdmin();
    }
}
