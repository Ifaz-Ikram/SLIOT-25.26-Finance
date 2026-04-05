<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * EnsureUserHasRole Middleware
 *
 * Ensures only users with allowed roles can access the app.
 * Uses config/permissions.php for role definitions.
 * Role is now stored directly on the User model.
 */
class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$requiredPermissions  Optional specific permissions to check
     */
    public function handle(Request $request, Closure $next, string ...$requiredPermissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Check if user has a role
        if (! $user->role) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(403, 'Access denied. Your account does not have an assigned role.');
        }

        // Check if role is allowed to access the app
        $allowedRoles = config('permissions.allowed_roles', []);
        if (! in_array($user->role, $allowedRoles)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(403, 'Access denied. Your role does not have permission to access this system.');
        }

        // If specific permissions are required, check them
        if (! empty($requiredPermissions)) {
            $roleConfig = config("permissions.roles.{$user->role}");
            $userPermissions = $roleConfig['permissions'] ?? [];

            foreach ($requiredPermissions as $permission) {
                if (! in_array($permission, $userPermissions)) {
                    abort(403, 'Access denied. You do not have permission to perform this action.');
                }
            }
        }

        return $next($request);
    }
}
