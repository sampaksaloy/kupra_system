<?php
require '../../backend/config/db.php';
require_role('admin');
require_once '../../backend/includes/notifications.php';

if (isset($_POST['mark_all'])) { notif_mark_read($conn, 'all'); header('Location: notifications.php'); exit; }

$filter = $_GET['type'] ?? 'all';
$items  = notif_fetch($conn, 100);
if ($filter !== 'all') {
    $items = array_values(array_filter($items, function($i) use ($filter){ return $i['type'] === $filter; }));
}
?>
<!DOCTYPE html><html><head><title>Notifications</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/notifications.css">
<style>
.npage-toolbar { display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin:16px 0; }
.npage-toolbar a { padding:6px 14px; border-radius:20px; text-decoration:none; color:#444;
                   background:#eef1f5; font-size:13px; }
.npage-toolbar a.active { background:#1877f2; color:#fff; }
.npage-toolbar form { margin-left:auto; }
.npage-toolbar button { background:#1877f2; color:#fff; border:0; padding:8px 14px;
                        border-radius:6px; cursor:pointer; font-size:13px; }
</style>
</head><body>
<?php include '../../backend/includes/admin_nav.php'; ?>
<div class="container wide">
    <h2>🔔 Notifications</h2>
    <div class="npage-toolbar">
        <a href="?type=all"         class="<?= $filter==='all'?'active':'' ?>">All</a>
        <a href="?type=farmer"      class="<?= $filter==='farmer'?'active':'' ?>">Farmers</a>
        <a href="?type=schedule"    class="<?= $filter==='schedule'?'active':'' ?>">Deliveries</a>
        <a href="?type=transaction" class="<?= $filter==='transaction'?'active':'' ?>">Transactions</a>
        <form method="post"><button name="mark_all" value="1">Mark all as read</button></form>
    </div>

    <div class="copra-notif-list" style="max-height:none; background:#fff; border-radius:10px;
                                         box-shadow:0 2px 8px rgba(0,0,0,.06);">
        <?php if (empty($items)): ?>
            <div class="copra-notif-empty">
                <div style="font-size:40px;">🔔</div>
                <div>No notifications</div>
            </div>
        <?php else: foreach ($items as $n): ?>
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
</div>
</body></html>
