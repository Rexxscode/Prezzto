<?php
namespace App\Services;

use App\Models\Order;
use App\Models\Queue;
use App\Models\Expense;
use App\Models\Branch;
use App\Models\AuditLog;

class ReportService {
    
    /**
     * Generate sales report
     */
    public static function generateSalesReport($restaurantId, $startDate, $endDate, $branchId = null, $format = 'json') {
        // Get orders within date range
        $query = "SELECT * FROM orders WHERE branch_id IN (SELECT id FROM branches WHERE restaurant_id = ?) 
                  AND DATE(created_at) BETWEEN ? AND ? 
                  AND status = 'delivered' 
                  AND payment_status = 'paid'";
        $values = [$restaurantId, $startDate, $endDate];
        
        if ($branchId) {
            $query = "SELECT * FROM orders WHERE branch_id = ? 
                      AND DATE(created_at) BETWEEN ? AND ? 
                      AND status = 'delivered' 
                      AND payment_status = 'paid'";
            $values = [$branchId, $startDate, $endDate];
        }
        
        $db = \App\Config\Database::getInstance();
        $stmt = $db->prepare($query);
        $stmt->execute($values);
        $orders = $stmt->fetchAll();
        
        // Calculate totals
        $totalRevenue = 0;
        $totalOrders = count($orders);
        $totalItems = 0;
        
        foreach ($orders as $order) {
            $totalRevenue += $order['total_amount'];
            
            if ($order['items']) {
                $items = json_decode($order['items'], true);
                if (is_array($items)) {
                    foreach ($items as $item) {
                        $totalItems += $item['quantity'] ?? 0;
                    }
                }
            }
        }
        
        // Calculate average order value
        $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;
        
        // Group by date
        $dailySales = [];
        foreach ($orders as $order) {
            $date = date('Y-m-d', strtotime($order['created_at']));
            
            if (!isset($dailySales[$date])) {
                $dailySales[$date] = [
                    'date' => $date,
                    'orders' => 0,
                    'revenue' => 0,
                    'items' => 0
                ];
            }
            
            $dailySales[$date]['orders']++;
            $dailySales[$date]['revenue'] += $order['total_amount'];
            
            if ($order['items']) {
                $items = json_decode($order['items'], true);
                if (is_array($items)) {
                    foreach ($items as $item) {
                        $dailySales[$date]['items'] += $item['quantity'] ?? 0;
                    }
                }
            }
        }
        
        $report = [
            'report_type' => 'Sales Report',
            'restaurant_id' => $restaurantId,
            'branch_id' => $branchId,
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            'summary' => [
                'total_revenue' => $totalRevenue,
                'total_orders' => $totalOrders,
                'total_items' => $totalItems,
                'avg_order_value' => $avgOrderValue
            ],
            'daily_sales' => array_values($dailySales),
            'generated_at' => date('Y-m-d H:i:s')
        ];
        
        return self::formatReport($report, $format);
    }
    
    /**
     * Generate queue report
     */
    public static function generateQueueReport($restaurantId, $startDate, $endDate, $branchId = null, $format = 'json') {
        // Get queues within date range
        $query = "SELECT * FROM queues WHERE branch_id IN (SELECT id FROM branches WHERE restaurant_id = ?) 
                  AND DATE(created_at) BETWEEN ? AND ?";
        $values = [$restaurantId, $startDate, $endDate];
        
        if ($branchId) {
            $query = "SELECT * FROM queues WHERE branch_id = ? 
                      AND DATE(created_at) BETWEEN ? AND ?";
            $values = [$branchId, $startDate, $endDate];
        }
        
        $db = \App\Config\Database::getInstance();
        $stmt = $db->prepare($query);
        $stmt->execute($values);
        $queues = $stmt->fetchAll();
        
        // Calculate statistics
        $totalQueues = count($queues);
        $completedQueues = 0;
        $cancelledQueues = 0;
        $totalWaitTime = 0;
        $totalPartySize = 0;
        
        foreach ($queues as $queue) {
            if ($queue['status'] === 'served') {
                $completedQueues++;
            }
            
            if (in_array($queue['status'], ['cancelled', 'no-show'])) {
                $cancelledQueues++;
            }
            
            if ($queue['actual_wait_time']) {
                $totalWaitTime += $queue['actual_wait_time'];
            }
            
            $totalPartySize += $queue['party_size'] ?? 1;
        }
        
        $completionRate = $totalQueues > 0 ? ($completedQueues / $totalQueues) * 100 : 0;
        $avgWaitTime = $completedQueues > 0 ? $totalWaitTime / $completedQueues : 0;
        $avgPartySize = $totalQueues > 0 ? $totalPartySize / $totalQueues : 0;
        
        // Group by status
        $queuesByStatus = [];
        foreach ($queues as $queue) {
            $status = $queue['status'];
            
            if (!isset($queuesByStatus[$status])) {
                $queuesByStatus[$status] = 0;
            }
            
            $queuesByStatus[$status]++;
        }
        
        $report = [
            'report_type' => 'Queue Report',
            'restaurant_id' => $restaurantId,
            'branch_id' => $branchId,
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            'summary' => [
                'total_queues' => $totalQueues,
                'completed_queues' => $completedQueues,
                'cancelled_queues' => $cancelledQueues,
                'completion_rate' => $completionRate,
                'avg_wait_time' => $avgWaitTime,
                'avg_party_size' => $avgPartySize
            ],
            'queues_by_status' => $queuesByStatus,
            'generated_at' => date('Y-m-d H:i:s')
        ];
        
        return self::formatReport($report, $format);
    }
    
