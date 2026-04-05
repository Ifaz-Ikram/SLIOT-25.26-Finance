<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display a listing of the users.
     */
    public function index(): Response
    {
        $this->authorizeView();

        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        $users = User::select('id', 'name', 'email', 'role', 'avatar', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($user) use ($currentUser) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'role_label' => config("permissions.roles.{$user->role}.label") ?? ucfirst($user->role),
                    'avatar' => $user->avatar,
                    'joined_date' => $user->created_at->format('Y-m-d'),
                    'can_edit' => $currentUser->hasPermission('manage_users'),
                    'can_delete' => $currentUser->hasPermission('manage_users'),
                ];
            });

        return Inertia::render('Users/Index', [
            'users' => $users,
            'can_invite' => $currentUser->hasPermission('manage_users'),
        ]);
    }

    /**
     * Show the form for creating a new user (inviting).
     */
    public function create(): Response
    {
        $this->authorizeUserManagement();

        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        return Inertia::render('Users/Create', [
            'roles' => $this->getAssignableRoles(),
            'can_manage_roles' => $currentUser->hasPermission('manage_roles'),
        ]);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeUserManagement();

        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();
        $canManageRoles = $currentUser->hasPermission('manage_roles');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'role' => $canManageRoles ? 'required|string' : 'nullable|string',
        ]);

        // Default role for non-super-admins
        $role = $canManageRoles ? $validated['role'] : 'committee_member';

        // Validate that the role exists in config
        if (! array_key_exists($role, config('permissions.roles'))) {
            // Fallback
            $role = 'committee_member';
        }

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $role,
            // Password and phone are not used (Google Auth)
        ]);

        return redirect()->route('users.index')->with('success', 'User invited successfully.');
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user): Response
    {
        $this->authorizeView();

        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        $superAdminRole = config('permissions.super_admin_role');

        return Inertia::render('Users/Edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'roles' => $this->getAssignableRoles(),
            'can_manage_roles' => $currentUser->hasPermission('manage_roles'),
            'can_edit' => $currentUser->hasPermission('manage_users'),
            'is_target_super_admin' => $user->role === $superAdminRole,
            'is_current_user_super_admin' => $currentUser->role === $superAdminRole,
        ]);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeUserManagement();

        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();
        $canManageRoles = $currentUser->hasPermission('manage_roles');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            // Email updates can be tricky if they break Google Auth link, but let's allow it for corrections
            'email' => 'required|string|email|max:255|unique:users,email,'.$user->id,
            'role' => $canManageRoles ? 'required|string' : 'nullable|string',
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        // Only update role if user has permission
        if ($canManageRoles) {
            // Prevent changing role of a super admin unless you are also a super admin
            $superAdminRole = config('permissions.super_admin_role');
            if ($user->role === $superAdminRole && $currentUser->role !== $superAdminRole) {
                return back()->with('error', 'You cannot modify a Super Admin\'s role.');
            }

            $role = $validated['role'];
            // Prevent assigning super_admin role via the UI
            if ($role === $superAdminRole && $currentUser->role !== $superAdminRole) {
                return back()->with('error', 'You cannot assign the Super Admin role.');
            }

            if (array_key_exists($role, config('permissions.roles'))) {
                $updateData['role'] = $role;
            }
        }

        $user->update($updateData);

        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorizeUserManagement();

        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        // Prevent deleting Super Admin if you are not Super Admin
        if ($user->role === config('permissions.super_admin_role') && $currentUser->role !== config('permissions.super_admin_role')) {
            return back()->with('error', 'You cannot delete a Super Admin.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deleted successfully.');
    }

    /**
     * Helper to certify access based on role permissions
     */
    private function authorizeUserManagement(): void
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->hasPermission('manage_users')) {
            abort(403, 'Unauthorized action.');
        }
    }

    private function authorizeView(): void
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser->hasPermission('view')) {
            abort(403, 'Unauthorized action.');
        }
    }

    /**
     * Get roles formatted for dropdown
     */
    private function getAssignableRoles(): array
    {
        $roles = config('permissions.roles');
        $superAdminRole = config('permissions.super_admin_role');
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();
        $options = [];

        foreach ($roles as $key => $details) {
            // Only super admins can see/assign the super_admin role
            if ($key === $superAdminRole && $currentUser->role !== $superAdminRole) {
                continue;
            }
            $options[] = [
                'value' => $key,
                'label' => $details['label'],
            ];
        }

        return $options;
    }
}
