<?php
// 1. Database Configuration
$host = "localhost";
$port = "5432";
$db   = "copra_db";
$user = "postgres";
$pass = "salinas"; 

try {
    $conn = new PDO("pgsql:host=$host;port=$port;dbname=$db", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $conn->exec("SET search_path TO coco, public");
} catch (PDOException $e) {
    die("<div style='font-family:Arial;max-width:600px;margin:50px auto;padding:20px;border:2px solid #c00;background:#fee;border-radius:8px;'>
        <h2 style='color:#c00;'>Database Connection Failed</h2>
        <p><b>Error:</b> ".htmlspecialchars($e->getMessage())."</p>
        <ol>
            <li>Is PostgreSQL running?</li>
            <li>Did you create database <b>copra_db</b>?</li>
            <li>Are credentials correct in <b>config/db.php</b>?</li>
        </ol></div>");
}


if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,  // Gipugngan ang JS sa pagbasa sa session cookie
        'cookie_secure'   => false, // I-set sa true kon naka-HTTPS na ka (e.g., Railway)
        'cookie_samesite' => 'Lax',  // Gipugngan ang CSRF attacks
    ]);
}

// 3. Global Security Headers
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'");
header_remove("X-Powered-By");

// 4. Helper Functions
function require_role($role) {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        $loc = $role === 'admin' ? '../admin/login.php' : '../farmer/login.php';
        header("Location: $loc");
        exit;
    }
}

function current_price($conn) {
    $row = $conn->query("SELECT price_per_kg FROM buying_prices ORDER BY price_date DESC, price_id DESC LIMIT 1")->fetchColumn();
    return $row ? (float)$row : 0.00;
}

function farmer_row($conn, $uid) {
    $stmt = $conn->prepare("SELECT * FROM farmers WHERE user_id = :u");
    $stmt->execute([':u' => $uid]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function e($val) {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

function peso($val) {
    return '₱' . number_format((float)$val, 2);
}

// 5. Constants
define('JWT_SECRET', 'a_very_long_and_secure_random_string_32_chars_plus');
define('JWT_EXPIRY', 3600);
?>