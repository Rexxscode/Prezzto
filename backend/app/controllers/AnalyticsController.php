<?php
namespace App\Controllers;

use App\Services\AnalyticsService;
use App\Helpers\ResponseHelper;

class AnalyticsController {
    
    /**
     * Get revenue analytics
     */
    public function getRevenue($params = []) {
        try {
            $restaurantId = $params['restaurant_id'] ?? $_GET['restaurant_id'] ?? $GLOBALS['auth']->restaurant_id;
            $branchId = $params['branch_id'] ?? $_GET['branch_id'] ?? null;
            $startDate = $params['start_date'] ?? $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
            $endDate = $params['end_date'] ?? $_GET['end_date'] ?? date('Y-m-d');
            
            // Validate dates
            if (!strtotime($startDate) || !strtotime($endDate)) {
                return ResponseHelper::error('Invalid date format', 400);
            }
            
            // Check tenant isolation
            if ($restaurantId != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            $analytics = AnalyticsService::getRevenueAnalytics($restaurantId, $startDate, $endDate, $branchId);
            
            return ResponseHelper::success($analytics, 'Revenue analytics retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve revenue analytics', 500);
        }
    }
    
    /**
     * Get branch ranking
     */
    public function getBranchRanking($params = []) {
        try {
            $restaurantId = $params['restaurant_id'] ?? $_GET['restaurant_id'] ?? $GLOBALS['auth']->restaurant_id;
            $startDate = $params['start_date'] ?? $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
            $endDate = $params['end_date'] ?? $_GET['end_date'] ?? date('Y-m-d');
            
            // Validate dates
            if (!strtotime($startDate) || !strtotime($endDate)) {
                return ResponseHelper::error('Invalid date format', 400);
            }
            
            // Check tenant isolation
            if ($restaurantId != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            $ranking = AnalyticsService::getBranchRanking($restaurantId, $startDate, $endDate);
            
            return ResponseHelper::success($ranking, 'Branch ranking retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve branch ranking', 500);
        }
    }
    
    /**
     * Get busy hours analysis
     */
    public function getBusyHours($params = []) {
        try {
            $branchId = $params['branch_id'] ?? $_GET['branch_id'] ?? $GLOBALS['auth']->branch_id;
            $startDate = $params['start_date'] ?? $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
            $endDate = $params['end_date'] ?? $_GET['end_date'] ?? date('Y-m-d');
            
            // Validate dates
            if (!strtotime($startDate) || !strtotime($endDate)) {
                return ResponseHelper::error('Invalid date format', 400);
            }
            
            // Check tenant isolation
            if (!$branchId) {
                return ResponseHelper::error('Branch ID is required', 400);
            }
            
            $busyHours = AnalyticsService::getBusyHours($branchId, $startDate, $endDate);
            
            return ResponseHelper::success($busyHours, 'Busy hours analysis retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve busy hours analysis', 500);
        }
    }
    
    /**
     * Detect bottlenecks
     */
    public function detectBottlenecks($params = []) {
        try {
            $branchId = $params['branch_id'] ?? $_GET['branch_id'] ?? $GLOBALS['auth']->branch_id;
            $days = intval($params['days'] ?? $_GET['days'] ?? 30);
            
            if (!$branchId) {
                return ResponseHelper::error('Branch ID is required', 400);
            }
            
            $bottlenecks = AnalyticsService::detectBottlenecks($branchId, $days);
            
            return ResponseHelper::success($bottlenecks, 'Bottleneck analysis completed');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to detect bottlenecks', 500);
        }
    }
    
    /**
     * Get profit per branch
     */
    public function getProfitPerBranch($params = []) {
        try {
            $restaurantId = $params['restaurant_id'] ?? $_GET['restaurant_id'] ?? $GLOBALS['auth']->restaurant_id;
            $startDate = $params['start_date'] ?? $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
            $endDate = $params['end_date'] ?? $_GET['end_date'] ?? date('Y-m-d');
            
            // Validate dates
            if (!strtotime($startDate) || !strtotime($endDate)) {
                return ResponseHelper::error('Invalid date format', 400);
            }
            
            // Check tenant isolation
            if ($restaurantId != $GLOBALS['auth']->restaurant_id && 
                $GLOBALS['auth']->role !== 'admin') {
                return ResponseHelper::forbidden('Access denied');
            }
            
            $profitData = AnalyticsService::getProfitPerBranch($restaurantId, $startDate, $endDate);
            
            return ResponseHelper::success($profitData, 'Profit data retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve profit data', 500);
        }
    }
    
    /**
     * Get comprehensive dashboard data
     */
    public function getDashboardData($params = []) {
        try {
            $user = $GLOBALS['auth'];
            $restaurantId = $user->restaurant_id;
            $branchId = $params['branch_id'] ?? $_GET['branch_id'] ?? $user->branch_id;
            $startDate = date('Y-m-d', strtotime('-30 days'));
            $endDate = date('Y-m-d');
            
            // Load all analytics in parallel
            $revenueAnalytics = AnalyticsService::getRevenueAnalytics($restaurantId, $startDate, $endDate, $branchId);
            $branchRanking = AnalyticsService::getBranchRanking($restaurantId, $startDate, $endDate);
            $busyHours = AnalyticsService::getBusyHours($branchId, $startDate, $endDate);
            $bottlenecks = AnalyticsService::detectBottlenecks($branchId, 30);
            $profitData = AnalyticsService::getProfitPerBranch($restaurantId, $startDate, $endDate);
            
            $dashboardData = [
                'revenue' => $revenueAnalytics,
                'ranking' => $branchRanking,
                'busy_hours' => $busyHours,
                'bottlenecks' => $bottlenecks,
                'profit' => $profitData,
                'summary' => [
                    'total_revenue' => $revenueAnalytics['total_revenue'] ?? 0,
                    'total_orders' => $revenueAnalytics['total_orders'] ?? 0,
                    'avg_order_value' => $revenueAnalytics['avg_order_value'] ? 
                        array_sum($revenueAnalytics['avg_order_value']) / count($revenueAnalytics['avg_order_value']) : 0,
                    'top_branch' => $branchRanking[0]['branch_name'] ?? 'N/A',
                    'top_branch_profit' => $branchRanking[0]['profit'] ?? 0,
                    'peak_hour' => $busyHours['peak_hour'] ?? 0,
                    'bottlenecks_count' => count($bottlenecks['issues'] ?? [])
                ]
            ];
            
            return ResponseHelper::success($dashboardData, 'Dashboard data retrieved successfully');
            
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage());
            return ResponseHelper::error('Failed to retrieve dashboard data', 500);
        }
    }
}