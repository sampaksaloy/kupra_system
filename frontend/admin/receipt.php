<?php
require '../../backend/config/db.php';
require_role('admin');

date_default_timezone_set('Asia/Manila');

// ── Parameters
$farmer_id = isset($_GET['farmer_id']) ? (int)$_GET['farmer_id'] : 0;
$from      = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$to        = $_GET['to']   ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-d', strtotime('-30 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to   = date('Y-m-d');
if ($from > $to) { $tmp=$from; $from=$to; $to=$tmp; }

$farmer = null;
$transactions = [];
$grand_total_kg  = 0;
$grand_total_amt = 0;
$receipt_no = '';

if ($farmer_id > 0) {
    $stmt = $conn->prepare("
        SELECT f.farmer_id, u.full_name,
               f.address, f.contact_number
        FROM farmers f
        JOIN users u ON u.user_id = f.user_id
        WHERE f.farmer_id = :fid AND u.status = 'active'
    ");
    $stmt->execute([':fid' => $farmer_id]);
    $farmer = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($farmer) {
        $stmt2 = $conn->prepare("
            SELECT t.transaction_id, t.transaction_date,
                   t.weight_kg, t.price_per_kg, t.total_amount,
                   COALESCE(q.quality_grade, '-') AS quality_grade,
                   COALESCE(p.payment_status, 'Pending') AS payment_status,
                   p.payment_date, p.payment_time
            FROM copra_transactions t
            LEFT JOIN quality_check q ON q.transaction_id = t.transaction_id
            LEFT JOIN payments       p ON p.transaction_id  = t.transaction_id
            WHERE t.farmer_id = :fid
              AND t.transaction_date BETWEEN :from AND :to
            ORDER BY t.transaction_date ASC
        ");
        $stmt2->execute([':fid' => $farmer_id, ':from' => $from, ':to' => $to]);
        $transactions = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        foreach ($transactions as $tx) {
            $grand_total_kg  += (float)$tx['weight_kg'];
            $grand_total_amt += (float)$tx['total_amount'];
        }

        // Use payment_date of the first paid transaction, fallback to today
        $pay_date = null;
        foreach ($transactions as $tx) {
            if (!empty($tx['payment_date'])) { $pay_date = $tx['payment_date']; break; }
        }
        $receipt_no = 'RCP-' . str_pad($farmer_id, 4, '0', STR_PAD_LEFT) . '-' . date('Ymd', strtotime(($pay_date ?? date('Y-m-d')) . ' 12:00:00'));
    }
}

$print_mode = isset($_GET['print']) && $_GET['print'] == '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Farmer Receipt</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.receipt-controls {
    background:#f9f9f9;
    padding:15px;
    border-radius:8px;
    margin-bottom:20px;
}
.btn-blue { background:#1976d2; color:#fff; border:none; padding:8px 18px; border-radius:4px; cursor:pointer; font-size:14px; }
.btn-back { background:#757575; color:#fff; border:none; padding:8px 18px; border-radius:4px; cursor:pointer; font-size:14px; text-decoration:none; display:inline-block; }

.receipt-wrapper {
    max-width: 720px;
    margin: 0 auto;
    background: #fff;
    border: 1px solid #d0d0d0;
    border-radius: 8px;
    padding: 32px 36px;
    box-shadow: 0 2px 8px rgba(0,0,0,.08);
}
.receipt-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    border-bottom: 3px solid #388e3c;
    padding-bottom: 14px;
    margin-bottom: 18px;
}
.receipt-header .brand h2 { margin:0; font-size:22px; color:#388e3c; }
.receipt-header .brand p  { margin:2px 0 0; font-size:12px; color:#666; }
.receipt-header .meta     { text-align:right; font-size:12px; color:#444; }
.receipt-header .meta .rno { font-size:15px; font-weight:700; color:#222; }

.section-title {
    font-size:12px; font-weight:700; text-transform:uppercase;
    letter-spacing:.5px; color:#388e3c; margin:14px 0 6px;
}
.farmer-box {
    background:#f1f8e9;
    border-left: 4px solid #388e3c;
    padding: 10px 14px;
    border-radius: 4px;
    font-size:13px;
    line-height:1.7;
}
.farmer-box strong { color:#1b5e20; }

.receipt-table { width:100%; border-collapse:collapse; font-size:13px; margin-top:8px; }
.receipt-table th { background:#388e3c; color:#fff; padding:7px 10px; text-align:left; font-weight:600; }
.receipt-table td { padding:7px 10px; border-bottom:1px solid #e0e0e0; }
.receipt-table tr:last-child td { border-bottom:none; }
.receipt-table tr:nth-child(even) { background:#fafafa; }
.receipt-table .paid    { color:#2e7d32; font-weight:600; }
.receipt-table .pending { color:#e65100; font-weight:600; }
.receipt-table td.num   { text-align:right; }

.receipt-totals {
    background:#e8f5e9;
    border-top:2px solid #388e3c;
    padding:10px;
    display:flex;
    justify-content:flex-end;
    gap:40px;
    font-size:13px;
    font-weight:700;
}
.receipt-footer {
    margin-top:24px;
    display:flex;
    justify-content:space-between;
    font-size:12px;
    color:#666;
    border-top:1px dashed #ccc;
    padding-top:14px;
}
.sig-box { text-align:center; }
.sig-line { border-top:1px solid #333; width:160px; margin:32px auto 4px; }
.empty-msg { color:#888; font-size:14px; padding:20px 0; }

@media print {
    .no-print { display:none !important; }
    body { background:#fff !important; }
    .receipt-wrapper { box-shadow:none; border:none; padding:16px 20px; max-width:100%; }
    .container { padding:0; }
    .navbar { display:none !important; }
}
</style>
</head>
<body>
<?php include '../../backend/includes/admin_nav.php'; ?>

<div class="container wide">
    <h2>Farmer Receipt</h2>

    <div class="receipt-controls no-print">
        <?php if ($farmer && !empty($transactions)): ?>
        <div style="display:flex; gap:10px; align-items:center;">
            <button class="btn-blue" onclick="window.print()">🖨 Print Receipt</button>
            <a href="payments.php" class="btn-back">← Back to Payments</a>
        </div>
        <?php else: ?>
            <div><a href="payments.php" class="btn-back">← Back to Payments</a></div>
        <?php endif; ?>
    </div>

    <?php if ($farmer_id > 0 && !$farmer): ?>
        <p class="empty-msg">Farmer not found.</p>

    <?php elseif ($farmer): ?>

    <div class="receipt-wrapper">
        <div class="receipt-header">
            <div class="brand">
                <h2>Sampak Saloy</h2>
                <p>Copra Buying Station</p>
                <p>Admin Portal &mdash; Official Receipt</p>
            </div>
            <div class="meta">
                <div class="rno"><?= e($receipt_no) ?></div>
                <div>Date Issued: <?= date('F j, Y') ?></div>
                <?php
                    $pay_date_display = null;
                    $pay_time_display = null;
                    foreach ($transactions as $tx) {
                        if (!empty($tx['payment_date'])) {
                            $pay_date_display = $tx['payment_date'];
                            $pay_time_display = $tx['payment_time'] ?? null;
                            break;
                        }
                    }
                ?>
                <?php if ($pay_date_display): ?>
                    <div>Payment Date: <?= date('F j, Y', strtotime($pay_date_display . ' 12:00:00')) ?><?= $pay_time_display ? ' ' . date('h:i A', strtotime($pay_time_display)) : '' ?></div>
                <?php elseif ($from === $to): ?>
                    <div>Transaction Date: <?= date('F j, Y', strtotime($from . ' 12:00:00')) ?></div>
                <?php else: ?>
                    <div>Period: <?= date('M j, Y', strtotime($from . ' 12:00:00')) ?> &ndash; <?= date('M j, Y', strtotime($to . ' 12:00:00')) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="section-title">Received From</div>
        <div class="farmer-box">
            <strong><?= e($farmer['full_name']) ?></strong><br>
            <?php if (!empty($farmer['address'])): ?>
                <?= e($farmer['address']) ?><br>
            <?php endif; ?>
            <?php if (!empty($farmer['contact_number'])): ?>
                Contact: <?= e($farmer['contact_number']) ?>
            <?php endif; ?>
        </div>

        <div class="section-title">Transaction Details</div>

        <?php if (empty($transactions)): ?>
            <p class="empty-msg">No transactions found for this period.</p>
        <?php else: ?>

        <table class="receipt-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Weight (kg)</th>
                    <th>Price/kg</th>
                    <th>Grade</th>
                    <th class="num">Amount</th>
                    <th>Payment</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; foreach ($transactions as $tx): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= date('M j, Y', strtotime($tx['transaction_date'] . ' 12:00:00')) ?></td>
                    <td><?= number_format($tx['weight_kg'], 2) ?> kg</td>
                    <td><?= peso($tx['price_per_kg']) ?></td>
                    <td><?= e($tx['quality_grade']) ?></td>
                    <td class="num"><strong><?= peso($tx['total_amount']) ?></strong></td>
                    <td>
                        <span class="<?= $tx['payment_status'] === 'Paid' ? 'paid' : 'pending' ?>">
                            <?= e($tx['payment_status']) ?>
                            <?php if ($tx['payment_status'] === 'Paid' && $tx['payment_date']): ?>
                                <br><small style="font-weight:400;color:#555;"><?= date('M j, Y', strtotime($tx['payment_date'] . ' 12:00:00')) ?></small>
                            <?php endif; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="receipt-totals">
            <span>Total Weight: <span style="color:#1b5e20;"><?= number_format($grand_total_kg, 2) ?> kg</span></span>
            <span>Total Amount: <span style="color:#1b5e20;font-size:16px;"><?= peso($grand_total_amt) ?></span></span>
        </div>

        <div class="receipt-footer">
            <div class="sig-box">
                <div class="sig-line"></div>
                <div><strong><?= e($farmer['full_name']) ?></strong></div>
                <div style="color:#888;font-size:11px;">Farmer / Recipient</div>
            </div>
            <div style="text-align:center;font-size:11px;color:#888;align-self:flex-end;">
                Generated: <?= date('Y-m-d H:i') ?><br>
                by <?= e($_SESSION['full_name'] ?? 'System Administrator') ?>
            </div>
            <div class="sig-box">
                <div class="sig-line"></div>
                <div><strong>Authorized Signatory</strong></div>
                <div style="color:#888;font-size:11px;">Sampak Saloy Admin</div>
            </div>
        </div>

        <?php endif; ?>
    </div>

    <?php endif; ?>
</div>

<?php if ($print_mode && $farmer && !empty($transactions)): ?>
<script>window.addEventListener('DOMContentLoaded', function(){ window.print(); });</script>
<?php endif; ?>
</body>
</html>