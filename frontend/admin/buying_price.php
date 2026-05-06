<?php
require '../../backend/config/db.php';
require_role('admin');

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_price'])) {
    $price_date   = trim($_POST['price_date'] ?? '');
    $price_per_kg = (float)($_POST['price_per_kg'] ?? 0);

    $errors = [];
    if ($price_date === '') $errors[] = "Effective date is required.";
    if ($price_per_kg <= 0) $errors[] = "Price must be greater than zero.";

    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("INSERT INTO buying_prices (price_date, price_per_kg, set_by) VALUES (:d, :p, :u)");
            $stmt->execute([':d' => $price_date, ':p' => $price_per_kg, ':u' => $_SESSION['user_id']]);
            $msg = "<div class='alert alert-success'>New buying price of " . peso($price_per_kg) . " set for " . e($price_date) . ".</div>";
        } catch (PDOException $e) {
            $msg = "<div class='alert alert-error'>" . e($e->getMessage()) . "</div>";
        }
    } else {
        $msg = "<div class='alert alert-error'>" . implode('<br>', array_map('e', $errors)) . "</div>";
    }
}

$current = current_price($conn);

$history = $conn->query("
    SELECT bp.*, u.full_name
    FROM buying_prices bp
    LEFT JOIN users u ON u.user_id = bp.set_by
    ORDER BY bp.price_date DESC, bp.price_id DESC
    LIMIT 30
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html><html><head><title>Buying Price</title>
<link rel="stylesheet" href="../assets/css/style.css"></head><body>
<?php include '../../backend/includes/admin_nav.php'; ?>
<div class="container">
    <h2>Manage Buying Price</h2>
    <div class="price-banner">Current Price: <b><?= peso($current) ?> per kg</b></div>
    <?= $msg ?>
    <form method="POST">
        <div class="row">
            <div>
                <label>Effective Date *</label>
                <input type="date" name="price_date" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div>
                <label>Price per kg (₱) *</label>
                <input type="number" step="0.01" min="0.01" name="price_per_kg" placeholder="e.g. 35.00" required>
            </div>
        </div>
        <button type="submit" name="set_price">Set New Price</button>
    </form>
</div>
<div class="container">
    <h2>Price History</h2>
    <?php if (empty($history)): ?>
        <p style="color:#888;">No price records yet.</p>
    <?php else: ?>
    <table>
        <tr><th>Effective Date</th><th>Price/kg</th><th>Set By</th><th>Recorded At</th></tr>
        <?php foreach ($history as $h): ?>
            <tr>
                <td><?= e($h['price_date']) ?></td>
                <td><b><?= peso($h['price_per_kg']) ?></b></td>
                <td><?= e($h['full_name'] ?? '-') ?></td>
                <td><?= e($h['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</div>
</body></html>
