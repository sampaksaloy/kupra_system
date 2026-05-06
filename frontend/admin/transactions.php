<?php
require '../../backend/config/db.php';
require_role('admin');

date_default_timezone_set('Asia/Manila');
$msg = "";

// ── DELETE TRANSACTION ────────────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $conn->beginTransaction();
        $conn->prepare("DELETE FROM payments WHERE transaction_id=:id")->execute([':id'=>$id]);
        $conn->prepare("DELETE FROM quality_check WHERE transaction_id=:id")->execute([':id'=>$id]);
        $conn->prepare("
            UPDATE delivery_schedule SET status='Approved'
            WHERE schedule_id = (SELECT schedule_id FROM copra_transactions WHERE transaction_id=:id)
              AND status='Completed'
        ")->execute([':id'=>$id]);
        $conn->prepare("DELETE FROM copra_transactions WHERE transaction_id=:id")->execute([':id'=>$id]);
        $conn->commit();
        $msg = "<div class='alert alert-success'>Transaction deleted.</div>";
    } catch (PDOException $e) {
        $conn->rollBack();
        $msg = "<div class='alert alert-error'>" . e($e->getMessage()) . "</div>";
    }
}

// ── ADD TRANSACTION ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_tx'])) {
    $farmer_id        = (int)($_POST['farmer_id'] ?? 0);
    $schedule_id      = !empty($_POST['schedule_id']) ? (int)$_POST['schedule_id'] : null;
    $transaction_date = trim($_POST['transaction_date'] ?? '');
    $weight_kg        = (float)($_POST['weight_kg'] ?? 0);
    $price_per_kg     = (float)($_POST['price_per_kg'] ?? 0);
    $moisture_pct     = $_POST['moisture_pct'] !== '' ? (float)$_POST['moisture_pct'] : null;
    $dryness          = trim($_POST['dryness'] ?? '');
    $quality_grade    = trim($_POST['quality_grade'] ?? '');
    $inspector_notes  = trim($_POST['inspector_notes'] ?? '');

    $errors = [];
    if ($farmer_id <= 0)          $errors[] = "Please select a farmer.";
    if (!$schedule_id)            $errors[] = "A linked delivery schedule is required. The farmer must have an approved schedule first.";
    if ($transaction_date === '')  $errors[] = "Transaction date is required.";

    // Validate transaction date is within delivery month
    if ($transaction_date !== '' && $schedule_id) {
        $sched_date_row = $conn->prepare("SELECT delivery_date FROM delivery_schedule WHERE schedule_id=:s");
        $sched_date_row->execute([':s' => $schedule_id]);
        $delivery_date = $sched_date_row->fetchColumn();
        if ($delivery_date) {
            $min_tx = $delivery_date;
            $max_tx = date('Y-m-t', strtotime($delivery_date)); // last day of delivery month
            if ($transaction_date < $min_tx) {
                $errors[] = "Transaction date cannot be before the delivery date ($delivery_date).";
            } elseif ($transaction_date > $max_tx) {
                $errors[] = "Transaction date must be within the delivery month (up to $max_tx).";
            }
        }
    }
    if ($weight_kg <= 0)          $errors[] = "Weight must be greater than 0.";
    if ($price_per_kg <= 0)       $errors[] = "Price per kg must be greater than 0.";
    if ($quality_grade === '')     $errors[] = "Quality grade is required.";

    // Validate schedule belongs to selected farmer and is approved
    if ($schedule_id && $farmer_id > 0) {
        $chk = $conn->prepare("SELECT farmer_id FROM delivery_schedule WHERE schedule_id=:s AND status='Approved'");
        $chk->execute([':s' => $schedule_id]);
        $sched_farmer = $chk->fetchColumn();
        if (!$sched_farmer) {
            $errors[] = "Selected schedule is not approved or does not exist.";
        } elseif ((int)$sched_farmer !== $farmer_id) {
            $errors[] = "Selected schedule does not belong to the chosen farmer.";
        }
    }

    if (empty($errors)) {
        try {
            $conn->beginTransaction();

            $now_time = date('H:i:s'); // auto current Manila time
            $stmt = $conn->prepare("
                INSERT INTO copra_transactions (farmer_id, schedule_id, transaction_date, transaction_time, weight_kg, price_per_kg, recorded_by)
                VALUES (:f, :s, :d, :ti, :w, :p, :u)
                RETURNING transaction_id
            ");
            $stmt->execute([
                ':f'  => $farmer_id,
                ':s'  => $schedule_id,
                ':d'  => $transaction_date,
                ':ti' => $now_time,
                ':w'  => $weight_kg,
                ':p'  => $price_per_kg,
                ':u'  => $_SESSION['user_id']
            ]);
            $tid = $stmt->fetchColumn();

            $conn->prepare("
                INSERT INTO quality_check (transaction_id, moisture_pct, dryness, quality_grade, inspector_notes)
                VALUES (:t, :m, :d, :g, :n)
            ")->execute([
                ':t' => $tid,
                ':m' => $moisture_pct,
                ':d' => $dryness !== '' ? $dryness : null,
                ':g' => $quality_grade,
                ':n' => $inspector_notes !== '' ? $inspector_notes : null
            ]);

            $conn->prepare("INSERT INTO payments (transaction_id, payment_status) VALUES (:t, 'Pending')")
                 ->execute([':t' => $tid]);

            $conn->prepare("UPDATE delivery_schedule SET status='Completed' WHERE schedule_id=:s")
                 ->execute([':s' => $schedule_id]);

            $conn->commit();
            $msg = "<div class='alert alert-success'>Transaction recorded successfully. Total: " . peso($weight_kg * $price_per_kg) . "</div>";
        } catch (PDOException $e) {
            $conn->rollBack();
            $msg = "<div class='alert alert-error'>" . e($e->getMessage()) . "</div>";
        }
    } else {
        $msg = "<div class='alert alert-error'>" . implode('<br>', array_map('e', $errors)) . "</div>";
    }
}

