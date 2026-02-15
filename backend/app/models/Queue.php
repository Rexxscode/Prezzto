<?php
namespace App\Models;

use App\Config\Database;

class Queue {
    private $db;
    private $table = 'queues';
    
    public $id;
    public $branch_id;
    public $queue_number;
    public $customer_name;
    public $customer_phone;
    public $party_size;
    public $status;
    public $estimated_wait_time;
    public $actual_wait_time;
    public $seat_number;
    public $priority;
    public $notes;
    public $created_at;
    public $updated_at;
    public $seated_at;
    public $served_at;
    public $completed_at;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Find queue by ID
     */
    public static function find($id) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $queue = new self();
            foreach ($result as $key => $value) {
                $queue->$key = $value;
            }
            return $queue;
        }
        
        return null;
    }
    
    /**
     * Find queue by queue number
     */
    public static function findByNumber($queueNumber) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE queue_number = ?");
        $stmt->execute([$queueNumber]);
        $result = $stmt->fetch();
        
        if ($result) {
            $queue = new self();
            foreach ($result as $key => $value) {
                $queue->$key = $value;
            }
            return $queue;
        }
        
        return null;
    }
    
    /**
     * Get all queues
     */
    public static function all() {
        $instance = new self();
        $stmt = $instance->db->query("SELECT * FROM {$instance->table} ORDER BY created_at DESC");
        $results = $stmt->fetchAll();
        
        $queues = [];
        foreach ($results as $result) {
            $queue = new self();
            foreach ($result as $key => $value) {
                $queue->$key = $value;
            }
            $queues[] = $queue;
        }
        
        return $queues;
    }
    
    /**
     * Get queues by branch
     */
    public static function byBranch($branchId) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE branch_id = ? ORDER BY priority DESC, created_at ASC");
        $stmt->execute([$branchId]);
        $results = $stmt->fetchAll();
        
        $queues = [];
        foreach ($results as $result) {
            $queue = new self();
            foreach ($result as $key => $value) {
                $queue->$key = $value;
            }
            $queues[] = $queue;
        }
        
        return $queues;
    }
    
    /**
     * Get active queues (waiting or seated)
     */
    public static function active() {
        $instance = new self();
        $stmt = $instance->db->query("SELECT * FROM {$instance->table} WHERE status IN ('waiting', 'seated') ORDER BY priority DESC, created_at ASC");
        $results = $stmt->fetchAll();
        
        $queues = [];
        foreach ($results as $result) {
            $queue = new self();
            foreach ($result as $key => $value) {
                $queue->$key = $value;
            }
            $queues[] = $queue;
        }
        
        return $queues;
    }
    
    /**
     * Get queues by status
     */
    public static function byStatus($status) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE status = ? ORDER BY created_at DESC");
        $stmt->execute([$status]);
        $results = $stmt->fetchAll();
        
        $queues = [];
        foreach ($results as $result) {
            $queue = new self();
            foreach ($result as $key => $value) {
                $queue->$key = $value;
            }
            $queues[] = $queue;
        }
        
        return $queues;
    }
    
    /**
     * Get today's queues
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
        
        $queues = [];
        foreach ($results as $result) {
            $queue = new self();
            foreach ($result as $key => $value) {
                $queue->$key = $value;
            }
            $queues[] = $queue;
        }
        
        return $queues;
    }
    
    /**
     * Get next queue in line for a branch
     */
    public static function nextInLine($branchId) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE branch_id = ? AND status = 'waiting' ORDER BY priority DESC, created_at ASC LIMIT 1");
        $stmt->execute([$branchId]);
        $result = $stmt->fetch();
        
        if ($result) {
            $queue = new self();
            foreach ($result as $key => $value) {
                $queue->$key = $value;
            }
            return $queue;
        }
        
        return null;
    }
    
    /**
     * Save queue (insert or update)
     */
    public function save() {
        if ($this->id) {
            return $this->update();
        }
        return $this->insert();
    }
    
    /**
     * Insert new queue
     */
    private function insert() {
        $fields = ['branch_id', 'queue_number', 'customer_name', 'customer_phone', 
                   'party_size', 'status', 'estimated_wait_time', 'actual_wait_time',
                   'seat_number', 'priority', 'notes'];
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
            error_log("Queue insert error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update existing queue
     */
    private function update() {
        $fields = ['branch_id', 'queue_number', 'customer_name', 'customer_phone', 
                   'party_size', 'status', 'estimated_wait_time', 'actual_wait_time',
                   'seat_number', 'priority', 'notes', 'seated_at', 'served_at', 'completed_at'];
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
            error_log("Queue update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete queue
     */
    public function delete() {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$this->id]);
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
     * Get associated order
     */
    public function order() {
        $stmt = $this->db->prepare("SELECT * FROM orders WHERE queue_id = ?");
        $stmt->execute([$this->id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $order = new Order();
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
     * Mark as seated
     */
    public function seat($seatNumber = null) {
        $this->status = 'seated';
        $this->seated_at = date('Y-m-d H:i:s');
        $this->seat_number = $seatNumber;
        return $this->save();
    }
    
    /**
     * Mark as served
     */
    public function serve() {
        $this->status = 'served';
        $this->served_at = date('Y-m-d H:i:s');
        
        // Calculate actual wait time
        $createdAt = strtotime($this->created_at);
        $servedAt = strtotime($this->served_at);
        $this->actual_wait_time = ($servedAt - $createdAt) / 60; // in minutes
        
        return $this->save();
    }
    
    /**
     * Mark as completed
     */
    public function complete() {
        $this->status = 'served';
        $this->completed_at = date('Y-m-d H:i:s');
        
        if (!$this->served_at) {
            $this->served_at = date('Y-m-d H:i:s');
        }
        
        // Calculate actual wait time if not already calculated
        if (!$this->actual_wait_time && $this->created_at) {
            $createdAt = strtotime($this->created_at);
            $completedAt = strtotime($this->completed_at);
            $this->actual_wait_time = ($completedAt - $createdAt) / 60; // in minutes
        }
        
        return $this->save();
    }
    
    /**
     * Cancel queue
     */
    public function cancel() {
        $this->status = 'cancelled';
        $this->completed_at = date('Y-m-d H:i:s');
        return $this->save();
    }
    
    /**
     * Mark as no-show
     */
    public function noShow() {
        $this->status = 'no-show';
        $this->completed_at = date('Y-m-d H:i:s');
        return $this->save();
    }
    
    /**
     * Get wait time in minutes
     */
    public function getWaitTime() {
        if ($this->actual_wait_time) {
            return $this->actual_wait_time;
        }
        
        if ($this->created_at) {
            $createdAt = strtotime($this->created_at);
            $now = time();
            return ($now - $createdAt) / 60;
        }
        
        return 0;
    }
    
    /**
     * Check if queue is overdue (wait time exceeds estimated time + buffer)
     */
    public function isOverdue($bufferMinutes = 10) {
        if ($this->status !== 'waiting') {
            return false;
        }
        
        $waitTime = $this->getWaitTime();
        $estimatedTime = $this->estimated_wait_time ?? 0;
        
        return $waitTime > ($estimatedTime + $bufferMinutes);
    }
    
    /**
     * Convert to array
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'queue_number' => $this->queue_number,
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'party_size' => $this->party_size,
            'status' => $this->status,
            'estimated_wait_time' => $this->estimated_wait_time,
            'actual_wait_time' => $this->actual_wait_time,
            'seat_number' => $this->seat_number,
            'priority' => $this->priority,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'seated_at' => $this->seated_at,
            'served_at' => $this->served_at,
            'completed_at' => $this->completed_at
        ];
    }
}