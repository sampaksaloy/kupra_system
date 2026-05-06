<?php
require '../../backend/config/db.php';
require_role('admin');

$msg = "";

if (isset($_GET['approve'])) {
    $id   = (int)$_GET['approve'];
    $stmt = $conn->prepare("UPDATE users SET status='active' WHERE user_id=:id AND role='farmer' AND status <> 'deleted'");
    $stmt->execute([':id' => $id]);
    header("Location: manage_farmers.php?done=" . ($stmt->rowCount() ? "approved" : "invalid")); exit;
}
if (isset($_GET['reject'])) {
    $id   = (int)$_GET['reject'];
    $stmt = $conn->prepare("UPDATE users SET status='rejected' WHERE user_id=:id AND role='farmer' AND status <> 'deleted'");
    $stmt->execute([':id' => $id]);
    header("Location: manage_farmers.php?done=" . ($stmt->rowCount() ? "rejected" : "invalid")); exit;
}
if (isset($_GET['undo'])) {
    $id   = (int)$_GET['undo'];
    $stmt = $conn->prepare("UPDATE users SET status='pending' WHERE user_id=:id AND role='farmer' AND status='deleted'");
    $stmt->execute([':id' => $id]);
    header("Location: manage_farmers.php?done=" . ($stmt->rowCount() ? "restored" : "invalid")); exit;
}
if (isset($_GET['remove'])) {
    $id = (int)$_GET['remove'];
    try {
        $conn->beginTransaction();
        $conn->prepare("DELETE FROM farmers WHERE user_id = :id")->execute([':id' => $id]);
        $del = $conn->prepare("DELETE FROM users WHERE user_id = :id AND role = 'farmer' AND status = 'deleted'");
        $del->execute([':id' => $id]);
        $conn->commit();
        header("Location: manage_farmers.php?done=" . ($del->rowCount() ? "removed" : "invalid")); exit;
    } catch (Exception $ex) {
        $conn->rollBack();
        header("Location: manage_farmers.php?done=error"); exit;
    }
}

$flash = [
    'approved' => "<div class='alert alert-success'>Farmer has been <b>approved</b>.</div>",
    'rejected' => "<div class='alert alert-success'>Farmer has been <b>rejected</b>.</div>",
    'removed'  => "<div class='alert alert-success'>Farmer permanently removed.</div>",
    'restored' => "<div class='alert alert-success'>Farmer restored to pending.</div>",
    'invalid'  => "<div class='alert alert-danger'>Action not allowed for this farmer.</div>",
    'error'    => "<div class='alert alert-danger'>Something went wrong.</div>",
];
$msg = $flash[$_GET['done'] ?? ''] ?? '';

$farmers = $conn->query("
    SELECT u.user_id, u.full_name, u.username, u.status, u.created_at,
           f.contact_number, f.address, f.farm_location
    FROM users u
    LEFT JOIN farmers f ON f.user_id = u.user_id
    WHERE u.role = 'farmer'
    ORDER BY (u.status='pending') DESC, u.user_id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html><html><head><title>Manage Farmers</title>
<link rel="stylesheet" href="../assets/css/style.css"></head><body>
<?php include '../../backend/includes/admin_nav.php'; ?>
<div class="container wide">
    <h2>Manage Farmer Registrations</h2>
    <?= $msg ?>
    <table>
        <tr><th>Name</th><th>Username</th><th>Contact</th><th>Address</th><th>Farm Location</th><th>Registered</th><th>Status</th><th>Action</th></tr>
        <?php if (empty($farmers)): ?>
            <tr><td colspan="8" style="text-align:center;color:#888;">No farmers registered yet.</td></tr>
        <?php else: foreach ($farmers as $f): ?>
            <tr>
                <td><b><?= e($f['full_name']) ?></b></td>
                <td><?= e($f['username']) ?></td>
                <td><?= e($f['contact_number'] ?? '-') ?></td>
                <td><?= e($f['address'] ?? '-') ?></td>
                <td><?= e($f['farm_location'] ?? '-') ?></td>
                <td><?= date('Y-m-d', strtotime($f['created_at'])) ?></td>
                <td><span class="pill status-<?= e($f['status']) ?>"><?= ucfirst(e($f['status'])) ?></span></td>
                <td>
                    <?php if ($f['status'] === 'pending'): ?>
                        <a class="btn" href="?approve=<?= (int)$f['user_id'] ?>" onclick="return confirm('Approve this farmer?')">✓ Approve</a>
                        <a class="btn btn-danger" href="?reject=<?= (int)$f['user_id'] ?>" onclick="return confirm('Reject this farmer?')">✗ Reject</a>
                    <?php elseif ($f['status'] === 'active'): ?>
                        <span style="color:#2e7d32;font-weight:bold;">✓ Active</span>
                        <a class="btn btn-danger" href="?reject=<?= (int)$f['user_id'] ?>" onclick="return confirm('Revoke this farmer?')" style="margin-left:5px;">Revoke</a>
                    <?php elseif ($f['status'] === 'rejected'): ?>
                        <span style="color:#c62828;">✗ Rejected</span>
                        <a class="btn" href="?approve=<?= (int)$f['user_id'] ?>" onclick="return confirm('Approve this farmer?')" style="margin-left:5px;">Approve</a>
                    <?php elseif ($f['status'] === 'deleted'): ?>
                        <a class="btn btn-danger" href="?remove=<?= (int)$f['user_id'] ?>" onclick="return confirm('Permanently remove? Cannot be undone.')">Remove</a>
                        <a class="btn" href="?undo=<?= (int)$f['user_id'] ?>" onclick="return confirm('Restore to pending?')" style="margin-left:5px;">↶ Undo</a>
                    <?php else: ?>
                        <span style="color:#888;">No actions</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
    </table>
</div>
</body></html>
