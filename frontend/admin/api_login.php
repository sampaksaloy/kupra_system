<?php
header('Content-Type: application/json');
require '../../backend/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST method required']);
    exit;
}

$u = trim($_POST['username'] ?? '');
$p = trim($_POST['password'] ?? '');

if ($u === '' || $p === '') {
    echo json_encode(['success' => false, 'message' => 'Missing credentials']);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM users WHERE username = :u AND role = 'admin'");
$stmt->execute([':u' => $u]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

$valid = false;
if ($admin) {
    if (password_verify($p, $admin['password']) || $admin['password'] === $p) {
        $valid = true;
    }
}

if ($valid) {
    echo json_encode([
        'success' => true,
        'user_id' => $admin['user_id'],
        'full_name' => $admin['full_name'],
        'role' => $admin['role']
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
}