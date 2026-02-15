<?php
namespace App\Controllers;

use App\Models\Restaurant;
use App\Models\Branch;
use App\Models\User;
use App\Models\Subscription;
use App\Helpers\ResponseHelper;
use App\Middleware\RoleMiddleware;

class RestaurantController {
    
    /**
     * Get all restaurants for authenticated user
     */
    public function index($params = []) {
        try {
            // Only admins can see all restaurants
            if ($GLOBALS['auth']->role === 'admin') {
                $restaurants = Restaurant::all();
            } else {
                $restaurants = Restaurant::byOwner($GLOBALS['auth']->id);
            }
            
            $restaurantsArray = array_map(function($restaurant) {
                return $this->enrichRestaurantData($restaurant);
            }, $restaurants);
            
            return ResponseHelper::success($restaurantsArray, 'Restaurants retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve restaurants', 500);
        }
    }
    
    /**
     * Get single restaurant
     */
    public function show($id) {
        try {
            $restaurant = Restaurant::find($id);
            
            if (!$restaurant) {
                return ResponseHelper::notFound('Restaurant not found');
            }
            
            // Check tenant isolation
            if ($restaurant->owner_id != $GLOBALS['auth']->id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            $restaurantData = $this->enrichRestaurantData($restaurant);
            
            return ResponseHelper::success($restaurantData, 'Restaurant retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve restaurant', 500);
        }
    }
    
    /**
     * Create new restaurant
     */
    public function store($data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            // Validation
            $requiredFields = ['name', 'address', 'phone', 'email'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field])) {
                    return ResponseHelper::error("{$field} is required", 400);
                }
            }
            
            // Check if user already has a restaurant (for non-admin)
            if ($GLOBALS['auth']->role !== 'admin') {
                $existing = Restaurant::byOwner($GLOBALS['auth']->id);
                if (count($existing) > 0) {
                    return ResponseHelper::error('You already have a restaurant. Only one restaurant per user is allowed.', 400);
                }
            }
            
            $restaurant = new Restaurant();
            $restaurant->name = $data['name'];
            $restaurant->owner_id = $GLOBALS['auth']->id;
            $restaurant->address = $data['address'];
            $restaurant->phone = $data['phone'];
            $restaurant->email = $data['email'];
            $restaurant->logo = $data['logo'] ?? null;
            $restaurant->subscription_tier = $data['subscription_tier'] ?? 'free';
            $restaurant->subscription_status = 'active';
            $restaurant->max_branches = $this->getMaxBranches($restaurant->subscription_tier);
            $restaurant->max_users = $this->getMaxUsers($restaurant->subscription_tier);
            
            $restaurant->save();
            
            // Create initial branch
            $branch = new Branch();
            $branch->restaurant_id = $restaurant->id;
            $branch->name = $data['branch_name'] ?? $data['name'];
            $branch->code = strtoupper(substr($data['name'], 0, 3)) . '001';
            $branch->address = $data['address'];
            $branch->phone = $data['phone'];
            $branch->capacity = $data['capacity'] ?? 50;
            $branch->is_active = true;
            $branch->save();
            
            // Create subscription record
            $subscription = new Subscription();
            $subscription->restaurant_id = $restaurant->id;
            $subscription->plan_name = ucfirst($restaurant->subscription_tier) . ' Plan';
            $subscription->plan_tier = $restaurant->subscription_tier;
            $subscription->price = $this->getPlanPrice($restaurant->subscription_tier);
            $subscription->billing_cycle = 'monthly';
            $subscription->start_date = date('Y-m-d');
            $subscription->end_date = date('Y-m-d', strtotime('+30 days'));
            $subscription->status = 'active';
            $subscription->auto_renew = true;
            $subscription->save();
            
            // Update user's restaurant_id
            $user = User::find($GLOBALS['auth']->id);
            $user->restaurant_id = $restaurant->id;
            $user->branch_id = $branch->id;
            $user->save();
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $restaurant->id,
                'branch_id' => $branch->id,
                'action' => 'RESTAURANT_CREATED',
                'entity_type' => 'restaurant',
                'entity_id' => $restaurant->id,
                'new_values' => json_encode($restaurant->toArray())
            ]);
            
            $restaurantData = $this->enrichRestaurantData($restaurant);
            
            return ResponseHelper::success($restaurantData, 'Restaurant created successfully', 201);
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to create restaurant: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Update restaurant
     */
    public function update($id, $data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            $restaurant = Restaurant::find($id);
            
            if (!$restaurant) {
                return ResponseHelper::notFound('Restaurant not found');
            }
            
            // Check tenant isolation
            if ($restaurant->owner_id != $GLOBALS['auth']->id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Check permissions - only owner or admin can update
            $user = User::find($GLOBALS['auth']->id);
            if ($restaurant->owner_id != $user->id && $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Only restaurant owner or admin can update restaurant');
            }
            
            // Update fields
            $updatableFields = ['name', 'address', 'phone', 'email', 'logo'];
            
            foreach ($updatableFields as $field) {
                if (isset($data[$field])) {
                    $restaurant->$field = $data[$field];
                }
            }
            
            $restaurant->save();
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $restaurant->id,
                'action' => 'RESTAURANT_UPDATED',
                'entity_type' => 'restaurant',
                'entity_id' => $restaurant->id,
                'new_values' => json_encode($restaurant->toArray())
            ]);
            
            $restaurantData = $this->enrichRestaurantData($restaurant);
            
            return ResponseHelper::success($restaurantData, 'Restaurant updated successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to update restaurant', 500);
        }
    }
    
    /**
     * Delete restaurant
     */
    public function destroy($id) {
        try {
            $restaurant = Restaurant::find($id);
            
            if (!$restaurant) {
                return ResponseHelper::notFound('Restaurant not found');
            }
            
            // Check tenant isolation
            if ($restaurant->owner_id != $GLOBALS['auth']->id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Check permissions
            if ($GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Only admins can delete restaurants');
            }
            
            // Check if restaurant has active orders or queues
            $activeOrders = \App\Models\Order::byBranch($restaurant->id);
            if (count($activeOrders) > 0) {
                return ResponseHelper::error('Cannot delete restaurant with existing orders', 400);
            }
            
            $restaurant->delete();
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $restaurant->id,
                'action' => 'RESTAURANT_DELETED',
                'entity_type' => 'restaurant',
                'entity_id' => $restaurant->id
            ]);
            
            return ResponseHelper::success([], 'Restaurant deleted successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to delete restaurant', 500);
        }
    }
    
    /**
     * Get restaurant statistics
     */
    public function getStats($id) {
        try {
            $restaurant = Restaurant::find($id);
            
            if (!$restaurant) {
                return ResponseHelper::notFound('Restaurant not found');
            }
            
            // Check tenant isolation
            if ($restaurant->owner_id != $GLOBALS['auth']->id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            $branches = $restaurant->branches();
            $users = $restaurant->users();
            
            // Get today's statistics
            $db = \App\Config\Database::getInstance();
            $today = date('Y-m-d');
            
            // Total queues today
            $branchIds = array_map(function($b) { return $b->id; }, $branches);
            $branchIdsStr = implode(',', $branchIds);
            
            $stmt = $db->query("SELECT COUNT(*) as total FROM queues WHERE branch_id IN ($branchIdsStr) AND DATE(created_at) = '$today'");
            $totalQueues = $stmt->fetch()['total'];
            
            // Total orders today
            $stmt = $db->query("SELECT COUNT(*) as total, SUM(total_amount) as revenue FROM orders WHERE branch_id IN ($branchIdsStr) AND DATE(created_at) = '$today' AND status = 'delivered' AND payment_status = 'paid'");
            $result = $stmt->fetch();
            $totalOrders = $result['total'];
            $totalRevenue = $result['revenue'] ?? 0;
            
            // Total expenses today
            $stmt = $db->query("SELECT SUM(amount) as total FROM expenses WHERE branch_id IN ($branchIdsStr) AND date = '$today'");
            $totalExpenses = $stmt->fetch()['total'] ?? 0;
            
            $stats = [
                'total_branches' => count($branches),
                'total_users' => count($users),
                'total_queues_today' => $totalQueues,
                'total_orders_today' => $totalOrders,
                'total_revenue_today' => $totalRevenue,
                'total_expenses_today' => $totalExpenses,
                'branches' => array_map(function($b) { return $b->toArray(); }, $branches),
                'subscription' => $restaurant->subscription() ? $restaurant->subscription()->toArray() : null
            ];
            
            return ResponseHelper::success($stats, 'Restaurant statistics retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve restaurant statistics', 500);
        }
    }
    
    /**
     * Enrich restaurant data with additional info
     */
    private function enrichRestaurantData($restaurant) {
        $data = $restaurant->toArray();
        
        // Add branch count
        $branches = $restaurant->branches();
        $data['branch_count'] = count($branches);
        
        // Add user count
        $users = $restaurant->users();
        $data['user_count'] = count($users);
        
        // Add subscription info
        $subscription = $restaurant->subscription();
        $data['subscription'] = $subscription ? $subscription->toArray() : null;
        
        // Add branches
        $data['branches'] = array_map(function($branch) {
            return $branch->toArray();
        }, $branches);
        
        return $data;
    }
    
    /**
     * Get max branches for tier
     */
    private function getMaxBranches($tier) {
        $limits = [
            'free' => 1,
            'basic' => 3,
            'premium' => 10,
            'enterprise' => -1 // Unlimited
        ];
        
        return $limits[$tier] ?? 1;
    }
    
    /**
     * Get max users for tier
     */
    private function getMaxUsers($tier) {
        $limits = [
            'free' => 5,
            'basic' => 10,
            'premium' => 25,
            'enterprise' => -1 // Unlimited
        ];
        
        return $limits[$tier] ?? 5;
    }
    
    /**
     * Get plan price
     */
    private function getPlanPrice($tier) {
        $prices = [
            'free' => 0,
            'basic' => 99000,
            'premium' => 299000,
            'enterprise' => 799000
        ];
        
        return $prices[$tier] ?? 0;
    }
}