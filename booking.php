<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$resident_id = $_SESSION['user_id'];

$resident_query = $conn->prepare("SELECT u.first_name, u.last_name, r.unit FROM users u JOIN residents r ON u.id = r.resident_id WHERE u.id = ?");
$resident_query->bind_param("i", $resident_id);
$resident_query->execute();
$resident_result = $resident_query->get_result();
$resident = $resident_result->fetch_assoc();

$errors = [];
$success_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_booking'])) {
    $amenity_id = $_POST['amenity_id'];
    $booking_date = $_POST['date'];
    $booking_time = $_POST['time'];
    // Try different status values to see what works
    $status = 'confirmed'; // Try 'confirmed', 'cancelled', or 'completed'

    if (empty($booking_date)) { 
        $errors[] = "Please select a date"; 
    }
    if (empty($booking_time)) { 
        $errors[] = "Please select a time"; 
    }
    if (empty($amenity_id)) { 
        $errors[] = "Please select an amenity"; 
    }

    if (empty($errors)) {
        // Debug: print the query
        echo "Attempting to insert: resident_id=$resident_id, amenity_id=$amenity_id, date=$booking_date, time=$booking_time, status=$status<br>";
        
        $stmt = $conn->prepare("INSERT INTO bookings (resident_id, amenity_id, booking_date, booking_time, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisss", $resident_id, $amenity_id, $booking_date, $booking_time, $status);
        
        if ($stmt->execute()) {
            $success_msg = "Amenity booked successfully!";
            header("Location: booking.php?success=1");
            exit();
        } else {
            $errors[] = "Database error: " . $stmt->error;
        }
    }
}

if (isset($_GET['success'])) {
    $success_msg = "Amenity booked successfully!";
}

$bookings = [];
$bookings_query = $conn->prepare("
    SELECT b.*, a.name as amenity_name 
    FROM bookings b 
    LEFT JOIN amenities a ON b.amenity_id = a.amenity_id 
    WHERE b.resident_id = ? 
    ORDER BY b.booking_date DESC
");
$bookings_query->bind_param("i", $resident_id);
$bookings_query->execute();
$bookings_result = $bookings_query->get_result();
while($row = $bookings_result->fetch_assoc()) {
    $bookings[] = $row;
}

$amenities = [];
$amenities_result = $conn->query("SELECT amenity_id, name FROM amenities WHERE availability = 'open' ORDER BY name");
if ($amenities_result) {
    while($row = $amenities_result->fetch_assoc()) {
        $amenities[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book Amenities</title>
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
        th { padding: 14px 16px; background: #f9f8f5; text-align: left; }
        td { padding: 14px 16px; border-bottom: 1px solid #eee; }
        .status-confirmed { background: #e6f4ea; color: #2e7d32; padding: 4px 12px; border-radius: 20px; display: inline-block; }
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); justify-content: center; align-items: center; }
        .modal-overlay.open { display: flex; }
        .modal { background: white; width: 500px; padding: 28px; border-radius: 20px; }
        .modal-header { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .modal-close { background: none; border: none; font-size: 1.5rem; cursor: pointer; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 500; color: #666; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; }
        .form-row { display: flex; gap: 12px; }
        .error { color: #c0392b; padding: 10px; background: #fde8e8; border-radius: 8px; margin-bottom: 15px; }
        .success { color: #2e7d32; padding: 10px; background: #e6f4ea; border-radius: 8px; margin-bottom: 15px; }
    </style>
</head>
<body>
<header>
    <div class="logo"><b>Unit</b><i>Sync</i></div>
    <div>Resident — <?php echo htmlspecialchars($resident['first_name'] ?? 'Resident'); ?></div>
    <a href="logout.php" style="color:#c0392b;">Logout</a>
</header>

<div class="sidebar">
    <a href="resident.php">My Profile</a>
    <a href="booking.php" class="active">Book Amenities</a>
    <a href="payments.php">My Payments</a>
</div>

<div class="content">
    <h1>Book Amenities</h1>

    <?php if (!empty($errors)): ?>
        <div class="error"><?php echo implode('<br>', $errors); ?></div>
    <?php endif; ?>
    
    <?php if ($success_msg): ?>
        <div class="success"><?php echo $success_msg; ?></div>
    <?php endif; ?>

    <div class="toolbar">
        <button class="btn" onclick="toggleModal('bookingModal', true)">+ Book Now</button>
    </div>

    <table>
        <thead><tr><th>Amenity</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
        <tbody>
            <?php foreach ($bookings as $b): ?>
            <tr>
                <td><?php echo htmlspecialchars($b['amenity_name'] ?? 'Amenity'); ?></td>
                <td><?php echo $b['booking_date']; ?></td>
                <td><?php echo $b['booking_time']; ?></td>
                <td><span class="status-confirmed"><?php echo ucfirst($b['status']); ?></span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div id="bookingModal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header"><h2>New Booking</h2><button class="modal-close" onclick="toggleModal('bookingModal', false)">&times;</button></div>
        <form method="POST">
            <div class="form-group">
                <label>Amenity</label>
                <select name="amenity_id" required>
                    <?php foreach ($amenities as $a): ?>
                        <option value="<?= $a['amenity_id'] ?>"><?= htmlspecialchars($a['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Date</label><input type="date" name="date" required></div>
                <div class="form-group"><label>Time</label><input type="time" name="time" required></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ghost" onclick="toggleModal('bookingModal', false)">Cancel</button>
                <button type="submit" name="save_booking" class="btn">Confirm Booking</button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleModal(id, show) {
        document.getElementById(id).classList.toggle('open', show);
    }
</script>
</body>
</html.