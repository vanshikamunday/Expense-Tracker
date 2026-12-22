
<?php
if (session_status() === PHP_SESSION_NONE) {
    // Prevent JavaScript access to the session cookie
    ini_set('session.cookie_httponly', '1');

    // Use secure cookies when HTTPS is active
    $isHttps = (
        isset($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    );

    ini_set('session.cookie_secure', $isHttps ? '1' : '0');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    session_start();
}

// Check login
if (empty($_SESSION['user_id'])) {
    header("Location: /expense-tracker/login.php");
    exit;
}

// Validate user ID
if (!filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) ||
    (int)$_SESSION['user_id'] <= 0) {
    $_SESSION = [];
    session_destroy();

    header("Location: /expense-tracker/login.php");
    exit;
}
