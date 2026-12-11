
<?php
// 1. Authentication
require_once __DIR__ . '/include/auth.php';

$userId = (int) $_SESSION['user_id'];

// 2. Currency and database
include_once __DIR__ . '/include/currency.php';
require_once __DIR__ . '/config/db.php';

// 3. CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success = "";
$error = "";
$currentMonth = date('Y-m');

// 4. Save Budget
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // CSRF verification
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit("Invalid CSRF Token!");
    }

    $month = $_POST['month'] ?? '';
    $budgetAmount = $_POST['budget_amount'] ?? '';

    // Validate budget details
    if (
        !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ||
        $budgetAmount === '' ||
        !preg_match('/^\d+(\.\d{1,2})?$/', (string)$budgetAmount) ||
        (float)$budgetAmount <= 0 ||
        (float)$budgetAmount > 99999999.99
    ) {
        $error = "Please enter valid budget details.";
    } else {

        $budgetAmount = (float)$budgetAmount;

        // Save budget for logged-in user
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO budgets (user_id, month, budget_amount)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE budget_amount = VALUES(budget_amount)"
        );

        if (!$stmt) {
            $error = "Unable to prepare budget query.";
        } else {

            mysqli_stmt_bind_param(
                $stmt,
                "isd",
                $userId,
                $month,
                $budgetAmount
            );

            if (mysqli_stmt_execute($stmt)) {
                $success = "Monthly budget saved successfully!";
                $currentMonth = $month;
            } else {
                $error = "Unable to save budget.";
            }

            mysqli_stmt_close($stmt);
        }
    }
}

// 5. Fetch logged-in user's budget
$stmt = mysqli_prepare(
    $conn,
    "SELECT budget_amount
     FROM budgets
     WHERE user_id = ? AND month = ?"
);

mysqli_stmt_bind_param($stmt, "is", $userId, $currentMonth);
mysqli_stmt_execute($stmt);

$budgetResult = mysqli_stmt_get_result($stmt);
$budgetData = mysqli_fetch_assoc($budgetResult);

$budgetAmount = (float)($budgetData['budget_amount'] ?? 0);

mysqli_stmt_close($stmt);

// 6. Calculate logged-in user's monthly expenses
$stmt = mysqli_prepare(
    $conn,
    "SELECT COALESCE(SUM(amount), 0) AS total_expense
     FROM transactions
     WHERE user_id = ?
     AND type = 'expense'
     AND DATE_FORMAT(created_at, '%Y-%m') = ?"
);

mysqli_stmt_bind_param($stmt, "is", $userId, $currentMonth);
mysqli_stmt_execute($stmt);

$expenseResult = mysqli_stmt_get_result($stmt);
$expenseData = mysqli_fetch_assoc($expenseResult);

$totalExpense = (float)$expenseData['total_expense'];

mysqli_stmt_close($stmt);

// 7. Close database connection
mysqli_close($conn);

// 8. Budget calculations
$remainingBudget = $budgetAmount - $totalExpense;

$percentage = $budgetAmount > 0
    ? ($totalExpense / $budgetAmount) * 100
    : 0;

$progressWidth = min(100, $percentage);

// 9. Load header
include __DIR__ . '/include/header.php';
?>

<div class="budget-page">

    <div class="budget-heading">
        <div>
            <h1>Monthly Budget</h1>
            <p>Plan your spending and stay in control of your money.</p>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="success-message">
          <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error-message">
           <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="budget-form-card">
        <h2>Set Your Budget</h2>
        <p class="budget-subtitle">Choose a month and define your spending limit.</p>

        <form method="POST" class="budget-form">
<input type="hidden" name="csrf_token"
       value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="budget-field">
                <label for="month">Select Month</label>
                <input
                    type="month"
                    id="month"
                    name="month"
                    value="<?= htmlspecialchars($currentMonth, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="budget-field">
                <label for="budget_amount">Budget Amount</label>
                <input
                    type="number"
                    id="budget_amount"
                    name="budget_amount"
                    min="0.01"
                    step="0.01"
                    placeholder="Enter amount"
                    required
                >
            </div>

            <button type="submit" class="budget-save-btn">
                Save Budget
            </button>

        </form>
    </div>

    <div class="budget-overview">
        <h2>Current Month Overview</h2>
       <p class="budget-subtitle">
    Your spending summary for
    <?= htmlspecialchars(date('F Y', strtotime($currentMonth . '-01'))) ?>
</p>
        <div class="budget-stats">

            <div class="budget-stat">
                <span>Monthly Budget</span>
                <h3><?= displayCurrency($budgetAmount) ?></h3>
            </div>

            <div class="budget-stat">
                <span>Total Expense</span>
                <h3><?= displayCurrency($totalExpense) ?></h3>
            </div>

            <div class="budget-stat">
                <span>Remaining Budget</span>
                <h3 class="<?= $remainingBudget < 0 ? 'over-budget' : 'within-budget' ?>">
                    <?= displayCurrency($remainingBudget) ?>
                </h3>
            </div>

        </div>

        <div class="budget-progress-heading">
            <span>Budget Usage</span>
            <strong><?= number_format($percentage, 1) ?>%</strong>
        </div>

        <div class="budget-progress">
            <div
                class="budget-progress-fill"
               style="width: <?= $progressWidth ?>%;
                background: <?= $remainingBudget < 0 ? '#dc2626' : '#16a34a' ?>;">
            </div>
        </div>

        <?php if ($budgetAmount <= 0): ?>

            <div class="budget-alert">
                Please set your monthly budget first.
            </div>

        <?php elseif ($remainingBudget < 0): ?>

            <div class="budget-alert danger">
                Budget exceeded by <?= displayCurrency(abs($remainingBudget)) ?>!
            </div>

        <?php else: ?>

            <div class="budget-alert success">
                You are within your budget. Keep it up!
            </div>

        <?php endif; ?>

    </div>

</div>

<?php include __DIR__ . '/include/footer.php'; ?>
