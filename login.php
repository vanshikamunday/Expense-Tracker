
<?php
session_start();

require_once __DIR__ . '/config/db.php';

// Already logged-in user
if (isset($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? 'user') === 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: main.php");
    }
    exit;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = "";

// Login rate limiting
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

if (!isset($_SESSION['login_block_until'])) {
    $_SESSION['login_block_until'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page.");
    }

    if (time() < $_SESSION['login_block_until']) {
        $error = "Too many login attempts. Please try again later.";
    } else {

        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $error = "Please enter email and password.";
        }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email or password.";
        }
        else {

            try {
                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id, name, password, role
                     FROM users
                     WHERE email = ?
                     LIMIT 1"
                );

                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);
                $user = mysqli_fetch_assoc($result);

                if ($user && password_verify($password, $user['password'])) {

                    // Successful login
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['role'] = $user['role'];

                    // Reset login attempts
                    $_SESSION['login_attempts'] = 0;
                    $_SESSION['login_block_until'] = 0;

                    // Generate fresh CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    mysqli_stmt_close($stmt);

                    if ($user['role'] === 'admin') {
                        header("Location: admin/dashboard.php");
                    } else {
                        header("Location: main.php");
                    }
                    exit;

                } else {

                    $_SESSION['login_attempts']++;

                    if ($_SESSION['login_attempts'] >= 5) {
                        $_SESSION['login_block_until'] = time() + 300;
                        $_SESSION['login_attempts'] = 0;
                        $error = "Too many login attempts. Try again after 5 minutes.";
                    } else {
                        $error = "Invalid email or password.";
                    }
                }

                mysqli_stmt_close($stmt);

            } catch (mysqli_sql_exception $e) {
                error_log($e->getMessage());
                $error = "Login failed. Please try again later.";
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

        <?php if ($error !== ''): ?>
            <div class="error-message">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    required
                    autocomplete="email"
                    value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
                    autocomplete="current-password"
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
