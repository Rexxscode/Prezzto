<?php
namespace App\Middleware;

class RoleMiddleware {
    
    /**
     * Check if user has required role or higher
     */
    public static function requireRole($requiredRole) {
        $userRole = $GLOBALS['auth']->role;
        
        $roleHierarchy = [
            'customer' => 0,
            'staff' => 1,
            'manager' => 2,
            'admin' => 3
        ];
        
        if (!isset($roleHierarchy[$userRole]) || !isset($roleHierarchy[$requiredRole])) {
            http_response_code(403);
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid role'
            ]);
            exit;
        }
        
        if ($roleHierarchy[$userRole] < $roleHierarchy[$requiredRole]) {
            http_response_code(403);
            echo json_encode([
                'status' => 'error',
                'message' => 'Insufficient permissions'
            ]);
            exit;
        }
    }
    
    /**
     * Admin only access
     */
    public static function adminOnly() {
        self::requireRole('admin');
    }
    
    /**
     * Manager or admin access
     */
    public static function managerOrHigher() {
        self::requireRole('manager');
    }
    
    /**
     * Staff or higher access
     */
    public static function staffOrHigher() {
        self::requireRole('staff');
    }
    
    /**
     * Check specific roles
     */
    public static function checkAnyRole($roles = []) {
        $userRole = $GLOBALS['auth']->role;
        
        if (!in_array($userRole, $roles)) {
            http_response_code(403);
            echo json_encode([
                'status' => 'error',
                'message' => 'Insufficient permissions'
            ]);
            exit;
        }
    }
    
    /**
     * Check if user is restaurant owner
     */
    public static function requireOwner() {
        $user = \App\Models\User::find($GLOBALS['auth']->id);
        $restaurant = \App\Models\Restaurant::find($GLOBALS['auth']->restaurant_id);
        
        if (!$restaurant || $restaurant->owner_id != $user->id) {
            http_response_code(403);
            echo json_encode([
                'status' => 'error',
                'message' => 'Only restaurant owner can perform this action'
            ]);
            exit;
        }
    }
}