// ── DATA ──────────────────────────────────────────────────────────────────────
// Only show farmers who have at least one approved schedule
$farmers = $conn->query("
    SELECT DISTINCT f.farmer_id, u.full_name
    FROM farmers f
    JOIN users u ON u.user_id = f.user_id
    JOIN delivery_schedule s ON s.farmer_id = f.farmer_id
    WHERE u.status = 'active'
      AND s.status = 'Approved'
    ORDER BY u.full_name
")->fetchAll(PDO::FETCH_ASSOC);

$approved_sched = $conn->query("
    SELECT s.schedule_id, s.delivery_date, s.estimated_weight, u.full_name, s.farmer_id
    FROM delivery_schedule s
    JOIN farmers f ON f.farmer_id = s.farmer_id
    JOIN users u ON u.user_id = f.user_id
    WHERE s.status = 'Approved'
    ORDER BY s.delivery_date
")->fetchAll(PDO::FETCH_ASSOC);

$tx = $conn->query("
    SELECT t.*, u.full_name, q.quality_grade, q.moisture_pct, q.dryness, p.payment_status
    FROM copra_transactions t
    JOIN farmers f ON f.farmer_id = t.farmer_id
    JOIN users u ON u.user_id = f.user_id
    LEFT JOIN quality_check q ON q.transaction_id = t.transaction_id
    LEFT JOIN payments p ON p.transaction_id = t.transaction_id
    ORDER BY t.transaction_date DESC, t.transaction_id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$price = current_price($conn);
?>
<!DOCTYPE html><html><head><title>Record Transactions</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script>
function calcTotal(){
    var w = parseFloat(document.getElementById('w').value) || 0;
    var p = parseFloat(document.getElementById('p').value) || 0;
    document.getElementById('total').value = '₱' + (w * p).toFixed(2);
}
function filterSchedules(){
    var farmerId = document.getElementById('farmer_sel').value;
    var sel = document.getElementById('schedule_sel');
    var hasVisible = false;
    for (var i = 0; i < sel.options.length; i++) {
        var opt = sel.options[i];
        if (opt.value === '') { opt.style.display=''; continue; }
        var show = opt.getAttribute('data-farmer') === farmerId;
        opt.style.display = show ? '' : 'none';
        if (show) hasVisible = true;
    }
    sel.value = '';
    document.getElementById('no-sched-warn').style.display = (!farmerId || hasVisible) ? 'none' : 'block';
    // Reset date when farmer changes
    var txDate = document.getElementById('tx_date');
    txDate.disabled = true;
    txDate.style.background = '#f3f4f6';
    txDate.style.cursor = 'not-allowed';
    txDate.min = '';
    txDate.max = '';
    txDate.value = '';
    var hint = document.getElementById('tx-date-hint');
    hint.textContent = 'Select a schedule first.';
    hint.style.color = '#888';
    hint.style.display = 'block';
}
// Show hint on page load
document.addEventListener('DOMContentLoaded', function(){
    var hint = document.getElementById('tx-date-hint');
    hint.textContent = 'Select a schedule first.';
    hint.style.display = 'block';
});
function onScheduleChange(){
    var sel = document.getElementById('schedule_sel');
    var opt = sel.options[sel.selectedIndex];
    var txDate = document.getElementById('tx_date');
    var hint = document.getElementById('tx-date-hint');

    if (!opt || !opt.value) {
        txDate.disabled = true;
        txDate.style.background = '#f3f4f6';
        txDate.style.cursor = 'not-allowed';
        txDate.min = '';
        txDate.max = '';
        txDate.value = '';
        hint.textContent = 'Select a schedule first.';
        hint.style.color = '#888';
        hint.style.display = 'block';
        return;
    }

    var deliveryDate = opt.getAttribute('data-delivery'); // e.g. "2026-05-07"
    var d = new Date(deliveryDate + 'T00:00:00');
    var lastDay = new Date(d.getFullYear(), d.getMonth() + 1, 0);
    var maxDate = lastDay.toISOString().split('T')[0];

    txDate.disabled = false;
    txDate.style.background = '';
    txDate.style.cursor = '';
    txDate.min   = deliveryDate;
    txDate.max   = maxDate;
    txDate.value = deliveryDate;

    hint.textContent = '✓ Allowed: ' + deliveryDate + ' to ' + maxDate;
    hint.style.color = '#15803d';
    hint.style.display = 'block';
}
</script>
</head><body>
<?php include '../../backend/includes/admin_nav.php'; ?>
<div class="container wide">
    <h2>Record New Copra Purchase + Quality Check</h2>
    <div class="price-banner">Today's Price: <b><?= peso($price) ?> / kg</b></div>

    <?php if (empty($approved_sched)): ?>
        <div class="alert alert-error" style="margin-top:15px;">
            ⚠️ <b>No approved delivery schedules found.</b>
            Farmers must submit and have their delivery schedule approved before a transaction can be recorded.
            <a href="schedules.php" style="color:#c62828;font-weight:bold;">→ Go to Schedules</a>
        </div>
    <?php else: ?>

    <?= $msg ?>
    <form method="POST">
        <div class="row">
            <div>
                <label>Farmer * <small style="color:#888;">(only farmers with approved schedules)</small></label>
                <select id="farmer_sel" name="farmer_id" required onchange="filterSchedules()">
                    <option value="">-- Select Farmer --</option>
                    <?php foreach ($farmers as $f): ?>
                        <option value="<?= (int)$f['farmer_id'] ?>"
                            <?= (isset($_POST['farmer_id']) && (int)$_POST['farmer_id'] === (int)$f['farmer_id']) ? 'selected' : '' ?>>
                            <?= e($f['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Delivery Schedule <span style="color:#c62828;">*</span> (required)</label>
                <select id="schedule_sel" name="schedule_id" required onchange="onScheduleChange()">
                    <option value="">-- Select Schedule --</option>
                    <?php foreach ($approved_sched as $s): ?>
                        <option value="<?= (int)$s['schedule_id'] ?>"
                                data-farmer="<?= (int)$s['farmer_id'] ?>"
                                data-delivery="<?= e($s['delivery_date']) ?>">
                            <?= e($s['full_name']) ?> — <?= e($s['delivery_date']) ?> (<?= e($s['estimated_weight']) ?>kg)
                        </option>
                    <?php endforeach; ?>
                </select>
                <small id="no-sched-warn" style="color:#c62828;display:none;">
                    ⚠️ This farmer has no approved schedule yet.
                </small>
            </div>
        </div>
        <div class="row">
            <div>
                <label>Transaction Date *</label>
                <input type="date" name="transaction_date" id="tx_date" 
                       value="<?= e($_POST['transaction_date'] ?? '') ?>"
                       required disabled
                       style="background:#f3f4f6;cursor:not-allowed;">
                <small id="tx-date-hint" style="color:#888;display:none;">Select a schedule first.</small>
            </div>
            <div>
                <label>Total Amount (auto-calculated)</label>
                <input type="text" id="total" readonly value="<?= peso(0) ?>" style="background:#eef7ee;font-weight:bold;color:#1b5e20;">
            </div>
        </div>
        <div class="row">
            <div>
                <label>Actual Weight (kg) *</label>
                <input type="number" step="0.01" min="0.01" id="w" name="weight_kg"
                       value="<?= e($_POST['weight_kg'] ?? '') ?>" oninput="calcTotal()" required>
            </div>
            <div>
                <label>Price per kg (₱) *</label>
                <input type="number" step="0.01" min="0.01" id="p" name="price_per_kg"
                       value="<?= e($_POST['price_per_kg'] ?? $price) ?>" oninput="calcTotal()" required>
            </div>
        </div>

        <h3 style="margin-top:20px;">Quality Inspection</h3>
        <div class="row">
            <div>
                <label>Moisture % <small style="color:#888;">(optional)</small></label>
                <input type="number" step="0.01" min="0" max="100" name="moisture_pct"
                       value="<?= e($_POST['moisture_pct'] ?? '') ?>">
            </div>
            <div>
                <label>Dryness</label>
                <select name="dryness">
                    <option value="">-- Select --</option>
                    <?php foreach (['Very Dry','Dry','Moderate','Wet'] as $d): ?>
                        <option value="<?= $d ?>" <?= (($_POST['dryness'] ?? '') === $d) ? 'selected' : '' ?>><?= $d ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <label>Quality Grade *</label>
        <select name="quality_grade" required>
            <option value="">-- Select Grade --</option>
            <?php foreach (['Grade A'=>'Grade A — Premium','Grade B'=>'Grade B — Standard','Grade C'=>'Grade C — Low','Rejected'=>'Rejected'] as $val=>$label): ?>
                <option value="<?= $val ?>" <?= (($_POST['quality_grade'] ?? '') === $val) ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <label>Inspector Notes <small style="color:#888;">(optional)</small></label>
        <textarea name="inspector_notes" rows="2"><?= e($_POST['inspector_notes'] ?? '') ?></textarea>

        <button type="submit" name="add_tx">Save Transaction</button>
    </form>
    <?php endif; ?>
</div>

<div class="container wide">
    <h2>All Transactions</h2>
    <?php if (empty($tx)): ?>
        <p style="color:#888;text-align:center;">No transactions recorded yet.</p>
    <?php else: ?>
    <table>
        <tr><th>Date</th><th>Time</th><th>Farmer</th><th>Weight</th><th>Price/kg</th><th>Total</th><th>Moisture</th><th>Dryness</th><th>Grade</th><th>Payment</th><th>Action</th></tr>
        <?php foreach ($tx as $r): ?>
            <tr>
                <td><?= e($r['transaction_date']) ?></td>
                <td><?= !empty($r['transaction_time']) ? date('h:i A', strtotime($r['transaction_time'])) : '-' ?></td>
                <td><?= e($r['full_name']) ?></td>
                <td><?= e($r['weight_kg']) ?> kg</td>
                <td><?= peso($r['price_per_kg']) ?></td>
                <td><b><?= peso($r['total_amount']) ?></b></td>
                <td><?= $r['moisture_pct'] !== null ? e($r['moisture_pct']) . '%' : '-' ?></td>
                <td><?= e($r['dryness'] ?? '-') ?></td>
                <td><?php $g = $r['quality_grade'] ?? '-'; $cls = str_replace(' ', '-', strtolower($g)); ?>
                    <span class="pill status-<?= e($cls) ?>"><?= e($g) ?></span></td>
                <td><?php $ps = $r['payment_status'] ?? 'Pending'; ?>
                    <span class="pill status-<?= strtolower(e($ps)) ?>"><?= e($ps) ?></span></td>
                <td>
                    <a class="btn btn-danger" href="?delete=<?= (int)$r['transaction_id'] ?>"
                       onclick="return confirm('Delete this transaction and all related records?')">Delete</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</div>
</body></html>