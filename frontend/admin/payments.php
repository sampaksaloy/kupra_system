<?php
require '../../backend/config/db.php';
require_role('admin');

date_default_timezone_set('Asia/Manila');
$msg = "";

// Add payment_time column if it doesn't exist yet (safe one-time migration)
try {
    $conn->exec("ALTER TABLE payments ADD COLUMN IF NOT EXISTS payment_time TIME");
} catch (Exception $e) {}

// Mark as Paid — date is manual, time is auto-captured
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_id'])) {
    $id           = (int)$_POST['pay_id'];
    $payment_date = trim($_POST['payment_date'] ?? '');
    $filter       = trim($_POST['filter'] ?? 'all');

    // Fetch transaction_date for this payment to validate range
    $tx_row = $conn->prepare("SELECT t.transaction_date FROM copra_transactions t JOIN payments p ON p.transaction_id = t.transaction_id WHERE p.payment_id = :id");
    $tx_row->execute([':id' => $id]);
    $tx_date = $tx_row->fetchColumn();

    $min_date = $tx_date;
    $max_date = date('Y-m-t', strtotime($tx_date)); // last day of transaction month

    if ($payment_date === '' || !strtotime($payment_date)) {
        $_SESSION['flash'] = ['type'=>'error', 'msg'=>'Please select a valid payment date.'];
    } elseif ($payment_date < $min_date) {
        $_SESSION['flash'] = ['type'=>'error', 'msg'=>'Payment date cannot be before the transaction date (' . $min_date . ').'];
    } elseif ($payment_date > $max_date) {
        $_SESSION['flash'] = ['type'=>'error', 'msg'=>'Payment date must be within the same month as the transaction (up to ' . $max_date . ').'];
    } else {
        $now_time = date('H:i:s'); // auto current time
        $conn->prepare("UPDATE payments SET payment_status='Paid', payment_date=:d, payment_time=:t WHERE payment_id=:id")
             ->execute([':d' => $payment_date, ':t' => $now_time, ':id' => $id]);
        $displayTime = date('h:i A');
        $_SESSION['flash'] = ['type'=>'success', 'msg'=>'Payment marked as Paid on ' . $payment_date . ' at ' . $displayTime . '.'];
    }
    header("Location: payments.php?filter=" . urlencode($filter));
    exit;
}

// Revert to Pending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unpay_id'])) {
    $id     = (int)$_POST['unpay_id'];
    $filter = trim($_POST['filter'] ?? 'all');
    $conn->prepare("UPDATE payments SET payment_status='Pending', payment_date=NULL, payment_time=NULL WHERE payment_id=:id")
         ->execute([':id' => $id]);
    $_SESSION['flash'] = ['type'=>'info', 'msg'=>'Payment reverted to Pending.'];
    header("Location: payments.php?filter=" . urlencode($filter));
    exit;
}

// Legacy GET undo (fallback)
if (isset($_GET['unpay'])) {
    $id = (int)$_GET['unpay'];
    $conn->prepare("UPDATE payments SET payment_status='Pending', payment_date=NULL, payment_time=NULL WHERE payment_id=:id")
         ->execute([':id' => $id]);
    $_SESSION['flash'] = ['type'=>'info', 'msg'=>'Payment reverted to Pending.'];
    header("Location: payments.php?filter=" . urlencode($_GET['filter'] ?? 'all'));
    exit;
}

// Flash message
if (!empty($_SESSION['flash'])) {
    $f = $_SESSION['flash'];
    $msg = "<div class='alert alert-{$f['type']}'>" . e($f['msg']) . "</div>";
    unset($_SESSION['flash']);
}

$filter = $_GET['filter'] ?? 'all';
$allowed_filters = ['all', 'pending', 'paid'];
if (!in_array($filter, $allowed_filters)) $filter = 'all';

$sql = "
    SELECT p.*, t.transaction_date, t.transaction_time, t.weight_kg, t.total_amount, u.full_name
    FROM payments p
    JOIN copra_transactions t ON t.transaction_id = p.transaction_id
    JOIN farmers f ON f.farmer_id = t.farmer_id
    JOIN users u ON u.user_id = f.user_id
";
if ($filter === 'pending') $sql .= " WHERE p.payment_status = 'Pending'";
elseif ($filter === 'paid')  $sql .= " WHERE p.payment_status = 'Paid'";
$sql .= " ORDER BY t.transaction_date DESC, p.payment_id DESC";

