<?php
session_start();

// Handle cancel — redirect back based on role before destroying session
if (isset($_GET['cancel'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'farmer') {
        header("Location: farmer/dashboard.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

// Handle confirmed logout
if (isset($_POST['confirm']) && $_POST['confirm'] === 'yes') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
    }
    session_destroy();
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Confirm Logout</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .logout-actions .btn {
            padding: 11px 22px;
            font-size: 15px;
            font-weight: 600;
            min-width: 120px;
            text-align: center;
            margin-top: 0;
            display: inline-block;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            transition: background .2s;
        }
    </style>
</head>
<body>
<div class="login-box">
    <h2>Confirm Logout</h2>
    <p style="text-align:center;margin:15px 0;">Are you sure you want to log out?</p>
    <div class="logout-actions" style="display:flex;gap:10px;justify-content:center;">
        <form method="POST" style="margin:0;">
            <input type="hidden" name="confirm" value="yes">
            <button type="submit" class="btn btn-danger">Yes, Logout</button>
        </form>
        <a href="logout.php?cancel=1" class="btn">Cancel</a>
    </div>
</div>
</body>
</html>