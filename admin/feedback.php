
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

// 3. Disable caching
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");

// 4. Database
require_once __DIR__ . '/../config/db.php';

// 5. CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 6. Update feedback status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit("Invalid CSRF token.");
    }

    $feedbackId = filter_input(
        INPUT_POST,
        'feedback_id',
        FILTER_VALIDATE_INT
    );

    $status = $_POST['status'] ?? '';

    if (
        !$feedbackId ||
        $feedbackId <= 0 ||
        !in_array($status, ['new', 'reviewed', 'resolved'], true)
    ) {
        http_response_code(400);
        exit("Invalid feedback details.");
    }

    try {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE feedback SET status = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "si", $status, $feedbackId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        http_response_code(500);
        exit("Unable to update feedback.");
    }

    header("Location: feedback.php");
    exit;
}

// 7. Fetch feedback
try {
    $result = mysqli_query(
        $conn,
        "SELECT feedback.id, feedback.rating, feedback.message,
                feedback.status, feedback.created_at,
                users.name, users.email
         FROM feedback
         JOIN users ON feedback.user_id = users.id
         ORDER BY feedback.created_at DESC"
    );

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Unable to load feedback.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Feedback | ExpensePro Admin</title>
<meta name="robots" content="noindex, nofollow">

<style>
body {
    font-family: Arial, sans-serif;
    background: #f5f6fa;
    padding: 30px;
    color: #252746;
}

.container {
    max-width: 1100px;
    margin: auto;
}

h2 {
    margin-bottom: 25px;
}

.feedback-card {
    background: white;
    padding: 22px;
    margin-bottom: 18px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

.feedback-card p {
    color: #555;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

select, button {
    padding: 10px 14px;
    border-radius: 7px;
    border: 1px solid #ddd;
}

button {
    background: #6258d7;
    color: white;
    border: none;
    cursor: pointer;
}

button:hover {
    background: #4f46bd;
}

.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #6258d7;
    text-decoration: none;
}
</style>
</head>

<body>
<div class="container">

<a class="back" href="dashboard.php">← Back to Dashboard</a>

<h2>Manage User Feedback</h2>

<?php if (mysqli_num_rows($result) > 0): ?>

    <?php while ($row = mysqli_fetch_assoc($result)): ?>

        <div class="feedback-card">

            <h3>
                <?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?>
            </h3>

            <p>
                <strong>Email:</strong>
                <?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Rating:</strong>
                <?= (int)$row['rating'] ?>/5
            </p>

            <p>
                <strong>Feedback:</strong><br>
                <?= nl2br(htmlspecialchars($row['message'], ENT_QUOTES, 'UTF-8')) ?>
            </p>

            <p>
                <strong>Date:</strong>
                <?= htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p>
                <strong>Status:</strong>
                <?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <form method="POST" action="feedback.php">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <input type="hidden" name="feedback_id"
                    value="<?= (int)$row['id'] ?>">

                <select name="status" required>
                    <option value="new" <?= $row['status'] === 'new' ? 'selected' : '' ?>>New</option>
                    <option value="reviewed" <?= $row['status'] === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                    <option value="resolved" <?= $row['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                </select>

                <button type="submit">Update Status</button>

            </form>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <p>No feedback submitted yet.</p>

<?php endif; ?>

</div>
</body>
</html>
