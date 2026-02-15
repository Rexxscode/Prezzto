<?php
namespace App\Controllers;

use App\Models\User;
use App\Models\Restaurant;
use App\Models\Branch;
use App\Helpers\ResponseHelper;
use App\Helpers\PasswordHelper;
use App\Middleware\RoleMiddleware;

class UserController {
    
    /**
     * Get all users
     */
    public function index($params = []) {
        try {
            $restaurantId = $params['restaurant_id'] ?? $_GET['restaurant_id'] ?? $GLOBALS['auth']->restaurant_id;
            $branchId = $params['branch_id'] ?? $_GET['branch_id'] ?? null;
            $role = $params['role'] ?? $_GET['role'] ?? null;
            $page = intval($params['page'] ?? $_GET['page'] ?? 1);
            $perPage = intval($params['per_page'] ?? $_GET['per_page'] ?? 20);
            
            // Check tenant isolation
            if ($restaurantId != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Build query
            $query = "SELECT * FROM users WHERE restaurant_id = ?";
            $queryParams = [$restaurantId];
            
            if ($branchId) {
                $query .= " AND branch_id = ?";
                $queryParams[] = $branchId;
            }
            
            if ($role) {
                $query .= " AND role = ?";
                $queryParams[] = $role;
            }
            
            $query .= " ORDER BY created_at DESC LIMIT ?, ?";
            $queryParams[] = ($page - 1) * $perPage;
            $queryParams[] = $perPage;
            
            $db = \App\Config\Database::getInstance();
            $stmt = $db->prepare($query);
            $stmt->execute($queryParams);
            $users = $stmt->fetchAll();
            
            // Remove password field
            foreach ($users as &$user) {
                unset($user['password']);
            }
            
            // Get total count
            $countQuery = "SELECT COUNT(*) as total FROM users WHERE restaurant_id = ?";
            $countParams = [$restaurantId];
            
            if ($branchId) {
                $countQuery .= " AND branch_id = ?";
                $countParams[] = $branchId;
            }
            
            if ($role) {
                $countQuery .= " AND role = ?";
                $countParams[] = $role;
            }
            
            $countStmt = $db->prepare($countQuery);
            $countStmt->execute($countParams);
            $total = $countStmt->fetch()['total'];
            
            return ResponseHelper::paginated($users, $total, $page, $perPage, 'Users retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve users', 500);
        }
    }
    
    /**
     * Get single user
     */
    public function show($id) {
        try {
            $user = User::find($id);
            
            if (!$user) {
                return ResponseHelper::notFound('User not found');
            }
            
            // Check tenant isolation
            if ($user->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            $userData = $user->toArray();
            unset($userData['password']);
            
            return ResponseHelper::success($userData, 'User retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve user', 500);
        }
    }
    
    /**
     * Create new user
     */
    public function store($data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            // Check permissions
            if (!in_array($GLOBALS['auth']->role, ['admin', 'manager'])) {
                return ResponseHelper::forbidden('Only managers and admins can create users');
            }
            
            // Validation
            $requiredFields = ['name', 'email', 'role'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field])) {
                    return ResponseHelper::error("{$field} is required", 400);
                }
            }
            
