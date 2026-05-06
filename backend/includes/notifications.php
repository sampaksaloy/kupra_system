<?php

if (!defined('COPRA_NOTIF_LOADED')) {
    define('COPRA_NOTIF_LOADED', true);

    if (!isset($conn) || !$conn) {
        require_once __DIR__ . '/../config/db.php';
    }

    date_default_timezone_set('Asia/Manila');

    // Auto-create helper table (one-time, safe to re-run)
    try {
        $conn->exec("
            CREATE TABLE IF NOT EXISTS admin_notification_state (
                id SERIAL PRIMARY KEY,
                admin_key VARCHAR(100) NOT NULL UNIQUE,
                last_seen_farmer    TIMESTAMP NULL,
                last_seen_schedule  TIMESTAMP NULL,
                last_seen_transaction TIMESTAMP NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
    } catch (Exception $e) { /* silent */ }

    function notif_get_state($conn, $adminKey = 'global') {
        $defaults = [
            'last_seen_farmer'      => date('Y-m-d H:i:s', strtotime('-30 days')),
            'last_seen_schedule'    => date('Y-m-d H:i:s', strtotime('-30 days')),
            'last_seen_transaction' => date('Y-m-d H:i:s', strtotime('-30 days')),
        ];
        try {
            $stmt = $conn->prepare("SELECT * FROM admin_notification_state WHERE admin_key = :k LIMIT 1");
            $stmt->execute([':k' => $adminKey]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return [
                    'last_seen_farmer'      => $row['last_seen_farmer']      ?: $defaults['last_seen_farmer'],
                    'last_seen_schedule'    => $row['last_seen_schedule']    ?: $defaults['last_seen_schedule'],
                    'last_seen_transaction' => $row['last_seen_transaction'] ?: $defaults['last_seen_transaction'],
                ];
            }
            $conn->prepare("INSERT INTO admin_notification_state (admin_key) VALUES (:k) ON CONFLICT (admin_key) DO NOTHING")
                 ->execute([':k' => $adminKey]);
        } catch (Exception $e) {}
        return $defaults;
    }

    function notif_mark_read($conn, $type = 'all', $adminKey = 'global') {
        try {
            $conn->prepare("INSERT INTO admin_notification_state (admin_key) VALUES (:k) ON CONFLICT (admin_key) DO NOTHING")
                 ->execute([':k' => $adminKey]);
            if ($type === 'all') {
                $conn->prepare("UPDATE admin_notification_state
                    SET last_seen_farmer = CURRENT_TIMESTAMP,
                        last_seen_schedule = CURRENT_TIMESTAMP,
                        last_seen_transaction = CURRENT_TIMESTAMP
                    WHERE admin_key = :k")->execute([':k' => $adminKey]);
            } else {
                $allowed = ['farmer','schedule','transaction'];
                if (!in_array($type, $allowed)) return;
                $col = "last_seen_$type";
                $conn->prepare("UPDATE admin_notification_state SET $col = CURRENT_TIMESTAMP WHERE admin_key = :k")
                     ->execute([':k' => $adminKey]);
            }
        } catch (Exception $e) {}
    }

    /**
     * Build the notifications list from REAL tables in copra_db.
     */
    function notif_fetch($conn, $limit = 20) {
        $items = [];
        $state = notif_get_state($conn);

        // ---- New farmers (users.role='farmer') ----
        try {
            // Try with created_at; if missing, fall back to user_id ordering
            $hasCreatedAt = false;
            try {
                $col = $conn->query("SELECT column_name FROM information_schema.columns
                                     WHERE table_name='users' AND column_name='created_at'")->fetchColumn();
                $hasCreatedAt = (bool)$col;
            } catch (Exception $e) {}

            if ($hasCreatedAt) {
                $stmt = $conn->prepare("SELECT user_id, full_name, status, created_at AS dt
                                        FROM users
                                        WHERE role='farmer' AND created_at > :since
                                        ORDER BY created_at DESC LIMIT :lim");
                $stmt->bindValue(':since', $state['last_seen_farmer']);
                $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
                $stmt->execute();
            } else {
                // Fallback: show recent farmers by user_id (no real timestamp)
                $stmt = $conn->prepare("SELECT user_id, full_name, status, NULL::timestamp AS dt
                                        FROM users
                                        WHERE role='farmer'
                                        ORDER BY user_id DESC LIMIT :lim");
                $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
                $stmt->execute();
            }
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $isPending = strtolower($r['status'] ?? '') === 'pending';
                $items[] = [
                    'type'   => 'farmer',
                    'icon'   => '👨‍🌾',
                    'title'  => $isPending ? 'New farmer registration' : 'New farmer registered',
                    'text'   => $r['full_name'] . ($isPending ? ' — awaiting approval' : ''),
                    'time'   => $r['dt'] ?: date('Y-m-d H:i:s'),
                    'sort_id'=> (int)($r['user_id'] ?? 0),
                    'link'   => 'manage_farmers.php',
                ];
            }
        } catch (Exception $e) {}

        // ---- New scheduled deliveries ----
        try {
            $stmt = $conn->prepare("
                SELECT ds.schedule_id, ds.delivery_date, ds.estimated_weight, ds.status,
                       ds.requested_at,
                       u.full_name
                FROM delivery_schedule ds
                JOIN farmers f  ON f.farmer_id = ds.farmer_id
                JOIN users u    ON u.user_id   = f.user_id
                WHERE ds.requested_at >= (CURRENT_TIMESTAMP - INTERVAL '30 days')
                ORDER BY ds.schedule_id DESC
                LIMIT :lim
            ");
            $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $items[] = [
                    'type'   => 'schedule',
                    'icon'   => '🚚',
                    'title'  => 'Scheduled delivery',
                    'text'   => $r['full_name'] . ' — ' . $r['estimated_weight'] . ' kg on ' . $r['delivery_date'],
                    'time'   => $r['requested_at'] ?: ($r['delivery_date'] . ' 00:00:00'),
                    'sort_id'=> (int)$r['schedule_id'],
                    'link'   => 'schedules.php',
                ];
            }
        } catch (Exception $e) {}

        // ---- New transactions ----
        try {
            $stmt = $conn->prepare("
                SELECT t.transaction_id, t.transaction_date, t.transaction_time, t.weight_kg, t.total_amount,
                       u.full_name
                FROM copra_transactions t
                JOIN farmers f ON f.farmer_id = t.farmer_id
                JOIN users u   ON u.user_id   = f.user_id
                WHERE t.transaction_date >= (CURRENT_DATE - INTERVAL '30 days')
                ORDER BY t.transaction_id DESC
                LIMIT :lim
            ");
            $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                // Build full datetime using transaction_time if available
                $fullTime = !empty($r['transaction_time'])
                    ? $r['transaction_date'] . ' ' . $r['transaction_time']
                    : $r['transaction_date'] . ' 00:00:00';
                $items[] = [
                    'type'   => 'transaction',
                    'icon'   => '💰',
                    'title'  => 'New transaction',
                    'text'   => $r['full_name'] . ' — ' . $r['weight_kg'] . ' kg (₱' . number_format((float)$r['total_amount'], 2) . ')',
                    'time'   => $fullTime,
                    'sort_id'=> (int)$r['transaction_id'],
                    'link'   => 'transactions.php',
                ];
            }
        } catch (Exception $e) {}

        // ── Sort by actual insertion order (sort_id DESC), then by time as fallback ──
        // This ensures the most recently added record always appears first,
        // regardless of delivery_date or transaction_date values.
        usort($items, function($a, $b) {
            // Primary: real timestamp (requested_at / created_at)
            $timeCmp = strcmp($b['time'], $a['time']);
            if ($timeCmp !== 0) return $timeCmp;
            // Tiebreak: higher ID = newer record
            return ($b['sort_id'] ?? 0) - ($a['sort_id'] ?? 0);
        });
        return array_slice($items, 0, $limit);
    }

    /**
     * Count of UNREAD items only (used for the red badge).
     */
    function notif_unread_count($conn) {
        $count = 0;
        $state = notif_get_state($conn);
        try {
            // Farmers: pending registrations are always "unread" until approved
            $count += (int)$conn->query("SELECT COUNT(*) FROM users WHERE role='farmer' AND status='pending'")->fetchColumn();
        } catch (Exception $e) {}
        try {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM delivery_schedule
                                    WHERE status='Pending' AND delivery_date > :since");
            $stmt->execute([':since' => $state['last_seen_schedule']]);
            $count += (int)$stmt->fetchColumn();
        } catch (Exception $e) {}
        try {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM copra_transactions WHERE transaction_date > :since");
            $stmt->execute([':since' => $state['last_seen_transaction']]);
            $count += (int)$stmt->fetchColumn();
        } catch (Exception $e) {}
        return $count;
    }

    function notif_time_ago($datetime) {
        if (!$datetime) return '';
        // Parse the stored datetime as Manila time
        $tz  = new DateTimeZone('Asia/Manila');
        $now = new DateTime('now', $tz);
        $dt  = DateTime::createFromFormat('Y-m-d H:i:s', $datetime, $tz);
        if (!$dt) $dt = new DateTime($datetime, $tz);
        if (!$dt) return '';
        $diff = $now->getTimestamp() - $dt->getTimestamp();
        if ($diff <  0)      return 'just now';
        if ($diff < 60)      return 'just now';
        if ($diff < 3600)    return floor($diff / 60) . 'm ago';
        if ($diff < 86400)   return floor($diff / 3600) . 'h ago';
        if ($diff < 604800)  return floor($diff / 86400) . 'd ago';
        return $dt->format('M j');
    }
}