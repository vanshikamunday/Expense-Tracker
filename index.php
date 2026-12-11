<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: main.php");
    exit;
}

header("Location: login.php");
exit;
?>