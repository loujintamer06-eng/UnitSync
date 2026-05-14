<?php
session_start();
include "db.php";

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $username   = trim($_POST['Username']);
    $email      = trim($_POST['email']);
    $phone      = trim($_POST['phone']);
    $pass       = $_POST['password'];
    $role       = $_POST['role'];

    // Role-specific fields
    $move_in_date    = $_POST['move_in_date'] ?? '';
    $resident_status = $_POST['resident_status'] ?? '';
    $unit            = strtoupper(trim($_POST['unit'] ?? ''));
    $worker_field    = $_POST['worker_field'] ?? '';
    $start_date      = $_POST['start_date'] ?? '';

    // Basic validations
    if (!$first_name || !$last_name || !$username || !$email || !$phone || !$pass || !$role) {
        $error = "All fields required";
    } elseif (strlen($first_name) < 2 || strlen($last_name) < 2) {
        $error = "First and last name must be at least 2 characters";
    } elseif (strlen($username) < 3) {
        $error = "Username must be at least 3 characters";
    } elseif (!strpos($email, '@')) {
        $error = "Email must contain '@' symbol";
    } elseif (!preg_match("/^\+[0-9]{12,}$/", $phone)) {
        $error = "Phone must start with + followed by at least 12 digits";
    } elseif (strlen($pass) < 8) {
        $error = "Password must be at least 8 characters long";
    } elseif (!preg_match("/[A-Z]/", $pass)) {
        $error = "Password must contain at least one uppercase letter";
    } elseif (!preg_match("/[a-z]/", $pass)) {
        $error = "Password must contain at least one lowercase letter";
    } elseif (!preg_match("/[0-9]/", $pass)) {
        $error = "Password must contain at least one number";
    } elseif ($role === 'resident' && !preg_match('/^[A-Za-z]\d{3}$/', $unit)) {
        $error = "Unit must be 1 letter followed by 3 digits (e.g. A101)";
    } elseif ($role === 'resident' && (!$move_in_date || !$resident_status || !$unit)) {
        $error = "Please fill in all resident fields";
    } elseif ($role === 'worker' && empty($worker_field)) {
        $error = "Please select a field of work";
    } elseif ($role === 'worker' && empty($start_date)) {
        $error = "Please select a start date";
    } else {
        // Check email uniqueness
        $check = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $error = "Email already registered!";
        } else {
            // Check unit uniqueness for residents
            if ($role === 'resident') {
                $unitCheck = $conn->prepare("SELECT resident_id FROM residents WHERE unit = ?");
                $unitCheck->bind_param("s", $unit);
                $unitCheck->execute();
                if ($unitCheck->get_result()->num_rows > 0) {
                    $error = "This unit is already registered!";
                }
            }

            if (!$error) {
                $stmt = $conn->prepare("INSERT INTO users (username, first_name, last_name, email, phone, password, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssss", $username, $first_name, $last_name, $email, $phone, $pass, $role);

                if ($stmt->execute()) {
                    $user_id = $conn->insert_id;
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['name']    = $username;
                    $_SESSION['role']    = $role;

                    if ($role === 'resident') {
                        $rs = $conn->prepare("INSERT INTO residents (resident_id, unit, move_in_date, status) VALUES (?, ?, ?, ?)");
                        $rs->bind_param("isss", $user_id, $unit, $move_in_date, $resident_status);
                        $rs->execute();
                        header("Location: resident.php");
                    } else {
                        $ws = $conn->prepare("INSERT INTO workers (worker_id, field, start_date) VALUES (?, ?, ?)");
                        $ws->bind_param("iss", $user_id, $worker_field, $start_date);
                        $ws->execute();
                        header("Location: worker.php");
                    }
                    exit();
                } else {
                    $error = "Error: " . $conn->error;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | UnitSync</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:ital,wght@0,400;1,400&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg: #f5f4f0;
            --surface: #ffffff;
            --text: #1a1a1a;
            --muted: #888;
            --border: #e8e6e0;
            --accent: #3b5bdb;
        }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        .style-container {
            background: var(--surface);
            border-radius: 20px;
            padding: 40px 48px;
            box-shadow: 0 12px 30px rgba(0,0,0,0.08);
            border: 1px solid var(--border);
            width: 100%;
            max-width: 480px;
        }
        h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 400;
            text-align: center;
            margin-bottom: 28px;
        }
        form { display: flex; flex-direction: column; gap: 14px; }
        .row { display: flex; gap: 12px; }
        .row input { flex: 1; }
        input, select {
            width: 100%;
            padding: 12px 16px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 10px;
            outline: none;
            transition: all 0.15s;
            color: var(--text);
            appearance: none;
        }
        input:focus, select:focus {
            border-color: var(--accent);
            background: var(--surface);
        }
        input::placeholder, select:invalid { color: var(--muted); }
        .radio-group {
            display: flex;
            gap: 20px;
            align-items: center;
            padding: 8px 0;
            flex-wrap: wrap;
        }
        .radio-group span { font-size: 0.9rem; margin-right: 4px; }
        .radio-group label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.9rem;
            cursor: pointer;
        }
        .radio-group input[type="radio"] {
            width: auto;
            padding: 0;
            accent-color: var(--accent);
        }
        .extra-fields {
            display: flex;
            flex-direction: column;
            gap: 14px;
            overflow: hidden;
            max-height: 0;
            opacity: 0;
            transition: max-height 0.35s ease, opacity 0.3s ease;
        }
        .extra-fields.visible {
            max-height: 300px;
            opacity: 1;
        }
        .field-label {
            font-size: 0.78rem;
            color: var(--muted);
            margin-bottom: -8px;
            padding-left: 2px;
        }
        input[type="submit"] {
            background: var(--accent);
            color: white;
            font-weight: 600;
            cursor: pointer;
            border: none;
            margin-top: 8px;
        }
        input[type="submit"]:hover { opacity: 0.85; }
        .login-link {
            margin-top: 24px;
            text-align: center;
            font-size: 0.85rem;
            color: var(--muted);
        }
        .login-link a { color: var(--accent); text-decoration: none; }
        .error {
            color: #c0392b;
            text-align: center;
            margin-bottom: 15px;
            font-size: 0.85rem;
            padding: 10px;
            background: #fde8e8;
            border-radius: 8px;
        }
    </style>
