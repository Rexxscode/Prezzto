<?php
namespace App\Middleware;

class TenantMiddleware {
    public static function handle() {
        // Ensure user can only access their own restaurant data
        $restaurantId = $_GET['restaurant_id'] ?? $_POST['restaurant_id'] ?? null;
        
        if ($restaurantId && $restaurantId != $GLOBALS['auth']->restaurant_id) {
            http_response_code(403);
            echo json_encode([
                'status' => 'error',
                'message' => 'Forbidden: Cannot access other restaurant data'
            ]);
            exit;
        }
        
        // For branch-specific operations
        $branchId = $_GET['branch_id'] ?? $_POST['branch_id'] ?? null;
        
        if ($branchId) {
            $branch = \App\Models\Branch::find($branchId);
            
            if (!$branch || $branch->restaurant_id != $GLOBALS['auth']->restaurant_id) {
                http_response_code(403);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Forbidden: Invalid branch access'
                ]);
                exit;
            }
            
            // Staff can only access their assigned branch
            if ($GLOBALS['auth']->role === 'staff' && 
                $GLOBALS['auth']->branch_id != $branchId) {
                http_response_code(403);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Forbidden: Staff can only access assigned branch'
                ]);
                exit;
            }
        }
    }
}