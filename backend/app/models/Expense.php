<?php
namespace App\Models;

use App\Config\Database;

class Expense {
    private $db;
    private $table = 'expenses';
    
    public $id;
    public $branch_id;
    public $category;
    public $description;
    public $amount;
    public $date;
    public $receipt_image;
    public $created_by;
    public $created_at;
    public $updated_at;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Find expense by ID
     */
    public static function find($id) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $expense = new self();
            foreach ($result as $key => $value) {
                $expense->$key = $value;
            }
            return $expense;
        }
        
        return null;
    }
    
    /**
     * Get all expenses
     */
    public static function all() {
        $instance = new self();
        $stmt = $instance->db->query("SELECT * FROM {$instance->table} ORDER BY date DESC, created_at DESC");
        $results = $stmt->fetchAll();
        
        $expenses = [];
        foreach ($results as $result) {
            $expense = new self();
            foreach ($result as $key => $value) {
                $expense->$key = $value;
            }
            $expenses[] = $expense;
        }
        
        return $expenses;
    }
    
    /**
     * Get expenses by branch
     */
    public static function byBranch($branchId) {
        $instance = new self();
        $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE branch_id = ? ORDER BY date DESC, created_at DESC");
        $stmt->execute([$branchId]);
        $results = $stmt->fetchAll();
        
        $expenses = [];
        foreach ($results as $result) {
            $expense = new self();
            foreach ($result as $key => $value) {
                $expense->$key = $value;
            }
            $expenses[] = $expense;
        }
        
        return $expenses;
    }
    
    /**
     * Get expenses by date range
     */
    public static function byDateRange($startDate, $endDate, $branchId = null) {
        $instance = new self();
        
        if ($branchId) {
            $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE branch_id = ? AND date BETWEEN ? AND ? ORDER BY date DESC");
            $stmt->execute([$branchId, $startDate, $endDate]);
        } else {
            $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE date BETWEEN ? AND ? ORDER BY date DESC");
            $stmt->execute([$startDate, $endDate]);
        }
        
        $results = $stmt->fetchAll();
        
        $expenses = [];
        foreach ($results as $result) {
            $expense = new self();
            foreach ($result as $key => $value) {
                $expense->$key = $value;
            }
            $expenses[] = $expense;
        }
        
        return $expenses;
    }
    
    /**
     * Get expenses by category
     */
    public static function byCategory($category, $branchId = null) {
        $instance = new self();
        
        if ($branchId) {
            $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE branch_id = ? AND category = ? ORDER BY date DESC");
            $stmt->execute([$branchId, $category]);
        } else {
            $stmt = $instance->db->prepare("SELECT * FROM {$instance->table} WHERE category = ? ORDER BY date DESC");
            $stmt->execute([$category]);
        }
        
        $results = $stmt->fetchAll();
        
        $expenses = [];
        foreach ($results as $result) {
            $expense = new self();
            foreach ($result as $key => $value) {
                $expense->$key = $value;
            }
            $expenses[] = $expense;
        }
        
        return $expenses;
    }
    
    /**
     * Get total expenses by branch and date range
     */
    public static function totalByBranch($branchId, $startDate = null, $endDate = null) {
        $instance = new self();
        
        if ($startDate && $endDate) {
            $stmt = $instance->db->prepare("SELECT SUM(amount) as total FROM {$instance->table} WHERE branch_id = ? AND date BETWEEN ? AND ?");
            $stmt->execute([$branchId, $startDate, $endDate]);
        } else {
            $stmt = $instance->db->prepare("SELECT SUM(amount) as total FROM {$instance->table} WHERE branch_id = ?");
            $stmt->execute([$branchId]);
        }
        
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    }
    
    /**
     * Get total expenses by category
     */
    public static function totalByCategory($branchId = null) {
        $instance = new self();
        
        if ($branchId) {
            $stmt = $instance->db->prepare("SELECT category, SUM(amount) as total FROM {$instance->table} WHERE branch_id = ? GROUP BY category ORDER BY total DESC");
            $stmt->execute([$branchId]);
        } else {
            $stmt = $instance->db->query("SELECT category, SUM(amount) as total FROM {$instance->table} GROUP BY category ORDER BY total DESC");
        }
        
        return $stmt->fetchAll();
    }
    
    /**
     * Save expense (insert or update)
     */
    public function save() {
        if ($this->id) {
            return $this->update();
        }
        return $this->insert();
    }
    
    /**
     * Insert new expense
     */
    private function insert() {
        $fields = ['branch_id', 'category', 'description', 'amount', 'date', 'receipt_image', 'created_by'];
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
            error_log("Expense insert error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update existing expense
     */
    private function update() {
        $fields = ['branch_id', 'category', 'description', 'amount', 'date', 'receipt_image', 'created_by'];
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
            error_log("Expense update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete expense
     */
    public function delete() {
        $stmt = $this->db->prepare("DELETE FROM {$instance->table} WHERE id = ?");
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
     * Get creator
     */
    public function creator() {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$this->created_by]);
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
     * Convert to array
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'category' => $this->category,
            'description' => $this->description,
            'amount' => $this->amount,
            'date' => $this->date,
            'receipt_image' => $this->receipt_image,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}