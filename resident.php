<?php
session_start();
require_once 'db.php';

// Check if user is logged in and is a resident
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'resident') {
    header("Location: login.php");
    exit();
}

$resident_id = $_SESSION['user_id'];

// Get resident info from both tables
$sql = "SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.created_at,
        r.unit, r.move_in_date, r.status 
        FROM users u 
        JOIN residents r ON u.id = r.resident_id 
        WHERE u.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    die("Resident not found in database.");
}

$member_since = date('M Y', strtotime($user['created_at'] ?? 'now'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resident Dashboard - UnitSync</title>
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
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 32px; }
        .stat-card { background: white; padding: 20px; border-radius: 14px; border: 1px solid #e8e6e0; }
        .stat-label { font-size: 0.75rem; color: #888; text-transform: uppercase; margin-bottom: 8px; }
        .stat-value { font-size: 1.2rem; font-weight: 600; }
        .profile-card { background: white; padding: 24px; border-radius: 14px; border: 1px solid #e8e6e0; margin-top: 20px; }
        .profile-row { display: flex; padding: 12px 0; border-bottom: 1px solid #eee; }
        .profile-label { width: 140px; font-weight: 500; color: #666; }
        .profile-value { flex: 1; }
        .logout-btn { color: #c0392b; text-decoration: none; }
    </style>
</head>
<body>
<header>
    <div class="logo"><b>Unit</b><i>Sync</i></div>
    <div>Resident Portal — <?php echo htmlspecialchars($user['first_name']); ?></div>
    <a href="logout.php" class="logout-btn">Logout</a>
</header>

<div class="sidebar">
    <a href="resident.php" class="active">My Profile</a>
    <a href="booking.php">Book Amenities</a>
    <a href="payments.php">My Payments</a>
</div>

<div class="content">
    <h1>My Profile</h1>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Full Name</div>
            <div class="stat-value"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Unit Number</div>
            <div class="stat-value"><?php echo htmlspecialchars($user['unit'] ?? 'Not assigned'); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Member Since</div>
            <div class="stat-value"><?php echo $member_since; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Status</div>
            <div class="stat-value" style="color: #2e7d32;"><?php echo htmlspecialchars($user['status'] ?? 'Active'); ?></div>
        </div>
    </div>

    <div class="profile-card">
        <div class="profile-row">
            <div class="profile-label">Email</div>
            <div class="profile-value"><?php echo htmlspecialchars($user['email']); ?></div>
        </div>
        <div class="profile-row">
            <div class="profile-label">Phone</div>
            <div class="profile-value"><?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?></div>
        </div>
        <div class="profile-row">
            <div class="profile-label">Move-in Date</div>
            <div class="profile-value"><?php echo $user['move_in_date'] ? date('M j, Y', strtotime($user['move_in_date'])) : 'Not set'; ?></div>
        </div>
    </div>
</div>
</body>
</html>