<?php
$active = basename($_SERVER['PHP_SELF']);
function nav_active($f, $a){ return $f === $a ? 'active' : ''; }

// Notifications (additive)
require_once __DIR__ . '/notifications.php';

// AJAX: mark all as read, then redirect back
if (isset($_GET['notif_mark_read'])) {
    notif_mark_read($conn ?? null, $_GET['notif_mark_read']);
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json'); echo json_encode(['ok'=>true]); exit;
    }
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?')); exit;
}

$notif_items  = notif_fetch($conn ?? null, 8);
$notif_count  = notif_unread_count($conn ?? null);
$notif_badge  = $notif_count > 20 ? '20+' : (string)$notif_count;
?>
<link rel="stylesheet" href="../assets/css/notifications.css">
<div class="navbar">
    <h1>Admin Portal</h1>
    <div class="links">
        <a href="dashboard.php" class="<?= nav_active('dashboard.php',$active) ?>">Dashboard</a>
        <a href="manage_farmers.php" class="<?= nav_active('manage_farmers.php',$active) ?>">Farmers</a>
        <a href="buying_price.php" class="<?= nav_active('buying_price.php',$active) ?>">Buying Price</a>
        <a href="schedules.php" class="<?= nav_active('schedules.php',$active) ?>">Schedules</a>
        <a href="transactions.php" class="<?= nav_active('transactions.php',$active) ?>">Transactions</a>
        <a href="payments.php" class="<?= nav_active('payments.php',$active) ?>">Payments</a>
        <a href="reports.php" class="<?= nav_active('reports.php',$active) ?>">Reports</a>

        <!-- Notification bell  -->
        <span class="copra-notif-wrap" id="copraNotifWrap">
            <button type="button" class="copra-notif-bell" id="copraNotifBtn" aria-label="Notifications">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
                <?php if ($notif_count > 0): ?>
                    <span class="copra-notif-badge"><?= htmlspecialchars($notif_badge) ?></span>
                <?php endif; ?>
            </button>

            <div class="copra-notif-dropdown" id="copraNotifDropdown" hidden>
                <div class="copra-notif-header">
                    <strong>Notifications</strong>
                    <?php if ($notif_count > 0): ?>
                        <a href="?notif_mark_read=all">Mark all as read</a>
                    <?php endif; ?>
                </div>
                <div class="copra-notif-list">
                    <?php if (empty($notif_items)): ?>
                        <div class="copra-notif-empty">
                            <div style="font-size:32px;">🔔</div>
                            <div>You're all caught up!</div>
                        </div>
                    <?php else: foreach ($notif_items as $n): ?>
                        <a class="copra-notif-item" href="<?= htmlspecialchars($n['link']) ?>">
                            <span class="copra-notif-icon copra-notif-<?= $n['type'] ?>"><?= $n['icon'] ?></span>
                            <span class="copra-notif-body">
                                <span class="copra-notif-title"><?= htmlspecialchars($n['title']) ?></span>
                                <span class="copra-notif-text"><?= htmlspecialchars($n['text']) ?></span>
                                <span class="copra-notif-time"><?= notif_time_ago($n['time']) ?></span>
                            </span>
                        </a>
                    <?php endforeach; endif; ?>
                </div>
                <div class="copra-notif-footer">
                    <a href="notifications.php">See all notifications</a>
                </div>
            </div>
        </span>

        <a href="../logout.php">Logout</a>
    </div>
</div>
<script>
(function(){
    var wrap = document.getElementById('copraNotifWrap');
    var btn  = document.getElementById('copraNotifBtn');
    var dd   = document.getElementById('copraNotifDropdown');
    if (!wrap || !btn || !dd) return;
    btn.addEventListener('click', function(e){ e.stopPropagation(); dd.hidden = !dd.hidden; });
    document.addEventListener('click', function(e){ if (!wrap.contains(e.target)) dd.hidden = true; });
})();
</script>