</head>
<body>
<div class="style-container">
    <h2>Join <b>Unit</b><i>Sync</i></h2>
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="row">
            <input type="text" name="first_name" placeholder="First name"
                value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
            <input type="text" name="last_name" placeholder="Last name"
                value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
        </div>
        <input type="email" name="email" placeholder="Email"
            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        <input type="tel" name="phone" placeholder="+201234567890"
            value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
        <input type="text" name="Username" placeholder="Username"
            value="<?= htmlspecialchars($_POST['Username'] ?? '') ?>" required>
        <input type="password" name="password" placeholder="Password" required>

        <div class="radio-group">
            <span>Join as a</span>
            <label><input type="radio" name="role" value="resident" id="r-resident" required> Resident</label>
            <label><input type="radio" name="role" value="worker" id="r-worker"> Worker</label>
        </div>

        <!-- Resident extra fields -->
        <div class="extra-fields" id="resident-fields">
            <input type="text" name="unit" placeholder="Unit number (e.g. A101)"
                value="<?= htmlspecialchars(strtoupper($_POST['unit'] ?? '')) ?>"
                maxlength="4" style="text-transform:uppercase">
            <p class="field-label">Move-in date</p>
            <input type="date" name="move_in_date" value="<?= htmlspecialchars($_POST['move_in_date'] ?? '') ?>">
            <select name="resident_status">
                <option value="" disabled selected>Status — Owner / Renter / Renting</option>
                <option value="Owner"   <?= (($_POST['resident_status'] ?? '') === 'Owner')   ? 'selected' : '' ?>>Owner</option>
                <option value="Renter"  <?= (($_POST['resident_status'] ?? '') === 'Renter')  ? 'selected' : '' ?>>Renter</option>
                <option value="Renting" <?= (($_POST['resident_status'] ?? '') === 'Renting') ? 'selected' : '' ?>>Renting</option>
            </select>
        </div>

        <!-- Worker extra fields -->
        <div class="extra-fields" id="worker-fields">
            <select name="worker_field">
                <option value="" disabled selected>Field of work</option>
                <option value="Security"     <?= (($_POST['worker_field'] ?? '') === 'Security')     ? 'selected' : '' ?>>Security</option>
                <option value="Receptionist" <?= (($_POST['worker_field'] ?? '') === 'Receptionist') ? 'selected' : '' ?>>Receptionist</option>
                <option value="Maintenance"  <?= (($_POST['worker_field'] ?? '') === 'Maintenance')  ? 'selected' : '' ?>>Maintenance</option>
                <option value="Cleaner"      <?= (($_POST['worker_field'] ?? '') === 'Cleaner')      ? 'selected' : '' ?>>Cleaner</option>
                <option value="Electrician"  <?= (($_POST['worker_field'] ?? '') === 'Electrician')  ? 'selected' : '' ?>>Electrician</option>
            </select>
            <p class="field-label">Start date</p>
            <input type="date" name="start_date" value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>">
        </div>

        <input type="submit" value="Register">
    </form>
    <div class="login-link"><a href="login.php">Already have an account? Login</a></div>
</div>

<script>
    const radios = document.querySelectorAll('input[name="role"]');
    const residentFields = document.getElementById('resident-fields');
    const workerFields   = document.getElementById('worker-fields');

    function updateFields() {
        const val = document.querySelector('input[name="role"]:checked')?.value;
        residentFields.classList.toggle('visible', val === 'resident');
        workerFields.classList.toggle('visible',   val === 'worker');
    }

    radios.forEach(r => r.addEventListener('change', updateFields));
    updateFields();
</script>
</body>
</html>