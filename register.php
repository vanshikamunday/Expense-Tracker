
<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: main.php");
    exit;
}

require_once __DIR__ . '/config/db.php';

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === "POST") {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page and try again.");
    }

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($name === "" || $email === "" || $password === "" || $confirm_password === "") {
        $error = "All fields are required!";
    }
    elseif (strlen($name) > 100) {
        $error = "Name must not exceed 100 characters.";
    }
    elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    }
    elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    }
    elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    }
    else {
        try {
            $check = mysqli_prepare(
                $conn,
                "SELECT id FROM users WHERE email = ?"
            );

            mysqli_stmt_bind_param($check, "s", $email);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);

            if (mysqli_stmt_num_rows($check) > 0) {
                $error = "This email is already registered.";
            } else {

                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO users (name, email, password) VALUES (?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sss",
                    $name,
                    $email,
                    $hashed_password
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                mysqli_stmt_close($check);

                // Rotate CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header("Location: login.php?registered=1");
                exit;
            }

            mysqli_stmt_close($check);

        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $error = "Registration failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | ExpensePro</title>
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
            <h1>Manage Your Money Smarter.</h1>
            <p>
                Take control of your finances. Track your income,
                manage expenses and achieve your financial goals.
            </p>
        </div>

        <div class="banner-bottom">
            Smart spending. Better future.
        </div>
    </div>

    <div class="auth-form-section">

        <div class="auth-heading">
            <h2>Create Account</h2>
            <p>Join ExpensePro and start managing your money.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="error-message">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name"
                    maxlength="100" required
                    placeholder="Enter your full name"
                    value="<?= htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                    maxlength="150" required
                    placeholder="example@gmail.com"
                    value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                    minlength="8" required
                    placeholder="Create a password">
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password"
                    name="confirm_password" required
                    placeholder="Enter password again">
            </div>

            <button type="submit" class="auth-button">
                Create My Account
            </button>

        </form>

        <div class="auth-switch">
            Already have an account?
            <a href="login.php">Login Here</a>
        </div>

    </div>

</div>

</body>
</html>
