<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$resident_id = $_SESSION['user_id'];

// Get resident info
$resident_query = $conn->prepare("SELECT u.first_name, u.last_name, r.unit FROM users u JOIN residents r ON u.id = r.resident_id WHERE u.id = ?");
$resident_query->bind_param("i", $resident_id);
$resident_query->execute();
$resident_result = $resident_query->get_result();
$resident = $resident_result->fetch_assoc();

$pay_status = "";
$pay_errors = [];

// Handle payment confirmation
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm_payment'])) {
    $payment_id = $_POST['payment_id'];
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $card = trim($_POST['card']);
    $method = $_POST['pay_method'];

    if (empty($fname) || empty($lname)) {
        $pay_errors[] = "First and last name are required";
    }
    
    if ($method == "card" && strlen($card) != 16) {
        $pay_errors[] = "Card number must be 16 digits";
    }

    if (empty($pay_errors)) {  
        $update_sql = "UPDATE payments SET status = 'paid' WHERE payment_id = ? AND resident_id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ii", $payment_id, $resident_id);
        
        if ($stmt->execute()) {
            $pay_status = "Payment successful!";
        } else {
            $pay_errors[] = "Error updating payment: " . $conn->error;
        }
    }
}

// Get pending payments for this resident
$sql = "SELECT * FROM payments WHERE resident_id = ? AND status != 'paid' ORDER BY due_date ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$result = $stmt->get_result();
$debts = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Payments - UnitSync</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: #f5f4f0; }
        header { background: white; padding: 16px 32px; border-bottom: 1px solid #e8e6e0; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-family: 'Playfair Display', serif; font-size: 1.3rem; }
        .sidebar { width: 200px; background: #f9f8f5; min-height: calc(100vh - 70px); float: left; padding: 24px 0; }
        .sidebar a { display: block; padding: 10px 20px; margin: 4px 8px; text-decoration: none; color: #333; border-radius: 8px; }
        .sidebar a.active { background: #dde8ff; color: #3b5bdb; }
        .content { margin-left: 220px; padding: 32px 36px; }
        h1 { font-family: 'Playfair Display', serif; font-size: 1.6rem; margin-bottom: 24px; }
        .toolbar { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .btn { background: #3b5bdb; color: white; border: none; padding: 8px 18px; border-radius: 10px; cursor: pointer; }
        .btn-ghost { background: white; color: #666; border: 1px solid #e8e6e0; }
        table { width: 100%; background: white; border-radius: 12px; overflow: hidden; border-collapse: collapse; }
        th { text-align: left; padding: 14px 16px; background: #f9f8f5; font-weight: 500; border-bottom: 1px solid #e8e6e0; }
        td { padding: 14px 16px; border-bottom: 1px solid #eee; }
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); z-index: 1000; justify-content: center; align-items: center; }
        .modal-overlay.open { display: flex; }
        .modal { background: white; width: 500px; padding: 28px; border-radius: 20px; }
        .modal-header { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .modal-close { background: none; border: none; font-size: 1.5rem; cursor: pointer; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 0.8rem; font-weight: 500; color: #666; }
        .form-group input { width: 100%; padding: 10px 14px; border: 1px solid #e8e6e0; border-radius: 10px; font-family: inherit; }
        .form-row { display: flex; gap: 12px; }
        .form-row .form-group { flex: 1; }
        .modal-footer { display: flex; gap: 12px; justify-content: flex-end; margin-top: 20px; }
        .error { color: #c0392b; padding: 10px; background: #fde8e8; border-radius: 8px; margin-bottom: 15px; }
        .success { color: #2e7d32; padding: 10px; background: #e6f4ea; border-radius: 8px; margin-bottom: 15px; }
        .logout-btn { color: #c0392b; text-decoration: none; }
        .resident-info { background: white; padding: 15px 20px; border-radius: 12px; margin-bottom: 25px; border: 1px solid #e8e6e0; }
        .amount { font-weight: 600; color: #c0392b; }
    </style>
</head>
<body>
<header>
    <div class="logo"><b>Unit</b><i>Sync</i></div>
    <div>Resident Portal — <?php echo htmlspecialchars($resident['first_name'] ?? 'Resident'); ?></div>
    <a href="logout.php" class="logout-btn">Logout</a>
</header>

<div class="sidebar">
    <a href="resident.php">My Profile</a>
    <a href="booking.php">Book Amenities</a>
    <a href="payments.php" class="active">My Payments</a>
</div>

<div class="content">
    <div class="toolbar">
        <h1>My Payments</h1>
    </div>

    <div class="resident-info">
        <strong><?php echo htmlspecialchars($resident['first_name'] . ' ' . $resident['last_name']); ?></strong> | 
        Unit: <?php echo htmlspecialchars($resident['unit'] ?? 'N/A'); ?>
    </div>

    <?php if (!empty($pay_errors)): ?>
        <div class="error"><?php echo implode('<br>', $pay_errors); ?></div>
    <?php endif; ?>
    
    <?php if ($pay_status): ?>
        <div class="success"><?php echo $pay_status; ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Payment ID</th>
                <th>Amount</th>
                <th>Due Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($debts)): ?>
                <tr><td colspan="5" style="text-align:center;">No pending payments! You are all caught up.</td><td></td><td></td><td></td></tr>
            <?php else: ?>
                <?php foreach ($debts as $debt): ?>
                <tr>
                    <td>#<?php echo $debt['payment_id']; ?></td>
                    <td><span class="amount"><?php echo number_format($debt['amount'], 2); ?></span></td>
                    <td><?php echo date('M j, Y', strtotime($debt['due_date'])); ?></td>
                    <td><span style="background:#fef3e2; color:#b7791f; padding:4px 12px; border-radius:20px; font-size:0.75rem;"><?php echo ucfirst($debt['status']); ?></span></td>
                    <td>
                        <button class="btn" style="padding: 5px 12px; font-size: 0.75rem;" 
                                onclick="openPayModal(<?php echo $debt['payment_id']; ?>, 'Payment #<?php echo $debt['payment_id']; ?> - <?php echo number_format($debt['amount'], 2); ?>')">
                            Pay Now
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Payment Modal -->
<div id="payModal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h2 id="modalTitle">Payment Details</h2>
            <button class="modal-close" onclick="toggleModal('payModal', false)">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="payment_id" id="payment_id">
            <div class="form-row">
                <div class="form-group"><label>First Name</label><input type="text" name="fname" required></div>
                <div class="form-group"><label>Last Name</label><input type="text" name="lname" required></div>
            </div>
            <div class="form-group"><label>Card Number</label><input type="text" name="card" maxlength="16" placeholder="16 digits"></div>
            <input type="hidden" name="pay_method" id="method_input" value="card">
            <div class="modal-footer">
                <button type="submit" name="confirm_payment" onclick="document.getElementById('method_input').value='cash'" class="btn-ghost">Pay Cash</button>
                <button type="submit" name="confirm_payment" onclick="document.getElementById('method_input').value='card'" class="btn">Pay Card</button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleModal(id, show) {
        document.getElementById(id).classList.toggle('open', show);
    }

    function openPayModal(id, title) {
        document.getElementById('payment_id').value = id;
        document.getElementById('modalTitle').innerHTML = "Pay: " + title;
        toggleModal('payModal', true);
    }
</script>
</body>
</html>