$rows = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$total_pending = 0; $total_paid = 0;
foreach ($rows as $r) {
    if ($r['payment_status'] === 'Pending') $total_pending += (float)$r['total_amount'];
    else $total_paid += (float)$r['total_amount'];
}
?>
<!DOCTYPE html><html lang="en"><head><title>Manage Payments</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
    .modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,.45);
        z-index: 999;
        align-items: center;
        justify-content: center;
    }
    .modal-overlay.open { display: flex; }
    .modal-box {
        background: #fff;
        border-radius: 14px;
        padding: 32px 36px;
        width: 100%;
        max-width: 420px;
        box-shadow: 0 20px 60px rgba(0,0,0,.25);
        animation: popIn .18s ease;
    }
    @keyframes popIn {
        from { transform: scale(.92); opacity: 0; }
        to   { transform: scale(1);  opacity: 1; }
    }
    .modal-box h3 { margin: 0 0 6px; font-size: 18px; color: #1f2937; }
    .modal-box .farmer-name { font-size: 15px; font-weight: 700; color: #16a34a; margin-bottom: 4px; }
    .modal-box .amount-label { font-size: 22px; font-weight: 800; color: #1f2937; margin-bottom: 20px; }
    .modal-box label { display: block; font-weight: 600; font-size: 13px; margin-bottom: 6px; color: #374151; }
    .modal-box input[type="date"] {
        width: 100%;
        padding: 10px 12px;
        border: 2px solid #d1d5db;
        border-radius: 8px;
        font-size: 15px;
        box-sizing: border-box;
    }
    .modal-box input[type="date"]:focus { outline: none; border-color: #16a34a; }
    .modal-actions { display: flex; gap: 10px; }
    .modal-actions .btn-confirm {
        flex: 1; padding: 11px; background: #16a34a; color: #fff; border: none;
        border-radius: 8px; font-size: 14px; font-weight: 700; cursor: pointer;
    }
    .modal-actions .btn-confirm:hover { background: #15803d; }
    .modal-actions .btn-cancel {
        flex: 1; padding: 11px; background: #f3f4f6; color: #374151;
        border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px;
        font-weight: 700; cursor: pointer;
    }
    .modal-actions .btn-cancel:hover { background: #e5e7eb; }
    .paid-datetime { font-size: .82rem; color: #555; }
</style>
</head><body>
<?php include '../../backend/includes/admin_nav.php'; ?>

<!-- Pay Modal -->
<div class="modal-overlay" id="payModal">
    <div class="modal-box">
        <h3>Confirm Payment</h3>
        <div class="farmer-name" id="modal-farmer"></div>
        <div class="amount-label" id="modal-amount"></div>
        <form method="POST" id="payForm">
            <input type="hidden" name="pay_id" id="modal-pay-id">
            <input type="hidden" name="filter" value="<?= e($filter) ?>">
            <div style="margin-bottom:20px;">
                <label>Payment Date *</label>
                <input type="date" name="payment_date" id="modal-date"
                       value="" required
                       style="width:100%;padding:10px 12px;border:2px solid #d1d5db;border-radius:8px;font-size:15px;box-sizing:border-box;">
                <small id="modal-date-hint" style="color:#15803d;font-size:12px;margin-top:4px;display:none;"></small>
            </div>
            <div class="modal-actions">
                <button type="submit" class="btn-confirm">✓ Mark as Paid</button>
                <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Undo Form (POST) -->
<form method="POST" id="undoForm" style="display:none;">
    <input type="hidden" name="unpay_id" id="undo-id">
    <input type="hidden" name="filter"   value="<?= e($filter) ?>">
</form>

<div class="container wide">
    <h2>Manage Payments</h2>
    <?= $msg ?>
    <div style="margin-bottom:15px;">
        <a class="btn <?= $filter==='all'     ? '' : 'btn-info' ?>" href="?filter=all">All</a>
        <a class="btn <?= $filter==='pending' ? 'btn-warning' : 'btn-info' ?>" href="?filter=pending">Pending</a>
        <a class="btn <?= $filter==='paid'    ? '' : 'btn-info' ?>" href="?filter=paid">Paid</a>
    </div>

    <?php if ($filter === 'all' || $filter === 'pending'): ?>
    <div class="price-banner" style="margin-bottom:10px;">
        Pending Amount: <b style="color:#c62828;"><?= peso($total_pending) ?></b>
        &nbsp;&nbsp;|&nbsp;&nbsp;
        Paid Amount: <b style="color:#1b5e20;"><?= peso($total_paid) ?></b>
    </div>
    <?php endif; ?>

    <table>
        <tr>
            <th>Transaction Date</th><th>Transaction Time</th><th>Farmer</th><th>Weight</th>
            <th>Amount</th><th>Status</th><th>Payment Date</th><th>Payment Time</th><th>Receipt</th><th>Action</th>
        </tr>
        <?php if (empty($rows)): ?>
            <tr><td colspan="10" style="text-align:center;color:#888;">No payments found.</td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['transaction_date']) ?></td>
                <td><?= !empty($r['transaction_time']) ? date('h:i A', strtotime($r['transaction_time'])) : '-' ?></td>
                <td><b><?= e($r['full_name']) ?></b></td>
                <td><?= e($r['weight_kg']) ?> kg</td>
                <td><b><?= peso($r['total_amount']) ?></b></td>
                <td><span class="pill status-<?= strtolower(e($r['payment_status'])) ?>"><?= e($r['payment_status']) ?></span></td>
                <td><?= $r['payment_date'] ? e($r['payment_date']) : '-' ?></td>
                <td><?= !empty($r['payment_time']) ? date('h:i A', strtotime($r['payment_time'])) : '-' ?></td>
                <td>
                    <?php
                        // Build receipt URL: use transaction_date as both from and to
                        // so the receipt scopes exactly to that transaction's day
                        $farmer_stmt = $conn->prepare(
                            "SELECT f.farmer_id FROM farmers f
                             JOIN copra_transactions t ON t.farmer_id = f.farmer_id
                             WHERE t.transaction_id = :tid LIMIT 1"
                        );
                        $farmer_stmt->execute([':tid' => $r['transaction_id']]);
                        $fid = (int)$farmer_stmt->fetchColumn();
                        $rurl = 'receipt.php?farmer_id=' . $fid
                              . '&from=' . urlencode($r['transaction_date'])
                              . '&to='   . urlencode($r['transaction_date']);
                    ?>
                    <a href="<?= $rurl ?>"
                       title="Print Receipt"
                       style="display:inline-block;padding:5px 10px;background:#f57c00;color:#fff;border-radius:4px;font-size:12px;text-decoration:none;white-space:nowrap;">
                       🧾 Receipt
                    </a>
                </td>
                <td>
                    <?php if ($r['payment_status'] === 'Pending'): ?>
                        <button class="btn" onclick="openModal(
                            <?= (int)$r['payment_id'] ?>,
                            <?= htmlspecialchars(json_encode($r['full_name']), ENT_QUOTES) ?>,
                            <?= htmlspecialchars(json_encode(peso($r['total_amount'])), ENT_QUOTES) ?>,
                            '<?= e($r['transaction_date']) ?>'
                        )">Mark Paid</button>
                    <?php else: ?>
                        <button class="btn btn-warning" onclick="doUndo(<?= (int)$r['payment_id'] ?>)">Undo</button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
    </table>
</div>

<script>
function openModal(id, farmer, amount, txDate) {
    document.getElementById('modal-pay-id').value = id;
    document.getElementById('modal-farmer').textContent = farmer;
    document.getElementById('modal-amount').textContent = amount;

    // min = transaction date, max = last day of that same month
    var d = new Date(txDate + 'T00:00:00');
    var lastDay = new Date(d.getFullYear(), d.getMonth() + 1, 0);
    var maxDate = lastDay.toISOString().split('T')[0];

    var dateInput = document.getElementById('modal-date');
    dateInput.min   = txDate;
    dateInput.max   = maxDate;
    dateInput.value = txDate; // default to transaction date

    var hint = document.getElementById('modal-date-hint');
    hint.textContent = '✓ Allowed: ' + txDate + ' to ' + maxDate;
    hint.style.display = 'block';

    document.getElementById('payModal').classList.add('open');
}
function closeModal() {
    document.getElementById('payModal').classList.remove('open');
}
function doUndo(id) {
    if (!confirm('Revert this payment to Pending?')) return;
    document.getElementById('undo-id').value = id;
    document.getElementById('undoForm').submit();
}
document.getElementById('payModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>
</body></html>