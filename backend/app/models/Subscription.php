<?php
namespace App\Models;

use App\Config\Database;

class Subscription {
    private $db;
    private $table = 'subscriptions';
    
    public $id;
    public $restaurant_id;
    public $plan_name;
    public $plan_tier;
    public $price;
    public $billing_cycle;
    public $start_date;
    public $end_date;
    public $status;
    public $payment_method;
    public $auto_renew;
    public $created_at;
    public $updated_at;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Find subscription by ID
     */
    public static function find($id) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $subscription = new self();
            foreach ($result as $key => $value) {
                $subscription->$key = $value;
            }
            return $subscription;
        }
        
        return null;
    }
    
    /**
     * Get active subscription for restaurant
     */
    public static function activeForRestaurant($restaurantId) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE restaurant_id = ? AND status = 'active' AND end_date >= CURDATE() ORDER BY end_date DESC LIMIT 1");
        $stmt->execute([$restaurantId]);
        $result = $stmt->fetch();
        
        if ($result) {
            $subscription = new self();
            foreach ($result as $key => $value) {
                $subscription->$key = $value;
            }
            return $subscription;
        }
        
        return null;
    }
    
    /**
     * Get all subscriptions for restaurant
     */
    public static function forRestaurant($restaurantId) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE restaurant_id = ? ORDER BY created_at DESC");
        $stmt->execute([$restaurantId]);
        $results = $stmt->fetchAll();
        
        $subscriptions = [];
        foreach ($results as $result) {
            $subscription = new self();
            foreach ($result as $key => $value) {
                $subscription->$key = $value;
            }
            $subscriptions[] = $subscription;
        }
        
        return $subscriptions;
    }
    
    /**
     * Get expiring subscriptions (within 7 days)
     */
    public static function expiringSoon($days = 7) {
        $instance = new self();
        $dateThreshold = date('Y-m-d', strtotime("+{$days} days"));
        
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE status = 'active' AND end_date <= ? ORDER BY end_date ASC");
        $stmt->execute([$dateThreshold]);
        $results = $stmt->fetchAll();
        
        $subscriptions = [];
        foreach ($results as $result) {
            $subscription = new self();
            foreach ($result as $key => $value) {
                $subscription->$key = $value;
            }
            $subscriptions[] = $subscription;
        }
        
        return $subscriptions;
    }
    
    /**
     * Save subscription (insert or update)
     */
    public function save() {
        if ($this->id) {
            return $this->update();
        }
        return $this->insert();
    }
    
    /**
     * Insert new subscription
     */
    private function insert() {
        $fields = ['restaurant_id', 'plan_name', 'plan_tier', 'price', 'billing_cycle',
                   'start_date', 'end_date', 'status', 'payment_method', 'auto_renew'];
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
            error_log("Subscription insert error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update existing subscription
     */
    private function update() {
        $fields = ['restaurant_id', 'plan_name', 'plan_tier', 'price', 'billing_cycle',
                   'start_date', 'end_date', 'status', 'payment_method', 'auto_renew'];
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
            error_log("Subscription update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Activate subscription
     */
    public function activate() {
        $this->status = 'active';
        return $this->save();
    }
    
    /**
     * Cancel subscription
     */
    public function cancel() {
        $this->status = 'cancelled';
        return $this->save();
    }
    
    /**
     * Expire subscription
     */
    public function expire() {
        $this->status = 'expired';
        return $this->save();
    }
    
    /**
     * Renew subscription
     */
    public function renew($months = 1) {
        $this->start_date = date('Y-m-d');
        $this->end_date = date('Y-m-d', strtotime("+{$months} months"));
        $this->status = 'active';
        return $this->save();
    }
    
    /**
     * Check if subscription is active
     */
    public function isActive() {
        return $this->status === 'active' && strtotime($this->end_date) >= strtotime(date('Y-m-d'));
    }
    
    /**
     * Check if subscription is expiring soon
     */
    public function isExpiringSoon($days = 7) {
        $endDate = strtotime($this->end_date);
        $thresholdDate = strtotime("+{$days} days");
        
        return $this->isActive() && $endDate <= $thresholdDate;
    }
    
    /**
     * Get days remaining
     */
    public function getDaysRemaining() {
        if (!$this->isActive()) {
            return 0;
        }
        
        $endDate = strtotime($this->end_date);
        $today = strtotime(date('Y-m-d'));
        $diff = $endDate - $today;
        
        return floor($diff / (60 * 60 * 24));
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
     * Convert to array
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'restaurant_id' => $this->restaurant_id,
            'plan_name' => $this->plan_name,
            'plan_tier' => $this->plan_tier,
            'price' => $this->price,
            'billing_cycle' => $this->billing_cycle,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'status' => $this->status,
            'payment_method' => $this->payment_method,
            'auto_renew' => $this->auto_renew,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'days_remaining' => $this->getDaysRemaining(),
            'is_expiring_soon' => $this->isExpiringSoon()
        ];
    }
}