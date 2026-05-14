<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include "db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'worker') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_info = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
$worker_info = $conn->query("SELECT * FROM workers WHERE worker_id = $user_id")->fetch_assoc();

$first_name = $user_info['first_name'];
$last_name = $user_info['last_name'];
$name = $first_name . ' ' . $last_name;
$member_since = date('M Y', strtotime($user_info['created_at'] ?? 'now'));

// Get tasks
$tasks_result = $conn->query("SELECT * FROM tasks WHERE worker_id = $user_id AND status != 'done' ORDER BY date DESC");
$history_result = $conn->query("SELECT * FROM tasks WHERE worker_id = $user_id AND status = 'done' ORDER BY date DESC");

// Handle add task
if (isset($_POST['add_task'])) {
    $unit = $_POST['unit'];
    $issue = $_POST['issue'];
    $date = $_POST['date'];
    $stmt = $conn->prepare("INSERT INTO tasks (worker_id, unit, issue, date, status) VALUES (?, ?, ?, ?, 'pending')");
    $stmt->bind_param("isss", $user_id, $unit, $issue, $date);
    $stmt->execute();
    header("Location: worker.php?tab=mytasks");
    exit();
}

// Handle status update (changes status and moves to history if done)
if (isset($_GET['update_status'])) {
    $id = $_GET['update_status'];
    $status = $_GET['status'];
    $conn->query("UPDATE tasks SET status = '$status' WHERE id = $id AND worker_id = $user_id");
    header("Location: worker.php?tab=mytasks");
    exit();
}