            // Check tenant isolation
            if ($data['restaurant_id'] != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Check if email already exists
            $existingUser = User::where('email', $data['email']);
            if ($existingUser) {
                return ResponseHelper::error('Email already exists', 400);
            }
            
            // Validate password strength
            if (isset($data['password'])) {
                $passwordValidation = PasswordHelper::validateStrength($data['password']);
                if ($passwordValidation !== true) {
                    return ResponseHelper::validationError($passwordValidation, 'Password does not meet requirements');
                }
            }
            
            $user = new User();
            $user->restaurant_id = $data['restaurant_id'];
            $user->branch_id = $data['branch_id'] ?? null;
            $user->name = $data['name'];
            $user->email = $data['email'];
            $user->role = $data['role'];
            $user->phone = $data['phone'] ?? null;
            $user->avatar = $data['avatar'] ?? null;
            $user->is_active = $data['is_active'] ?? true;
            
            // Set password (auto-generate if not provided)
            if (isset($data['password'])) {
                $user->password = $data['password'];
            } else {
                $tempPassword = PasswordHelper::generateRandom(12);
                $user->password = $tempPassword;
                // TODO: Send email with temporary password
            }
            
            $user->save();
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id,
                'branch_id' => $data['branch_id'] ?? null,
                'action' => 'USER_CREATED',
                'entity_type' => 'user',
                'entity_id' => $user->id,
                'new_values' => json_encode($user->toArray())
            ]);
            
            $userData = $user->toArray();
            unset($userData['password']);
            
            return ResponseHelper::success($userData, 'User created successfully', 201);
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to create user: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Update user
     */
    public function update($id, $data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            $user = User::find($id);
            
            if (!$user) {
                return ResponseHelper::notFound('User not found');
            }
            
            // Check tenant isolation
            if ($user->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Check permissions - users can only update their own profile or need manager/admin role
            if ($id != $GLOBALS['auth']->id && !in_array($GLOBALS['auth']->role, ['admin', 'manager'])) {
                return ResponseHelper::forbidden('You can only update your own profile');
            }
            
            // Prevent role escalation
            if (isset($data['role']) && $data['role'] !== $user->role) {
                if ($GLOBALS['auth']->role !== 'admin') {
                    return ResponseHelper::forbidden('Only admins can change user roles');
                }
            }
            
            // Update fields
            $updatableFields = ['name', 'email', 'phone', 'avatar', 'is_active', 'role', 'branch_id'];
            
            foreach ($updatableFields as $field) {
                if (isset($data[$field])) {
                    if ($field === 'email') {
                        // Check if email already exists (excluding current user)
                        $existingUser = User::where('email', $data['email']);
                        if ($existingUser && $existingUser->id != $id) {
                            return ResponseHelper::error('Email already exists', 400);
                        }
                    }
                    $user->$field = $data[$field];
                }
            }
            
            // Update password if provided
            if (isset($data['password'])) {
                // Validate old password if user is updating their own password
                if ($id == $GLOBALS['auth']->id && isset($data['old_password'])) {
                    if (!PasswordHelper::verify($data['old_password'], $user->password)) {
                        return ResponseHelper::error('Invalid old password', 400);
                    }
                } elseif ($id != $GLOBALS['auth']->id) {
                    // Only admin/manager can reset other users' passwords without old password
                    if (!in_array($GLOBALS['auth']->role, ['admin', 'manager'])) {
                        return ResponseHelper::forbidden('Cannot change other users\' password');
                    }
                } else {
                    return ResponseHelper::error('Old password is required', 400);
                }
                
                // Validate new password strength
                $passwordValidation = PasswordHelper::validateStrength($data['password']);
                if ($passwordValidation !== true) {
                    return ResponseHelper::validationError($passwordValidation, 'Password does not meet requirements');
                }
                
                $user->password = $data['password'];
            }
            
            $user->save();
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id,
                'branch_id' => $user->branch_id,
                'action' => 'USER_UPDATED',
                'entity_type' => 'user',
                'entity_id' => $user->id,
                'new_values' => json_encode($user->toArray())
            ]);
            
            $userData = $user->toArray();
            unset($userData['password']);
            
            return ResponseHelper::success($userData, 'User updated successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to update user', 500);
        }
    }
    
    /**
     * Delete user
     */
    public function destroy($id) {
        try {
            $user = User::find($id);
            
            if (!$user) {
                return ResponseHelper::notFound('User not found');
            }
            
            // Check tenant isolation
            if ($user->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Check permissions
            if ($GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Only admins can delete users');
            }
            
            // Prevent deleting self
            if ($id == $GLOBALS['auth']->id) {
                return ResponseHelper::error('Cannot delete your own account', 400);
            }
            
            // Check if user has any dependencies
            $db = \App\Config\Database::getInstance();
            
            // Check orders created by user
            $stmt = $db->prepare("SELECT COUNT(*) as total FROM orders WHERE branch_id IN (SELECT id FROM branches WHERE restaurant_id = ?) AND created_by = ?");
            $stmt->execute([$user->restaurant_id, $id]);
            $orderCount = $stmt->fetch()['total'];
            
            if ($orderCount > 0) {
                return ResponseHelper::error('Cannot delete user with existing orders', 400);
            }
            
            $user->delete();
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id,
                'action' => 'USER_DELETED',
                'entity_type' => 'user',
                'entity_id' => $user->id
            ]);
            
            return ResponseHelper::success([], 'User deleted successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to delete user', 500);
        }
    }
    
    /**
     * Get current user profile
     */
    public function getProfile() {
        try {
            $user = User::find($GLOBALS['auth']->id);
            
            if (!$user) {
                return ResponseHelper::notFound('User not found');
            }
            
            $userData = $user->toArray();
            unset($userData['password']);
            
            // Add restaurant and branch info
            $restaurant = Restaurant::find($user->restaurant_id);
            if ($restaurant) {
                $userData['restaurant'] = $restaurant->toArray();
            }
            
            if ($user->branch_id) {
                $branch = Branch::find($user->branch_id);
                if ($branch) {
                    $userData['branch'] = $branch->toArray();
                }
            }
            
            return ResponseHelper::success($userData, 'Profile retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve profile', 500);
        }
    }
    
    /**
     * Update current user profile
     */
    public function updateProfile($data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            return $this->update($GLOBALS['auth']->id, $data);
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to update profile', 500);
        }
    }
    
    /**
     * Change password
     */
    public function changePassword($data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            // Validation
            if (!isset($data['old_password']) || !isset($data['new_password'])) {
                return ResponseHelper::error('Old password and new password are required', 400);
            }
            
            $user = User::find($GLOBALS['auth']->id);
            
            if (!$user) {
                return ResponseHelper::notFound('User not found');
            }
            
            // Verify old password
            if (!PasswordHelper::verify($data['old_password'], $user->password)) {
                return ResponseHelper::error('Invalid old password', 400);
            }
            
            // Validate new password strength
            $passwordValidation = PasswordHelper::validateStrength($data['new_password']);
            if ($passwordValidation !== true) {
                return ResponseHelper::validationError($passwordValidation, 'New password does not meet requirements');
            }
            
            // Update password
            $user->password = $data['new_password'];
            $user->save();
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id,
                'action' => 'PASSWORD_CHANGED',
                'entity_type' => 'user',
                'entity_id' => $user->id
            ]);
            
            return ResponseHelper::success([], 'Password changed successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to change password', 500);
        }
    }
}