    /**
     * Generate expense report
     */
    public static function generateExpenseReport($restaurantId, $startDate, $endDate, $branchId = null, $format = 'json') {
        // Get expenses within date range
        $query = "SELECT * FROM expenses WHERE branch_id IN (SELECT id FROM branches WHERE restaurant_id = ?) 
                  AND date BETWEEN ? AND ?";
        $values = [$restaurantId, $startDate, $endDate];
        
        if ($branchId) {
            $query = "SELECT * FROM expenses WHERE branch_id = ? 
                      AND date BETWEEN ? AND ?";
            $values = [$branchId, $startDate, $endDate];
        }
        
        $db = \App\Config\Database::getInstance();
        $stmt = $db->prepare($query);
        $stmt->execute($values);
        $expenses = $stmt->fetchAll();
        
        // Calculate totals
        $totalExpenses = 0;
        $expensesByCategory = [];
        
        foreach ($expenses as $expense) {
            $totalExpenses += $expense['amount'];
            
            $category = $expense['category'];
            if (!isset($expensesByCategory[$category])) {
                $expensesByCategory[$category] = [
                    'category' => $category,
                    'total' => 0,
                    'count' => 0
                ];
            }
            
            $expensesByCategory[$category]['total'] += $expense['amount'];
            $expensesByCategory[$category]['count']++;
        }
        
        // Sort by total amount
        usort($expensesByCategory, function($a, $b) {
            return $b['total'] <=> $a['total'];
        });
        
        $report = [
            'report_type' => 'Expense Report',
            'restaurant_id' => $restaurantId,
            'branch_id' => $branchId,
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            'summary' => [
                'total_expenses' => $totalExpenses,
                'expense_count' => count($expenses),
                'expenses_by_category' => array_values($expensesByCategory)
            ],
            'generated_at' => date('Y-m-d H:i:s')
        ];
        
        return self::formatReport($report, $format);
    }
    
    /**
     * Generate profit report
     */
    public static function generateProfitReport($restaurantId, $startDate, $endDate, $branchId = null, $format = 'json') {
        // Get revenue
        $salesReport = self::generateSalesReport($restaurantId, $startDate, $endDate, $branchId, 'array');
        $totalRevenue = $salesReport['summary']['total_revenue'];
        
        // Get expenses
        $expenseReport = self::generateExpenseReport($restaurantId, $startDate, $endDate, $branchId, 'array');
        $totalExpenses = $expenseReport['summary']['total_expenses'];
        
        // Calculate profit
        $totalProfit = $totalRevenue - $totalExpenses;
        $profitMargin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;
        
        $report = [
            'report_type' => 'Profit Report',
            'restaurant_id' => $restaurantId,
            'branch_id' => $branchId,
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            'summary' => [
                'total_revenue' => $totalRevenue,
                'total_expenses' => $totalExpenses,
                'total_profit' => $totalProfit,
                'profit_margin' => $profitMargin
            ],
            'generated_at' => date('Y-m-d H:i:s')
        ];
        
        return self::formatReport($report, $format);
    }
    
    /**
     * Generate comprehensive business report
     */
    public static function generateBusinessReport($restaurantId, $startDate, $endDate, $branchId = null, $format = 'json') {
        $salesReport = self::generateSalesReport($restaurantId, $startDate, $endDate, $branchId, 'array');
        $queueReport = self::generateQueueReport($restaurantId, $startDate, $endDate, $branchId, 'array');
        $expenseReport = self::generateExpenseReport($restaurantId, $startDate, $endDate, $branchId, 'array');
        $profitReport = self::generateProfitReport($restaurantId, $startDate, $endDate, $branchId, 'array');
        
        $report = [
            'report_type' => 'Business Report',
            'restaurant_id' => $restaurantId,
            'branch_id' => $branchId,
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            'sales' => $salesReport['summary'],
            'queue' => $queueReport['summary'],
            'expenses' => $expenseReport['summary'],
            'profit' => $profitReport['summary'],
            'generated_at' => date('Y-m-d H:i:s')
        ];
        
        return self::formatReport($report, $format);
    }
    
