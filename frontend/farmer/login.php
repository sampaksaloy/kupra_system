<?php
require '../../backend/config/db.php';

if (isset($_SESSION['role']) && $_SESSION['role'] === 'farmer') {
    header("Location: dashboard.php"); exit;
}

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = trim($_POST['password'] ?? '');

    if ($u === '' || $p === '') {
        $msg = "<div class='alert alert-error'>Please enter both username and password.</div>";
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = :u AND role = 'farmer'");
        $stmt->execute([':u' => $u]);
        $farmer = $stmt->fetch(PDO::FETCH_ASSOC);

        $valid = false;
        if ($farmer) {
            if (password_verify($p, $farmer['password'])) {
                $valid = true;
            } elseif ($farmer['password'] === $p) {
                $hash = password_hash($p, PASSWORD_DEFAULT);
                $conn->prepare("UPDATE users SET password=:h WHERE user_id=:id")
                     ->execute([':h'=>$hash, ':id'=>$farmer['user_id']]);
                $valid = true;
            }
        }

        if ($valid) {
            if ($farmer['status'] !== 'active') {
                $msg = "<div class='alert alert-info'>Your account is <b>" . e($farmer['status']) . "</b>. Please wait for admin approval.</div>";
            } else {
                $stmt2 = $conn->prepare("SELECT contact_number, address, farm_location FROM farmers WHERE user_id = :uid");
                $stmt2->execute([':uid' => $farmer['user_id']]);
                $profile = $stmt2->fetch(PDO::FETCH_ASSOC);

                $missing = [];
                if (!$profile || empty(trim($profile['contact_number']))) $missing[] = 'Contact Number';
                if (!$profile || empty(trim($profile['address'])))        $missing[] = 'Address';
                if (!$profile || empty(trim($profile['farm_location'])))  $missing[] = 'Farm Location';

                if (!empty($missing)) {
                    $msg = "<div class='alert alert-error'>Your profile is incomplete. Please contact the admin to fill in the following before logging in: <b>" . implode(', ', $missing) . "</b>.</div>";
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id']   = $farmer['user_id'];
                    $_SESSION['full_name'] = $farmer['full_name'];
                    $_SESSION['role']      = 'farmer';
                    header("Location: dashboard.php"); exit;
                }
            }
        } else {
            $msg = "<div class='alert alert-error'>Invalid username or password.</div>";
        }
    }
}
?>
<!DOCTYPE html><html><head><title>Farmer Login</title>
<link rel="stylesheet" href="../assets/css/style.css"></head><body>
<div class="navbar"><h1>Copra System</h1>
<div class="links"><a href="../index.php">Home</a><a href="register.php">Register</a></div></div>
<div class="login-box">
    <h2>Farmer Login</h2>
    <?= $msg ?>
    <form method="POST">
        <label>Username</label><input type="text" name="username" required autocomplete="username">
        <label>Password</label><input type="password" name="password" required autocomplete="current-password">
        <button type="submit" style="width:100%;">Login</button>
    </form>
</div>
</body></html>