<?php
namespace App\Controllers;

use App\Models\Order;
use App\Models\Queue;
use App\Models\Branch;
use App\Helpers\ResponseHelper;
use App\Middleware\RoleMiddleware;

class OrderController {
    
    /**
     * Get all orders
     */
    public function index($params = []) {
        try {
            $branchId = $params['branch_id'] ?? $_GET['branch_id'] ?? null;
            $status = $params['status'] ?? $_GET['status'] ?? null;
            $page = intval($params['page'] ?? $_GET['page'] ?? 1);
            $perPage = intval($params['per_page'] ?? $_GET['per_page'] ?? 20);
            
            // Check permissions
            if (!in_array($GLOBALS['auth']->role, ['admin', 'manager', 'staff'])) {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Build query
            $query = "SELECT * FROM orders WHERE 1=1";
            $queryParams = [];
            
            // Apply branch filter
            if ($branchId) {
                $query .= " AND branch_id = ?";
                $queryParams[] = $branchId;
                
                // Check tenant isolation
                $branch = Branch::find($branchId);
                if ($branch && $branch->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                    $GLOBALS['auth']->role !== 'admin') {
                    return ResponseHelper::forbidden('Access denied');
                }
            } else {
                // For non-admin users, only show orders from their restaurant
                if ($GLOBALS['auth']->role !== 'admin') {
                    $query .= " AND branch_id IN (SELECT id FROM branches WHERE restaurant_id = ?)";
                    $queryParams[] = $GLOBALS['auth']->restaurant_id;
                }
            }
            
            // Apply status filter
            if ($status) {
                $query .= " AND status = ?";
                $queryParams[] = $status;
            }
            
            $query .= " ORDER BY created_at DESC LIMIT ?, ?";
            $queryParams[] = ($page - 1) * $perPage;
            $queryParams[] = $perPage;
            
            $db = \App\Config\Database::getInstance();
            $stmt = $db->prepare($query);
            $stmt->execute($queryParams);
            $orders = $stmt->fetchAll();
            
            // Decode items JSON
            foreach ($orders as &$order) {
                if ($order['items']) {
                    $order['items'] = json_decode($order['items'], true);
                }
            }
            
            // Get total count
            $countQuery = "SELECT COUNT(*) as total FROM orders WHERE 1=1";
            $countParams = [];
            
            if ($branchId) {
                $countQuery .= " AND branch_id = ?";
                $countParams[] = $branchId;
            }
            
            if ($status) {
                $countQuery .= " AND status = ?";
                $countParams[] = $status;
            }
            
            if ($GLOBALS['auth']->role !== 'admin' && !$branchId) {
                $countQuery .= " AND branch_id IN (SELECT id FROM branches WHERE restaurant_id = ?)";
                $countParams[] = $GLOBALS['auth']->restaurant_id;
            }
            
            $countStmt = $db->prepare($countQuery);
            $countStmt->execute($countParams);
            $total = $countStmt->fetch()['total'];
            
            return ResponseHelper::paginated($orders, $total, $page, $perPage, 'Orders retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve orders', 500);
        }
    }
    
    /**
     * Get single order
     */
    public function show($id) {
        try {
            $order = Order::find($id);
            
            if (!$order) {
                return ResponseHelper::notFound('Order not found');
            }
            
            // Check tenant isolation
            $branch = $order->branch();
            if ($branch && $branch->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            return ResponseHelper::success($order->toArray(), 'Order retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve order', 500);
        }
    }
    
    /**
     * Create new order
     */
    public function store($data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            // Check permissions
            if (!in_array($GLOBALS['auth']->role, ['admin', 'manager', 'staff'])) {
                return ResponseHelper::forbidden('Only staff and above can create orders');
            }
            
            // Validation
            $requiredFields = ['branch_id', 'items'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field])) {
                    return ResponseHelper::error("{$field} is required", 400);
                }
            }
            
            // Check tenant isolation
            $branch = Branch::find($data['branch_id']);
            if (!$branch) {
                return ResponseHelper::error('Branch not found', 404);
            }
            
