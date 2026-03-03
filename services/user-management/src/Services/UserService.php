<?php

namespace App\Services;

use App\Models\User;
use App\Models\Role;
use App\Models\UserActivity;

class UserService
{
    /**
     * Create new user
     */
    public function createUser(array $data, int $createdBy): ?array
    {
        // Validate email
        if (User::emailExists($data['email'])) {
            throw new \Exception('Email already exists');
        }

        // Create user
        $userId = User::create($data);

        if (!$userId) {
            throw new \Exception('Failed to create user');
        }

        // Log activity
        UserActivity::log([
            'user_id' => $createdBy,
            'action' => 'user_created',
            'description' => "Created user: {$data['email']}",
        ]);

        return User::findById($userId);
    }

    /**
     * Update user
     */
    public function updateUser(int $id, array $data, int $updatedBy): ?array
    {
        // Check if email is being changed and if it exists
        if (isset($data['email']) && User::emailExists($data['email'], $id)) {
            throw new \Exception('Email already exists');
        }

        // Update user
        $updated = User::update($id, $data);

        if (!$updated) {
            throw new \Exception('Failed to update user');
        }

        // Log activity
        UserActivity::log([
            'user_id' => $updatedBy,
            'action' => 'user_updated',
            'description' => "Updated user ID: {$id}",
        ]);

        return User::findById($id);
    }

    /**
     * Delete user
     */
    public function deleteUser(int $id, int $deletedBy): bool
    {
        $user = User::findById($id);
        if (!$user) {
            throw new \Exception('User not found');
        }

        // Prevent self-deletion
        if ($id === $deletedBy) {
            throw new \Exception('Cannot delete your own account');
        }

        $deleted = User::delete($id);

        if ($deleted) {
            UserActivity::log([
                'user_id' => $deletedBy,
                'action' => 'user_deleted',
                'description' => "Deleted user: {$user['email']}",
            ]);
        }

        return $deleted;
    }

    /**
     * Activate user
     */
    public function activateUser(int $id, int $activatedBy): bool
    {
        $activated = User::activate($id);

        if ($activated) {
            UserActivity::log([
                'user_id' => $activatedBy,
                'action' => 'user_activated',
                'description' => "Activated user ID: {$id}",
            ]);
        }

        return $activated;
    }

    /**
     * Deactivate user
     */
    public function deactivateUser(int $id, int $deactivatedBy): bool
    {
        // Prevent self-deactivation
        if ($id === $deactivatedBy) {
            throw new \Exception('Cannot deactivate your own account');
        }

        $deactivated = User::deactivate($id);

        if ($deactivated) {
            UserActivity::log([
                'user_id' => $deactivatedBy,
                'action' => 'user_deactivated',
                'description' => "Deactivated user ID: {$id}",
            ]);
        }

        return $deactivated;
    }

    /**
     * Change password
     */
    public function changePassword(int $id, string $currentPassword, string $newPassword, int $changedBy): bool
    {
        $user = User::findByEmail($id); // Get full user with password hash

        if (!$user) {
            throw new \Exception('User not found');
        }

        // Verify current password (only if changing own password)
        if ($id === $changedBy) {
            $userFull = User::findByEmail($user['email']);
            if (!password_verify($currentPassword, $userFull['password_hash'])) {
                throw new \Exception('Current password is incorrect');
            }
        }

        // Update password
        $updated = User::update($id, ['password' => $newPassword]);

        if ($updated) {
            UserActivity::logPasswordChange($id);
        }

        return $updated;
    }

    /**
     * Reset password (admin action)
     */
    public function resetPassword(int $id, string $newPassword, int $resetBy): bool
    {
        $updated = User::update($id, ['password' => $newPassword]);

        if ($updated) {
            UserActivity::log([
                'user_id' => $resetBy,
                'action' => 'password_reset',
                'description' => "Reset password for user ID: {$id}",
            ]);
        }

        return $updated;
    }

    /**
     * Validate user data
     */
    public function validateUser(array $data, bool $isUpdate = false): array
    {
        $errors = [];

        if (!$isUpdate || isset($data['email'])) {
            if (empty($data['email'])) {
                $errors['email'] = 'Email is required';
            } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Invalid email format';
            }
        }

        if (!$isUpdate || isset($data['password'])) {
            if (!$isUpdate && empty($data['password'])) {
                $errors['password'] = 'Password is required';
            } elseif (!empty($data['password']) && strlen($data['password']) < 8) {
                $errors['password'] = 'Password must be at least 8 characters';
            }
        }

        if (!$isUpdate || isset($data['role_id'])) {
            if (empty($data['role_id'])) {
                $errors['role_id'] = 'Role is required';
            } else {
                $role = Role::findById($data['role_id']);
                if (!$role) {
                    $errors['role_id'] = 'Invalid role';
                }
            }
        }

        return $errors;
    }

    /**
     * Get user with details
     */
    public function getUserDetails(int $id): ?array
    {
        $user = User::findById($id);
        if (!$user) {
            return null;
        }

        // Get permissions
        $user['permissions'] = User::getUserPermissions($id);

        // Get role details
        if ($user['role_id']) {
            $user['role_details'] = Role::getWithPermissions($user['role_id']);
        }

        return $user;
    }

    /**
     * Search users
     */
    public function searchUsers(array $filters): array
    {
        return User::getAll($filters);
    }

    /**
     * Get user statistics
     */
    public function getStatistics(): array
    {
        return User::getStatistics();
    }
}
