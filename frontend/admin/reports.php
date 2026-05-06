<?php
require '../../backend/config/db.php';
require_role('admin');

date_default_timezone_set('Asia/Manila');

$type          = $_GET['type']      ?? 'daily';
$from          = $_GET['from']      ?? date('Y-m-d');
$to            = $_GET['to']        ?? '2026-06-06';
$farmer_filter = isset($_GET['farmer_id']) ? (int)$_GET['farmer_id'] : 0;

$valid_types = ['daily','monthly','farmer','payments'];
if (!in_array($type, $valid_types)) $type = 'daily';

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to   = '2026-06-06';
if ($from > $to) { $tmp=$from; $from=$to; $to=$tmp; }

$farmers_list = $conn->query("
    SELECT f.farmer_id, u.full_name
    FROM farmers f
    JOIN users u ON u.user_id = f.user_id
    WHERE u.status = 'active'
    ORDER BY u.full_name
")->fetchAll(PDO::FETCH_ASSOC);

$rows = []; $title = ""; $cols = [];

if ($type === 'daily') {
    $title = "Daily Buying Report ($from to $to)";
    $stmt = $conn->prepare("
        SELECT t.transaction_date,
               COUNT(*) AS tx_count,
               SUM(t.weight_kg) AS total_kg,
               SUM(t.total_amount) AS total_amt
        FROM copra_transactions t
        WHERE t.transaction_date BETWEEN :a AND :b
        GROUP BY t.transaction_date
        ORDER BY t.transaction_date DESC
    ");
    $stmt->execute([':a'=>$from, ':b'=>$to]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $cols = ['Date'=>'transaction_date','Transactions'=>'tx_count','Total Weight (kg)'=>'total_kg','Total Sales (₱)'=>'total_amt'];
}
elseif ($type === 'monthly') {
    $title = "Monthly Transactions Report";
    $rows = $conn->query("
        SELECT TO_CHAR(DATE_TRUNC('month', transaction_date), 'YYYY-MM') AS month,
               COUNT(*) AS tx_count,
               SUM(weight_kg) AS total_kg,
               SUM(total_amount) AS total_amt
        FROM copra_transactions
        GROUP BY DATE_TRUNC('month', transaction_date)
        ORDER BY DATE_TRUNC('month', transaction_date) DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    $cols = ['Month'=>'month','Transactions'=>'tx_count','Total Weight (kg)'=>'total_kg','Total Sales (₱)'=>'total_amt'];
}
elseif ($type === 'farmer') {
    if ($farmer_filter > 0) {
        $chk = $conn->prepare("SELECT u.full_name FROM farmers f JOIN users u ON u.user_id=f.user_id WHERE f.farmer_id=:f AND u.status='active'");
        $chk->execute([':f'=>$farmer_filter]);
        $fname = $chk->fetchColumn();
        $title = "Farmer History: " . e($fname ?: 'Unknown');

        $stmt = $conn->prepare("
            SELECT t.transaction_date, t.weight_kg, t.price_per_kg, t.total_amount,
                   q.quality_grade, p.payment_status
            FROM copra_transactions t
            LEFT JOIN quality_check q ON q.transaction_id = t.transaction_id
            LEFT JOIN payments p ON p.transaction_id = t.transaction_id
            WHERE t.farmer_id = :f
            ORDER BY t.transaction_date DESC
        ");
        $stmt->execute([':f'=>$farmer_filter]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $title = "Farmer Summary Report";
        $rows = $conn->query("
            SELECT u.full_name,
                   COUNT(t.transaction_id) AS tx_count,
                   COALESCE(SUM(t.weight_kg),0) AS total_kg,
                   COALESCE(SUM(t.total_amount),0) AS total_amt
            FROM users u
            JOIN farmers f ON f.user_id = u.user_id
            LEFT JOIN copra_transactions t ON t.farmer_id = f.farmer_id
            WHERE u.status = 'active'
            GROUP BY u.full_name
            ORDER BY total_amt DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
        $cols = ['Farmer'=>'full_name','Deliveries'=>'tx_count','Total Weight (kg)'=>'total_kg','Total Sales (₱)'=>'total_amt'];
    }
}
elseif ($type === 'payments') {
    $title = "Payment Summary Report ($from to $to)";
    $stmt = $conn->prepare("
        SELECT u.full_name, t.transaction_date, t.total_amount,
               p.payment_status, p.payment_date
        FROM payments p
        JOIN copra_transactions t ON t.transaction_id = p.transaction_id
        JOIN farmers f ON f.farmer_id = t.farmer_id
        JOIN users u ON u.user_id = f.user_id
        WHERE t.transaction_date BETWEEN :a AND :b
        ORDER BY t.transaction_date DESC
    ");
    $stmt->execute([':a'=>$from, ':b'=>$to]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $cols = ['Farmer'=>'full_name','Tx Date'=>'transaction_date','Amount'=>'total_amount','Status'=>'payment_status','Paid On'=>'payment_date'];
}

$sum_amt = 0; $sum_kg = 0;
foreach ($rows as $r) {
    $sum_amt += (float)($r['total_amt'] ?? $r['total_amount'] ?? 0);
    $sum_kg  += (float)($r['total_kg']  ?? $r['weight_kg']    ?? 0);
}

$money_cols = ['total_amt','total_amount'];
$kg_cols    = ['total_kg','weight_kg'];
?>
<!DOCTYPE html><html><head><title>Reports</title>
<link rel="stylesheet" href="../assets/css/style.css"></head><body>
<?php include '../../backend/includes/admin_nav.php'; ?>
<div class="container wide">
    <h2>Reports</h2>
    <form method="GET" class="no-print" style="background:#f9f9f9;padding:15px;border-radius:8px;">
        <div class="row">
            <div>
                <label>Report Type</label>
                <select name="type" onchange="this.form.submit()">
                    <option value="daily"    <?= $type==='daily'    ?'selected':'' ?>>Daily Buying Report</option>
                    <option value="monthly"  <?= $type==='monthly'  ?'selected':'' ?>>Monthly Transactions</option>
                    <option value="farmer"   <?= $type==='farmer'   ?'selected':'' ?>>Farmer History</option>
                    <option value="payments" <?= $type==='payments' ?'selected':'' ?>>Payment Summary</option>
                </select>
            </div>
            <?php if (in_array($type, ['daily','payments'])): ?>
                <div><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div>
            <?php elseif ($type === 'farmer'): ?>
                <div>
                    <label>Specific Farmer (optional)</label>
                    <select name="farmer_id">
                        <option value="">-- All Farmers (summary) --</option>
                        <?php foreach ($farmers_list as $f): ?>
                            <option value="<?= (int)$f['farmer_id'] ?>"
                                <?= $farmer_filter === (int)$f['farmer_id'] ? 'selected' : '' ?>>
                                <?= e($f['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
        </div>
        <?php if (in_array($type, ['daily','payments'])): ?>
            <div style="margin-top:10px;">
                <label>To</label><input type="date" name="to" value="<?= e($to) ?>">
            </div>
        <?php endif; ?>
        <button type="submit" style="margin-top:10px;">Generate Report</button>
        <button type="button" onclick="window.print()" style="background:#1976d2;margin-top:10px;padding:8px 16px;color:#fff;border:none;border-radius:4px;cursor:pointer;">Print Report</button>
    </form>
    <script>
    window.addEventListener('DOMContentLoaded', function() {
        <?php if (isset($_GET['print']) && $_GET['print'] == '1'): ?>
        window.print();
        <?php endif; ?>
    });
    </script>

    <h3 style="margin-top:25px;"><?= e($title) ?></h3>

    <?php if ($type === 'farmer' && $farmer_filter > 0): ?>
        <?php if (empty($rows)): ?>
            <p style="color:#888;">No transactions for this farmer.</p>
        <?php else: ?>
        <table>
            <tr><th>Date</th><th>Weight (kg)</th><th>Price/kg</th><th>Total</th><th>Grade</th><th>Payment</th></tr>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['transaction_date']) ?></td>
                    <td><?= e($r['weight_kg']) ?> kg</td>
                    <td><?= peso($r['price_per_kg']) ?></td>
                    <td><b><?= peso($r['total_amount']) ?></b></td>
                    <td><?= e($r['quality_grade'] ?? '-') ?></td>
                    <td><?= e($r['payment_status'] ?? 'Pending') ?></td>
                </tr>
            <?php endforeach; ?>
            <tr style="background:#e8f5e9;font-weight:bold;">
                <td>TOTAL</td>
                <td><?= number_format($sum_kg, 2) ?> kg</td>
                <td></td>
                <td><?= peso($sum_amt) ?></td>
                <td></td><td></td>
            </tr>
        </table>
        <?php endif; ?>
    <?php else: ?>
        <?php if (empty($rows)): ?>
            <p style="color:#888;">No records found for the selected criteria.</p>
        <?php else: ?>
        <table>
            <tr><?php foreach ($cols as $h=>$_): ?><th><?= e($h) ?></th><?php endforeach; ?></tr>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <?php foreach ($cols as $_=>$k): ?>
                        <td>
                            <?php
                            $val = $r[$k] ?? '-';
                            if (in_array($k, $money_cols) && is_numeric($val)) echo peso($val);
                            elseif (in_array($k, $kg_cols) && is_numeric($val)) echo number_format($val, 2) . ' kg';
                            else echo e($val);
                            ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            <?php if ($sum_amt > 0 || $sum_kg > 0): ?>
                <tr style="background:#e8f5e9;font-weight:bold;">
                    <td>TOTAL</td>
                    <?php foreach (array_slice(array_keys($cols), 1) as $h):
                        $k = $cols[$h]; ?>
                        <td>
                            <?php
                            if (in_array($k, $money_cols)) echo peso($sum_amt);
                            elseif (in_array($k, $kg_cols)) echo number_format($sum_kg, 2) . ' kg';
                            else echo '';
                            ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endif; ?>
        </table>
        <?php endif; ?>
    <?php endif; ?>

    <p style="margin-top:20px;font-size:12px;color:#888;text-align:right;">
        Generated: <?= date('Y-m-d H:i') ?> by <?= e($_SESSION['full_name']) ?>
    </p>
</div>
</body></html>