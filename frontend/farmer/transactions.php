<?php
require '../../backend/config/db.php';
require_role('farmer');

$farmer = farmer_row($conn, $_SESSION['user_id']);
$fid = (int)$farmer['farmer_id'];

$stmt = $conn->prepare("
    SELECT t.*, q.quality_grade, q.moisture_pct, q.dryness, q.inspector_notes
    FROM copra_transactions t
    LEFT JOIN quality_check q ON q.transaction_id = t.transaction_id
    WHERE t.farmer_id = :f
    ORDER BY t.transaction_date DESC, t.transaction_id DESC
");
$stmt->execute([':f' => $fid]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary totals
$total_weight = array_sum(array_column($rows, 'weight_kg'));
$total_amount = array_sum(array_column($rows, 'total_amount'));
?>
<!DOCTYPE html><html><head><title>My Transactions</title>
<link rel="stylesheet" href="../assets/css/style.css"></head><body>
<?php include '../../backend/includes/farmer_nav.php'; ?>
<div class="container wide">
    <h2>My Copra Transactions</h2>
    <?php if (!empty($rows)): ?>
    <div class="price-banner" style="margin-bottom:15px;">
        Total Deliveries: <b><?= count($rows) ?></b>
        &nbsp;&nbsp;|&nbsp;&nbsp;
        Total Weight: <b><?= number_format($total_weight, 2) ?> kg</b>
        &nbsp;&nbsp;|&nbsp;&nbsp;
        Total Value: <b><?= peso($total_amount) ?></b>
    </div>
    <?php endif; ?>
    <table>
        <tr><th>Date</th><th>Time</th><th>Weight (kg)</th><th>Price/kg</th><th>Total Amount</th><th>Moisture %</th><th>Dryness</th><th>Quality Grade</th><th>Inspector Notes</th></tr>
        <?php if (empty($rows)): ?>
            <tr><td colspan="9" style="text-align:center;color:#888;">No transactions yet.</td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['transaction_date']) ?></td>
                <td><?= !empty($r['transaction_time']) ? date('h:i A', strtotime($r['transaction_time'])) : '-' ?></td>
                <td><?= e($r['weight_kg']) ?></td>
                <td><?= peso($r['price_per_kg']) ?></td>
                <td><b><?= peso($r['total_amount']) ?></b></td>
                <td><?= $r['moisture_pct'] !== null ? e($r['moisture_pct']) . '%' : '-' ?></td>
                <td><?= e($r['dryness'] ?? '-') ?></td>
                <td><?php $g = $r['quality_grade'] ?? 'Pending'; $cls = str_replace(' ', '-', strtolower($g)); ?>
                    <span class="pill status-<?= e($cls) ?>"><?= e($g) ?></span></td>
                <td style="font-size:13px;color:#374151;"><?= !empty($r['inspector_notes']) ? e($r['inspector_notes']) : '<span style="color:#9ca3af;">—</span>' ?></td>
            </tr>
        <?php endforeach; endif; ?>
    </table>
</div>
</body></html>