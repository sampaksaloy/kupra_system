<?php
require '../../backend/config/db.php';

// Already logged in as admin
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: dashboard.php");
    exit;
}

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = trim($_POST['password'] ?? '');

    if ($u === '' || $p === '') {
        $msg = "<div class='alert alert-error'>Please enter both username and password.</div>";
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = :u AND role = 'admin'");
        $stmt->execute([':u' => $u]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        // Support both plain text (legacy) and password_hash
        $valid = false;
        if ($admin) {
            if (password_verify($p, $admin['password'])) {
                $valid = true;
            } elseif ($admin['password'] === $p) {
                // Legacy plain-text match — upgrade to hash
                $hash = password_hash($p, PASSWORD_DEFAULT);
                $conn->prepare("UPDATE users SET password=:h WHERE user_id=:id")
                     ->execute([':h'=>$hash, ':id'=>$admin['user_id']]);
                $valid = true;
            }
        }

        if ($valid) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $admin['user_id'];
            $_SESSION['full_name'] = $admin['full_name'];
            $_SESSION['role']      = 'admin';
            header("Location: dashboard.php");
            exit;
        } else {
            $msg = "<div class='alert alert-error'>Invalid admin credentials.</div>";
        }
    }
}
?>
<!DOCTYPE html><html><head><title>Admin Login</title>
<link rel="stylesheet" href="../assets/css/style.css"></head><body>
<div class="navbar"><h1>Copra System</h1>
<div class="links"><a href="../index.php">Home</a></div></div>
<div class="login-box">
    <h2>Admin Login</h2>
    <?= $msg ?>
    <form method="POST">
        <label>Username</label><input type="text" name="username" required autocomplete="username">
        <label>Password</label><input type="password" name="password" required autocomplete="current-password">
        <button type="submit" style="width:100%;">Login</button>
    </form>
</div>
</body></html>
