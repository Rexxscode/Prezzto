<?php
namespace App\Controllers;

use App\Services\QueueService;
use App\Helpers\ResponseHelper;
use App\Models\Queue;

class QueueController {
    
    /**
     * Get all queues with pagination
     */
    public function index($params = []) {
        try {
            $branchId = $params['branch_id'] ?? $_GET['branch_id'] ?? null;
            $status = $params['status'] ?? $_GET['status'] ?? 'all';
            $page = intval($params['page'] ?? $_GET['page'] ?? 1);
            $perPage = intval($params['per_page'] ?? $_GET['per_page'] ?? 20);
            
            if (!$branchId) {
                return ResponseHelper::error('Branch ID is required', 400);
            }
            
            $result = QueueService::getQueueList($branchId, $status, $page, $perPage);
            
            return ResponseHelper::paginated(
                $result['data'],
                $result['total'],
                $result['page'],
                $result['per_page'],
                'Queues retrieved successfully'
            );
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve queues', 500);
        }
    }
    
    /**
     * Get single queue by ID
     */
    public function show($id) {
        try {
            $queue = Queue::find($id);
            
            if (!$queue) {
                return ResponseHelper::notFound('Queue not found');
            }
            
            // Check tenant isolation
            if ($queue->branch_id != $GLOBALS['auth']->branch_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            return ResponseHelper::success($queue, 'Queue retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve queue', 500);
        }
    }
    
    /**
     * Create new queue entry
     */
    public function store($data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            // Validation
            $requiredFields = ['branch_id', 'customer_name', 'party_size'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field])) {
                    return ResponseHelper::error("{$field} is required", 400);
                }
            }
            
            // Check tenant isolation
            if ($data['branch_id'] != $GLOBALS['auth']->branch_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            $queue = QueueService::addToQueue($data);
            
            return ResponseHelper::success($queue, 'Queue added successfully', 201);
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error($e->getMessage(), 500);
        }
    }
    
    /**
     * Update queue
     */
    public function update($id, $data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            $queue = Queue::find($id);
            
            if (!$queue) {
                return ResponseHelper::notFound('Queue not found');
            }
            
            // Check tenant isolation
            if ($queue->branch_id != $GLOBALS['auth']->branch_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            // Update fields
            $updatableFields = ['customer_name', 'customer_phone', 'party_size', 'priority', 'notes', 'seat_number'];
            foreach ($updatableFields as $field) {
                if (isset($data[$field])) {
                    $queue->$field = $data[$field];
                }
            }
            
            if (isset($data['status'])) {
                $queue->status = $data['status'];
            }
            
            $queue->save();
            
            return ResponseHelper::success($queue, 'Queue updated successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to update queue', 500);
        }
    }
    
    /**
     * Update queue status
     */
    public function updateStatus($id, $data = null) {
        try {
            if ($data === null) {
                $data = json_decode(file_get_contents('php://input'), true);
            }
            
            $status = $data['status'] ?? null;
            $seatNumber = $data['seat_number'] ?? null;
            
            if (!$status) {
                return ResponseHelper::error('Status is required', 400);
            }
            
            $queue = Queue::find($id);
            
            if (!$queue) {
                return ResponseHelper::notFound('Queue not found');
            }
            
            // Check tenant isolation
            if ($queue->branch_id != $GLOBALS['auth']->branch_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            $updatedQueue = QueueService::updateQueueStatus($id, $status, $seatNumber);
            
            return ResponseHelper::success($updatedQueue, 'Queue status updated successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error($e->getMessage(), 500);
        }
    }
    
    /**
     * Delete queue
     */
    public function destroy($id) {
        try {
            $queue = Queue::find($id);
            
            if (!$queue) {
                return ResponseHelper::notFound('Queue not found');
            }
            
            // Check tenant isolation
            if ($queue->branch_id != $GLOBALS['auth']->branch_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            $queue->delete();
            
            return ResponseHelper::success([], 'Queue deleted successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to delete queue', 500);
        }
    }
    
    /**
     * Get queue statistics
     */
    public function getStats($params = []) {
        try {
            $branchId = $params['branch_id'] ?? $_GET['branch_id'] ?? null;
            $restaurantId = $params['restaurant_id'] ?? $_GET['restaurant_id'] ?? null;
            
            if (!$branchId && !$restaurantId) {
                $branchId = $GLOBALS['auth']->branch_id;
                $restaurantId = $GLOBALS['auth']->restaurant_id;
            }
            
            $stats = QueueService::getQueueStats($branchId, $restaurantId);
            
            return ResponseHelper::success($stats, 'Queue statistics retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve queue statistics', 500);
        }
    }
    
    /**
     * Get next queue number
     */
    public function getNextNumber($branchId) {
        try {
            $queueNumber = QueueService::generateQueueNumber($branchId);
            
            return ResponseHelper::success([
                'queue_number' => $queueNumber
            ], 'Next queue number generated');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to generate queue number', 500);
        }
    }
}