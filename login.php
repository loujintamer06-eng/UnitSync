<?php
session_start();
include "db.php";

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $result = $conn->query("SELECT * FROM users WHERE username='$username'");
    
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if ($password == $user['password']) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['first_name'];
            $_SESSION['role'] = $user['role'];
            
            if ($user['role'] == 'worker') {
                header("Location: worker.php");
                exit();
            } elseif ($user['role'] == 'resident') {
                header("Location: resident.php");
                exit();
            }
            else {
                header("Location: admin.php");
                exit();
            }
        } else {
            $error = "Wrong password";
        }
    } else {
        $error = "User not found";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | UnitSync</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:ital,wght@0,400;1,400&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        :root { --bg: #f5f4f0; --surface: #ffffff; --text: #1a1a1a; --muted: #888; --border: #e8e6e0; --accent: #3b5bdb; }
        body { font-family: 'DM Sans', sans-serif; background: var(--bg); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 40px 20px; }
        .style-container { background: var(--surface); border-radius: 20px; padding: 40px 48px; box-shadow: 0 12px 30px rgba(0,0,0,0.08); border: 1px solid var(--border); width: 100%; max-width: 460px; }
        h2 { font-family: 'Playfair Display', serif; font-size: 1.6rem; font-weight: 400; text-align: center; margin-bottom: 28px; }
        form { display: flex; flex-direction: column; gap: 14px; }
        input { width: 100%; padding: 12px 16px; font-family: 'DM Sans', sans-serif; font-size: 0.9rem; background: var(--bg); border: 1px solid var(--border); border-radius: 10px; outline: none; }
        input:focus { border-color: var(--accent); background: var(--surface); }
        input[type="submit"] { background: var(--accent); color: white; font-weight: 600; cursor: pointer; border: none; margin-top: 8px; }
        .register-link { margin-top: 24px; text-align: center; font-size: 0.85rem; color: var(--muted); }
        .register-link a { color: var(--accent); text-decoration: none; }
        .error { color: #c0392b; text-align: center; margin-bottom: 15px; padding: 10px; background: #fde8e8; border-radius: 8px; }
    </style>
</head>
<body>
<div class="style-container">
    <h2><b>Unit</b><i>Sync</i></h2>
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <input type="submit" value="Login">
    </form>
    <div class="register-link"><a href="register.php">Don't have an account? Register</a></div>
</div>
</body>
</html>
