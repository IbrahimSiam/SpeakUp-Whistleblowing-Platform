<?php
if (!isset($_SESSION['access_token']) || !isset($_SESSION['user'])) {
    header('Location: /index.php');
    exit;
}

/**
 * Check if the current user has a specific permission
 * @param string $permission Permission name to check
 * @return bool
 */
function hasPermission(string $permission): bool {
    $permissions = $_SESSION['user']['permissions'] ?? [];
    return in_array($permission, $permissions);
}

/**
 * Check if the current user has any of the specified permissions
 * @param array $permissions Array of permission names
 * @return bool
 */
function hasAnyPermission(array $permissions): bool {
    $userPermissions = $_SESSION['user']['permissions'] ?? [];
    return !empty(array_intersect($permissions, $userPermissions));
}

/**
 * Check if the current user has a specific role
 * @param string $role Role name to check
 * @return bool
 */
function hasRole(string $role): bool {
    return ($_SESSION['user']['role'] ?? '') === $role;
}

/**
 * Check if the current user has any of the specified roles
 * @param array $roles Array of role names
 * @return bool
 */
function hasAnyRole(array $roles): bool {
    return in_array($_SESSION['user']['role'] ?? '', $roles);
}

/**
 * Check if user is super admin (has all permissions)
 * @return bool
 */
function isSuperAdmin(): bool {
    return hasRole('super_admin');
}

/**
 * Require a specific permission to access a page
 * Redirects to dashboard with error if permission is not granted
 * @param string $permission Permission name required
 */
function requirePermission(string $permission): void {
    if (!isSuperAdmin() && !hasPermission($permission)) {
        $_SESSION['error_message'] = 'You do not have permission to access this page.';
        header('Location: /pages/dashboard.php');
        exit;
    }
}

/**
 * Require any of the specified permissions to access a page
 * @param array $permissions Array of permission names (user needs at least one)
 */
function requireAnyPermission(array $permissions): void {
    if (!isSuperAdmin() && !hasAnyPermission($permissions)) {
        $_SESSION['error_message'] = 'You do not have permission to access this page.';
        header('Location: /pages/dashboard.php');
        exit;
    }
}