// Handle update profile
if (isset($_POST['update_profile'])) {
    $field = $_POST['field'];
    $shift = $_POST['shift'];
    $specialization = $_POST['specialization'];
    $start_date = $_POST['start_date'];
    
    $update = $conn->prepare("UPDATE workers SET field = ?, shift = ?, specialization = ?, start_date = ? WHERE worker_id = ?");
    $update->bind_param("ssssi", $field, $shift, $specialization, $start_date, $user_id);
    $update->execute();
    
    header("Location: worker.php?tab=profile");
    exit();
}

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'profile';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Worker Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:ital,wght@0,400;1,400&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: #f5f4f0; }
        
        /* Header */
        .header { background: white; padding: 16px 32px; border-bottom: 1px solid #e8e6e0; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-family: 'Playfair Display', serif; font-size: 1.3rem; }
        .logout-btn { color: #c0392b; text-decoration: none; font-size: 0.85rem; }
        
        /* Sidebar */
        .sidebar { width: 200px; background: #f9f8f5; min-height: calc(100vh - 60px); float: left; padding: 24px 0; }
        .sidebar a { display: block; padding: 10px 20px; margin: 4px 8px; text-decoration: none; color: #1a1a1a; border-radius: 8px; font-size: 0.9rem; }
        .sidebar a.active { background: #dde8ff; color: #3b5bdb; font-weight: 500; }
        .sidebar a:hover { background: #e8e6e0; }
        
        /* Content */
        .content { margin-left: 220px; padding: 32px 36px; }
        .tab { display: none; }
        .tab.active { display: block; }
        
        /* Stats Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 32px; }
        .stat-card { background: white; padding: 20px; border-radius: 14px; border: 1px solid #e8e6e0; }
        .stat-label { font-size: 0.75rem; color: #888; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 8px; }
        .stat-value { font-size: 1.5rem; font-weight: 600; }
        
        /* Profile Card */
        .profile-card { background: white; border-radius: 14px; border: 1px solid #e8e6e0; padding: 24px; }
        .profile-row { display: flex; padding: 12px 0; border-bottom: 1px solid #eee; }
        .profile-label { width: 140px; font-weight: 500; color: #666; }
        .profile-value { flex: 1; color: #1a1a1a; }
        .edit-btn { margin-top: 20px; width: 100%; background: #3b5bdb; color: white; border: none; padding: 10px; border-radius: 10px; cursor: pointer; font-weight: 500; }
        
        /* Table */
        .toolbar { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .search-box { padding: 8px 16px; border: 1px solid #e8e6e0; border-radius: 10px; width: 260px; background: white; font-family: 'DM Sans', sans-serif; }
        table { width: 100%; background: white; border-radius: 12px; overflow: hidden; border-collapse: collapse; }
        th { text-align: left; padding: 14px 16px; background: #f9f8f5; font-weight: 500; font-size: 0.8rem; color: #666; border-bottom: 1px solid #e8e6e0; }
        td { padding: 14px 16px; border-bottom: 1px solid #eee; }
        
        /* Buttons */
        .btn { background: #3b5bdb; color: white; border: none; padding: 8px 18px; border-radius: 10px; cursor: pointer; font-weight: 500; font-family: 'DM Sans', sans-serif; }
        .btn-cancel { background: white; color: #666; border: 1px solid #e8e6e0; }
        
        /* Status Dropdown */
        .status-select {
            padding: 5px 10px;
            border-radius: 20px;
            border: none;
            cursor: pointer;
            font-size: 0.75rem;
            font-weight: 500;
            font-family: 'DM Sans', sans-serif;
        }
        .status-pending { background: #fef3e2; color: #c0392b; }
        .status-in_progress { background: #e6f4ea; color: #b7791f; }
        .status-done { background: #efefef; color: #2e7d32; }
        
        /* Modal */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); z-index: 1000; }
        .modal-content { background: white; width: 450px; margin: 80px auto; padding: 28px; border-radius: 20px; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 500; font-size: 0.8rem; color: #666; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 14px; border: 1px solid #e8e6e0; border-radius: 10px; font-family: 'DM Sans', sans-serif; }
        .modal-buttons { display: flex; gap: 12px; margin-top: 24px; }
        .modal-buttons button { flex: 1; }
        
        h1 { font-family: 'Playfair Display', serif; font-size: 1.6rem; margin-bottom: 24px; font-weight: 500; }
        h3 { font-family: 'Playfair Display', serif; font-size: 1.2rem; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo"><b>Unit</b><i>Sync</i></div>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
    
    <div class="sidebar">
        <a href="?tab=profile" class="<?php echo $active_tab == 'profile' ? 'active' : ''; ?>">Profile</a>
        <a href="?tab=mytasks" class="<?php echo $active_tab == 'mytasks' ? 'active' : ''; ?>">My Tasks</a>
        <a href="?tab=history" class="<?php echo $active_tab == 'history' ? 'active' : ''; ?>">History</a>
    </div>
    
    <div class="content">
        <!-- Profile Tab -->
        <div id="profile" class="tab <?php echo $active_tab == 'profile' ? 'active' : ''; ?>">
            <h1>Welcome, <?php echo $first_name; ?>!</h1>
            
            <div class="stats-grid">
                <div class="stat-card"><div class="stat-label">FIELD</div><div class="stat-value"><?php echo $worker_info['field'] ?? '—'; ?></div></div>
                <div class="stat-card"><div class="stat-label">RATING</div><div class="stat-value"><?php echo $worker_info['rating'] ?? '5.0'; ?> ⭐</div></div>
                <div class="stat-card"><div class="stat-label">AVAILABILITY</div><div class="stat-value"><?php echo $worker_info['availability'] ?? 'Available'; ?></div></div>
                <div class="stat-card"><div class="stat-label">MEMBER SINCE</div><div class="stat-value"><?php echo $member_since; ?></div></div>
            </div>
            
            <div class="profile-card">
                <div class="profile-row"><div class="profile-label">Full Name</div><div class="profile-value"><?php echo $name; ?></div></div>
                <div class="profile-row"><div class="profile-label">Email</div><div class="profile-value"><?php echo $user_info['email']; ?></div></div>
                <div class="profile-row"><div class="profile-label">Phone</div><div class="profile-value"><?php echo $user_info['phone']; ?></div></div>
                <div class="profile-row"><div class="profile-label">Field</div><div class="profile-value"><?php echo $worker_info['field'] ?? 'Not set'; ?></div></div>
                <div class="profile-row"><div class="profile-label">Shift</div><div class="profile-value"><?php echo $worker_info['shift'] ?? 'Not set'; ?></div></div>
                <div class="profile-row"><div class="profile-label">Specialization</div><div class="profile-value"><?php echo $worker_info['specialization'] ?? 'Not specified'; ?></div></div>
                <div class="profile-row"><div class="profile-label">Start Date</div><div class="profile-value"><?php echo $worker_info['start_date'] ?? 'Not set'; ?></div></div>
                <button class="edit-btn" onclick="document.getElementById('editProfileModal').style.display='block'">Edit Profile</button>
            </div>
        </div>
        
        <!-- My Tasks Tab -->
        <div id="mytasks" class="tab <?php echo $active_tab == 'mytasks' ? 'active' : ''; ?>">
            <div class="toolbar">
                <input type="text" id="searchInput" class="search-box" placeholder="Search tasks...">
                <button class="btn" onclick="document.getElementById('taskModal').style.display='block'">+ New Task</button>
            </div>
            
            <table>
                <thead>
                    <tr><th>Unit</th><th>Issue</th><th>Scheduled Date</th><th>Status</th><th></th></tr>
                </thead>
                <tbody id="tasksTable">
                    <?php while($task = $tasks_result->fetch_assoc()): ?>
                    <tr id="task-<?php echo $task['id']; ?>">
                        <td><?php echo htmlspecialchars($task['unit']); ?></td>
                        <td><?php echo htmlspecialchars($task['issue']); ?></td>
                        <td><?php echo $task['date']; ?></td>
                        <td>
                            <form method="GET" style="display:inline;">
                                <input type="hidden" name="update_status" value="<?php echo $task['id']; ?>">
                                <input type="hidden" name="tab" value="mytasks">
                                <select name="status" onchange="this.form.submit()" class="status-select status-<?php echo $task['status']; ?>">
                                    <option value="pending" <?php echo $task['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="in_progress" <?php echo $task['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="done" <?php echo $task['status'] == 'done' ? 'selected' : ''; ?>>Done</option>
                                </select>
                            </form>
                        </td>
                        <td></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- History Tab -->
        <div id="history" class="tab <?php echo $active_tab == 'history' ? 'active' : ''; ?>">
            <h1>History</h1>
            <table>
                <thead>
                    <tr><th>Unit</th><th>Issue</th><th>Scheduled Date</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php while($task = $history_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($task['unit']); ?></td>
                        <td><?php echo htmlspecialchars($task['issue']); ?></td>
                        <td><?php echo $task['date']; ?></td>
                        <td><span class="status-select status-done">Done</span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add Task Modal -->
    <div id="taskModal" class="modal">
        <div class="modal-content">
            <h3>Add New Task</h3>
            <form method="POST">
                <div class="form-group"><label>Unit</label><input type="text" name="unit" placeholder="e.g. Unit 204" required></div>
                <div class="form-group"><label>Issue</label><input type="text" name="issue" placeholder="Describe the issue" required></div>
                <div class="form-group"><label>Scheduled Date</label><input type="date" name="date" required></div>
                <div class="modal-buttons">
                    <button type="submit" name="add_task" class="btn">Add Task</button>
                    <button type="button" class="btn btn-cancel" onclick="document.getElementById('taskModal').style.display='none'">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Profile Modal -->
    <div id="editProfileModal" class="modal">
        <div class="modal-content">
            <h3>Edit Profile</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Field of Work</label>
                    <select name="field">
                        <option value="Security" <?php echo ($worker_info['field'] ?? '') == 'Security' ? 'selected' : ''; ?>>Security</option>
                        <option value="Receptionist" <?php echo ($worker_info['field'] ?? '') == 'Receptionist' ? 'selected' : ''; ?>>Receptionist</option>
                        <option value="Maintenance" <?php echo ($worker_info['field'] ?? '') == 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                        <option value="Cleaner" <?php echo ($worker_info['field'] ?? '') == 'Cleaner' ? 'selected' : ''; ?>>Cleaner</option>
                        <option value="Electrician" <?php echo ($worker_info['field'] ?? '') == 'Electrician' ? 'selected' : ''; ?>>Electrician</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Shift</label>
                    <select name="shift">
                        <option value="Morning" <?php echo ($worker_info['shift'] ?? '') == 'Morning' ? 'selected' : ''; ?>>Morning</option>
                        <option value="Day" <?php echo ($worker_info['shift'] ?? '') == 'Day' ? 'selected' : ''; ?>>Day</option>
                        <option value="Night" <?php echo ($worker_info['shift'] ?? '') == 'Night' ? 'selected' : ''; ?>>Night</option>
                        <option value="On Call" <?php echo ($worker_info['shift'] ?? '') == 'On Call' ? 'selected' : ''; ?>>On Call</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $worker_info['start_date'] ?? ''; ?>">
                </div>
                <div class="form-group">
                    <label>Specialization</label>
                    <textarea name="specialization" rows="3" placeholder="Describe your skills..."><?php echo htmlspecialchars($worker_info['specialization'] ?? ''); ?></textarea>
                </div>
                <div class="modal-buttons">
                    <button type="submit" name="update_profile" class="btn">Save Changes</button>
                    <button type="button" class="btn btn-cancel" onclick="document.getElementById('editProfileModal').style.display='none'">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Tab navigation
        document.querySelectorAll('.sidebar a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const tabId = this.getAttribute('href').split('=')[1];
                document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
                document.getElementById(tabId).classList.add('active');
                document.querySelectorAll('.sidebar a').forEach(a => a.classList.remove('active'));
                this.classList.add('active');
                window.history.pushState({}, '', '?tab=' + tabId);
            });
        });
        
        // Search tasks
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                const search = this.value.toLowerCase();
                document.querySelectorAll('#tasksTable tr').forEach(row => {
                    row.style.display = row.innerText.toLowerCase().includes(search) ? '' : 'none';
                });
            });
        }
        
        // Close modals when clicking outside
        window.onclick = function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>