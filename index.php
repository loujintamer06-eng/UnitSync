<?php
session_start();
// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin.php");
    } elseif ($_SESSION['role'] == 'worker') {
        header("Location: worker.php");
    } elseif ($_SESSION['role'] == 'resident') {
        header("Location: resident.php");
    } else {
        header("Location: login.php");
    }
} else {
    header("Location: login.php");
}
exit();
?>
