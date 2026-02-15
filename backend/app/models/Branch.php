<?php
namespace App\Models;

use App\Config\Database;

class Branch {
    private $db;
    private $table = 'branches';
    
    public $id;
    public $restaurant_id;
    public $name;
    public $code;
    public $address;
    public $phone;
    public $capacity;
    public $is_active;
    public $opening_time;
    public $closing_time;
    public $latitude;
    public $longitude;
    public $created_at;
    public $updated_at;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Find branch by ID
     */
    public static function find($id) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $branch = new self();
            foreach ($result as $key => $value) {
                $branch->$key = $value;
            }
            return $branch;
        }
        
        return null;
    }
    
    /**
     * Find branch by code
     */
    public static function findByCode($code) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE code = ?");
        $stmt->execute([$code]);
        $result = $stmt->fetch();
        
        if ($result) {
            $branch = new self();
            foreach ($result as $key => $value) {
                $branch->$key = $value;
            }
            return $branch;
        }
        
        return null;
    }
    
    /**
     * Get all branches
     */
    public static function all() {
        $instance = new self();
        $stmt = $instance->db->query("SELECT * FROM {$instance->table} ORDER BY name ASC");
        $results = $stmt->fetchAll();
        
        $branches = [];
        foreach ($results as $result) {
            $branch = new self();
            foreach ($result as $key => $value) {
                $branch->$key = $value;
            }
            $branches[] = $branch;
        }
        
        return $branches;
    }
    
    /**
     * Get branches by restaurant
     */
    public static function byRestaurant($restaurantId) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE restaurant_id = ? ORDER BY name ASC");
        $stmt->execute([$restaurantId]);
        $results = $stmt->fetchAll();
        
        $branches = [];
        foreach ($results as $result) {
            $branch = new self();
            foreach ($result as $key => $value) {
                $branch->$key = $value;
            }
            $branches[] = $branch;
        }
        
        return $branches;
    }
    
    /**
     * Get active branches
     */
    public static function active() {
        $instance = new self();
        $stmt = $instance->db->query("SELECT * FROM {$instance->table} WHERE is_active = TRUE ORDER BY name ASC");
        $results = $stmt->fetchAll();
        
        $branches = [];
        foreach ($results as $result) {
            $branch = new self();
            foreach ($result as $key => $value) {
                $branch->$key = $value;
            }
            $branches[] = $branch;
        }
        
        return $branches;
    }
    
    /**
     * Save branch (insert or update)
     */
    public function save() {
        if ($this->id) {
            return $this->update();
        }
        return $this->insert();
    }
    
    /**
     * Insert new branch
     */
    private function insert() {
        $fields = ['restaurant_id', 'name', 'code', 'address', 'phone', 'capacity', 
                   'is_active', 'opening_time', 'closing_time', 'latitude', 'longitude'];
        $values = [];
        $placeholders = [];
        
        foreach ($fields as $field) {
            $values[] = $this->$field ?? null;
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
            error_log("Branch insert error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update existing branch
     */
    private function update() {
        $fields = ['restaurant_id', 'name', 'code', 'address', 'phone', 'capacity', 
                   'is_active', 'opening_time', 'closing_time', 'latitude', 'longitude'];
        $values = [];
        $setClauses = [];
        
        foreach ($fields as $field) {
            if (isset($this->$field)) {
                $setClauses[] = "{$field} = ?";
                $values[] = $this->$field;
            }
        }
        
        $values[] = $this->id;
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $setClauses) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        
        try {
            return $stmt->execute($values);
        } catch (\PDOException $e) {
            error_log("Branch update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete branch
     */
    public function delete() {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$this->id]);
    }
    
    /**
     * Get restaurant
     */
    public function restaurant() {
        $stmt = $this->db->prepare("SELECT * FROM restaurants WHERE id = ?");
        $stmt->execute([$this->restaurant_id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $restaurant = new Restaurant();
            foreach ($result as $key => $value) {
                $restaurant->$key = $value;
            }
            return $restaurant;
        }
        
        return null;
    }
    
    /**
     * Get users of this branch
     */
    public function users() {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE branch_id = ? ORDER BY name ASC");
        $stmt->execute([$this->id]);
        $results = $stmt->fetchAll();
        
        $users = [];
        foreach ($results as $result) {
            $user = new User();
            foreach ($result as $key => $value) {
                $user->$key = $value;
            }
            $users[] = $user;
        }
        
        return $users;
    }
    
    /**
     * Get active queues
     */
    public function activeQueues() {
        $stmt = $this->db->prepare("SELECT * FROM queues WHERE branch_id = ? AND status = 'waiting' ORDER BY priority DESC, created_at ASC");
        $stmt->execute([$this->id]);
        $results = $stmt->fetchAll();
        
        $queues = [];
        foreach ($results as $result) {
            $queue = new Queue();
            foreach ($result as $key => $value) {
                $queue->$key = $value;
            }
            $queues[] = $queue;
        }
        
        return $queues;
    }
    
    /**
     * Check if branch is open now
     */
    public function isOpen() {
        if (!$this->is_active) {
            return false;
        }
        
        if (!$this->opening_time || !$this->closing_time) {
            return true; // No time restrictions
        }
        
        $currentTime = date('H:i:s');
        return $currentTime >= $this->opening_time && $currentTime <= $this->closing_time;
    }
    
    /**
     * Get today's statistics
     */
    public function getTodayStats() {
        $today = date('Y-m-d');
        
        // Total queues today
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM queues WHERE branch_id = ? AND DATE(created_at) = ?");
        $stmt->execute([$this->id, $today]);
        $totalQueues = $stmt->fetch()['total'];
        
        // Completed queues today
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM queues WHERE branch_id = ? AND status = 'served' AND DATE(completed_at) = ?");
        $stmt->execute([$this->id, $today]);
        $completedQueues = $stmt->fetch()['total'];
        
        // Total revenue today
        $stmt = $this->db->prepare("SELECT SUM(total_amount) as total FROM orders WHERE branch_id = ? AND status = 'delivered' AND payment_status = 'paid' AND DATE(created_at) = ?");
        $stmt->execute([$this->id, $today]);
        $totalRevenue = $stmt->fetch()['total'] ?? 0;
        
        // Total orders today
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM orders WHERE branch_id = ? AND status = 'delivered' AND payment_status = 'paid' AND DATE(created_at) = ?");
        $stmt->execute([$this->id, $today]);
        $totalOrders = $stmt->fetch()['total'];
        
        return [
            'total_queues' => $totalQueues,
            'completed_queues' => $completedQueues,
            'total_revenue' => $totalRevenue,
            'total_orders' => $totalOrders,
            'avg_wait_time' => \App\Services\QueueService::getAverageServiceTime($this->id)
        ];
    }
    
    /**
     * Convert to array
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'restaurant_id' => $this->restaurant_id,
            'name' => $this->name,
            'code' => $this->code,
            'address' => $this->address,
            'phone' => $this->phone,
            'capacity' => $this->capacity,
            'is_active' => $this->is_active,
            'opening_time' => $this->opening_time,
            'closing_time' => $this->closing_time,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}