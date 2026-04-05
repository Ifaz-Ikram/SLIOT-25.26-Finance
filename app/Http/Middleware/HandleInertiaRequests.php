<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $permissions = [];
        $roleLabel = null;
        $permissionDetails = [];

        if ($user && $user->role) {
            $roleConfig = config("permissions.roles.{$user->role}");
            $permissions = $roleConfig['permissions'] ?? [];
            $roleLabel = $roleConfig['label'] ?? $user->role;
        }

        $permissionDefinitions = config('permissions.permissions', []);
        foreach ($permissionDefinitions as $key => $description) {
            $label = ucwords(str_replace('_', ' ', $key));
            $permissionDetails[] = [
                'key' => $key,
                'label' => $label,
                'description' => $description,
                'enabled' => $user ? $user->hasPermission($key) : false,
            ];
        }

        return [
            ...parent::share($request),
            'assetBase' => rtrim(config('app.url'), '/'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'roleLabel' => $roleLabel,
                    'avatar' => $user->avatar,
                ] : null,
            ],
            'userPermissions' => [
                'canView' => in_array('view', $permissions),
                'canCreate' => in_array('create', $permissions),
                'canEdit' => in_array('edit', $permissions),
                'canDelete' => in_array('delete', $permissions),
                'canManageRoles' => in_array('manage_roles', $permissions),
                'isReadOnly' => in_array('view', $permissions) && ! in_array('create', $permissions),
                'isSuperAdmin' => $user?->role === config('permissions.super_admin_role'),
            ],
            'permissions' => [
                'view_users' => $request->user()?->hasPermission('view') ?? false,
                'create_users' => $request->user()?->hasPermission('create') ?? false,
                'edit_users' => $request->user()?->hasPermission('edit') ?? false,
                'delete_users' => $request->user()?->hasPermission('delete') ?? false,
                'manage_roles' => $request->user()?->hasPermission('manage_roles') ?? false,
            ],
            'permissionDetails' => $permissionDetails,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
