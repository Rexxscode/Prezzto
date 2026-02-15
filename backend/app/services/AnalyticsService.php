<?php
namespace App\Services;

use App\Config\Database;

class AnalyticsService {

    public static function getRevenueAnalytics($restaurantId, $startDate, $endDate, $branchId = null) {
        $db = Database::getInstance();

        $where = [
            'b.restaurant_id = ?',
            'o.status = ?',
            'o.payment_status = ?',
            'DATE(o.created_at) BETWEEN ? AND ?'
        ];
        $params = [intval($restaurantId), 'delivered', 'paid', $startDate, $endDate];

        if ($branchId) {
            $where[] = 'o.branch_id = ?';
            $params[] = intval($branchId);
        }

        $whereSql = implode(' AND ', $where);

        $stmt = $db->prepare(
            "SELECT DATE(o.created_at) AS date,
                    COUNT(*) AS total_orders,
                    COALESCE(SUM(o.total_amount), 0) AS total_revenue,
                    COALESCE(AVG(o.total_amount), 0) AS avg_order_value
             FROM orders o
             INNER JOIN branches b ON o.branch_id = b.id
             WHERE {$whereSql}
             GROUP BY DATE(o.created_at)
             ORDER BY DATE(o.created_at) ASC"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll() ?: [];

        $dates = [];
        $revenue = [];
        $orders = [];
        $avg = [];
        $totalRevenue = 0;
        $totalOrders = 0;

        foreach ($rows as $row) {
            $dates[] = $row['date'];
            $revenue[] = (float)$row['total_revenue'];
            $orders[] = (int)$row['total_orders'];
            $avg[] = (float)$row['avg_order_value'];
            $totalRevenue += (float)$row['total_revenue'];
            $totalOrders += (int)$row['total_orders'];
        }

        return [
            'dates' => $dates,
            'revenue' => $revenue,
            'orders' => $orders,
            'avg_order_value' => $avg,
            'total_revenue' => $totalRevenue,
            'total_orders' => $totalOrders
        ];
    }

    public static function getBranchRanking($restaurantId, $startDate, $endDate) {
        $db = Database::getInstance();

        $stmt = $db->prepare(
            "SELECT
                b.id AS branch_id,
                b.name AS branch_name,
                b.code AS branch_code,
                COALESCE(SUM(CASE WHEN o.status = 'delivered' AND o.payment_status = 'paid' THEN o.total_amount ELSE 0 END), 0) AS total_revenue,
                COALESCE(SUM(CASE WHEN o.status = 'delivered' AND o.payment_status = 'paid' THEN 1 ELSE 0 END), 0) AS total_orders,
                COALESCE(e.total_expenses, 0) AS total_expenses
             FROM branches b
             LEFT JOIN orders o ON o.branch_id = b.id AND DATE(o.created_at) BETWEEN ? AND ?
             LEFT JOIN (
                SELECT branch_id, SUM(amount) AS total_expenses
                FROM expenses
                WHERE date BETWEEN ? AND ?
                GROUP BY branch_id
             ) e ON e.branch_id = b.id
             WHERE b.restaurant_id = ?
             GROUP BY b.id, b.name, b.code, e.total_expenses
             ORDER BY total_revenue DESC"
        );

        $stmt->execute([$startDate, $endDate, $startDate, $endDate, intval($restaurantId)]);
        $rows = $stmt->fetchAll() ?: [];

        $result = [];
        foreach ($rows as $row) {
            $revenue = (float)$row['total_revenue'];
            $expenses = (float)$row['total_expenses'];
            $profit = $revenue - $expenses;
            $orders = (int)$row['total_orders'];

            $avgService = QueueService::getAverageServiceTime((int)$row['branch_id']);

            $result[] = [
                'branch_id' => (int)$row['branch_id'],
                'branch_name' => $row['branch_name'],
                'branch_code' => $row['branch_code'],
                'total_revenue' => $revenue,
                'total_orders' => $orders,
                'total_customers' => 0,
                'total_expenses' => $expenses,
                'profit' => $profit,
                'avg_service_time' => $avgService,
                'avg_order_value' => $orders > 0 ? round($revenue / $orders, 2) : 0,
                'profit_margin' => $revenue > 0 ? round(($profit / $revenue) * 100, 2) : 0
            ];
        }

        usort($result, function($a, $b) {
            return $b['profit'] <=> $a['profit'];
        });

        return $result;
    }

    public static function getBusyHours($branchId, $startDate, $endDate) {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT HOUR(created_at) AS hour,
                    COUNT(*) AS orders,
                    COALESCE(SUM(total_amount), 0) AS revenue
             FROM orders
             WHERE branch_id = ?
               AND DATE(created_at) BETWEEN ? AND ?
               AND status = 'delivered'
             GROUP BY HOUR(created_at)
             ORDER BY HOUR(created_at)"
        );
        $stmt->execute([intval($branchId), $startDate, $endDate]);
        $rows = $stmt->fetchAll() ?: [];

        $hourly = [];
        for ($i = 0; $i < 24; $i++) {
            $hourly[$i] = [
                'hour' => $i,
                'orders' => 0,
                'revenue' => 0,
                'avg_order_value' => 0
            ];
        }

        foreach ($rows as $row) {
            $h = intval($row['hour']);
            $orders = intval($row['orders']);
            $revenue = (float)$row['revenue'];
            $hourly[$h]['orders'] = $orders;
            $hourly[$h]['revenue'] = $revenue;
            $hourly[$h]['avg_order_value'] = $orders > 0 ? round($revenue / $orders, 2) : 0;
        }

        $sorted = array_values($hourly);
        usort($sorted, function($a, $b) {
            return $b['orders'] <=> $a['orders'];
        });

        $top = array_slice($sorted, 0, 5);

        return [
            'hourly_data' => array_values($hourly),
            'top_busy_hours' => $top,
            'peak_hour' => $top[0]['hour'] ?? null,
            'peak_orders' => $top[0]['orders'] ?? 0
        ];
    }

