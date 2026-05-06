<?php
require '../../backend/config/db.php';
require_role('farmer');

$farmer = farmer_row($conn, $_SESSION['user_id']);
if (!$farmer) {
    session_destroy();
    header("Location: login.php"); exit;
}
$fid = (int)$farmer['farmer_id'];
$price = current_price($conn);

$stmt = $conn->prepare("SELECT COUNT(*) FROM copra_transactions WHERE farmer_id=:f");
$stmt->execute([':f'=>$fid]); $total_deliv = (int)$stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM payments p JOIN copra_transactions t ON t.transaction_id=p.transaction_id WHERE t.farmer_id=:f AND p.payment_status='Pending'");
$stmt->execute([':f'=>$fid]); $pending_pay = (int)$stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM payments p JOIN copra_transactions t ON t.transaction_id=p.transaction_id WHERE t.farmer_id=:f AND p.payment_status='Paid'");
$stmt->execute([':f'=>$fid]); $paid_count = (int)$stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COALESCE(SUM(t.total_amount),0) FROM copra_transactions t JOIN payments p ON p.transaction_id=t.transaction_id WHERE t.farmer_id=:f AND p.payment_status='Paid'");
$stmt->execute([':f'=>$fid]); $earnings = (float)$stmt->fetchColumn();

$stmt = $conn->prepare("
    SELECT t.*, q.quality_grade, p.payment_status
    FROM copra_transactions t
    LEFT JOIN quality_check q ON q.transaction_id = t.transaction_id
    LEFT JOIN payments p ON p.transaction_id = t.transaction_id
    WHERE t.farmer_id = :f
    ORDER BY t.transaction_date DESC, t.transaction_id DESC
    LIMIT 5
");
$stmt->execute([':f'=>$fid]);
$recent = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pending schedule count
$stmt = $conn->prepare("SELECT COUNT(*) FROM delivery_schedule WHERE farmer_id=:f AND status='Pending'");
$stmt->execute([':f'=>$fid]); $pending_sched = (int)$stmt->fetchColumn();
?>
<!DOCTYPE html><html><head><title>Farmer Dashboard</title>
<link rel="stylesheet" href="../assets/css/style.css"></head><body>
<?php include '../../backend/includes/farmer_nav.php'; ?>
<div class="container wide">
    <h2>Welcome, <?= e($_SESSION['full_name']) ?></h2>
    <div class="price-banner"><b>Today's Buying Price: <?= peso($price) ?> / kg</b></div>
    <div class="stats">
        <div class="stat-card"><div class="label">Total Deliveries</div><div class="value"><?= $total_deliv ?></div></div>
        <div class="stat-card warn"><div class="label">Pending Payments</div><div class="value"><?= $pending_pay ?></div></div>
        <div class="stat-card alt"><div class="label">Paid Transactions</div><div class="value"><?= $paid_count ?></div></div>
        <div class="stat-card"><div class="label">Total Earnings</div><div class="value"><?= peso($earnings) ?></div></div>
        <?php if ($pending_sched > 0): ?>
        <div class="stat-card warn"><div class="label">Pending Schedules</div><div class="value"><?= $pending_sched ?></div></div>
        <?php endif; ?>
    </div>
    <h3>Recent Transactions</h3>
    <table>
        <tr><th>Date</th><th>Weight (kg)</th><th>Price/kg</th><th>Total</th><th>Grade</th><th>Payment</th></tr>
        <?php if (empty($recent)): ?>
            <tr><td colspan="6" style="text-align:center;color:#888;">No transactions yet.</td></tr>
        <?php else: foreach ($recent as $r): ?>
            <tr>
                <td><?= e($r['transaction_date']) ?></td>
                <td><?= e($r['weight_kg']) ?></td>
                <td><?= peso($r['price_per_kg']) ?></td>
                <td><?= peso($r['total_amount']) ?></td>
                <td><?php $g=$r['quality_grade']??'-'; $cls=str_replace(' ','-',strtolower($g)); ?>
                    <span class="pill status-<?= e($cls) ?>"><?= e($g) ?></span></td>
                <td><?php $ps=$r['payment_status']??'Pending'; ?>
                    <span class="pill status-<?= strtolower(e($ps)) ?>"><?= e($ps) ?></span></td>
            </tr>
        <?php endforeach; endif; ?>
    </table>
</div>
</body></html>
