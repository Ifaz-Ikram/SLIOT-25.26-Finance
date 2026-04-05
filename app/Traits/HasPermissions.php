<?php

namespace App\Traits;

/**
 * HasPermissions Trait
 *
 * Provides permission checking methods for User model.
 * Permissions are determined by the user's role column.
 */
trait HasPermissions
{
    /**
     * Get the user's role.
     */
    public function getRole(): ?string
    {
        return $this->role;
    }

    /**
     * Get the role configuration for the user's role.
     */
    public function getRoleConfig(): ?array
    {
        $role = $this->getRole();

        return $role ? config("permissions.roles.{$role}") : null;
    }

    /**
     * Get all permissions for the user's role.
     */
    public function getPermissions(): array
    {
        return $this->getRoleConfig()['permissions'] ?? [];
    }

    /**
     * Check if user has a specific permission.
     */
    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->getPermissions());
    }

    /**
     * Check if user can view data.
     */
    public function canView(): bool
    {
        return $this->hasPermission('view');
    }

    /**
     * Check if user can create records.
     */
    public function canCreate(): bool
    {
        return $this->hasPermission('create');
    }

    /**
     * Check if user can edit records.
     */
    public function canEdit(): bool
    {
        return $this->hasPermission('edit');
    }

    /**
     * Check if user can delete records.
     */
    public function canDelete(): bool
    {
        return $this->hasPermission('delete');
    }

    /**
     * Check if user can manage roles.
     */
    public function canManageRoles(): bool
    {
        return $this->hasPermission('manage_roles');
    }

    /**
     * Check if user is a super admin (Finance Committee Lead).
     */
    public function isSuperAdmin(): bool
    {
        return $this->getRole() === config('permissions.super_admin_role');
    }

    /**
     * Check if user has admin-level access (full CRUD).
     */
    public function isAdmin(): bool
    {
        return in_array($this->getRole(), config('permissions.admin_roles', []));
    }

    /**
     * Check if user is read-only (can only view).
     */
    public function isReadOnly(): bool
    {
        return $this->canView() && ! $this->canCreate() && ! $this->canEdit() && ! $this->canDelete();
    }

    /**
     * Check if user's role is allowed to access the app.
     */
    public function isAllowedRole(): bool
    {
        return in_array($this->getRole(), config('permissions.allowed_roles', []));
    }
}
