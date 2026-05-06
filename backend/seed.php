<?php


require __DIR__ . '/config/db.php';

$errors = [];
$success = [];

try {
    $conn->beginTransaction();

    $usersData = [
        // full_name,               username,     password,      role,    status
        ['System Administrator',    'cristian',   'salinas123',  'admin',  'active'],
        ['Juan dela Cruz',          'juan',       'farmer123',   'farmer', 'active'],
        ['Maria Santos',            'maria',      'farmer123',   'farmer', 'active'],
        ['Pedro Reyes',             'pedro',      'farmer123',   'farmer', 'active'],
        ['Ana Villanueva',          'ana',        'farmer123',   'farmer', 'active'],
        ['Roberto Magsino',         'roberto',    'farmer123',   'farmer', 'active'],
    ];

    $insertUser = $conn->prepare("
        INSERT INTO users (full_name, username, password, role, status)
        VALUES (:fn, :un, :pw, :role, :status)
        ON CONFLICT (username) DO UPDATE
            SET password = EXCLUDED.password,
                status   = EXCLUDED.status
        RETURNING user_id, username
    ");

    $userIds = [];
    foreach ($usersData as $u) {
        $hashed = password_hash($u[2], PASSWORD_DEFAULT);
        $insertUser->execute([
            ':fn'     => $u[0],
            ':un'     => $u[1],
            ':pw'     => $hashed,
            ':role'   => $u[3],
            ':status' => $u[4],
        ]);
        $row = $insertUser->fetch();
        $userIds[$u[1]] = $row['user_id'];
        $success[] = "✅ User <b>{$u[1]}</b> (ID: {$row['user_id']}) — hashed password saved.";
    }

    $farmersData = [
        // username,   contact,          address,                  farm_location
        ['juan',    '09171234567', 'Brgy. Sta. Cruz, Zamboanga',  'Sitio Malinis, Zamboanga'],
        ['maria',   '09182345678', 'Brgy. Putik, Zamboanga City', 'Sitio Bagong Silang, ZC'],
        ['pedro',   '09193456789', 'Brgy. Talisayan, ZC',         'Sitio Maliwanag, ZC'],
        ['ana',     '09204567890', 'Brgy. Canelar, ZC',           'Sitio Dakula, ZC'],
        ['roberto', '09215678901', 'Brgy. Labuan, ZC',            'Sitio Mataas, Labuan'],
    ];

    $insertFarmer = $conn->prepare("
        INSERT INTO farmers (user_id, contact_number, address, farm_location)
        VALUES (:uid, :contact, :address, :farm)
        ON CONFLICT (user_id) DO UPDATE
            SET contact_number = EXCLUDED.contact_number,
                address        = EXCLUDED.address,
                farm_location  = EXCLUDED.farm_location
        RETURNING farmer_id
    ");

    $farmerIds = [];
    foreach ($farmersData as $f) {
        $uid = $userIds[$f[0]];
        $insertFarmer->execute([
            ':uid'     => $uid,
            ':contact' => $f[1],
            ':address' => $f[2],
            ':farm'    => $f[3],
        ]);
        $fid = $insertFarmer->fetchColumn();
        $farmerIds[$f[0]] = $fid;
        $success[] = "✅ Farmer <b>{$f[0]}</b> (farmer_id: $fid) linked to user_id: $uid.";
    }


    $adminId = $userIds['cristian'];
    $prices = [
        ['2026-04-01', 28.50],
        ['2026-04-10', 29.00],
        ['2026-04-20', 30.00],
    ];

    $insertPrice = $conn->prepare("
        INSERT INTO buying_prices (price_date, price_per_kg, set_by)
        VALUES (:date, :price, :by)
        ON CONFLICT DO NOTHING
    ");
    foreach ($prices as $p) {
        $insertPrice->execute([':date' => $p[0], ':price' => $p[1], ':by' => $adminId]);
    }
    $success[] = " Buying prices inserted (3 records).";


    $schedules = [
        [$farmerIds['juan'],    '2026-04-05', 200.00, 'Morning delivery',  'Completed'],
        [$farmerIds['maria'],   '2026-04-08', 150.00, null,                'Completed'],
        [$farmerIds['pedro'],   '2026-04-15', 300.00, 'Afternoon delivery','Completed'],
        [$farmerIds['ana'],     '2026-04-22', 180.00, null,                'Approved'],
        [$farmerIds['roberto'], '2026-04-28', 250.00, 'Large batch',       'Pending'],
    ];

    $insertSched = $conn->prepare("
        INSERT INTO delivery_schedule (farmer_id, delivery_date, estimated_weight, remarks, status)
        VALUES (:fid, :date, :weight, :remarks, :status)
        RETURNING schedule_id
    ");
    $scheduleIds = [];
    foreach ($schedules as $s) {
        $insertSched->execute([
            ':fid'     => $s[0],
            ':date'    => $s[1],
            ':weight'  => $s[2],
            ':remarks' => $s[3],
            ':status'  => $s[4],
        ]);
        $scheduleIds[] = $insertSched->fetchColumn();
    }
    $success[] = "Delivery schedules inserted (5 records).";

    $transactions = [
        [$farmerIds['juan'],    $scheduleIds[0], '2026-04-05', 195.00, 28.50, $adminId],
        [$farmerIds['maria'],   $scheduleIds[1], '2026-04-08', 148.00, 28.50, $adminId],
        [$farmerIds['pedro'],   $scheduleIds[2], '2026-04-15', 295.00, 29.00, $adminId],
    ];

    $insertTxn = $conn->prepare("
        INSERT INTO copra_transactions
            (farmer_id, schedule_id, transaction_date, weight_kg, price_per_kg, recorded_by)
        VALUES (:fid, :sid, :date, :weight, :price, :by)
        RETURNING transaction_id
    ");
    $txnIds = [];
    foreach ($transactions as $t) {
        $insertTxn->execute([
            ':fid'    => $t[0],
            ':sid'    => $t[1],
            ':date'   => $t[2],
            ':weight' => $t[3],
            ':price'  => $t[4],
            ':by'     => $t[5],
        ]);
        $txnIds[] = $insertTxn->fetchColumn();
    }
    $success[] = "Transactions inserted (3 records).";

    $quality = [
        [$txnIds[0], 12.5, 'Dry',         'Grade A', 'Excellent quality'],
        [$txnIds[1], 15.0, 'Fairly Dry',  'Grade B', 'Acceptable moisture level'],
        [$txnIds[2], 10.0, 'Very Dry',    'Grade A', 'Top grade batch'],
    ];

    $insertQC = $conn->prepare("
        INSERT INTO quality_check (transaction_id, moisture_pct, dryness, quality_grade, inspector_notes)
        VALUES (:tid, :moist, :dry, :grade, :notes)
        ON CONFLICT (transaction_id) DO NOTHING
    ");
    foreach ($quality as $q) {
        $insertQC->execute([
            ':tid'   => $q[0],
            ':moist' => $q[1],
            ':dry'   => $q[2],
            ':grade' => $q[3],
            ':notes' => $q[4],
        ]);
    }
    $success[] = "✅ Quality checks inserted (3 records).";

 
    $payments = [
        [$txnIds[0], 'Paid',    '2026-04-06'],
        [$txnIds[1], 'Paid',    '2026-04-09'],
        [$txnIds[2], 'Pending', null],
    ];

    $insertPay = $conn->prepare("
        INSERT INTO payments (transaction_id, payment_status, payment_date)
        VALUES (:tid, :status, :date)
        ON CONFLICT (transaction_id) DO NOTHING
    ");
    foreach ($payments as $p) {
        $insertPay->execute([':tid' => $p[0], ':status' => $p[1], ':date' => $p[2]]);
    }
    $success[] = "✅ Payments inserted (3 records).";

    $conn->commit();

} catch (Throwable $e) {
    $conn->rollBack();
    $errors[] = " ERROR: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Copra System Seed</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 700px; margin: 40px auto; padding: 20px; }
        h2   { color: #2d6a2d; }
        .ok  { background: #eaffea; border-left: 4px solid #2d6a2d; padding: 8px 12px; margin: 6px 0; border-radius: 4px; }
        .err { background: #fff0f0; border-left: 4px solid #c00; padding: 8px 12px; margin: 6px 0; border-radius: 4px; }
        .warn{ background: #fffbe6; border-left: 4px solid #f0a500; padding: 12px; margin-top: 20px; border-radius: 4px; }
        table{ width:100%; border-collapse:collapse; margin-top:20px; font-size:13px; }
        th   { background:#2d6a2d; color:#fff; padding:8px; text-align:left; }
        td   { padding:7px 8px; border-bottom:1px solid #ddd; }
        tr:nth-child(even) td { background:#f5f5f5; }
    </style>
</head>
<body>
    <h2>Copra System — Seed Results</h2>

    <?php foreach ($success as $s): ?>
        <div class="ok"><?= $s ?></div>
    <?php endforeach; ?>

    <?php foreach ($errors as $e): ?>
        <div class="err"><?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>

    <?php if (empty($errors)): ?>
        <h3 style="margin-top:24px">👤 Login Credentials</h3>
        <table>
            <tr><th>Name</th><th>Username</th><th>Password</th><th>Role</th></tr>
            <tr><td>System Administrator</td><td><b>cristian</b></td><td>salinas123</td><td>admin</td></tr>
            <tr><td>Juan dela Cruz</td>      <td><b>juan</b></td>    <td>farmer123</td><td>farmer</td></tr>
            <tr><td>Maria Santos</td>        <td><b>maria</b></td>   <td>farmer123</td><td>farmer</td></tr>
            <tr><td>Pedro Reyes</td>         <td><b>pedro</b></td>   <td>farmer123</td><td>farmer</td></tr>
            <tr><td>Ana Villanueva</td>      <td><b>ana</b></td>     <td>farmer123</td><td>farmer</td></tr>
            <tr><td>Roberto Magsino</td>     <td><b>roberto</b></td> <td>farmer123</td><td>farmer</td></tr>
        </table>

        <div class="warn">
             <b>Delete this file after seeding!</b><br>
            Remove <code>C:\xampp\htdocs\copra_system\seed.php</code> so nobody can re-run it.
        </div>
    <?php endif; ?>
</body>
</html>
