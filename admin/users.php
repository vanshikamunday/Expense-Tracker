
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

// 3. Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");

// 4. Database
require_once __DIR__ . '/../config/db.php';

// 5. Fetch users
try {
    $result = mysqli_query(
        $conn,
        "SELECT id, name, email, created_at
         FROM users
         WHERE role = 'user'
         ORDER BY id DESC"
    );

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Unable to load users.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ExpensePro Users</title>
<meta name="robots" content="noindex, nofollow">

<style>
body{font-family:Arial;background:#f4f5fb;padding:25px;color:#252746}
.container{background:white;padding:25px;border-radius:12px;overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:600px}
th,td{text-align:left;padding:14px;border-bottom:1px solid #eee}
th{background:#f0efff}
a{color:#6258d7}
</style>
</head>

<body>

<h1>Registered Users</h1>

<div class="container">

<table>

<tr>
<th>ID</th>
<th>Name</th>
<th>Email</th>
<th>Joined</th>
<th>Action</th>
</tr>

<?php if (mysqli_num_rows($result) > 0): ?>

    <?php while ($user = mysqli_fetch_assoc($result)): ?>

    <tr>

    <td><?= (int)$user['id'] ?></td>

    <td>
    <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>
    </td>

    <td>
    <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>
    </td>

    <td>
    <?= htmlspecialchars($user['created_at'], ENT_QUOTES, 'UTF-8') ?>
    </td>

    <td>
    <a href="user-details.php?id=<?= (int)$user['id'] ?>">
    View Transactions
    </a>
    </td>

    </tr>

    <?php endwhile; ?>

<?php else: ?>

<tr>
<td colspan="5">No registered users found.</td>
</tr>

<?php endif; ?>

</table>
</div>

<p><a href="dashboard.php">Back to Admin Dashboard</a></p>

</body>
</html>
