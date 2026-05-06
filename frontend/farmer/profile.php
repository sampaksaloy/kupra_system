<?php
require '../../backend/config/db.php';
require_role('farmer');

$uid = $_SESSION['user_id'];
$msg = "";
$farmer = farmer_row($conn, $uid);

if (!$farmer) {
    $msg = "<div class='alert alert-error'>Farmer profile not found. Please contact admin.</div>";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile']) && $farmer) {
    $contact   = trim($_POST['contact_number'] ?? '');
    $address   = trim($_POST['address'] ?? '');
    $farm_loc  = trim($_POST['farm_location'] ?? '');

    try {
        $stmt = $conn->prepare("
            UPDATE farmers
            SET contact_number = :c, address = :a, farm_location = :f
            WHERE farmer_id = :id
        ");
        $stmt->execute([
            ':c'  => $contact !== '' ? $contact : null,
            ':a'  => $address !== '' ? $address : null,
            ':f'  => $farm_loc !== '' ? $farm_loc : null,
            ':id' => $farmer['farmer_id']
        ]);
        $msg = "<div class='alert alert-success'>Profile updated successfully.</div>";
        $farmer = farmer_row($conn, $uid); // reload
    } catch (PDOException $e) {
        $msg = "<div class='alert alert-error'>" . e($e->getMessage()) . "</div>";
    }
}

$stmt = $conn->prepare("SELECT username, full_name, status, created_at FROM users WHERE user_id = :u");
$stmt->execute([':u' => $uid]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html><html><head><title>My Profile</title>
<link rel="stylesheet" href="../assets/css/style.css"></head><body>
<?php include '../../backend/includes/farmer_nav.php'; ?>
<div class="container" style="max-width:650px;">
    <h2>&#128100; My Profile</h2>
    <?= $msg ?>
    <h3>Account Info <small style="color:#888;font-size:13px;">(read-only)</small></h3>
    <table>
        <tr><th>Full Name</th><td><?= e($user['full_name'] ?? '') ?></td></tr>
        <tr><th>Username</th><td><?= e($user['username'] ?? '') ?></td></tr>
        <tr><th>Account Status</th><td><span class="pill status-<?= e($user['status'] ?? '') ?>"><?= ucfirst(e($user['status'] ?? '')) ?></span></td></tr>
        <tr><th>Member Since</th><td><?= $user['created_at'] ? date('F j, Y', strtotime($user['created_at'])) : '-' ?></td></tr>
    </table>

    <?php if ($farmer): ?>
    <h3>Editable Information</h3>
    <form method="POST">
        <label>Contact Number</label>
        <input type="text" name="contact_number"
               value="<?= e($farmer['contact_number'] ?? '') ?>"
               placeholder="09XX XXX XXXX">
        <label>Home Address</label>
        <textarea name="address" rows="2"><?= e($farmer['address'] ?? '') ?></textarea>
        <label>Farm Location</label>
        <textarea name="farm_location" rows="2"><?= e($farmer['farm_location'] ?? '') ?></textarea>
        <button type="submit" name="update_profile">Update Profile</button>
    </form>
    <?php endif; ?>
</div>
</body></html>
