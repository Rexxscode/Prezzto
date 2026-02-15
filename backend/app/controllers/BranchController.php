<?php
namespace App\Controllers;

use App\Models\Branch;
use App\Helpers\ResponseHelper;
use App\Middleware\RoleMiddleware;

class BranchController {
    
    /**
     * Get all branches
     */
    public function index($params = []) {
        try {
            $restaurantId = $params['restaurant_id'] ?? $_GET['restaurant_id'] ?? $GLOBALS['auth']->restaurant_id;
            $activeOnly = isset($params['active']) || isset($_GET['active']);
            
            // Check tenant isolation
            if ($restaurantId != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            if ($activeOnly) {
                $branches = Branch::active();
            } else {
                $branches = Branch::byRestaurant($restaurantId);
            }
            
            // Filter by restaurant ID for non-admin users
            if ($GLOBALS['auth']->role !== 'admin') {
                $branches = array_filter($branches, function($branch) use ($restaurantId) {
                    return $branch->restaurant_id == $restaurantId;
                });
            }
            
            $branchesArray = array_map(function($branch) {
                return $branch->toArray();
            }, $branches);
            
            return ResponseHelper::success($branchesArray, 'Branches retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve branches', 500);
        }
    }
    
    /**
     * Get single branch
     */
    public function show($id) {
        try {
            $branch = Branch::find($id);
            
            if (!$branch) {
                return ResponseHelper::notFound('Branch not found');
            }
            
            // Check tenant isolation
            if ($branch->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            return ResponseHelper::success($branch->toArray(), 'Branch retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve branch', 500);
        }
    }
    
    /**
     * Create new branch
     */
    public function store($data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }

            if (!is_array($data)) {
                return ResponseHelper::error('Invalid request payload', 400);
            }
            
            // Check permissions - only admin or owner can create branches
            if (!in_array($GLOBALS['auth']->role, ['admin', 'manager'])) {
                return ResponseHelper::forbidden('Only managers and admins can create branches');
            }

            // Validation
            $requiredFields = ['restaurant_id', 'name', 'code'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field])) {
                    return ResponseHelper::error("{$field} is required", 400);
                }
            }
            
            // Check tenant isolation
            if ($data['restaurant_id'] != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Check if code already exists
            $existing = Branch::findByCode($data['code']);
            if ($existing) {
                return ResponseHelper::error('Branch code already exists', 400);
            }
            
            $branch = new Branch();
            $branch->restaurant_id = $data['restaurant_id'];
            $branch->name = $data['name'];
            $branch->code = strtoupper($data['code']);
            $branch->address = $data['address'] ?? null;
            $branch->phone = $data['phone'] ?? null;
            $branch->capacity = $data['capacity'] ?? 50;
            $branch->is_active = $data['is_active'] ?? true;
            $branch->opening_time = $data['opening_time'] ?? null;
            $branch->closing_time = $data['closing_time'] ?? null;
            $branch->latitude = $data['latitude'] ?? null;
            $branch->longitude = $data['longitude'] ?? null;
            
            $branch->save();
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id,
                'branch_id' => $branch->id,
                'action' => 'BRANCH_CREATED',
                'entity_type' => 'branch',
                'entity_id' => $branch->id,
                'new_values' => json_encode($branch->toArray())
            ]);
            
            return ResponseHelper::success($branch->toArray(), 'Branch created successfully', 201);
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to create branch: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Update branch
     */
    public function update($id, $data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            $branch = Branch::find($id);
            
            if (!$branch) {
                return ResponseHelper::notFound('Branch not found');
            }
            
            // Check tenant isolation
            if ($branch->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Check permissions
            if (!in_array($GLOBALS['auth']->role, ['admin', 'manager'])) {
                return ResponseHelper::forbidden('Only managers and admins can update branches');
            }
            
            // Update fields
            $updatableFields = ['name', 'code', 'address', 'phone', 'capacity', 
                               'is_active', 'opening_time', 'closing_time', 'latitude', 'longitude'];
            
            foreach ($updatableFields as $field) {
                if (isset($data[$field])) {
                    if ($field === 'code') {
                        $branch->$field = strtoupper($data[$field]);
                    } else {
                        $branch->$field = $data[$field];
                    }
                }
            }
            
            $branch->save();
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id,
                'branch_id' => $branch->id,
                'action' => 'BRANCH_UPDATED',
                'entity_type' => 'branch',
                'entity_id' => $branch->id,
                'new_values' => json_encode($branch->toArray())
            ]);
            
            return ResponseHelper::success($branch->toArray(), 'Branch updated successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to update branch', 500);
        }
    }
    
    /**
     * Delete branch
     */
    public function destroy($id) {
        try {
            $branch = Branch::find($id);
            
            if (!$branch) {
                return ResponseHelper::notFound('Branch not found');
            }
            
            // Check tenant isolation
            if ($branch->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Check permissions
            if ($GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Only admins can delete branches');
            }
            
            // Check if branch has active queues or orders
            $db = \App\Config\Database::getInstance();
            $stmt = $db->prepare("SELECT COUNT(*) as total FROM queues WHERE branch_id = ? AND status = 'waiting'");
            $stmt->execute([$branch->id]);
            $activeQueues = intval($stmt->fetch()['total'] ?? 0);
            
            if ($activeQueues > 0) {
                return ResponseHelper::error('Cannot delete branch with active queues', 400);
            }
            
            $branch->delete();
            
            // Log audit
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id,
                'branch_id' => $branch->id,
                'action' => 'BRANCH_DELETED',
                'entity_type' => 'branch',
                'entity_id' => $branch->id
            ]);
            
            return ResponseHelper::success([], 'Branch deleted successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to delete branch', 500);
        }
    }
    
    /**
     * Get branch statistics
     */
    public function getStats($id) {
        try {
            $branch = Branch::find($id);
            
            if (!$branch) {
                return ResponseHelper::notFound('Branch not found');
            }
            
            // Check tenant isolation
            if ($branch->restaurant_id != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            $stats = $branch->getTodayStats();
            
            return ResponseHelper::success($stats, 'Branch statistics retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve branch statistics', 500);
        }
    }
}
