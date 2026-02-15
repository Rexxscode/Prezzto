<?php
namespace App\Services;

use App\Config\Database;
use App\Models\Branch;

class QueueService {

    public static function generateQueueNumber($branchId) {
        $branch = Branch::find($branchId);
        if (!$branch) {
            throw new \Exception('Branch not found');
        }

        $datePrefix = date('ymd');
        $branchCode = strtoupper(substr($branch->code, 0, 3));
        $prefix = "{$branchCode}{$datePrefix}";

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT queue_number FROM queues WHERE branch_id = ? AND queue_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$branchId, $prefix . '%']);
        $last = $stmt->fetch();

        $next = 1;
        if ($last && !empty($last['queue_number'])) {
            $suffix = intval(substr($last['queue_number'], -3));
            $next = $suffix + 1;
        }

        return $prefix . str_pad((string)$next, 3, '0', STR_PAD_LEFT);
    }

    public static function addToQueue($data) {
        $branchId = intval($data['branch_id']);
        $customerName = trim((string)($data['customer_name'] ?? 'Walk-in'));
        $customerPhone = trim((string)($data['customer_phone'] ?? ''));
        $partySize = max(1, intval($data['party_size'] ?? 1));
        $priority = intval($data['priority'] ?? 0);
        $notes = trim((string)($data['notes'] ?? ''));

        $queueNumber = self::generateQueueNumber($branchId);
        $estimatedWait = self::calculateEstimatedWaitTime($branchId, $partySize);

        $db = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO queues (branch_id, queue_number, customer_name, customer_phone, party_size, status, estimated_wait_time, actual_wait_time, seat_number, priority, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $branchId,
            $queueNumber,
            $customerName,
            $customerPhone !== '' ? $customerPhone : null,
            $partySize,
            'waiting',
            $estimatedWait,
            0,
            null,
            $priority,
            $notes !== '' ? $notes : null
        ]);

        $id = intval($db->lastInsertId());
        self::logAudit('QUEUE_ADDED', $branchId, $id, null, [
            'queue_number' => $queueNumber,
            'customer_name' => $customerName,
            'party_size' => $partySize
        ]);

        return self::getQueueById($id);
    }

    public static function calculateEstimatedWaitTime($branchId, $partySize = 1) {
        $db = Database::getInstance();
        $countStmt = $db->prepare("SELECT COUNT(*) AS total FROM queues WHERE branch_id = ? AND status = 'waiting'");
        $countStmt->execute([$branchId]);
        $waiting = intval($countStmt->fetch()['total'] ?? 0);

        $avg = self::getAverageServiceTime($branchId);
        if ($avg <= 0) {
            $avg = 15;
        }

        $base = ($waiting + 1) * $avg;
        $sizeMultiplier = $partySize > 4 ? 1.2 : 1.0;

        return (int)round($base * $sizeMultiplier);
    }

    public static function getAverageServiceTime($branchId, $days = 30) {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT AVG(actual_wait_time) AS avg_wait
             FROM queues
             WHERE branch_id = ? AND actual_wait_time > 0 AND status IN ('served', 'cancelled', 'no-show')
             AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)"
        );
        $stmt->execute([$branchId, intval($days)]);
        $avg = $stmt->fetch()['avg_wait'] ?? 0;

        return round((float)$avg, 2);
    }

    public static function updateQueueStatus($queueId, $status, $seatNumber = null) {
        $queue = self::getQueueById($queueId);
        if (!$queue) {
            throw new \Exception('Queue not found');
        }

        $allowed = ['waiting', 'seated', 'served', 'cancelled', 'no-show'];
        if (!in_array($status, $allowed, true)) {
            throw new \Exception('Invalid status');
        }

        $db = Database::getInstance();

        $seatedAt = $queue['seated_at'];
        $servedAt = $queue['served_at'];
        $completedAt = $queue['completed_at'];
        $actualWait = intval($queue['actual_wait_time'] ?? 0);
        $seat = $queue['seat_number'];

        if ($status === 'seated') {
            $seatedAt = date('Y-m-d H:i:s');
            $seat = $seatNumber ?: $seat;
            $actualWait = max(0, (int)round((strtotime($seatedAt) - strtotime($queue['created_at'])) / 60));
        }

        if ($status === 'served') {
            if (!$seatedAt) {
                $seatedAt = date('Y-m-d H:i:s');
            }
            $servedAt = date('Y-m-d H:i:s');
            $completedAt = $servedAt;
            $actualWait = max(0, (int)round((strtotime($servedAt) - strtotime($queue['created_at'])) / 60));
        }

        if ($status === 'cancelled' || $status === 'no-show') {
            $completedAt = date('Y-m-d H:i:s');
            $actualWait = max(0, (int)round((strtotime($completedAt) - strtotime($queue['created_at'])) / 60));
        }

        $stmt = $db->prepare(
            'UPDATE queues SET status = ?, seat_number = ?, actual_wait_time = ?, seated_at = ?, served_at = ?, completed_at = ? WHERE id = ?'
        );
        $stmt->execute([$status, $seat, $actualWait, $seatedAt, $servedAt, $completedAt, $queueId]);

        self::logAudit('QUEUE_STATUS_UPDATED', intval($queue['branch_id']), intval($queueId), ['status' => $queue['status']], ['status' => $status]);

        return self::getQueueById($queueId);
    }

    public static function getQueueStats($branchId = null, $restaurantId = null) {
        $db = Database::getInstance();

        $where = [];
        $params = [];

        if ($branchId) {
            $where[] = 'q.branch_id = ?';
            $params[] = intval($branchId);
        } elseif ($restaurantId) {
            $where[] = 'b.restaurant_id = ?';
            $params[] = intval($restaurantId);
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $db->prepare(
            "SELECT
                COUNT(*) AS total_all,
                SUM(CASE WHEN DATE(q.created_at) = CURDATE() THEN 1 ELSE 0 END) AS total_today,
                SUM(CASE WHEN q.status = 'waiting' THEN 1 ELSE 0 END) AS waiting,
                SUM(CASE WHEN q.status = 'seated' THEN 1 ELSE 0 END) AS seated,
                SUM(CASE WHEN q.status = 'served' THEN 1 ELSE 0 END) AS served,
                SUM(CASE WHEN q.status = 'served' AND DATE(q.completed_at) = CURDATE() THEN 1 ELSE 0 END) AS completed_today,
                AVG(CASE WHEN q.actual_wait_time > 0 THEN q.actual_wait_time END) AS avg_wait_time
             FROM queues q
             INNER JOIN branches b ON q.branch_id = b.id
             {$whereSql}"
        );
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        return [
            'total_all' => intval($row['total_all'] ?? 0),
            'total_today' => intval($row['total_today'] ?? 0),
            'waiting' => intval($row['waiting'] ?? 0),
            'seated' => intval($row['seated'] ?? 0),
            'served' => intval($row['served'] ?? 0),
            'completed_today' => intval($row['completed_today'] ?? 0),
            'avg_wait_time' => round((float)($row['avg_wait_time'] ?? 0), 2)
        ];
    }

    public static function getQueueList($branchId, $status = 'all', $page = 1, $perPage = 20) {
        $db = Database::getInstance();
        $page = max(1, intval($page));
        $perPage = max(1, intval($perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['branch_id = ?'];
        $params = [intval($branchId)];

        if ($status !== 'all') {
            $where[] = 'status = ?';
            $params[] = $status;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $countStmt = $db->prepare("SELECT COUNT(*) AS total FROM queues {$whereSql}");
        $countStmt->execute($params);
        $total = intval($countStmt->fetch()['total'] ?? 0);

        $limitSql = intval($perPage);
        $offsetSql = intval($offset);
        $listStmt = $db->prepare(
            "SELECT * FROM queues {$whereSql} ORDER BY priority DESC, created_at ASC LIMIT {$limitSql} OFFSET {$offsetSql}"
        );
        $listStmt->execute($params);
        $rows = $listStmt->fetchAll() ?: [];

        return [
            'data' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $perPage > 0 ? (int)ceil($total / $perPage) : 1
        ];
    }

    private static function getQueueById($id) {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM queues WHERE id = ? LIMIT 1');
        $stmt->execute([intval($id)]);
        return $stmt->fetch() ?: null;
    }

    private static function logAudit($action, $branchId, $entityId, $oldValues = null, $newValues = null) {
        $auth = $GLOBALS['auth'] ?? null;
        if (!$auth || empty($auth->id)) {
            return;
        }

        \App\Models\AuditLog::create([
            'user_id' => $auth->id,
            'restaurant_id' => $auth->restaurant_id,
            'branch_id' => $branchId,
            'action' => $action,
            'entity_type' => 'queue',
            'entity_id' => $entityId,
            'old_values' => $oldValues,
            'new_values' => $newValues
        ]);
    }
}
