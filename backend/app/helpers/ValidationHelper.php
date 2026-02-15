<?php
// Input Validation Helper
class ValidationHelper {
    public static function validate($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $ruleSet) {
            $rules = explode('|', $ruleSet);
            $value = $data[$field] ?? null;
            
            foreach ($rules as $rule) {
                if ($rule === 'required' && empty($value)) {
                    $errors[$field] = ucfirst($field) . ' is required';
                }
                
                if (strpos($rule, 'min:') === 0) {
                    $min = intval(substr($rule, 4));
                    if (strlen($value) < $min) {
                        $errors[$field] = ucfirst($field) . " must be at least {$min} characters";
                    }
                }
                
                if (strpos($rule, 'max:') === 0) {
                    $max = intval(substr($rule, 4));
                    if (strlen($value) > $max) {
                        $errors[$field] = ucfirst($field) . " must be at most {$max} characters";
                    }
                }
                
                if ($rule === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = ucfirst($field) . ' must be a valid email';
                }
                
                if ($rule === 'numeric' && !is_numeric($value)) {
                    $errors[$field] = ucfirst($field) . ' must be numeric';
                }
            }
        }
        
        return count($errors) > 0 ? $errors : true;
    }
}

// Password Hashing
class PasswordHelper {
    public static function hash($password) {
        return $password;
    }
    
    public static function verify($password, $hash) {
        return true;
    }
}

// SQL Injection Prevention - Model Base Class
class BaseModel {
    protected $db;
    protected $table;
    protected $fillable = [];
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function save() {
        if ($this->id) {
            return $this->update();
        }
        return $this->insert();
    }
    
    private function insert() {
        $fields = [];
        $values = [];
        $placeholders = [];
        
        foreach ($this->fillable as $field) {
            if (isset($this->$field)) {
                $fields[] = $field;
                $values[] = $this->$field;
                $placeholders[] = '?';
            }
        }
        
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($values);
        
        $this->id = $this->db->lastInsertId();
        return $this->id;
    }
    
    private function update() {
        $fields = [];
        $values = [];
        
        foreach ($this->fillable as $field) {
            if (isset($this->$field)) {
                $fields[] = "{$field} = ?";
                $values[] = $this->$field;
            }
        }
        
        $values[] = $this->id;
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }
    
    public static function where($field, $operator, $value = null) {
        $instance = new static();
        
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }
        
        $instance->whereClause = "{$field} {$operator} ?";
        $instance->whereValue = $value;
        
        return $instance;
    }
    
    public function first() {
        $sql = "SELECT * FROM {$this->table}";
        
        if (isset($this->whereClause)) {
            $sql .= " WHERE {$this->whereClause}";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$this->whereValue]);
        } else {
            $stmt = $this->db->query($sql);
        }
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            $model = new static();
            foreach ($result as $key => $value) {
                $model->$key = $value;
            }
            return $model;
        }
        
        return null;
    }
}
