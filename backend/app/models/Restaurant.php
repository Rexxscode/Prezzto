<?php
namespace App\Models;

use App\Config\Database;

class Restaurant {
    private $db;
    private $table = 'restaurants';
    
    public $id;
    public $name;
    public $owner_id;
    public $address;
    public $phone;
    public $email;
    public $logo;
    public $subscription_tier;
    public $subscription_status;
    public $max_branches;
    public $max_users;
    public $created_at;
    public $updated_at;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Find restaurant by ID
     */
    public static function find($id) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $restaurant = new self();
            foreach ($result as $key => $value) {
                $restaurant->$key = $value;
            }
            return $restaurant;
        }
        
        return null;
    }
    
    /**
     * Get all restaurants
     */
    public static function all() {
        $instance = new self();
        $stmt = $instance->db->query("SELECT * FROM {$instance->table} ORDER BY name ASC");
        $results = $stmt->fetchAll();
        
        $restaurants = [];
        foreach ($results as $result) {
            $restaurant = new self();
            foreach ($result as $key => $value) {
                $restaurant->$key = $value;
            }
            $restaurants[] = $restaurant;
        }
        
        return $restaurants;
    }
    
    /**
     * Get restaurants by owner
     */
    public static function byOwner($ownerId) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE owner_id = ?");
        $stmt->execute([$ownerId]);
        $results = $stmt->fetchAll();
        
        $restaurants = [];
        foreach ($results as $result) {
            $restaurant = new self();
            foreach ($result as $key => $value) {
                $restaurant->$key = $value;
            }
            $restaurants[] = $restaurant;
        }
        
        return $restaurants;
    }
    
    /**
     * Get active restaurants
     */
    public static function active() {
        $instance = new self();
        $stmt = $instance->db->query("SELECT * FROM {$instance->table} WHERE subscription_status = 'active' ORDER BY name ASC");
        $results = $stmt->fetchAll();
        
        $restaurants = [];
        foreach ($results as $result) {
            $restaurant = new self();
            foreach ($result as $key => $value) {
                $restaurant->$key = $value;
            }
            $restaurants[] = $restaurant;
        }
        
        return $restaurants;
    }
    
    /**
     * Save restaurant (insert or update)
     */
    public function save() {
        if ($this->id) {
            return $this->update();
        }
        return $this->insert();
    }
    
    /**
     * Insert new restaurant
     */
    private function insert() {
        $fields = ['name', 'owner_id', 'address', 'phone', 'email', 'logo', 
                   'subscription_tier', 'subscription_status', 'max_branches', 'max_users'];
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
            error_log("Restaurant insert error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update existing restaurant
     */
    private function update() {
        $fields = ['name', 'owner_id', 'address', 'phone', 'email', 'logo', 
                   'subscription_tier', 'subscription_status', 'max_branches', 'max_users'];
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
            error_log("Restaurant update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete restaurant
     */
    public function delete() {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$this->id]);
    }
    
    /**
     * Get branches of this restaurant
     */
    public function branches() {
        $stmt = $this->db->prepare("SELECT * FROM branches WHERE restaurant_id = ? ORDER BY name ASC");
        $stmt->execute([$this->id]);
        $results = $stmt->fetchAll();
        
        $branches = [];
        foreach ($results as $result) {
            $branch = new Branch();
            foreach ($result as $key => $value) {
                $branch->$key = $value;
            }
            $branches[] = $branch;
        }
        
        return $branches;
    }
    
    /**
     * Get users of this restaurant
     */
    public function users() {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE restaurant_id = ? ORDER BY name ASC");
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
     * Check if restaurant has active subscription
     */
    public function hasActiveSubscription() {
        return $this->subscription_status === 'active';
    }
    
    /**
     * Get subscription info
     */
    public function subscription() {
        $stmt = $this->db->prepare("SELECT * FROM subscriptions WHERE restaurant_id = ? AND status = 'active' ORDER BY end_date DESC LIMIT 1");
        $stmt->execute([$this->id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $subscription = new Subscription();
            foreach ($result as $key => $value) {
                $subscription->$key = $value;
            }
            return $subscription;
        }
        
        return null;
    }
    
    /**
     * Convert to array
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'owner_id' => $this->owner_id,
            'address' => $this->address,
            'phone' => $this->phone,
            'email' => $this->email,
            'logo' => $this->logo,
            'subscription_tier' => $this->subscription_tier,
            'subscription_status' => $this->subscription_status,
            'max_branches' => $this->max_branches,
            'max_users' => $this->max_users,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}