<?php
namespace App\Controllers;

use App\Models\User;
use App\Models\Restaurant;
use App\Models\Branch;
use App\Models\Subscription;
use App\Models\AuditLog;
use App\Helpers\ResponseHelper;
use App\Middleware\RoleMiddleware;

class AdminController {
    
    /**
     * Constructor - ensure admin access
     */
    public function __construct() {
        RoleMiddleware::adminOnly();
    }
    
    /**
     * Get all users (admin only)
     */
    public function getUsers($params = []) {
        try {
            $page = intval($params['page'] ?? $_GET['page'] ?? 1);
            $perPage = intval($params['per_page'] ?? $_GET['per_page'] ?? 20);
            $role = $params['role'] ?? $_GET['role'] ?? null;
            $restaurantId = $params['restaurant_id'] ?? $_GET['restaurant_id'] ?? null;
            
            $query = "SELECT * FROM users WHERE 1=1";
            $queryParams = [];
            
            if ($role) {
                $query .= " AND role = ?";
                $queryParams[] = $role;
            }
            
            if ($restaurantId) {
                $query .= " AND restaurant_id = ?";
                $queryParams[] = $restaurantId;
            }
            
            $query .= " ORDER BY created_at DESC LIMIT ?, ?";
            $queryParams[] = ($page - 1) * $perPage;
            $queryParams[] = $perPage;
            
            $db = \App\Config\Database::getInstance();
            $stmt = $db->prepare($query);
            $stmt->execute($queryParams);
            $users = $stmt->fetchAll();
            
            // Get total count
            $countQuery = "SELECT COUNT(*) as total FROM users WHERE 1=1";
            $countParams = [];
            
            if ($role) {
                $countQuery .= " AND role = ?";
                $countParams[] = $role;
            }
            
            if ($restaurantId) {
                $countQuery .= " AND restaurant_id = ?";
                $countParams[] = $restaurantId;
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
     * Get all restaurants (admin only)
     */
    public function getRestaurants($params = []) {
        try {
            $page = intval($params['page'] ?? $_GET['page'] ?? 1);
            $perPage = intval($params['per_page'] ?? $_GET['per_page'] ?? 20);
            $status = $params['status'] ?? $_GET['status'] ?? null;
            
            $query = "SELECT r.*, u.name as owner_name, u.email as owner_email 
                      FROM restaurants r 
                      LEFT JOIN users u ON r.owner_id = u.id 
                      WHERE 1=1";
            $queryParams = [];
            
            if ($status) {
                $query .= " AND r.subscription_status = ?";
                $queryParams[] = $status;
            }
            
            $query .= " ORDER BY r.created_at DESC LIMIT ?, ?";
            $queryParams[] = ($page - 1) * $perPage;
            $queryParams[] = $perPage;
            
            $db = \App\Config\Database::getInstance();
            $stmt = $db->prepare($query);
            $stmt->execute($queryParams);
            $restaurants = $stmt->fetchAll();
            
            // Get total count
            $countQuery = "SELECT COUNT(*) as total FROM restaurants WHERE 1=1";
            $countParams = [];
            
            if ($status) {
                $countQuery .= " AND subscription_status = ?";
                $countParams[] = $status;
            }
            
            $countStmt = $db->prepare($countQuery);
            $countStmt->execute($countParams);
            $total = $countStmt->fetch()['total'];
            
            // Add branch count and user count to each restaurant
            foreach ($restaurants as &$restaurant) {
                $restaurant['branch_count'] = Branch::byRestaurant($restaurant['id']).count();
                $restaurant['user_count'] = User::byRestaurant($restaurant['id']).count();
                $restaurant['active_subscription'] = Subscription::activeForRestaurant($restaurant['id']);
            }
            
            return ResponseHelper::paginated($restaurants, $total, $page, $perPage, 'Restaurants retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve restaurants', 500);
        }
    }
    
    /**
     * Get all branches (admin only)
     */
    public function getBranches($params = []) {
        try {
            $page = intval($params['page'] ?? $_GET['page'] ?? 1);
            $perPage = intval($params['per_page'] ?? $_GET['per_page'] ?? 20);
            $restaurantId = $params['restaurant_id'] ?? $_GET['restaurant_id'] ?? null;
            
            $query = "SELECT b.*, r.name as restaurant_name 
                      FROM branches b 
                      LEFT JOIN restaurants r ON b.restaurant_id = r.id 
                      WHERE 1=1";
            $queryParams = [];
            
            if ($restaurantId) {
                $query .= " AND b.restaurant_id = ?";
                $queryParams[] = $restaurantId;
            }
            
            $query .= " ORDER BY b.created_at DESC LIMIT ?, ?";
            $queryParams[] = ($page - 1) * $perPage;
            $queryParams[] = $perPage;
            
            $db = \App\Config\Database::getInstance();
            $stmt = $db->prepare($query);
            $stmt->execute($queryParams);
            $branches = $stmt->fetchAll();
            
            // Get total count
            $countQuery = "SELECT COUNT(*) as total FROM branches WHERE 1=1";
            $countParams = [];
            
            if ($restaurantId) {
                $countQuery .= " AND restaurant_id = ?";
                $countParams[] = $restaurantId;
            }
            
            $countStmt = $db->prepare($countQuery);
            $countStmt->execute($countParams);
            $total = $countStmt->fetch()['total'];
            
            return ResponseHelper::paginated($branches, $total, $page, $perPage, 'Branches retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve branches', 500);
        }
    }
    
    /**
     * Get system statistics (admin only)
     */
    public function getSystemStats() {
        try {
            $db = \App\Config\Database::getInstance();
            
            // Total users
            $stmt = $db->query("SELECT COUNT(*) as total FROM users");
            $totalUsers = $stmt->fetch()['total'];
            
            // Total restaurants
            $stmt = $db->query("SELECT COUNT(*) as total FROM restaurants");
            $totalRestaurants = $stmt->fetch()['total'];
            
            // Total branches
            $stmt = $db->query("SELECT COUNT(*) as total FROM branches");
            $totalBranches = $stmt->fetch()['total'];
            
            // Active subscriptions
            $stmt = $db->query("SELECT COUNT(*) as total FROM subscriptions WHERE status = 'active'");
            $activeSubscriptions = $stmt->fetch()['total'];
            
            // Total revenue (all time)
            $stmt = $db->query("SELECT SUM(total_amount) as total FROM orders WHERE status = 'delivered' AND payment_status = 'paid'");
            $totalRevenue = $stmt->fetch()['total'] ?? 0;
            
            // Today's queues
            $stmt = $db->query("SELECT COUNT(*) as total FROM queues WHERE DATE(created_at) = CURDATE()");
            $todayQueues = $stmt->fetch()['total'];
            
            // Today's orders
            $stmt = $db->query("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE() AND status = 'delivered'");
            $todayOrders = $stmt->fetch()['total'];
            
            return ResponseHelper::success([
                'total_users' => $totalUsers,
                'total_restaurants' => $totalRestaurants,
                'total_branches' => $totalBranches,
                'active_subscriptions' => $activeSubscriptions,
                'total_revenue' => $totalRevenue,
                'today_queues' => $todayQueues,
                'today_orders' => $todayOrders
            ], 'System statistics retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve system statistics', 500);
        }
    }
    
    /**
     * Update user status (activate/deactivate)
     */
    public function updateUserStatus($userId, $data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            $isActive = $data['is_active'] ?? true;
            
            $user = User::find($userId);
            if (!$user) {
                return ResponseHelper::notFound('User not found');
            }
            
            $user->is_active = $isActive;
            $user->save();
            
            // Log audit
            AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id,
                'action' => $isActive ? 'USER_ACTIVATED' : 'USER_DEACTIVATED',
                'entity_type' => 'user',
                'entity_id' => $userId,
                'new_values' => json_encode(['is_active' => $isActive])
            ]);
            
            return ResponseHelper::success($user->toArray(), 'User status updated successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to update user status', 500);
        }
    }
    
