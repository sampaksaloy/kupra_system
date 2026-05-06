<?php
require '../../backend/config/db.php';
require_role('admin');

$msg = "";

// Repair old bad data: a schedule must not stay Completed without a linked transaction.
$conn->exec("UPDATE delivery_schedule s
             SET status='Approved'
             WHERE s.status='Completed'
               AND NOT EXISTS (
                   SELECT 1 FROM copra_transactions t WHERE t.schedule_id = s.schedule_id
               )");

// ✓ Approve (works for Pending OR Rejected)
if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    $stmt = $conn->prepare("UPDATE delivery_schedule SET status='Approved' 
                            WHERE schedule_id=:id AND status IN ('Pending','Rejected')");
    $stmt->execute([':id' => $id]);
    $msg = $stmt->rowCount()
        ? "<div class='alert alert-success'>Schedule approved successfully.</div>"
        : "<div class='alert alert-error'>Could not approve — already completed.</div>";
}

// ✗ Reject (works for Pending OR Approved)
if (isset($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    $stmt = $conn->prepare("UPDATE delivery_schedule SET status='Rejected' 
                            WHERE schedule_id=:id AND status IN ('Pending','Approved')");
    $stmt->execute([':id' => $id]);
    $msg = $stmt->rowCount()
        ? "<div class='alert alert-success'>Schedule rejected.</div>"
        : "<div class='alert alert-error'>Could not reject — already completed.</div>";
}

// ✓ Mark Completed (only Approved AND has at least one transaction)
if (isset($_GET['complete'])) {
    $id = (int)$_GET['complete'];
    $stmt = $conn->prepare("UPDATE delivery_schedule s
                            SET status='Completed'
                            WHERE s.schedule_id=:id
                              AND s.status='Approved'
                              AND EXISTS (
                                  SELECT 1 FROM copra_transactions t WHERE t.schedule_id = s.schedule_id
                              )");
    $stmt->execute([':id' => $id]);
    $msg = $stmt->rowCount()
        ? "<div class='alert alert-success'>Schedule marked as completed.</div>"
        : "<div class='alert alert-error'>Cannot mark as completed — no transaction has been recorded for this delivery yet. Please record the purchase in Transactions first.</div>";
}

$rows = $conn->query("
    SELECT s.*, u.full_name, f.contact_number,
           EXISTS (SELECT 1 FROM copra_transactions t WHERE t.schedule_id = s.schedule_id) AS has_transaction
    FROM delivery_schedule s
    JOIN farmers f ON f.farmer_id = s.farmer_id
    JOIN users   u ON u.user_id   = f.user_id
    ORDER BY (s.status='Pending') DESC, s.delivery_date ASC
")->fetchAll(PDO::FETCH_ASSOC);

$counts = ['Pending'=>0,'Approved'=>0,'Rejected'=>0,'Completed'=>0];
foreach ($rows as $r) if (isset($counts[$r['status']])) $counts[$r['status']]++;
?>
<!DOCTYPE html><html><head><title>Delivery Schedules</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  .btn-action{display:inline-block;padding:6px 12px;margin:2px;border-radius:6px;
      font-size:13px;font-weight:600;text-decoration:none;color:#fff;border:none;
      cursor:pointer;transition:transform .08s ease, opacity .15s ease;}
  .btn-action:hover{transform:translateY(-1px);opacity:.92;}
  .btn-approve  {background:#16a34a;}
  .btn-reject   {background:#dc2626;}
  .btn-complete {background:#2563eb;}
  .btn-disabled {background:#9ca3af;cursor:not-allowed;}
</style>
</head><body>
<?php include '../../backend/includes/admin_nav.php'; ?>

<div class="container wide">
    <h2>Delivery Schedule Approvals</h2>
    <?= $msg ?>

    <div class="stats" style="grid-template-columns:repeat(4,1fr);margin-bottom:15px;">
        <div class="stat-card warn"><div class="label">Pending</div><div class="value"><?= $counts['Pending'] ?></div></div>
        <div class="stat-card"><div class="label">Approved</div><div class="value"><?= $counts['Approved'] ?></div></div>
        <div class="stat-card danger"><div class="label">Rejected</div><div class="value"><?= $counts['Rejected'] ?></div></div>
        <div class="stat-card alt"><div class="label">Completed</div><div class="value"><?= $counts['Completed'] ?></div></div>
    </div>

    <table>
        <tr>
            <th>Requested</th><th>Farmer</th><th>Contact</th>
            <th>Delivery Date</th><th>Time</th><th>Est. Weight</th><th>Remarks</th>
            <th>Status</th><th>Action</th>
        </tr>

        <?php if (empty($rows)): ?>
            <tr><td colspan="8" style="text-align:center;color:#888;">No delivery requests yet.</td></tr>
        <?php else: foreach ($rows as $r):
            $status = $r['status'];
            $pill_class = match($status) {
                'Approved'  => 'status-approved',
                'Rejected'  => 'status-rejected',
                'Completed' => 'status-completed',
                default     => 'status-pending',
            };
        ?>
            <tr>
                <td><?= date('Y-m-d', strtotime($r['requested_at'])) ?></td>
                <td><b><?= e($r['full_name']) ?></b></td>
                <td><?= e($r['contact_number']) ?></td>
                <td><?= e($r['delivery_date']) ?></td>
                <td><?= e(date('h:i A', strtotime($r['delivery_time']))) ?></td>
                <td><?= e($r['estimated_weight']) ?> kg</td>
                <td><?= e($r['remarks'] ?? '') ?></td>
                <td><span class="pill <?= $pill_class ?>"><?= e($status) ?></span></td>
                <td>
                    <?php if ($status === 'Pending'): ?>
                        <a class="btn-action btn-approve" href="?approve=<?= (int)$r['schedule_id'] ?>"
                           onclick="return confirm('Approve this schedule?')">✓ Approve</a>
                        <a class="btn-action btn-reject" href="?reject=<?= (int)$r['schedule_id'] ?>"
                           onclick="return confirm('Reject this schedule?')">✗ Reject</a>

                    <?php elseif ($status === 'Approved'): ?>
                        <?php if ($r['has_transaction']): ?>
                            <a class="btn-action btn-complete" href="?complete=<?= (int)$r['schedule_id'] ?>"
                               onclick="return confirm('Mark as completed?')">✓ Complete</a>
                        <?php else: ?>
                            <span class="btn-action btn-disabled" title="Record a transaction first">No Transaction</span>
                        <?php endif; ?>
                        <a class="btn-action btn-reject" href="?reject=<?= (int)$r['schedule_id'] ?>"
                           onclick="return confirm('Revoke this schedule?')">✗ Reject</a>

                    <?php elseif ($status === 'Rejected'): ?>
                        <a class="btn-action btn-approve" href="?approve=<?= (int)$r['schedule_id'] ?>"
                           onclick="return confirm('Re-approve this schedule?')">✓ Approve</a>

                    <?php else: /* Completed */ ?>
                        <span class="btn-action btn-disabled">Done</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
    </table>
</div>
</body></html>
