<?php
namespace App\Models;

use App\Config\Database;

class AnalyticsCache {
    private $db;
    private $table = 'analytics_cache';
    
    public $id;
    public $restaurant_id;
    public $branch_id;
    public $metric_type;
    public $metric_value;
    public $period_start;
    public $period_end;
    public $expires_at;
    public $created_at;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Find cache by ID
     */
    public static function find($id) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $cache = new self();
            foreach ($result as $key => $value) {
                if ($key === 'metric_value') {
                    $cache->$key = json_decode($value, true);
                } else {
                    $cache->$key = $value;
                }
            }
            return $cache;
        }
        
        return null;
    }
    
    /**
     * Find cache by metric type and restaurant
     */
    public static function findByMetric($metricType, $restaurantId, $branchId = null) {
        $instance = new self();
        
        if ($branchId) {
            $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE metric_type = ? AND restaurant_id = ? AND branch_id = ? AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$metricType, $restaurantId, $branchId]);
        } else {
            $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE metric_type = ? AND restaurant_id = ? AND branch_id IS NULL AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$metricType, $restaurantId]);
        }
        
        $result = $stmt->fetch();
        
        if ($result) {
            $cache = new self();
            foreach ($result as $key => $value) {
                if ($key === 'metric_value') {
                    $cache->$key = json_decode($value, true);
                } else {
                    $cache->$key = $value;
                }
            }
            return $cache;
        }
        
        return null;
    }
    
    /**
     * Get all active caches for restaurant
     */
    public static function activeByRestaurant($restaurantId) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE restaurant_id = ? AND expires_at > NOW() ORDER BY created_at DESC");
        $stmt->execute([$restaurantId]);
        $results = $stmt->fetchAll();
        
        $caches = [];
        foreach ($results as $result) {
            $cache = new self();
            foreach ($result as $key => $value) {
                if ($key === 'metric_value') {
                    $cache->$key = json_decode($value, true);
                } else {
                    $cache->$key = $value;
                }
            }
            $caches[] = $cache;
        }
        
        return $caches;
    }
    
    /**
     * Save cache (insert or update)
     */
    public function save() {
        if ($this->id) {
            return $this->update();
        }
        return $this->insert();
    }
    
    /**
     * Insert new cache
     */
    private function insert() {
        $fields = ['restaurant_id', 'branch_id', 'metric_type', 'metric_value', 
                   'period_start', 'period_end', 'expires_at'];
        $values = [];
        $placeholders = [];
        
        foreach ($fields as $field) {
            if ($field === 'metric_value' && is_array($this->$field)) {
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
            error_log("AnalyticsCache insert error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update existing cache
     */
    private function update() {
        $fields = ['restaurant_id', 'branch_id', 'metric_type', 'metric_value', 
                   'period_start', 'period_end', 'expires_at'];
        $values = [];
        $setClauses = [];
        
        foreach ($fields as $field) {
            if (isset($this->$field)) {
                if ($field === 'metric_value' && is_array($this->$field)) {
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
            error_log("AnalyticsCache update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update or create cache (upsert)
     */
    public static function updateOrCreate($conditions, $data) {
        $instance = new self();
        
        // Check if exists
        $where = [];
        $values = [];
        foreach ($conditions as $key => $value) {
            $where[] = "{$key} = ?";
            $values[] = $value;
        }
        
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE " . implode(' AND ', $where) . " LIMIT 1");
        $stmt->execute($values);
        $result = $stmt->fetch();
        
        if ($result) {
            // Update existing
            $cache = self::find($result['id']);
            foreach ($data as $key => $value) {
                $cache->$key = $value;
            }
            return $cache->save();
        } else {
            // Create new
            $cache = new self();
            foreach (array_merge($conditions, $data) as $key => $value) {
                $cache->$key = $value;
            }
            return $cache->save();
        }
    }
    
    /**
     * Delete expired caches
     */
    public static function deleteExpired() {
        $instance = new self();
        $stmt = $instance->db->query("DELETE FROM {$instance->table} WHERE expires_at < NOW()");
        return $stmt->rowCount();
    }
    
    /**
     * Delete cache by metric type
     */
    public static function deleteByMetric($metricType, $restaurantId = null, $branchId = null) {
        $instance = new self();
        
        $sql = "DELETE FROM {$instance->table} WHERE metric_type = ?";
        $values = [$metricType];
        
        if ($restaurantId) {
            $sql .= " AND restaurant_id = ?";
            $values[] = $restaurantId;
        }
        
        if ($branchId) {
            $sql .= " AND branch_id = ?";
            $values[] = $branchId;
        }
        
        $stmt = $instance->db->prepare($sql);
        return $stmt->execute($values);
    }
    
    /**
     * Clear all caches for restaurant
     */
    public static function clearRestaurantCache($restaurantId) {
        $instance = new self();
        $stmt = $instance->db->prepare("DELETE FROM {$instance->table} WHERE restaurant_id = ?");
        return $stmt->execute([$restaurantId]);
    }
    
    /**
     * Get cache statistics
     */
    public static function getStats($restaurantId = null) {
        $instance = new self();
        
        if ($restaurantId) {
            $stmt = $instance->db->prepare("SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN expires_at > NOW() THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN expires_at <= NOW() THEN 1 ELSE 0 END) as expired
                FROM {$instance->table} WHERE restaurant_id = ?");
            $stmt->execute([$restaurantId]);
        } else {
            $stmt = $instance->db->query("SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN expires_at > NOW() THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN expires_at <= NOW() THEN 1 ELSE 0 END) as expired
                FROM {$instance->table}");
        }
        
        return $stmt->fetch();
    }
    
    /**
     * Convert to array
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'restaurant_id' => $this->restaurant_id,
            'branch_id' => $this->branch_id,
            'metric_type' => $this->metric_type,
            'metric_value' => $this->metric_value ? json_decode($this->metric_value, true) : null,
            'period_start' => $this->period_start,
            'period_end' => $this->period_end,
            'expires_at' => $this->expires_at,
            'created_at' => $this->created_at,
            'is_expired' => strtotime($this->expires_at) < time()
        ];
    }
}