    /**
     * Suspend restaurant
     */
    public function suspendRestaurant($restaurantId) {
        try {
            $restaurant = Restaurant::find($restaurantId);
            if (!$restaurant) {
                return ResponseHelper::notFound('Restaurant not found');
            }
            
            $restaurant->subscription_status = 'suspended';
            $restaurant->save();
            
            // Log audit
            AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $restaurantId,
                'action' => 'RESTAURANT_SUSPENDED',
                'entity_type' => 'restaurant',
                'entity_id' => $restaurantId
            ]);
            
            return ResponseHelper::success($restaurant->toArray(), 'Restaurant suspended successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to suspend restaurant', 500);
        }
    }
    
    /**
     * Activate restaurant
     */
    public function activateRestaurant($restaurantId) {
        try {
            $restaurant = Restaurant::find($restaurantId);
            if (!$restaurant) {
                return ResponseHelper::notFound('Restaurant not found');
            }
            
            $restaurant->subscription_status = 'active';
            $restaurant->save();
            
            // Log audit
            AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $restaurantId,
                'action' => 'RESTAURANT_ACTIVATED',
                'entity_type' => 'restaurant',
                'entity_id' => $restaurantId
            ]);
            
            return ResponseHelper::success($restaurant->toArray(), 'Restaurant activated successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to activate restaurant', 500);
        }
    }
    
    /**
     * Get audit logs (admin only)
     */
    public function getAuditLogs($params = []) {
        try {
            $page = intval($params['page'] ?? $_GET['page'] ?? 1);
            $perPage = intval($params['per_page'] ?? $_GET['per_page'] ?? 50);
            $action = $params['action'] ?? $_GET['action'] ?? null;
            $userId = $params['user_id'] ?? $_GET['user_id'] ?? null;
            $startDate = $params['start_date'] ?? $_GET['start_date'] ?? null;
            $endDate = $params['end_date'] ?? $_GET['end_date'] ?? null;
            
            $query = "SELECT al.*, u.name as user_name, r.name as restaurant_name 
                      FROM audit_logs al
                      LEFT JOIN users u ON al.user_id = u.id
                      LEFT JOIN restaurants r ON al.restaurant_id = r.id
                      WHERE 1=1";
            $queryParams = [];
            
            if ($action) {
                $query .= " AND al.action = ?";
                $queryParams[] = $action;
            }
            
            if ($userId) {
                $query .= " AND al.user_id = ?";
                $queryParams[] = $userId;
            }
            
            if ($startDate && $endDate) {
                $query .= " AND DATE(al.created_at) BETWEEN ? AND ?";
                $queryParams[] = $startDate;
                $queryParams[] = $endDate;
            }
            
            $query .= " ORDER BY al.created_at DESC LIMIT ?, ?";
            $queryParams[] = ($page - 1) * $perPage;
            $queryParams[] = $perPage;
            
            $db = \App\Config\Database::getInstance();
            $stmt = $db->prepare($query);
            $stmt->execute($queryParams);
            $logs = $stmt->fetchAll();
            
            // Get total count
            $countQuery = "SELECT COUNT(*) as total FROM audit_logs WHERE 1=1";
            $countParams = [];
            
            if ($action) {
                $countQuery .= " AND action = ?";
                $countParams[] = $action;
            }
            
            if ($userId) {
                $countQuery .= " AND user_id = ?";
                $countParams[] = $userId;
            }
            
            if ($startDate && $endDate) {
                $countQuery .= " AND DATE(created_at) BETWEEN ? AND ?";
                $countParams[] = $startDate;
                $countParams[] = $endDate;
            }
            
            $countStmt = $db->prepare($countQuery);
            $countStmt->execute($countParams);
            $total = $countStmt->fetch()['total'];
            
            return ResponseHelper::paginated($logs, $total, $page, $perPage, 'Audit logs retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve audit logs', 500);
        }
    }
    
    /**
     * Get expiring subscriptions (admin only)
     */
    public function getExpiringSubscriptions() {
        try {
            $subscriptions = Subscription::expiringSoon(7);
            
            $result = [];
            foreach ($subscriptions as $subscription) {
                $restaurant = $subscription->restaurant();
                $result[] = [
                    'subscription' => $subscription->toArray(),
                    'restaurant' => $restaurant ? $restaurant->toArray() : null
                ];
            }
            
            return ResponseHelper::success($result, 'Expiring subscriptions retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve expiring subscriptions', 500);
        }
    }
}