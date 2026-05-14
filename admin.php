<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$admin_name = $_SESSION['first_name'] ?? $_SESSION['name'] ?? 'Admin';
$action = $_POST['action'] ?? '';

// ── AJAX HANDLERS ───────────────────────────────────────────────────────────────
if ($action === 'add_resident') {
    $fname  = trim($_POST['r-fname']  ?? '');
    $lname  = trim($_POST['r-lname']  ?? '');
    $unit   = trim($_POST['r-unit']   ?? '');
    $date   = trim($_POST['r-date']   ?? '') ?: null;
    $email  = trim($_POST['r-email']  ?? '');
    $phone  = trim($_POST['r-phone']  ?? '');
    $status = trim($_POST['r-status'] ?? 'Renter');

    $conn->begin_transaction();
    $username = strtolower($fname . '.' . $lname . rand(10,99));
$password = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);    
    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, phone, role, username, password) VALUES (?, ?, ?, ?, 'resident', ?, ?)");
    $stmt->bind_param("ssssss", $fname, $lname, $email, $phone, $username, $password);
    
    if (!$stmt->execute()) {
        echo json_encode(['ok'=>false, 'msg'=>'User insert failed: ' . $stmt->error]);
        exit();
    }
    $uid = $conn->insert_id;

    $stmt2 = $conn->prepare("INSERT INTO residents (resident_id, unit, move_in_date, status) VALUES (?, ?, ?, ?)");
    $stmt2->bind_param("isss", $uid, $unit, $date, $status);
    
    if (!$stmt2->execute()) {
        echo json_encode(['ok'=>false, 'msg'=>'Resident insert failed: ' . $stmt2->error]);
        exit();
    }
    $conn->commit();

echo json_encode(['ok'=>true, 'msg'=>"Resident added. Username: $username, Password: $password", 'id'=>$uid]);
exit();}

if ($action === 'add_worker') {
    $fname  = trim($_POST['w-fname']  ?? '');
    $lname  = trim($_POST['w-lname']  ?? '');
    $field  = trim($_POST['w-field']  ?? '');
    $shift  = trim($_POST['w-shift']  ?? '');
    $phone  = trim($_POST['w-phone']  ?? '');
    $status = trim($_POST['w-status'] ?? 'Available');

    if ($fname === '') { 
        echo json_encode(['ok'=>false,'msg'=>'Worker first name is required.']); 
        exit(); 
    }

    $conn->begin_transaction();
    $username = strtolower($fname . '.' . $lname . rand(10,99));
    $email = strtolower($fname . '.' . $lname . '@unitsync.com');
    $password = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);
    
    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, phone, role, username, password) VALUES (?, ?, ?, ?, 'worker', ?, ?)");
    $stmt->bind_param("ssssss", $fname, $lname, $email, $phone, $username, $password);
    $stmt->execute();
    $uid = $conn->insert_id;

    $stmt2 = $conn->prepare("INSERT INTO workers (worker_id, field, shift, availability) VALUES (?, ?, ?, ?)");
    $stmt2->bind_param("isss", $uid, $field, $shift, $status);
    $stmt2->execute();
    $conn->commit();

    echo json_encode(['ok'=>true, 'msg'=>"Worker added. Username: $username, Password: $password", 'id'=>$uid]);
    exit();
}