            if ($branch->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Generate order number
            $orderNumber = $this->generateOrderNumber($data['branch_id']);
            
            $order = new Order();
            $order->branch_id = $data['branch_id'];
            $order->queue_id = $data['queue_id'] ?? null;
            $order->order_number = $orderNumber;
            $order->customer_name = $data['customer_name'] ?? 'Walk-in';
            $order->table_number = $data['table_number'] ?? null;
            $order->status = $data['status'] ?? 'pending';
            $order->items = $data['items'];
            $order->notes = $data['notes'] ?? null;
            $order->payment_method = $data['payment_method'] ?? 'cash';
            $order->payment_status = $data['payment_status'] ?? 'pending';
            
            // Calculate total
            $order->calculateTotal();
            
            $order->save();
            
            // Create queue if not exists and customer info provided
            if (!isset($data['queue_id']) && isset($data['customer_name'])) {
                $queueData = [
                    'branch_id' => $data['branch_id'],
                    'customer_name' => $data['customer_name'],
                    'customer_phone' => $data['customer_phone'] ?? null,
                    'party_size' => $data['party_size'] ?? 1,
                    'status' => 'served'
                ];
                
                $queue = \App\Services\QueueService::addToQueue($queueData);
                $order->queue_id = $queue->id;
                $order->save();
            }
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id,
                'branch_id' => $data['branch_id'],
                'action' => 'ORDER_CREATED',
                'entity_type' => 'order',
                'entity_id' => $order->id,
                'new_values' => json_encode($order->toArray())
            ]);
            
            return ResponseHelper::success($order->toArray(), 'Order created successfully', 201);
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to create order: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Update order
     */
    public function update($id, $data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            $order = Order::find($id);
            
            if (!$order) {
                return ResponseHelper::notFound('Order not found');
            }
            
            // Check tenant isolation
            $branch = $order->branch();
            if ($branch && $branch->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Check permissions
            if (!in_array($GLOBALS['auth']->role, ['admin', 'manager', 'staff'])) {
                return ResponseHelper::forbidden('Only staff and above can update orders');
            }
            
            // Update fields
            $updatableFields = ['queue_id', 'customer_name', 'table_number', 'status',
                               'items', 'notes', 'payment_method', 'payment_status', 'total_amount'];
            
            foreach ($updatableFields as $field) {
                if (isset($data[$field])) {
                    if ($field === 'items' && is_array($data[$field])) {
                        $order->$field = $data[$field];
                        // Recalculate total if items changed
                        $order->calculateTotal();
                    } else {
                        $order->$field = $data[$field];
                    }
                }
            }
            
            // If status is delivered and payment status is paid, set completed_at
            if ($order->status === 'delivered' && $order->payment_status === 'paid' && !$order->completed_at) {
                $order->completed_at = date('Y-m-d H:i:s');
            }
            
            $order->save();
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id,
                'branch_id' => $order->branch_id,
                'action' => 'ORDER_UPDATED',
                'entity_type' => 'order',
                'entity_id' => $order->id,
                'new_values' => json_encode($order->toArray())
            ]);
            
            return ResponseHelper::success($order->toArray(), 'Order updated successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to update order', 500);
        }
    }
    
    /**
     * Delete order
     */
    public function destroy($id) {
        try {
            $order = Order::find($id);
            
            if (!$order) {
                return ResponseHelper::notFound('Order not found');
            }
            
            // Check tenant isolation
            $branch = $order->branch();
            if ($branch && $branch->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Check permissions
            if ($GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Only admins can delete orders');
            }
            
            $order->delete();
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id,
                'branch_id' => $order->branch_id,
                'action' => 'ORDER_DELETED',
                'entity_type' => 'order',
                'entity_id' => $order->id
            ]);
            
            return ResponseHelper::success([], 'Order deleted successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to delete order', 500);
        }
    }
    
    /**
     * Mark order as paid
     */
    public function markAsPaid($id, $data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            $order = Order::find($id);
            
            if (!$order) {
                return ResponseHelper::notFound('Order not found');
            }
            
            // Check tenant isolation
            $branch = $order->branch();
            if ($branch && $branch->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            $paymentMethod = $data['payment_method'] ?? 'cash';
            $order->markAsPaid($paymentMethod);
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id,
                'branch_id' => $order->branch_id,
                'action' => 'ORDER_PAID',
                'entity_type' => 'order',
                'entity_id' => $order->id,
                'new_values' => json_encode(['payment_status' => 'paid', 'payment_method' => $paymentMethod])
            ]);
            
            return ResponseHelper::success($order->toArray(), 'Order marked as paid successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to mark order as paid', 500);
        }
    }
    
    /**
     * Complete order
     */
    public function completeOrder($id) {
        try {
            $order = Order::find($id);
            
            if (!$order) {
                return ResponseHelper::notFound('Order not found');
            }
            
            // Check tenant isolation
            $branch = $order->branch();
            if ($branch && $branch->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            $order->complete();
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id,
                'branch_id' => $order->branch_id,
                'action' => 'ORDER_COMPLETED',
                'entity_type' => 'order',
                'entity_id' => $order->id
            ]);
            
            return ResponseHelper::success($order->toArray(), 'Order completed successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to complete order', 500);
        }
    }
    
    /**
     * Get today's orders summary
     */
    public function getTodaySummary($branchId = null) {
        try {
            $db = \App\Config\Database::getInstance();
            $today = date('Y-m-d');
            
            if ($branchId) {
                // Check tenant isolation
                $branch = Branch::find($branchId);
                if ($branch && $branch->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                    $GLOBALS['auth']->role !== 'admin') {
                    return ResponseHelper::forbidden('Access denied');
                }
                
                $stmt = $db->prepare("SELECT 
                    COUNT(*) as total_orders,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'preparing' THEN 1 ELSE 0 END) as preparing,
                    SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) as ready,
                    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                    SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as total_revenue
                    FROM orders 
                    WHERE branch_id = ? AND DATE(created_at) = ?");
                $stmt->execute([$branchId, $today]);
            } else {
                if ($GLOBALS['auth']->role !== 'admin') {
                    $stmt = $db->prepare("SELECT 
                        COUNT(*) as total_orders,
                        SUM(CASE WHEN o.status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN o.status = 'preparing' THEN 1 ELSE 0 END) as preparing,
                        SUM(CASE WHEN o.status = 'ready' THEN 1 ELSE 0 END) as ready,
                        SUM(CASE WHEN o.status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                        SUM(CASE WHEN o.payment_status = 'paid' THEN o.total_amount ELSE 0 END) as total_revenue
                        FROM orders o
                        INNER JOIN branches b ON o.branch_id = b.id
                        WHERE b.restaurant_id = ? AND DATE(o.created_at) = ?");
                    $stmt->execute([$GLOBALS['auth']->restaurant_id, $today]);
                } else {
                    $stmt = $db->prepare("SELECT 
                        COUNT(*) as total_orders,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'preparing' THEN 1 ELSE 0 END) as preparing,
                        SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) as ready,
                        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                        SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as total_revenue
                        FROM orders 
                        WHERE DATE(created_at) = ?");
                    $stmt->execute([$today]);
                }
            }
            
            $summary = $stmt->fetch();
            
            return ResponseHelper::success($summary, 'Today\'s order summary retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve order summary', 500);
        }
    }
    
    /**
     * Generate order number
     */
    private function generateOrderNumber($branchId) {
        $datePrefix = date('ymd');
        $branchCode = '';
        
        $branch = Branch::find($branchId);
        if ($branch) {
            $branchCode = strtoupper(substr($branch->code, 0, 3));
        }
        
        // Get last order number for today
        $db = \App\Config\Database::getInstance();
        $stmt = $db->prepare("SELECT order_number FROM orders WHERE branch_id = ? AND order_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$branchId, "{$branchCode}{$datePrefix}%"]);
        $lastOrder = $stmt->fetch();
        
        if ($lastOrder) {
            $lastNumber = intval(substr($lastOrder['order_number'], -6));
            $newNumber = str_pad($lastNumber + 1, 6, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '000001';
        }
        
        return "ORD-{$branchCode}{$datePrefix}{$newNumber}";
    }
}