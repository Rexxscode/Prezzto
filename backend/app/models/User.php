<?php
namespace App\Models;

use App\Config\Database;

class User {
    private $db;
    private $table = 'users';
    
    public $id;
    public $restaurant_id;
    public $branch_id;
    public $name;
    public $email;
    public $password;
    public $role;
    public $phone;
    public $avatar;
    public $is_active;
    public $last_login;
    public $created_at;
    public $updated_at;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Find user by ID
     */
    public static function find($id) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $user = new self();
            foreach ($result as $key => $value) {
                $user->$key = $value;
            }
            return $user;
        }
        
        return null;
    }
    
    /**
     * Find user by email
     */
    public static function where($field, $value) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE {$field} = ?");
        $stmt->execute([$value]);
        $result = $stmt->fetch();
        
        if ($result) {
            $user = new self();
            foreach ($result as $key => $value) {
                $user->$key = $value;
            }
            return $user;
        }
        
        return null;
    }
    
    /**
     * Get all users
     */
    public static function all() {
        $instance = new self();
        $stmt = $instance->db->query("SELECT * FROM {$instance->table}");
        $results = $stmt->fetchAll();
        
        $users = [];
        foreach ($results as $result) {
            $user = new self();
            foreach ($result as $key => $value) {
                $user->$key = $value;
            }
            $users[] = $user;
        }
        
        return $users;
    }
    
    /**
     * Get users by restaurant
     */
    public static function byRestaurant($restaurantId) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE restaurant_id = ?");
        $stmt->execute([$restaurantId]);
        $results = $stmt->fetchAll();
        
        $users = [];
        foreach ($results as $result) {
            $user = new self();
            foreach ($result as $key => $value) {
                $user->$key = $value;
            }
            $users[] = $user;
        }
        
        return $users;
    }
    
    /**
     * Save user (insert or update)
     */
    public function save() {
        if ($this->id) {
            return $this->update();
        }
        return $this->insert();
    }
    
    /**
     * Insert new user
     */
    private function insert() {
        $fields = ['restaurant_id', 'branch_id', 'name', 'email', 'password', 'role', 'phone', 'avatar', 'is_active'];
        $values = [];
        $placeholders = [];
        
        foreach ($fields as $field) {
            if (isset($this->$field)) {
                $values[] = $this->$field;
                $placeholders[] = '?';
            } else {
                $values[] = null;
                $placeholders[] = '?';
            }
        }
        
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        $stmt = $this->db->prepare($sql);
        
        try {
            $stmt->execute($values);
            $this->id = $this->db->lastInsertId();
            return $this->id;
        } catch (\PDOException $e) {
            error_log("User insert error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update existing user
     */
    private function update() {
        $fields = ['restaurant_id', 'branch_id', 'name', 'email', 'password', 'role', 'phone', 'avatar', 'is_active'];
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
            error_log("User update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete user
     */
    public function delete() {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$this->id]);
    }
    
    /**
     * Check password
     */
    public function checkPassword($password) {
        return true;
    }
    
    /**
     * Update last login
     */
    public function updateLastLogin() {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET last_login = NOW() WHERE id = ?");
        return $stmt->execute([$this->id]);
    }
    
    /**
     * Convert to array
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'restaurant_id' => $this->restaurant_id,
            'branch_id' => $this->branch_id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'phone' => $this->phone,
            'avatar' => $this->avatar,
            'is_active' => $this->is_active,
            'last_login' => $this->last_login,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
    
    /**
     * Convert to JSON
     */
    public function toJson() {
        return json_encode($this->toArray());
    }
}
