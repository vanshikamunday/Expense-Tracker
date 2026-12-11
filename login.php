
<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: main.php");
    exit;
}
require_once __DIR__ . '/config/db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Please enter email and password.";
    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, name, password FROM users WHERE email = ?"
        );

        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if ($user && password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];

            header("Location: main.php");
            exit;

        } else {
            $error = "Invalid email or password.";
        }

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | ExpensePro</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="auth-container">

    <div class="auth-banner">
        <div class="brand">
            <div class="brand-icon">E</div>
            <span>ExpensePro</span>
        </div>

        <div class="banner-content">
            <h1>Welcome Back!</h1>
            <p>
                Your money, your goals, your control.
                Login to continue your financial journey with ExpensePro.
            </p>
        </div>

        <div class="banner-bottom">
            Your finances deserve better management.
        </div>
    </div>

    <div class="auth-form-section">

        <div class="auth-heading">
            <h2>Welcome Back</h2>
            <p>Please login to access your account.</p>
        </div>

        <form action="" method="POST">

            <div class="form-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                >
            </div>

            <button type="submit" class="auth-button">
                Login to Account
            </button>

        </form>

        <div class="auth-switch">
            Don't have an account?
            <a href="register.php">Create Account</a>
        </div>

    </div>

</div>

</body>
</html>
