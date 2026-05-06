<?php
require '../../backend/config/db.php';
require_role('admin');

$total_farmers = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role='farmer' AND status='active'")->fetchColumn();
$pending_reg   = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role='farmer' AND status='pending'")->fetchColumn();
$pending_sched = (int)$conn->query("SELECT COUNT(*) FROM delivery_schedule WHERE status='Pending'")->fetchColumn();
$total_tx      = (int)$conn->query("SELECT COUNT(*) FROM copra_transactions")->fetchColumn();
$total_amt     = (float)$conn->query("SELECT COALESCE(SUM(total_amount),0) FROM copra_transactions")->fetchColumn();
$pending_pay   = (int)$conn->query("SELECT COUNT(*) FROM payments WHERE payment_status='Pending'")->fetchColumn();
$paid_pay      = (int)$conn->query("SELECT COUNT(*) FROM payments WHERE payment_status='Paid'")->fetchColumn();
$month_amt     = (float)$conn->query("SELECT COALESCE(SUM(total_amount),0) FROM copra_transactions WHERE DATE_TRUNC('month',transaction_date) = DATE_TRUNC('month',CURRENT_DATE)")->fetchColumn();
$price         = current_price($conn);

$recent = $conn->query("
    SELECT t.*, u.full_name, q.quality_grade, p.payment_status
    FROM copra_transactions t
    JOIN farmers f ON f.farmer_id = t.farmer_id
    JOIN users u ON u.user_id = f.user_id
    LEFT JOIN quality_check q ON q.transaction_id = t.transaction_id
    LEFT JOIN payments p ON p.transaction_id = t.transaction_id
    ORDER BY t.transaction_date DESC, t.transaction_id DESC
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html><html><head><title>Admin Dashboard</title>
<link rel="stylesheet" href="../assets/css/style.css"></head><body>
<?php include '../../backend/includes/admin_nav.php'; ?>
<div class="container wide">
    <h2>Admin Dashboard</h2>
    <div class="price-banner">
        Current Buying Price: <b><?= peso($price) ?> / kg</b>
        &nbsp;&nbsp;
        <a href="buying_price.php" style="color:#1b5e20;">Update Price »</a>
    </div>
    <div class="stats">
        <div class="stat-card"><div class="label">Approved Farmers</div><div class="value"><?= $total_farmers ?></div></div>
        <div class="stat-card warn"><div class="label">Pending Registrations</div><div class="value"><?= $pending_reg ?></div></div>
        <div class="stat-card warn"><div class="label">Pending Schedules</div><div class="value"><?= $pending_sched ?></div></div>
        <div class="stat-card alt"><div class="label">Total Transactions</div><div class="value"><?= $total_tx ?></div></div>
        <div class="stat-card"><div class="label">Total Revenue</div><div class="value"><?= peso($total_amt) ?></div></div>
        <div class="stat-card alt"><div class="label">This Month Revenue</div><div class="value"><?= peso($month_amt) ?></div></div>
        <div class="stat-card"><div class="label">Paid Payments</div><div class="value"><?= $paid_pay ?></div></div>
        <div class="stat-card danger"><div class="label">Pending Payments</div><div class="value"><?= $pending_pay ?></div></div>
    </div>
    <h3>Recent Transactions</h3>
    <table>
        <tr><th>Date</th><th>Farmer</th><th>Weight</th><th>Price/kg</th><th>Total</th><th>Grade</th><th>Payment</th></tr>
        <?php if (empty($recent)): ?>
            <tr><td colspan="7" style="text-align:center;color:#888;">No transactions yet.</td></tr>
        <?php else: foreach ($recent as $r): ?>
            <tr>
                <td><?= e($r['transaction_date']) ?></td>
                <td><?= e($r['full_name']) ?></td>
                <td><?= e($r['weight_kg']) ?> kg</td>
                <td><?= peso($r['price_per_kg']) ?></td>
                <td><b><?= peso($r['total_amount']) ?></b></td>
                <td><?php $g = $r['quality_grade'] ?? '-'; $cls = str_replace(' ', '-', strtolower($g)); ?>
                    <span class="pill status-<?= e($cls) ?>"><?= e($g) ?></span></td>
                <td><?php $ps = $r['payment_status'] ?? 'Pending'; ?>
                    <span class="pill status-<?= strtolower(e($ps)) ?>"><?= e($ps) ?></span></td>
            </tr>
        <?php endforeach; endif; ?>
    </table>
</div>
</body></html>
