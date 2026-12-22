
<?php
// 1. Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Admin authentication
if (
    empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

// 3. Prevent caching of admin dashboard
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");

// 4. CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 5. Database
require_once __DIR__ . '/../config/db.php';

try {
    $totalUsers = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role='user'")
    )['total'];

    $totalFeedback = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) AS total FROM feedback")
    )['total'];

    $totalTransactions = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) AS total FROM transactions")
    )['total'];

    $totalExpense = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM transactions WHERE type='expense'")
    )['total'];

    $totalIncome = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM transactions WHERE type='income'")
    )['total'];

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Unable to load admin dashboard.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ExpensePro Admin</title>
<meta name="robots" content="noindex, nofollow">

<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial;background:#f4f5fb;color:#252746}
header{background:#252746;color:white;padding:22px 5%;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px}
header a{color:white;text-decoration:none}
main{padding:30px 5%}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:18px}
.card{background:white;padding:24px;border-radius:14px;box-shadow:0 3px 15px #0000000c}
.card h2{color:#6258d7;font-size:30px;margin:10px 0}
nav{display:flex;gap:12px;flex-wrap:wrap;margin:25px 0}
nav a{background:#6258d7;color:white;padding:13px 18px;border-radius:8px;text-decoration:none}
</style>
</head>
<body>

<header>
<h2>ExpensePro Admin</h2>

<div>
Welcome, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?> |

<form action="../logout.php" method="POST" style="display:inline">
<input type="hidden" name="csrf_token"
value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
<button type="submit">Logout</button>
</form>
</div>
</header>

<main>
<h1>Admin Dashboard</h1>
<p>Manage your ExpensePro website from here.</p>

<div class="cards">

<div class="card">
Registered Users
<h2><?= (int)$totalUsers ?></h2>
</div>

<div class="card">
Total Feedback
<h2><?= (int)$totalFeedback ?></h2>
</div>

<div class="card">
Total Transactions
<h2><?= (int)$totalTransactions ?></h2>
</div>

<div class="card">
Total Income
<h2>₹<?= number_format((float)$totalIncome, 2) ?></h2>
</div>

<div class="card">
Total Expenses
<h2>₹<?= number_format((float)$totalExpense, 2) ?></h2>
</div>

</div>

<nav>
<a href="users.php">Manage Users</a>
<a href="feedback.php">Manage Feedback</a>
<a href="../main.php">Visit ExpensePro</a>
</nav>

</main>
</body>
</html>
