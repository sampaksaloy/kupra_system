<?php
require '../../backend/config/db.php';
require_role('farmer');

$farmer = farmer_row($conn, $_SESSION['user_id']);
$fid = (int)$farmer['farmer_id'];
$msg = "";


if (isset($_GET['cancel'])) {
    $id = (int)$_GET['cancel'];
    $stmt = $conn->prepare("DELETE FROM delivery_schedule WHERE schedule_id=:id AND farmer_id=:f AND status='Pending'");
    $stmt->execute([':id'=>$id, ':f'=>$fid]);
    if ($stmt->rowCount()) {
        $msg = "<div class='alert alert-info'>Schedule cancelled.</div>";
    } else {
        $msg = "<div class='alert alert-error'>Cannot cancel — schedule not found or already processed.</div>";
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_sched'])) {
    $delivery_date    = trim($_POST['delivery_date'] ?? '');
    $delivery_time    = trim($_POST['delivery_time'] ?? '08:00');
    $estimated_weight = (float)($_POST['estimated_weight'] ?? 0);
    $remarks          = trim($_POST['remarks'] ?? '');

    $errors = [];
    if ($delivery_date === '') {
        $errors[] = "Delivery date is required.";
    } elseif ($delivery_date < date('Y-m-d')) {
        $errors[] = "Delivery date cannot be in the past.";
    }
    if ($delivery_time === '' || !preg_match('/^\d{2}:\d{2}$/', $delivery_time)) {
        $errors[] = "Delivery time is required.";
    }
    if ($estimated_weight <= 0) {
        $errors[] = "Estimated weight must be greater than 0.";
    }

    if (empty($errors)) {
        $chk = $conn->prepare("SELECT COUNT(*) FROM delivery_schedule WHERE farmer_id=:f AND delivery_date=:d AND status='Pending'");
        $chk->execute([':f'=>$fid, ':d'=>$delivery_date]);
        if ($chk->fetchColumn() > 0) {
            $errors[] = "You already have a pending schedule for that date.";
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO delivery_schedule (farmer_id, delivery_date, delivery_time, estimated_weight, remarks)
                VALUES (:f, :d, :t, :w, :r)
            ");
            $stmt->execute([':f'=>$fid, ':d'=>$delivery_date, ':t'=>$delivery_time, ':w'=>$estimated_weight, ':r'=>$remarks !== '' ? $remarks : null]);
            $msg = "<div class='alert alert-success'>Delivery schedule submitted. Please wait for admin approval.</div>";
        } catch (PDOException $e) {
            $msg = "<div class='alert alert-error'>" . e($e->getMessage()) . "</div>";
        }
    } else {
        $msg = "<div class='alert alert-error'>" . implode('<br>', array_map('e', $errors)) . "</div>";
    }
}


$stmt = $conn->prepare("SELECT * FROM delivery_schedule WHERE farmer_id=:f ORDER BY delivery_date DESC");
$stmt->execute([':f'=>$fid]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Schedule Delivery – Farmer Portal</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.summary-card {
    background: #fff;
    border-radius: 8px;
    padding: 16px 18px;
    box-shadow: 0 1px 4px rgba(0,0,0,.08);
    border-left: 4px solid #ccc;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.summary-card .sc-label { font-size: .78rem; color: #666; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
.summary-card .sc-count { font-size: 1.8rem; font-weight: 700; line-height: 1; }
.summary-card.pending   { border-color: #f59e0b; }
.summary-card.pending   .sc-count { color: #b45309; }
.summary-card.approved  { border-color: #3b82f6; }
.summary-card.approved  .sc-count { color: #1d4ed8; }
.summary-card.completed { border-color: #22c55e; }
.summary-card.completed .sc-count { color: #15803d; }
.summary-card.rejected  { border-color: #ef4444; }
.summary-card.rejected  .sc-count { color: #b91c1c; }

/* ── Action icons ── */
.action-x {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px; height: 30px;
    border-radius: 50%;
    background: #fee2e2;
    color: #b91c1c;
    font-size: 1.1rem;
    font-weight: 700;
    cursor: default;
}
.action-check {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px; height: 30px;
    border-radius: 50%;
    background: #dcfce7;
    color: #15803d;
    font-size: 1.05rem;
    font-weight: 700;
    cursor: default;
}

/* ── Status pills ── */
.status-pending   { background: #fef3c7; color: #92400e; }
.status-approved  { background: #dbeafe; color: #1e40af; }
.status-completed { background: #d1fae5; color: #065f46; }
.status-rejected  { background: #fee2e2; color: #991b1b; }

/* ── Row tinting ── */
tr.row-rejected  { background: #fff5f5; }
tr.row-completed { background: #f0fff4; }

@media (max-width: 640px) {
    .summary-grid { grid-template-columns: repeat(2, 1fr); }
}
</style>
</head>
<body>
<?php include '../../backend/includes/farmer_nav.php'; ?>

<div class="container">

    <!-- ── Schedule Form ── -->
    <h2>Schedule a Copra Delivery</h2>
    <?= $msg ?>
    <form method="POST">
        <div class="row">
            <div>
                <label>Delivery Date *</label>
                <input type="date" name="delivery_date" min="<?= date('Y-m-d') ?>" required
                       value="<?= e($_POST['delivery_date'] ?? '') ?>">
            </div>
            <div>
                <label>Delivery Time *</label>
                <input type="time" name="delivery_time" required
                       value="<?= e($_POST['delivery_time'] ?? '08:00') ?>">
            </div>
            <div>
                <label>Estimated Weight (kg) *</label>
                <input type="number" step="0.01" min="0.01" name="estimated_weight" required
                       value="<?= e($_POST['estimated_weight'] ?? '') ?>">
            </div>
        </div>
        <label>Remarks <small style="color:#888;">(optional)</small></label>
        <textarea name="remarks" rows="2"
                  placeholder="e.g. Dry copra ready, Grade A quality"><?= e($_POST['remarks'] ?? '') ?></textarea>
        <button type="submit" name="add_sched">Submit Schedule</button>
    </form>
</div>

<!-- ── Schedules Table ── -->
<div class="container">
    <h2>My Delivery Schedules</h2>
    <?php if (empty($rows)): ?>
        <p style="color:#888;text-align:center;padding:24px 0;">No scheduled deliveries yet.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Requested</th>
                <th>Delivery Date</th>
                <th>Time</th>
                <th>Est. Weight</th>
                <th>Remarks</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
            $status   = $r['status'];
            $rowClass = match($status) {
                'Rejected'  => 'row-rejected',
                'Completed' => 'row-completed',
                default     => ''
            };
        ?>
            <tr class="<?= $rowClass ?>">
                <td><?= date('Y-m-d', strtotime($r['requested_at'])) ?></td>
                <td><?= e($r['delivery_date']) ?></td>
                <td><?= e(date('h:i A', strtotime($r['delivery_time']))) ?></td>
                <td><?= number_format((float)$r['estimated_weight'], 2) ?> kg</td>
                <td><?= e($r['remarks'] ?? '') ?: '<span style="color:#bbb">—</span>' ?></td>
                <td>
                    <span class="pill status-<?= strtolower(e($status)) ?>">
                        <?= e($status) ?>
                    </span>
                </td>
                <td>
                    <?php if ($status === 'Pending'): ?>
                        <a class="btn btn-danger"
                           href="?cancel=<?= (int)$r['schedule_id'] ?>"
                           onclick="return confirm('Cancel this schedule?')">Cancel</a>

                    <?php elseif ($status === 'Rejected'): ?>
                        <span class="action-x" title="Rejected">&#10007;</span>

                    <?php elseif ($status === 'Completed'): ?>
                        <span class="action-check" title="Completed">&#10003;</span>

                    <?php else: ?>
                        <span style="color:#bbb;">—</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        </table>
    <?php endif; ?>
</div>

</body>
</html>