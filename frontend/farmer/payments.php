<?php
require '../../backend/config/db.php';
require_role('farmer');

$farmer = farmer_row($conn, $_SESSION['user_id']);
$fid = (int)$farmer['farmer_id'];

$stmt = $conn->prepare("
    SELECT t.transaction_date, t.transaction_time, t.weight_kg, t.total_amount,
           p.payment_status, p.payment_date, p.payment_time
    FROM copra_transactions t
    LEFT JOIN payments p ON p.transaction_id = t.transaction_id
    WHERE t.farmer_id = :f
    ORDER BY t.transaction_date DESC, t.transaction_id DESC
");
$stmt->execute([':f' => $fid]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_paid    = 0;
$total_pending = 0;
foreach ($rows as $r) {
    if (($r['payment_status'] ?? 'Pending') === 'Paid')
        $total_paid += (float)$r['total_amount'];
    else
        $total_pending += (float)$r['total_amount'];
}
?>
<!DOCTYPE html><html><head><title>My Payments</title>
<link rel="stylesheet" href="../assets/css/style.css"></head><body>
<?php include '../../backend/includes/farmer_nav.php'; ?>
<div class="container">
    <h2>Payment Status</h2>
    <?php if (!empty($rows)): ?>
    <div class="price-banner" style="margin-bottom:15px;">
        Paid: <b style="color:#1b5e20;"><?= peso($total_paid) ?></b>
        &nbsp;&nbsp;|&nbsp;&nbsp;
        Pending: <b style="color:#c62828;"><?= peso($total_pending) ?></b>
    </div>
    <?php endif; ?>
    <table>
        <tr>
            <th>Transaction Date</th>
            <th>Transaction Time</th>
            <th>Weight (kg)</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Payment Date</th>
            <th>Payment Time</th>
        </tr>
        <?php if (empty($rows)): ?>
            <tr><td colspan="7" style="text-align:center;color:#888;">No payments yet.</td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['transaction_date']) ?></td>
                <td><?= !empty($r['transaction_time']) ? date('h:i A', strtotime($r['transaction_time'])) : '-' ?></td>
                <td><?= e($r['weight_kg']) ?></td>
                <td><b><?= peso($r['total_amount']) ?></b></td>
                <td><?php $ps = $r['payment_status'] ?? 'Pending'; ?>
                    <span class="pill status-<?= strtolower(e($ps)) ?>"><?= e($ps) ?></span></td>
                <td><?= $r['payment_date'] ? e($r['payment_date']) : '-' ?></td>
                <td><?= !empty($r['payment_time']) ? date('h:i A', strtotime($r['payment_time'])) : '-' ?></td>
            </tr>
        <?php endforeach; endif; ?>
    </table>
</div>
</body></html>