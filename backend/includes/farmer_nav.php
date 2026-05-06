<?php
$active = basename($_SERVER['PHP_SELF']);
if (!function_exists('nav_active')) {
    function nav_active($f, $a){ return $f === $a ? 'active' : ''; }
}
?>
<div class="navbar">
    <h1>Farmer Portal</h1>
    <div class="links">
        <a href="dashboard.php" class="<?= nav_active('dashboard.php',$active) ?>">Dashboard</a>
        <a href="schedule.php" class="<?= nav_active('schedule.php',$active) ?>">Schedule Delivery</a>
        <a href="transactions.php" class="<?= nav_active('transactions.php',$active) ?>">My Transactions</a>
        <a href="payments.php" class="<?= nav_active('payments.php',$active) ?>">Payments</a>
        <a href="profile.php" class="<?= nav_active('profile.php',$active) ?>">Profile</a>
        <a href="../logout.php">Logout</a>
    </div>
</div>
