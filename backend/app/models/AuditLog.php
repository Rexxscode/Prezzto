<?php
namespace App\Models;

use App\Config\Database;

class AuditLog {
    private $db;
    private $table = 'audit_logs';
    
    public $id;
    public $user_id;
    public $restaurant_id;
    public $branch_id;
    public $action;
    public $entity_type;
    public $entity_id;
    public $old_values;
    public $new_values;
    public $ip_address;
    public $user_agent;
    public $created_at;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Find audit log by ID
     */
    public static function find($id) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $log = new self();
            foreach ($result as $key => $value) {
                if (in_array($key, ['old_values', 'new_values'])) {
                    $log->$key = $value ? json_decode($value, true) : null;
                } else {
                    $log->$key = $value;
                }
            }
            return $log;
        }
        
        return null;
    }
    
    /**
     * Get all audit logs
     */
    public static function all($limit = 100) {
        $instance = new self();
        $stmt = $instance->db->query("SELECT * FROM {$instance->table} ORDER BY created_at DESC LIMIT {$limit}");
        $results = $stmt->fetchAll();
        
        $logs = [];
        foreach ($results as $result) {
            $log = new self();
            foreach ($result as $key => $value) {
                if (in_array($key, ['old_values', 'new_values'])) {
                    $log->$key = $value ? json_decode($value, true) : null;
                } else {
                    $log->$key = $value;
                }
            }
            $logs[] = $log;
        }
        
        return $logs;
    }
    
    /**
     * Get audit logs by restaurant
     */
    public static function byRestaurant($restaurantId, $limit = 100) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE restaurant_id = ? ORDER BY created_at DESC LIMIT ?");
        $stmt->execute([$restaurantId, $limit]);
        $results = $stmt->fetchAll();
        
        $logs = [];
        foreach ($results as $result) {
            $log = new self();
            foreach ($result as $key => $value) {
                if (in_array($key, ['old_values', 'new_values'])) {
                    $log->$key = $value ? json_decode($value, true) : null;
                } else {
                    $log->$key = $value;
                }
            }
            $logs[] = $log;
        }
        
        return $logs;
    }
    
    /**
     * Get audit logs by user
     */
    public static function byUser($userId, $limit = 100) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
        $stmt->execute([$userId, $limit]);
        $results = $stmt->fetchAll();
        
        $logs = [];
        foreach ($results as $result) {
            $log = new self();
            foreach ($result as $key => $value) {
                if (in_array($key, ['old_values', 'new_values'])) {
                    $log->$key = $value ? json_decode($value, true) : null;
                } else {
                    $log->$key = $value;
                }
            }
            $logs[] = $log;
        }
        
        return $logs;
    }
    
    /**
     * Get audit logs by action
     */
    public static function byAction($action, $limit = 100) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE action = ? ORDER BY created_at DESC LIMIT ?");
        $stmt->execute([$action, $limit]);
        $results = $stmt->fetchAll();
        
        $logs = [];
        foreach ($results as $result) {
            $log = new self();
            foreach ($result as $key => $value) {
                if (in_array($key, ['old_values', 'new_values'])) {
                    $log->$key = $value ? json_decode($value, true) : null;
                } else {
                    $log->$key = $value;
                }
            }
            $logs[] = $log;
        }
        
        return $logs;
    }
    
    /**
     * Get audit logs by date range
     */
    public static function byDateRange($startDate, $endDate, $restaurantId = null) {
        $instance = new self();
        
        if ($restaurantId) {
            $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE restaurant_id = ? AND DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC");
            $stmt->execute([$restaurantId, $startDate, $endDate]);
        } else {
            $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC");
            $stmt->execute([$startDate, $endDate]);
        }
        
        $results = $stmt->fetchAll();
        
        $logs = [];
        foreach ($results as $result) {
            $log = new self();
            foreach ($result as $key => $value) {
                if (in_array($key, ['old_values', 'new_values'])) {
                    $log->$key = $value ? json_decode($value, true) : null;
                } else {
                    $log->$key = $value;
                }
            }
            $logs[] = $log;
        }
        
        return $logs;
    }
    
    /**
     * Create audit log (static method for easy creation)
     */
    public static function create($data) {
        $log = new self();
        
        $log->user_id = $data['user_id'] ?? null;
        $log->restaurant_id = $data['restaurant_id'] ?? null;
        $log->branch_id = $data['branch_id'] ?? null;
        $log->action = $data['action'] ?? 'UNKNOWN';
        $log->entity_type = $data['entity_type'] ?? null;
        $log->entity_id = $data['entity_id'] ?? null;
        
        if (isset($data['old_values'])) {
            $log->old_values = is_string($data['old_values']) ? $data['old_values'] : json_encode($data['old_values']);
        }
        
        if (isset($data['new_values'])) {
            $log->new_values = is_string($data['new_values']) ? $data['new_values'] : json_encode($data['new_values']);
        }
        
        $log->ip_address = $data['ip_address'] ?? $_SERVER['REMOTE_ADDR'] ?? null;
        $log->user_agent = $data['user_agent'] ?? $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        return $log->save();
    }
    
    /**
     * Save audit log
     */
    public function save() {
        $fields = ['user_id', 'restaurant_id', 'branch_id', 'action', 'entity_type',
                   'entity_id', 'old_values', 'new_values', 'ip_address', 'user_agent'];
        $values = [];
        $placeholders = [];
        
        foreach ($fields as $field) {
            if ($field === 'old_values' || $field === 'new_values') {
                $values[] = $this->$field ?? null;
            } else {
                $values[] = $this->$field ?? null;
            }
            $placeholders[] = '?';
        }
        
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        $stmt = $this->db->prepare($sql);
        
        try {
            return $stmt->execute($values);
        } catch (\PDOException $e) {
            error_log("Audit log insert error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get user who performed the action
     */
    public function user() {
        if (!$this->user_id) {
            return null;
        }
        
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$this->user_id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $user = new User();
            foreach ($result as $key => $value) {
                $user->$key = $value;
            }
            return $user;
        }
        
        return null;
    }
    
    /**
     * Get restaurant
     */
    public function restaurant() {
        if (!$this->restaurant_id) {
            return null;
        }
        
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
     * Get branch
     */
    public function branch() {
        if (!$this->branch_id) {
            return null;
        }
        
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
     * Get action description
     */
    public function getActionDescription() {
        $descriptions = [
            'LOGIN' => 'User login',
            'LOGOUT' => 'User logout',
            'USER_CREATED' => 'User created',
            'USER_UPDATED' => 'User updated',
            'USER_DELETED' => 'User deleted',
            'BRANCH_CREATED' => 'Branch created',
            'BRANCH_UPDATED' => 'Branch updated',
            'BRANCH_DELETED' => 'Branch deleted',
            'QUEUE_ADDED' => 'Queue added',
            'QUEUE_STATUS_UPDATED' => 'Queue status updated',
            'QUEUE_DELETED' => 'Queue deleted',
            'ORDER_CREATED' => 'Order created',
            'ORDER_UPDATED' => 'Order updated',
            'ORDER_DELETED' => 'Order deleted',
            'EXPENSE_CREATED' => 'Expense created',
            'EXPENSE_UPDATED' => 'Expense updated',
            'EXPENSE_DELETED' => 'Expense deleted'
        ];
        
        return $descriptions[$this->action] ?? $this->action;
    }
    
    /**
     * Convert to array
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'restaurant_id' => $this->restaurant_id,
            'branch_id' => $this->branch_id,
            'action' => $this->action,
            'action_description' => $this->getActionDescription(),
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            'old_values' => $this->old_values ? json_decode($this->old_values, true) : null,
            'new_values' => $this->new_values ? json_decode($this->new_values, true) : null,
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'created_at' => $this->created_at
        ];
    }
}