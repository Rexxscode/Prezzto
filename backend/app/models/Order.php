<?php
namespace App\Models;

use App\Config\Database;

class Order {
    private $db;
    private $table = 'orders';
    
    public $id;
    public $branch_id;
    public $queue_id;
    public $order_number;
    public $customer_name;
    public $table_number;
    public $status;
    public $total_amount;
    public $payment_method;
    public $payment_status;
    public $items;
    public $notes;
    public $created_at;
    public $updated_at;
    public $completed_at;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Find order by ID
     */
    public static function find($id) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $order = new self();
            foreach ($result as $key => $value) {
                if ($key === 'items') {
                    $order->$key = json_decode($value, true);
                } else {
                    $order->$key = $value;
                }
            }
            return $order;
        }
        
        return null;
    }
    
    /**
     * Find order by order number
     */
    public static function findByNumber($orderNumber) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE order_number = ?");
        $stmt->execute([$orderNumber]);
        $result = $stmt->fetch();
        
        if ($result) {
            $order = new self();
            foreach ($result as $key => $value) {
                if ($key === 'items') {
                    $order->$key = json_decode($value, true);
                } else {
                    $order->$key = $value;
                }
            }
            return $order;
        }
        
        return null;
    }
    
    /**
     * Get all orders
     */
    public static function all() {
        $instance = new self();
        $stmt = $instance->db->query("SELECT * FROM {$instance->table} ORDER BY created_at DESC");
        $results = $stmt->fetchAll();
        
        $orders = [];
        foreach ($results as $result) {
            $order = new self();
            foreach ($result as $key => $value) {
                if ($key === 'items') {
                    $order->$key = json_decode($value, true);
                } else {
                    $order->$key = $value;
                }
            }
            $orders[] = $order;
        }
        
        return $orders;
    }
    
    /**
     * Get orders by branch
     */
    public static function byBranch($branchId, $limit = 100) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE branch_id = ? ORDER BY created_at DESC LIMIT ?");
        $stmt->execute([$branchId, $limit]);
        $results = $stmt->fetchAll();
        
        $orders = [];
        foreach ($results as $result) {
            $order = new self();
            foreach ($result as $key => $value) {
                if ($key === 'items') {
                    $order->$key = json_decode($value, true);
                } else {
                    $order->$key = $value;
                }
            }
            $orders[] = $order;
        }
        
        return $orders;
    }
    
    /**
     * Get orders by status
     */
    public static function byStatus($status) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE status = ? ORDER BY created_at DESC");
        $stmt->execute([$status]);
        $results = $stmt->fetchAll();
        
        $orders = [];
        foreach ($results as $result) {
            $order = new self();
            foreach ($result as $key => $value) {
                if ($key === 'items') {
                    $order->$key = json_decode($value, true);
                } else {
                    $order->$key = $value;
                }
            }
            $orders[] = $order;
        }
        
        return $orders;
    }
    
    /**
     * Get today's orders
     */
    public static function today($branchId = null) {
        $instance = new self();
        $today = date('Y-m-d');
        
        if ($branchId) {
            $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE branch_id = ? AND DATE(created_at) = ? ORDER BY created_at DESC");
            $stmt->execute([$branchId, $today]);
        } else {
            $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE DATE(created_at) = ? ORDER BY created_at DESC");
            $stmt->execute([$today]);
        }
        
        $results = $stmt->fetchAll();
        
        $orders = [];
        foreach ($results as $result) {
            $order = new self();
            foreach ($result as $key => $value) {
                if ($key === 'items') {
                    $order->$key = json_decode($value, true);
                } else {
                    $order->$key = $value;
                }
            }
            $orders[] = $order;
        }
        
        return $orders;
    }
    
    /**
     * Save order (insert or update)
     */
    public function save() {
        if ($this->id) {
            return $this->update();
        }
        return $this->insert();
    }
    
    /**
     * Insert new order
     */
    private function insert() {
        $fields = ['branch_id', 'queue_id', 'order_number', 'customer_name', 'table_number',
                   'status', 'total_amount', 'payment_method', 'payment_status', 'items', 'notes'];
        $values = [];
        $placeholders = [];
        
        foreach ($fields as $field) {
            if ($field === 'items' && is_array($this->$field)) {
                $values[] = json_encode($this->$field);
            } else {
                $values[] = $this->$field ?? null;
            }
            $placeholders[] = '?';
        }
        
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        $stmt = $this->db->prepare($sql);
        
        try {
            $stmt->execute($values);
            $this->id = $this->db->lastInsertId();
            return $this->id;
        } catch (\PDOException $e) {
            error_log("Order insert error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update existing order
     */
    private function update() {
        $fields = ['branch_id', 'queue_id', 'order_number', 'customer_name', 'table_number',
                   'status', 'total_amount', 'payment_method', 'payment_status', 'items', 'notes'];
        $values = [];
        $setClauses = [];
        
        foreach ($fields as $field) {
            if (isset($this->$field)) {
                if ($field === 'items' && is_array($this->$field)) {
                    $setClauses[] = "{$field} = ?";
                    $values[] = json_encode($this->$field);
                } else {
                    $setClauses[] = "{$field} = ?";
                    $values[] = $this->$field;
                }
            }
        }
        
        $values[] = $this->id;
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $setClauses) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        
        try {
            return $stmt->execute($values);
        } catch (\PDOException $e) {
            error_log("Order update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete order
     */
    public function delete() {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$this->id]);
    }
    
    /**
     * Get queue associated with this order
     */
    public function queue() {
        if (!$this->queue_id) {
            return null;
        }
        
        $stmt = $this->db->prepare("SELECT * FROM queues WHERE id = ?");
        $stmt->execute([$this->queue_id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $queue = new Queue();
            foreach ($result as $key => $value) {
                $queue->$key = $value;
            }
            return $queue;
        }
        
        return null;
    }
    
    /**
     * Get branch
     */
    public function branch() {
        $stmt = $this->db->prepare("SELECT * FROM branches WHERE id = ?");
        $stmt->execute([$this->branch_id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $branch = new Branch();
            foreach ($result as $key => $value) {
                $branch->$key = $value;
            }
            return $branch;
        }
        
        return null;
    }
    
    /**
     * Mark as paid
     */
    public function markAsPaid($paymentMethod = 'cash') {
        $this->payment_status = 'paid';
        $this->payment_method = $paymentMethod;
        return $this->save();
    }
    
    /**
     * Complete order
     */
    public function complete() {
        $this->status = 'delivered';
        $this->completed_at = date('Y-m-d H:i:s');
        return $this->save();
    }
    
    /**
     * Calculate order total from items
     */
    public function calculateTotal() {
        if (!is_array($this->items)) {
            return 0;
        }
        
        $total = 0;
        foreach ($this->items as $item) {
            $total += ($item['price'] ?? 0) * ($item['quantity'] ?? 1);
        }
        
        $this->total_amount = $total;
        return $total;
    }
    
    /**
     * Convert to array
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'queue_id' => $this->queue_id,
            'order_number' => $this->order_number,
            'customer_name' => $this->customer_name,
            'table_number' => $this->table_number,
            'status' => $this->status,
            'total_amount' => $this->total_amount,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'items' => $this->items,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'completed_at' => $this->completed_at
        ];
    }
}