    public static function detectBottlenecks($branchId, $days = 30) {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT COUNT(*) AS total,
                    AVG(actual_wait_time) AS avg_wait,
                    SUM(CASE WHEN actual_wait_time > 0 THEN 1 ELSE 0 END) AS measured
             FROM queues
             WHERE branch_id = ?
               AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)"
        );
        $stmt->execute([intval($branchId), intval($days)]);
        $row = $stmt->fetch() ?: [];

        $total = intval($row['total'] ?? 0);
        $avgWait = round((float)($row['avg_wait'] ?? 0), 2);

        if ($total === 0) {
            return [
                'has_bottlenecks' => false,
                'issues' => [],
                'recommendations' => []
            ];
        }

        $issues = [];
        $recommendations = [];

        if ($avgWait > 30) {
            $issues[] = [
                'type' => 'long_wait_times',
                'severity' => 'high',
                'description' => "Average wait time is high ({$avgWait} minutes)",
                'metric' => $avgWait . ' min'
            ];
            $recommendations[] = 'Increase staff allocation during peak periods.';
        }

        if (empty($issues)) {
            $recommendations[] = 'Queue performance is stable in the selected period.';
        }

        return [
            'has_bottlenecks' => !empty($issues),
            'issues' => $issues,
            'recommendations' => $recommendations,
            'metrics' => [
                'avg_wait_time' => $avgWait,
                'total_queues' => $total
            ]
        ];
    }

    public static function getProfitPerBranch($restaurantId, $startDate, $endDate) {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT
                b.id AS branch_id,
                b.name AS branch_name,
                b.code AS branch_code,
                COALESCE(o.revenue, 0) AS revenue,
                COALESCE(e.expenses, 0) AS expenses
             FROM branches b
             LEFT JOIN (
                SELECT branch_id, SUM(total_amount) AS revenue
                FROM orders
                WHERE status = 'delivered' AND payment_status = 'paid' AND DATE(created_at) BETWEEN ? AND ?
                GROUP BY branch_id
             ) o ON o.branch_id = b.id
             LEFT JOIN (
                SELECT branch_id, SUM(amount) AS expenses
                FROM expenses
                WHERE date BETWEEN ? AND ?
                GROUP BY branch_id
             ) e ON e.branch_id = b.id
             WHERE b.restaurant_id = ?
             ORDER BY b.name ASC"
        );
        $stmt->execute([$startDate, $endDate, $startDate, $endDate, intval($restaurantId)]);
        $rows = $stmt->fetchAll() ?: [];

        $result = [];
        foreach ($rows as $row) {
            $revenue = (float)$row['revenue'];
            $expenses = (float)$row['expenses'];
            $profit = $revenue - $expenses;

            $result[] = [
                'branch_id' => (int)$row['branch_id'],
                'branch_name' => $row['branch_name'],
                'branch_code' => $row['branch_code'],
                'revenue' => $revenue,
                'expenses' => $expenses,
                'profit' => $profit,
                'profit_margin' => $revenue > 0 ? round(($profit / $revenue) * 100, 2) : 0
            ];
        }

        return $result;
    }
}