if ($action === 'add_amenity') {
    $name     = trim($_POST['a-name']     ?? '');
    $location = trim($_POST['a-location'] ?? '');
    $status   = trim($_POST['a-status']   ?? 'open');

    if ($name === '') { 
        echo json_encode(['ok'=>false,'msg'=>'Amenity name is required.']); 
        exit(); 
    }

    $stmt = $conn->prepare("INSERT INTO amenities (name, location, availability) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $location, $status);
    $stmt->execute();
    $id = $conn->insert_id;

    echo json_encode(['ok'=>true, 'msg'=>"Amenity <strong>$name</strong> added.", 'id'=>$id]);
    exit();
}

if ($action === 'add_payment') {
    $name   = trim($_POST['p-name']   ?? '');
    $unit   = trim($_POST['p-unit']   ?? '');
    $amount = trim($_POST['p-amount'] ?? 0);
    $date   = trim($_POST['p-date']   ?? '') ?: null;
    $status = trim($_POST['p-status'] ?? 'pending');

    if ($name === '' || $unit === '') { 
        echo json_encode(['ok'=>false,'msg'=>'Resident name and unit are required.']); 
        exit(); 
    }
    if (!is_numeric($amount) || $amount <= 0) {
        echo json_encode(['ok'=>false,'msg'=>'Amount must be a positive number']); 
        exit();
    }

    $stmt = $conn->prepare("SELECT u.id FROM users u JOIN residents r ON u.id = r.resident_id WHERE r.unit = ? LIMIT 1");
    $stmt->bind_param("s", $unit);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $residentId = $row ? $row['id'] : null;

    if (!$residentId) { 
        echo json_encode(['ok'=>false,'msg'=>'No resident found for that unit.']); 
        exit(); 
    }

    $stmt = $conn->prepare("INSERT INTO payments (resident_id, amount, status, due_date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("idss", $residentId, $amount, $status, $date);
    $stmt->execute();
    $id = $conn->insert_id;

    echo json_encode(['ok'=>true, 'msg'=>"Payment recorded.", 'id'=>$id]);
    exit();
}

if ($action === 'update_status') {
    $type   = $_POST['type']   ?? '';
    $id     = intval($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($type === 'resident') {
        $stmt = $conn->prepare("UPDATE residents SET status = ? WHERE resident_id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
    } elseif ($type === 'worker') {
        $stmt = $conn->prepare("UPDATE workers SET availability = ? WHERE worker_id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
    } elseif ($type === 'amenity') {
        $stmt = $conn->prepare("UPDATE amenities SET availability = ? WHERE amenity_id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
    } elseif ($type === 'payment') {
        $stmt = $conn->prepare("UPDATE payments SET status = ? WHERE payment_id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
    }

    echo json_encode(['ok'=>true]);
    exit();
}

if ($action === 'update_booking_status') {
    $id = intval($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    
    $valid_status = ['confirmed', 'cancelled', 'completed', 'pending'];
    if (in_array($status, $valid_status)) {
        $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE booking_id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        echo json_encode(['ok'=>true]);
    } else {
        echo json_encode(['ok'=>false, 'msg'=>'Invalid status']);
    }
    exit();
}

// ── FETCH DATA ────────────────────────────────────────────────────────────────
$residents = [];
$result = $conn->query("SELECT u.id, u.first_name, u.last_name, u.email, r.unit, r.move_in_date, r.status FROM users u JOIN residents r ON u.id = r.resident_id ORDER BY r.resident_id DESC");
while($row = $result->fetch_assoc()) { $residents[] = $row; }

$workers = [];
$result = $conn->query("SELECT u.id, u.first_name, u.last_name, u.phone, w.field, w.shift, w.availability FROM users u JOIN workers w ON u.id = w.worker_id ORDER BY w.worker_id DESC");
while($row = $result->fetch_assoc()) { $workers[] = $row; }

$amenities = [];
$result = $conn->query("SELECT amenity_id, name, location, availability, available_from, available_to FROM amenities ORDER BY amenity_id DESC");
while($row = $result->fetch_assoc()) { $amenities[] = $row; }

$payments = [];
$result = $conn->query("SELECT p.payment_id, u.first_name, u.last_name, r.unit, p.amount, p.due_date, p.status FROM payments p JOIN users u ON p.resident_id = u.id JOIN residents r ON p.resident_id = r.resident_id ORDER BY p.payment_id DESC");
while($row = $result->fetch_assoc()) { $payments[] = $row; }

$bookings = [];
$result = $conn->query("SELECT b.booking_id, b.booking_date, b.booking_time, b.status, u.first_name, u.last_name, r.unit, a.name as amenity_name FROM bookings b JOIN users u ON b.resident_id = u.id JOIN residents r ON b.resident_id = r.resident_id JOIN amenities a ON b.amenity_id = a.amenity_id ORDER BY b.booking_date DESC");
while($row = $result->fetch_assoc()) { $bookings[] = $row; }

function fmtDate($d) { return $d ? date('M j, Y', strtotime($d)) : '—'; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: #f5f4f0; }
        header { background: white; padding: 16px 32px; border-bottom: 1px solid #e8e6e0; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-family: 'Playfair Display', serif; font-size: 1.3rem; }
        .sidebar { width: 200px; background: #f9f8f5; min-height: calc(100vh - 70px); float: left; padding: 24px 0; }
        .sidebar a { display: block; padding: 10px 20px; margin: 4px 8px; text-decoration: none; color: #333; border-radius: 8px; cursor: pointer; }
        .sidebar a.active { background: #dde8ff; color: #3b5bdb; }
        .content { margin-left: 220px; padding: 32px 36px; }
        .tab { display: none; }
        .tab.active { display: block; }
        h1 { font-family: 'Playfair Display', serif; font-size: 1.6rem; margin-bottom: 24px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 32px; }
        .stat-card { background: white; padding: 20px; border-radius: 14px; text-align: center; border: 1px solid #e8e6e0; }
        .stat-label { font-size: 0.75rem; color: #888; text-transform: uppercase; margin-bottom: 8px; }
        .stat-value { font-size: 1.5rem; font-weight: 600; }
        .toolbar { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .btn { background: #3b5bdb; color: white; border: none; padding: 8px 18px; border-radius: 10px; cursor: pointer; }
        .btn-ghost { background: white; color: #666; border: 1px solid #e8e6e0; }
        .btn-small { background: #3b5bdb; color: white; border: none; padding: 4px 10px; border-radius: 6px; cursor: pointer; font-size: 0.75rem; }
        table { width: 100%; background: white; border-radius: 12px; overflow: hidden; border-collapse: collapse; }
        th { text-align: left; padding: 14px 16px; background: #f9f8f5; font-weight: 500; border-bottom: 1px solid #e8e6e0; }
        td { padding: 14px 16px; border-bottom: 1px solid #eee; }
        .status-select { padding: 5px 10px; border-radius: 20px; border: none; cursor: pointer; }
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); justify-content: center; align-items: center; z-index: 1000; }
        .modal-overlay.open { display: flex; }
        .modal { background: white; width: 500px; padding: 28px; border-radius: 20px; }
        .modal-header { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .modal-close { background: none; border: none; font-size: 1.5rem; cursor: pointer; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 0.8rem; font-weight: 500; color: #666; }
        .form-group input, .form-group select { width: 100%; padding: 10px 14px; border: 1px solid #e8e6e0; border-radius: 10px; }
        .form-row { display: flex; gap: 12px; }
        .php-banner { position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 9999; padding: 14px 28px; border-radius: 10px; font-size: 0.9rem; font-weight: 500; max-width: 520px; text-align: center; }
        .php-banner.error { background: #fff0f0; color: #c0392b; }
        .php-banner.success { background: #f0fff6; color: #1a6b3c; }
        .logout-btn { color: #c0392b; text-decoration: none; }
    </style>
</head>
<body>
<header>
    <div class="logo"><b>Unit</b><i>Sync</i></div>
    <div>Admin — <?php echo htmlspecialchars($admin_name); ?></div>
    <a href="admin.php?logout=1" class="logout-btn">Logout</a>
</header>

<div class="sidebar">
    <a onclick="switchTab('dashboard')" class="active" id="nav-dashboard">Dashboard</a>
    <a onclick="switchTab('residents')" id="nav-residents">Residents</a>
    <a onclick="switchTab('workers')" id="nav-workers">Workers</a>
    <a onclick="switchTab('amenities')" id="nav-amenities">Amenities</a>
    <a onclick="switchTab('payments')" id="nav-payments">Payments</a>
    <a onclick="switchTab('bookings')" id="nav-bookings">Bookings</a>
</div>

<div class="content">
    <div id="tab-dashboard" class="tab active">
        <h1>Dashboard</h1>
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-label">Residents</div><div class="stat-value"><?= count($residents) ?></div></div>
            <div class="stat-card"><div class="stat-label">Workers</div><div class="stat-value"><?= count($workers) ?></div></div>
            <div class="stat-card"><div class="stat-label">Amenities</div><div class="stat-value"><?= count($amenities) ?></div></div>
            <div class="stat-card"><div class="stat-label">Bookings</div><div class="stat-value"><?= count($bookings) ?></div></div>
        </div>
    </div>

    <div id="tab-residents" class="tab">
        <div class="toolbar"><h1>Residents</h1><button class="btn" onclick="openModal('modal-resident')">+ Add Resident</button></div>
        <table><thead><tr><th>Name</th><th>Unit</th><th>Move-in</th><th>Email</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($residents as $r): ?>
            <tr><td><?= $r['first_name'] . ' ' . $r['last_name'] ?></td><td><?= $r['unit'] ?></td><td><?= fmtDate($r['move_in_date']) ?></td><td><?= $r['email'] ?></td><td><select class="status-select" onchange="updateStatus(this,'resident',<?= $r['id'] ?>)"><option value="active" <?= $r['status']=='active'?'selected':'' ?>>Active</option><option value="inactive" <?= $r['status']=='inactive'?'selected':'' ?>>Inactive</option><option value="pending" <?= $r['status']=='pending'?'selected':'' ?>>Pending</option></select></td></tr>
        <?php endforeach; ?></tbody>
    </table>
    </div>

    <div id="tab-workers" class="tab">
        <div class="toolbar"><h1>Workers</h1><button class="btn" onclick="openModal('modal-worker')">+ Add Worker</button></div>
        <td><thead><tr><th>Name</th><th>Field</th><th>Phone</th><th>Shift</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($workers as $w): ?>
            <tr><td><?= $w['first_name'] . ' ' . $w['last_name'] ?></td><td><?= $w['field'] ?></td><td><?= $w['phone'] ?></td><td><?= $w['shift'] ?></td><td><select class="status-select" onchange="updateStatus(this,'worker',<?= $w['id'] ?>)"><option value="Available" <?= $w['availability']=='Available'?'selected':'' ?>>Available</option><option value="Booked" <?= $w['availability']=='Booked'?'selected':'' ?>>Booked</option></select></td></tr>
        <?php endforeach; ?></tbody>
    </table>
    </div>

    <div id="tab-amenities" class="tab">
        <div class="toolbar"><h1>Amenities</h1><button class="btn" onclick="openModal('modal-amenity')">+ Add Amenity</button></div>
        <table><thead><tr><th>Name</th><th>Location</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($amenities as $a): ?>
            <tr><td><?= $a['name'] ?></td><td><?= $a['location'] ?></td><td><select class="status-select" onchange="updateStatus(this,'amenity',<?= $a['amenity_id'] ?>)"><option value="open" <?= $a['availability']=='open'?'selected':'' ?>>Open</option><option value="closed" <?= $a['availability']=='closed'?'selected':'' ?>>Closed</option><option value="maintenance" <?= $a['availability']=='maintenance'?'selected':'' ?>>Maintenance</option></select></td></tr>
        <?php endforeach; ?></tbody>
    </table>
    </div>

    <div id="tab-payments" class="tab">
        <div class="toolbar"><h1>Payments</h1><button class="btn" onclick="openModal('modal-payment')">+ Add Payment</button></div>
        <table><thead><tr><th>Resident</th><th>Unit</th><th>Amount</th><th>Due Date</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($payments as $p): ?>
            <tr><td><?= $p['first_name'] . ' ' . $p['last_name'] ?></td><td><?= $p['unit'] ?></td><td><?= number_format($p['amount'], 0) ?> EGP</td><td><?= fmtDate($p['due_date']) ?></td><td><select class="status-select" onchange="updateStatus(this,'payment',<?= $p['payment_id'] ?>)"><option value="paid" <?= $p['status']=='paid'?'selected':'' ?>>Paid</option><option value="pending" <?= $p['status']=='pending'?'selected':'' ?>>Pending</option><option value="overdue" <?= $p['status']=='overdue'?'selected':'' ?>>Overdue</option></select></td></tr>
        <?php endforeach; ?></tbody>
    </table>
    </div>

    <div id="tab-bookings" class="tab">
        <div class="toolbar"><h1>Bookings</h1></div>
        <table><thead><tr><th>Resident</th><th>Unit</th><th>Amenity</th><th>Date</th><th>Time</th><th>Status</th><th>Action</th></tr></thead>
        <tbody><?php foreach ($bookings as $b): ?>
            <tr><td><?= $b['first_name'] . ' ' . $b['last_name'] ?></td><td><?= $b['unit'] ?></td><td><?= $b['amenity_name'] ?></td><td><?= $b['booking_date'] ?></td><td><?= $b['booking_time'] ?></td><td><select class="status-select" onchange="updateBookingStatus(this, <?= $b['booking_id'] ?>)"><option value="pending" <?= $b['status']=='pending'?'selected':'' ?>>Pending</option><option value="confirmed" <?= $b['status']=='confirmed'?'selected':'' ?>>Confirmed</option><option value="cancelled" <?= $b['status']=='cancelled'?'selected':'' ?>>Cancelled</option><option value="completed" <?= $b['status']=='completed'?'selected':'' ?>>Completed</option></select></td>
            <td><?php if ($b['status'] == 'pending'): ?><button class="btn-small" onclick="confirmBooking(<?= $b['booking_id'] ?>)">Confirm</button><?php elseif ($b['status'] == 'confirmed'): ?><button class="btn-small" onclick="completeBooking(<?= $b['booking_id'] ?>)">Complete</button><?php endif; ?></td></tr>
        <?php endforeach; ?></tbody>
    </table>
    </div>
</div>

<!-- MODALS -->
<div id="modal-resident" class="modal-overlay"><div class="modal"><div class="modal-header"><h2>Add Resident</h2><button class="modal-close" onclick="closeModal('modal-resident')">&times;</button></div>
<div class="form-row"><div class="form-group"><label>First Name</label><input type="text" id="r-fname"></div><div class="form-group"><label>Last Name</label><input type="text" id="r-lname"></div></div>
<div class="form-row"><div class="form-group"><label>Unit</label><input type="text" id="r-unit"></div><div class="form-group"><label>Move-in Date</label><input type="date" id="r-date"></div></div>
<div class="form-group"><label>Email</label><input type="email" id="r-email"></div><div class="form-group"><label>Phone</label><input type="tel" id="r-phone"></div>
<div class="form-group"><label>Status</label><select id="r-status">
    <option value="Owner">Owner</option>
    <option value="Renter">Renter</option>
    <option value="Renting">Renting</option>
</select></div>
<div class="modal-footer"><button class="btn-ghost" onclick="closeModal('modal-resident')">Cancel</button><button class="btn" onclick="addResident()">Add Resident</button></div></div></div>

<div id="modal-worker" class="modal-overlay"><div class="modal"><div class="modal-header"><h2>Add Worker</h2><button class="modal-close" onclick="closeModal('modal-worker')">&times;</button></div>
<div class="form-row"><div class="form-group"><label>First Name</label><input type="text" id="w-fname"></div><div class="form-group"><label>Last Name</label><input type="text" id="w-lname"></div></div>
<div class="form-row"><div class="form-group"><label>Field</label><select id="w-field"><option>Security</option><option>Receptionist</option><option>Maintenance</option><option>Cleaner</option><option>Electrician</option></select></div><div class="form-group"><label>Shift</label><select id="w-shift"><option>Morning</option><option>Day</option><option>Night</option><option>On Call</option></select></div></div>
<div class="form-group"><label>Phone</label><input type="tel" id="w-phone"></div><div class="form-group"><label>Status</label><select id="w-status"><option value="Available">Available</option><option value="Booked">Booked</option></select></div>
<div class="modal-footer"><button class="btn-ghost" onclick="closeModal('modal-worker')">Cancel</button><button class="btn" onclick="addWorker()">Add Worker</button></div></div></div>

<div id="modal-amenity" class="modal-overlay"><div class="modal"><div class="modal-header"><h2>Add Amenity</h2><button class="modal-close" onclick="closeModal('modal-amenity')">&times;</button></div>
<div class="form-group"><label>Name</label><input type="text" id="a-name"></div><div class="form-group"><label>Location</label><input type="text" id="a-location"></div>
<div class="form-group"><label>Status</label><select id="a-status"><option value="open">Open</option><option value="closed">Closed</option><option value="maintenance">Maintenance</option></select></div>
<div class="modal-footer"><button class="btn-ghost" onclick="closeModal('modal-amenity')">Cancel</button><button class="btn" onclick="addAmenity()">Add Amenity</button></div></div></div>

<div id="modal-payment" class="modal-overlay"><div class="modal"><div class="modal-header"><h2>Add Payment</h2><button class="modal-close" onclick="closeModal('modal-payment')">&times;</button></div>
<div class="form-row"><div class="form-group"><label>Resident Name</label><input type="text" id="p-name"></div><div class="form-group"><label>Unit</label><input type="text" id="p-unit"></div></div>
<div class="form-row"><div class="form-group"><label>Amount</label><input type="number" id="p-amount" step="1"></div><div class="form-group"><label>Due Date</label><input type="date" id="p-date"></div></div>
<div class="form-group"><label>Status</label><select id="p-status"><option value="paid">Paid</option><option value="pending">Pending</option><option value="overdue">Overdue</option></select></div>
<div class="modal-footer"><button class="btn-ghost" onclick="closeModal('modal-payment')">Cancel</button><button class="btn" onclick="addPayment()">Add Payment</button></div></div></div>

<script>
function switchTab(tab) {
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    document.querySelectorAll('.sidebar a').forEach(a => a.classList.remove('active'));
    document.getElementById('nav-' + tab).classList.add('active');
}
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
function showBanner(msg, type) { let d=document.createElement('div'); d.className='php-banner '+type; d.innerHTML=msg; document.body.appendChild(d); setTimeout(()=>d.remove(),3000); }
function updateStatus(sel,type,id){ fetch(window.location.href,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`action=update_status&type=${type}&id=${id}&status=${encodeURIComponent(sel.value)}`}).then(()=>showBanner('Status updated','success')); }
function addResident(){ let p=new URLSearchParams({action:'add_resident'}); ['r-fname','r-lname','r-unit','r-date','r-email','r-phone','r-status'].forEach(f=>p.set(f,document.getElementById(f).value)); fetch(window.location.href,{method:'POST',body:p}).then(r=>r.json()).then(d=>{showBanner(d.msg,d.ok?'success':'error'); if(d.ok)setTimeout(()=>location.reload(),1000);}); }
function addWorker(){ let p=new URLSearchParams({action:'add_worker'}); ['w-fname','w-lname','w-field','w-shift','w-phone','w-status'].forEach(f=>p.set(f,document.getElementById(f).value)); fetch(window.location.href,{method:'POST',body:p}).then(r=>r.json()).then(d=>{showBanner(d.msg,d.ok?'success':'error'); if(d.ok)setTimeout(()=>location.reload(),1000);}); }
function addAmenity(){ let p=new URLSearchParams({action:'add_amenity'}); ['a-name','a-location','a-status'].forEach(f=>p.set(f,document.getElementById(f).value)); fetch(window.location.href,{method:'POST',body:p}).then(r=>r.json()).then(d=>{showBanner(d.msg,d.ok?'success':'error'); if(d.ok)setTimeout(()=>location.reload(),1000);}); }
function addPayment(){ let p=new URLSearchParams({action:'add_payment'}); ['p-name','p-unit','p-amount','p-date','p-status'].forEach(f=>p.set(f,document.getElementById(f).value)); fetch(window.location.href,{method:'POST',body:p}).then(r=>r.json()).then(d=>{showBanner(d.msg,d.ok?'success':'error'); if(d.ok)setTimeout(()=>location.reload(),1000);}); }
function updateBookingStatus(sel,id){ fetch(window.location.href,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`action=update_booking_status&id=${id}&status=${encodeURIComponent(sel.value)}`}).then(()=>location.reload()); }
function confirmBooking(id){ fetch(window.location.href,{method:'POST',body:`action=update_booking_status&id=${id}&status=confirmed`}).then(()=>location.reload()); }
function completeBooking(id){ fetch(window.location.href,{method:'POST',body:`action=update_booking_status&id=${id}&status=completed`}).then(()=>location.reload()); }
document.querySelectorAll('.modal-overlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o)o.classList.remove('open');}));
</script>
</body>
</html>