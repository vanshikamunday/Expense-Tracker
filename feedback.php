
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/config/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page.");
    }

    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $feedback = trim($_POST['message'] ?? '');

    if (!$rating || $rating < 1 || $rating > 5 ||
        $feedback === '' || strlen($feedback) > 2000) {

        $message = "Please enter a valid rating and feedback.";

    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO feedback (user_id, rating, message)
             VALUES (?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "iis",
            $_SESSION['user_id'],
            $rating,
            $feedback
        );

        if (mysqli_stmt_execute($stmt)) {
            $success = true;
            $message = "Thank you! Your feedback has been submitted.";
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } else {
            $message = "Something went wrong. Please try again.";
        }

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Give Feedback | ExpensePro</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f4f5fb;
    color: #252746;
    min-height: 100vh;
    padding: 35px 18px;
}

.feedback-container {
    max-width: 650px;
    margin: 35px auto;
}

.back-link {
    display: inline-block;
    text-decoration: none;
    color: #6258d7;
    font-weight: 600;
    margin-bottom: 20px;
}

.feedback-card {
    background: #fff;
    padding: 38px;
    border-radius: 20px;
    box-shadow: 0 10px 35px rgba(37,39,70,0.08);
}

.feedback-icon {
    width: 65px;
    height: 65px;
    background: #eeecff;
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
    margin-bottom: 22px;
}

h1 {
    font-size: 28px;
    margin-bottom: 10px;
}

.subtitle {
    color: #788096;
    line-height: 1.6;
    margin-bottom: 30px;
}

.form-group {
    margin-bottom: 23px;
}

label {
    display: block;
    font-weight: 600;
    margin-bottom: 10px;
}

select, textarea {
    width: 100%;
    padding: 14px;
    border: 1px solid #e0e2ed;
    border-radius: 10px;
    font-size: 15px;
    outline: none;
    background: #fff;
    color: #252746;
    font-family: inherit;
}

select:focus, textarea:focus {
    border-color: #6258d7;
    box-shadow: 0 0 0 3px rgba(98,88,215,0.1);
}

textarea {
    resize: vertical;
    min-height: 145px;
}

.submit-btn {
    width: 100%;
    padding: 15px;
    background: #6258d7;
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
}

.submit-btn:hover {
    background: #4f46bd;
    transform: translateY(-1px);
}

.notice {
    padding: 14px;
    border-radius: 10px;
    margin-bottom: 20px;
    line-height: 1.5;
}

.success {
    background: #e9f9ef;
    color: #187b42;
}

.error {
    background: #fff0f0;
    color: #bd3030;
}

.footer-note {
    text-align: center;
    color: #9299aa;
    font-size: 13px;
    margin-top: 23px;
}

@media(max-width: 600px) {
    body {
        padding: 18px 12px;
    }

    .feedback-card {
        padding: 25px 20px;
    }

    h1 {
        font-size: 24px;
    }
}
</style>
</head>

<body>

<div class="feedback-container">

<a href="main.php" class="back-link">← Back to Dashboard</a>

<div class="feedback-card">

<div class="feedback-icon">💬</div>

<h1>Share Your Feedback</h1>

<p class="subtitle">
Your feedback helps us make ExpensePro better.
Tell us about your experience, suggestions or problems.
</p>

<?php if ($message): ?>
<div class="notice <?= $success ? 'success' : 'error' ?>">
<?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<form method="POST">

<input type="hidden" name="csrf_token"
value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

<div class="form-group">
<label for="rating">How would you rate ExpensePro?</label>

<select name="rating" id="rating" required>
<option value="">Select your rating</option>
<option value="5">⭐⭐⭐⭐⭐ - Excellent</option>
<option value="4">⭐⭐⭐⭐ - Very Good</option>
<option value="3">⭐⭐⭐ - Good</option>
<option value="2">⭐⭐ - Needs Improvement</option>
<option value="1">⭐ - Poor</option>
</select>
</div>

<div class="form-group">
<label for="message">Your Suggestions / Complaints</label>

<textarea
name="message"
id="message"
maxlength="2000"
required
placeholder="Tell us what you like or what we can improve..."
></textarea>
</div>

<button type="submit" class="submit-btn">
Submit Feedback →
</button>

</form>

<p class="footer-note">
Thank you for helping us improve ExpensePro ❤️
</p>

</div>
</div>

</body>
</html>