    /**
     * Format report to requested format
     */
    private static function formatReport($report, $format) {
        switch ($format) {
            case 'json':
                return $report;
            
            case 'array':
                return $report;
            
            case 'csv':
                return self::generateCSV($report);
            
            case 'pdf':
                return self::generatePDF($report);
            
            case 'excel':
                return self::generateExcel($report);
            
            default:
                return $report;
        }
    }
    
    /**
     * Generate CSV report
     */
    private static function generateCSV($report) {
        // Create temporary file
        $file = tempnam(sys_get_temp_dir(), 'report_');
        $fp = fopen($file, 'w');
        
        // Write header
        fputcsv($fp, ['Report Type', $report['report_type']]);
        fputcsv($fp, ['Generated At', $report['generated_at']]);
        fputcsv($fp, []);
        
        // Write summary
        fputcsv($fp, ['Summary']);
        foreach ($report['summary'] as $key => $value) {
            if (is_array($value)) {
                fputcsv($fp, [$key]);
                foreach ($value as $subKey => $subValue) {
                    fputcsv($fp, ['', $subKey, $subValue]);
                }
            } else {
                fputcsv($fp, [$key, $value]);
            }
        }
        
        fclose($fp);
        
        // Read file contents
        $csv = file_get_contents($file);
        unlink($file);
        
        return $csv;
    }
    
    /**
     * Generate PDF report
     */
    private static function generatePDF($report) {
        // This requires a PDF library like TCPDF or Dompdf
        // For now, return HTML that can be converted to PDF
        
        $html = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>{$report['report_type']}</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 40px; }
                h1 { color: #333; border-bottom: 2px solid #3B82F6; padding-bottom: 10px; }
                h2 { color: #555; margin-top: 30px; }
                .summary { background: #f5f5f5; padding: 20px; margin: 20px 0; border-radius: 5px; }
                .summary-item { margin: 10px 0; }
                .label { font-weight: bold; color: #3B82F6; }
                .value { font-size: 18px; color: #111; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th, td { padding: 10px; text-align: left; border: 1px solid #ddd; }
                th { background: #3B82F6; color: white; }
            </style>
        </head>
        <body>
            <h1>{$report['report_type']}</h1>
            <p><strong>Period:</strong> {$report['period']['start']} to {$report['period']['end']}</p>
            <p><strong>Generated:</strong> {$report['generated_at']}</p>
            
            <div class='summary'>
                <h2>Summary</h2>
        ";
        
        foreach ($report['summary'] as $key => $value) {
            if (is_array($value)) {
                $html .= "<div class='summary-item'><span class='label'>" . ucwords(str_replace('_', ' ', $key)) . ":</span></div>";
                $html .= "<table><tr><th>Category</th><th>Total</th><th>Count</th></tr>";
                foreach ($value as $item) {
                    $html .= "<tr><td>{$item['category']}</td><td>" . number_format($item['total'], 0, ',', '.') . "</td><td>{$item['count']}</td></tr>";
                }
                $html .= "</table>";
            } else {
                $formattedValue = is_numeric($value) ? number_format($value, 2, ',', '.') : $value;
                $html .= "<div class='summary-item'><span class='label'>" . ucwords(str_replace('_', ' ', $key)) . ":</span> <span class='value'>{$formattedValue}</span></div>";
            }
        }
        
        $html .= "
            </div>
        </body>
        </html>
        ";
        
        return $html;
    }
    
    /**
     * Generate Excel report
     */
    private static function generateExcel($report) {
        // This requires a library like PhpSpreadsheet
        // For now, return CSV format as Excel can open it
        
        return self::generateCSV($report);
    }
    
    /**
     * Export report to file
     */
    public static function exportReport($report, $filename, $format = 'csv') {
        $content = self::formatReport($report, $format);
        
        $extension = $format === 'array' ? 'json' : $format;
        $filepath = STORAGE_PATH . "/reports/{$filename}.{$extension}";
        
        // Ensure directory exists
        if (!file_exists(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }
        
        if ($format === 'json' || $format === 'array') {
            $content = json_encode($content, JSON_PRETTY_PRINT);
        }
        
        file_put_contents($filepath, $content);
        
        return $filepath;
    }
}