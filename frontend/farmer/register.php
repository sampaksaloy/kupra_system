<?php
require '../../backend/config/db.php';

// Already logged in
if (isset($_SESSION['role'])) {
    header("Location: dashboard.php"); exit;
}

$msg = "";
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username']  ?? '');
    $password  = trim($_POST['password']  ?? '');
    $contact   = trim($_POST['contact_number'] ?? '');
    $address   = trim($_POST['address']   ?? '');
    $farm_loc  = trim($_POST['farm_location'] ?? '');

    $old = compact('full_name','username','contact','address','farm_loc');

    // Validation
    $errors = [];
    if ($full_name === '') $errors[] = "Full name is required.";
    if ($username  === '') $errors[] = "Username is required.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";

    if (empty($errors)) {
        // Check duplicate username
        $chk = $conn->prepare("SELECT user_id FROM users WHERE username = :u");
        $chk->execute([':u' => $username]);
        if ($chk->fetchColumn()) {
            $errors[] = "Username already taken. Please choose another.";
        }
    }

    if (empty($errors)) {
        try {
            $conn->beginTransaction();
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name,username,password,role,status)
                                    VALUES (:fn,:un,:pw,'farmer','pending') RETURNING user_id");
            $stmt->execute([':fn'=>$full_name, ':un'=>$username, ':pw'=>$hashed]);
            $uid = $stmt->fetchColumn();

            $stmt = $conn->prepare("INSERT INTO farmers (user_id,contact_number,address,farm_location)
                                    VALUES (:u,:c,:a,:f)");
            $stmt->execute([':u'=>$uid, ':c'=>$contact, ':a'=>$address, ':f'=>$farm_loc]);
            $conn->commit();
            $msg = "<div class='alert alert-success'>Registration successful! Please wait for admin approval before logging in.</div>";
            $old = []; // clear form
        } catch (PDOException $e) {
            $conn->rollBack();
            $msg = "<div class='alert alert-error'>Registration failed: " . e($e->getMessage()) . "</div>";
        }
    } else {
        $msg = "<div class='alert alert-error'>" . implode('<br>', array_map('e', $errors)) . "</div>";
    }
}
?>
<!DOCTYPE html><html><head><title>Farmer Registration</title>
<link rel="stylesheet" href="../assets/css/style.css"></head><body>
<div class="navbar"><h1>Copra System</h1>
<div class="links"><a href="../index.php">Home</a><a href="login.php">Login</a></div></div>
<div class="container" style="max-width:650px;">
    <h2>Farmer Registration</h2>
    <?= $msg ?>
    <form method="POST">
        <label>Full Name *</label>
        <input type="text" name="full_name" value="<?= e($old['full_name'] ?? '') ?>" required>
        <div class="row">
            <div><label>Username *</label><input type="text" name="username" value="<?= e($old['username'] ?? '') ?>" required autocomplete="username"></div>
            <div><label>Password * <small style="color:#888;">(min 6 chars)</small></label><input type="password" name="password" required autocomplete="new-password"></div>
        </div>
        <label>Contact Number</label>
        <input type="text" name="contact_number" value="<?= e($old['contact'] ?? '') ?>" placeholder="09XX XXX XXXX">
        <label>Home Address</label>
        <textarea name="address" rows="2"><?= e($old['address'] ?? '') ?></textarea>
        <label>Farm Location</label>
        <textarea name="farm_location" rows="2"><?= e($old['farm_loc'] ?? '') ?></textarea>
        <button type="submit">Register Account</button>
    </form>
    <p style="margin-top:15px;text-align:center;font-size:13px;color:#777;">Already have an account? <a href="login.php" style="color:#2e7d32;">Login here</a></p>
</div>
</body></html>
