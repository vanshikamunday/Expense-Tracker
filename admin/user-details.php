
<?php
// 1. Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Admin access
if (
    empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

// 3. Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");

// 4. Validate user ID
$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$userId || $userId <= 0) {
    http_response_code(400);
    exit("Invalid user ID.");
}

// 5. Database
require_once __DIR__ . '/../config/db.php';

try {

    // Fetch user
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, name, email, created_at
         FROM users
         WHERE id = ? AND role = 'user'"
    );

    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);

    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$user) {
        http_response_code(404);
        exit("User not found.");
    }

    // Fetch transactions
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, type, amount, description, created_at
         FROM transactions
         WHERE user_id = ?
         ORDER BY created_at DESC"
    );

    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);

    $transactions = mysqli_stmt_get_result($stmt);

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Unable to load user details.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>User Transactions - ExpensePro Admin</title>
<meta name="robots" content="noindex, nofollow">

<style>
body{font-family:Arial;background:#f4f5fb;padding:25px;color:#252746}
.card{background:white;padding:22px;border-radius:12px;margin-bottom:20px;overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:550px}
th,td{text-align:left;padding:13px;border-bottom:1px solid #eee}
th{background:#f0efff}
</style>
</head>
<body>

<h1>User Details</h1>

<div class="card">
<p><b>Name:</b>
<?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></p>

<p><b>Email:</b>
<?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>

<p><b>Joined:</b>
<?= htmlspecialchars($user['created_at'], ENT_QUOTES, 'UTF-8') ?></p>
</div>

<div class="card">
<h2>Transaction History</h2>

<table>
<tr>
<th>ID</th>
<th>Type</th>
<th>Amount</th>
<th>Description</th>
<th>Date</th>
</tr>

<?php if (mysqli_num_rows($transactions) > 0): ?>

<?php while ($row = mysqli_fetch_assoc($transactions)): ?>
<tr>
<td><?= (int)$row['id'] ?></td>

<td><?= htmlspecialchars($row['type'], ENT_QUOTES, 'UTF-8') ?></td>

<td>₹<?= number_format((float)$row['amount'], 2) ?></td>

<td><?= htmlspecialchars($row['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>

<td><?= htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
</tr>
<?php endwhile; ?>

<?php else: ?>
<tr>
<td colspan="5">No transactions found.</td>
</tr>
<?php endif; ?>

</table>
</div>

<p><a href="users.php">Back to Users</a></p>

</body>
</html>
