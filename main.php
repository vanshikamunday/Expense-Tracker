
<?php
// Authentication: only logged-in users can access
require_once __DIR__ . '/include/auth.php';

$userId = (int) $_SESSION['user_id'];

include_once __DIR__ . '/include/currency.php';
require_once __DIR__ . '/config/db.php';

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// STEP 1: Process Form Submission
if ($_SERVER['REQUEST_METHOD'] === "POST") {

    // CSRF Protection
   if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit("Invalid CSRF Token!");
}

    unset($_SESSION['error']);

    // DELETE TRANSACTION
    if (isset($_POST['delete_transaction'])) {

        $delete_id = (int)($_POST['delete_id'] ?? 0);

        $stmtDelete = mysqli_prepare(
            $conn,
            "DELETE FROM transactions WHERE id = ? AND user_id = ?"
        );

        mysqli_stmt_bind_param(
            $stmtDelete,
            "ii",
            $delete_id,
            $userId
        );

        if (
            mysqli_stmt_execute($stmtDelete) &&
            mysqli_stmt_affected_rows($stmtDelete) > 0
        ) {
            $_SESSION['success'] = "Transaction deleted successfully!";
        } else {
            $_SESSION['error'] = "Transaction could not be deleted.";
        }

        mysqli_stmt_close($stmtDelete);

        header("Location: main.php");
        exit;
    }

    // RECEIVE FORM DATA
    $transactionType = $_POST['transaction_type'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $description = trim($_POST['description'] ?? '');

    // VALIDATION

    // VALIDATION
    if (!in_array($transactionType, ['income', 'expense'], true)) {
        $_SESSION['error'] = "Please select a valid transaction type.";

    } elseif (
        !is_numeric($amount) ||
        (float)$amount <= 0 ||
        (float)$amount > 99999999.99 ||
        !preg_match('/^\d+(\.\d{1,2})?$/', (string)$amount)
    ) {
        $_SESSION['error'] = "Please enter a valid amount.";

    } elseif ($description === '') {
        $_SESSION['error'] = "Description is required.";

    } elseif (mb_strlen($description) > 255) {
        $_SESSION['error'] = "Description cannot exceed 255 characters.";
    }

    if (isset($_SESSION['error'])) {
        header("Location: main.php");
        exit;
    }

    // INSERT TRANSACTION WITH USER ID
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO transactions
        (user_id, type, amount, description)
        VALUES (?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "isds",
        $userId,
        $transactionType,
        $amount,
        $description
    );

    if (mysqli_stmt_execute($stmt)) {

        // Calculate logged-in user's balance
        $sqlBalance = "SELECT COALESCE(
            SUM(
                CASE
                    WHEN type = 'income' THEN amount
                    ELSE -amount
                END
            ), 0
        ) AS balance
        FROM transactions
        WHERE user_id = ?";

        $stmtBalance = mysqli_prepare($conn, $sqlBalance);

        mysqli_stmt_bind_param($stmtBalance, "i", $userId);
        mysqli_stmt_execute($stmtBalance);

        $resultBalance = mysqli_stmt_get_result($stmtBalance);
        $rowBalance = mysqli_fetch_assoc($resultBalance);

        $_SESSION['balance'] = $rowBalance['balance'];

        mysqli_stmt_close($stmtBalance);

        $_SESSION['success'] = "Transaction added successfully!";

    } else {
        $_SESSION['error'] = "Transaction could not be added.";
    }

    mysqli_stmt_close($stmt);

    header("Location: main.php");
    exit;
}

// STEP 2: CURRENT MONTH
$currentMonth = $_GET['month'] ?? date('Y-m');

if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $currentMonth)) {
    $currentMonth = date('Y-m');
}

// STEP 3: TOTAL EXPENSE
$sqlExpenseTotal = "SELECT COALESCE(SUM(amount), 0) AS total_expense
                    FROM transactions
                    WHERE user_id = ?
                    AND type = 'expense'";

$stmtExpenseTotal = mysqli_prepare($conn, $sqlExpenseTotal);
mysqli_stmt_bind_param($stmtExpenseTotal, "i", $userId);
mysqli_stmt_execute($stmtExpenseTotal);

$resultExpenseTotal = mysqli_stmt_get_result($stmtExpenseTotal);
$rowExpenseTotal = mysqli_fetch_assoc($resultExpenseTotal);

$totalExpense = (float)$rowExpenseTotal['total_expense'];
mysqli_stmt_close($stmtExpenseTotal);

// STEP 4: MONTHLY EXPENSE
$sqlMonthlyExpense = "SELECT COALESCE(SUM(amount), 0) AS monthly_expense
                      FROM transactions
                      WHERE user_id = ?
                      AND type = 'expense'
                      AND DATE_FORMAT(created_at, '%Y-%m') = ?";

$stmtMonthlyExpense = mysqli_prepare($conn, $sqlMonthlyExpense);

mysqli_stmt_bind_param(
    $stmtMonthlyExpense,
    "is",
    $userId,
    $currentMonth
);

mysqli_stmt_execute($stmtMonthlyExpense);

$resultMonthlyExpense = mysqli_stmt_get_result($stmtMonthlyExpense);
$rowMonthlyExpense = mysqli_fetch_assoc($resultMonthlyExpense);

$monthlyExpense = (float)$rowMonthlyExpense['monthly_expense'];
mysqli_stmt_close($stmtMonthlyExpense);

// STEP 5: MONTHLY INCOME
$sqlMonthlyIncome = "SELECT COALESCE(SUM(amount), 0) AS monthly_income
                     FROM transactions
                     WHERE user_id = ?
                     AND type = 'income'
                     AND DATE_FORMAT(created_at, '%Y-%m') = ?";

$stmtMonthlyIncome = mysqli_prepare($conn, $sqlMonthlyIncome);

mysqli_stmt_bind_param(
    $stmtMonthlyIncome,
    "is",
    $userId,
    $currentMonth
);

mysqli_stmt_execute($stmtMonthlyIncome);

$resultMonthlyIncome = mysqli_stmt_get_result($stmtMonthlyIncome);
$rowMonthlyIncome = mysqli_fetch_assoc($resultMonthlyIncome);

$monthlyIncome = (float)$rowMonthlyIncome['monthly_income'];
mysqli_stmt_close($stmtMonthlyIncome);

// MONTHLY BALANCE
$monthlyBalance = $monthlyIncome - $monthlyExpense;

// STEP 6: TOTAL INCOME
$sqlIncomeTotal = "SELECT COALESCE(SUM(amount), 0) AS total_income
                   FROM transactions
                   WHERE user_id = ?
                   AND type = 'income'";

$stmtIncomeTotal = mysqli_prepare($conn, $sqlIncomeTotal);
mysqli_stmt_bind_param($stmtIncomeTotal, "i", $userId);
mysqli_stmt_execute($stmtIncomeTotal);

$resultIncomeTotal = mysqli_stmt_get_result($stmtIncomeTotal);
$rowIncomeTotal = mysqli_fetch_assoc($resultIncomeTotal);

$totalIncome = (float)$rowIncomeTotal['total_income'];
mysqli_stmt_close($stmtIncomeTotal);

// TOTAL BALANCE
$totalBalance = $totalIncome - $totalExpense;

// STEP 7: FETCH USER'S MONTHLY BUDGET
$sqlBudget = "SELECT budget_amount
              FROM budgets
              WHERE user_id = ?
              AND month = ?";

$stmtBudget = mysqli_prepare($conn, $sqlBudget);

mysqli_stmt_bind_param(
    $stmtBudget,
    "is",
    $userId,
    $currentMonth
);

mysqli_stmt_execute($stmtBudget);

$resultBudget = mysqli_stmt_get_result($stmtBudget);
$rowBudget = mysqli_fetch_assoc($resultBudget);

$budgetAmount = (float)($rowBudget['budget_amount'] ?? 0);
mysqli_stmt_close($stmtBudget);

// REMAINING BUDGET
$remainingBudget = $budgetAmount - $monthlyExpense;

$budgetPercentage = $budgetAmount > 0
    ? ($monthlyExpense / $budgetAmount) * 100
    : 0;

$progressWidth = min(100, $budgetPercentage);

// STEP 8: SEARCH AND FILTER
$search = trim($_GET['search'] ?? '');
$type = $_GET['type'] ?? '';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

if (!in_array($type, ['', 'income', 'expense'], true)) {
    $type = '';
}

if (
    $startDate !== '' &&
    $endDate !== '' &&
    $startDate > $endDate
) {
    $_SESSION['error'] = "Start Date cannot be greater than End Date!";
    header("Location: main.php");
    exit;
}

// PAGINATION
$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

// USER-WISE BASE QUERY
$sql = "SELECT * FROM transactions WHERE user_id = ?";
$countSql = "SELECT COUNT(*) AS total FROM transactions WHERE user_id = ?";

$params = [$userId];
$paramTypes = "i";

if ($search !== '') {
    $sql .= " AND description LIKE ?";
    $countSql .= " AND description LIKE ?";

    $params[] = "%" . $search . "%";
    $paramTypes .= "s";
}

if ($type !== '') {
    $sql .= " AND type = ?";
    $countSql .= " AND type = ?";

    $params[] = $type;
    $paramTypes .= "s";
}

if ($startDate !== '') {
    $sql .= " AND DATE(created_at) >= ?";
    $countSql .= " AND DATE(created_at) >= ?";

    $params[] = $startDate;
    $paramTypes .= "s";
}

if ($endDate !== '') {
    $sql .= " AND DATE(created_at) <= ?";
    $countSql .= " AND DATE(created_at) <= ?";

    $params[] = $endDate;
    $paramTypes .= "s";
}
foreach ([$startDate, $endDate] as $date) {
    if (
        $date !== '' &&
        (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ||
            !checkdate(
                (int) substr($date, 5, 2),
                (int) substr($date, 8, 2),
                (int) substr($date, 0, 4)
            )
        )
    ) {
        $_SESSION['error'] = "Invalid date selected.";
        header("Location: main.php");
        exit;
    }
}
// STEP 9: COUNT USER'S RECORDS
$countStmt = mysqli_prepare($conn, $countSql);

$countParams = $params;
$countTypes = $paramTypes;

mysqli_stmt_bind_param(
    $countStmt,
    $countTypes,
    ...$countParams
);

mysqli_stmt_execute($countStmt);

$countResult = mysqli_stmt_get_result($countStmt);
$countRow = mysqli_fetch_assoc($countResult);

$totalRecords = (int)$countRow['total'];
mysqli_stmt_close($countStmt);

$totalPages = (int)ceil($totalRecords / $limit);

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $limit;

// STEP 10: FETCH USER'S TRANSACTIONS
$sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";

$queryParams = $params;
$queryTypes = $paramTypes;

$queryParams[] = $limit;
$queryParams[] = $offset;
$queryTypes .= "ii";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    $queryTypes,
    ...$queryParams
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// CURRENCY FORMAT FUNCTION
function formatIndianCurrency($amount)
{
    $amount = number_format((float)$amount, 2, '.', '');

    $parts = explode('.', $amount);
    $number = $parts[0];
    $decimal = $parts[1];

    if (strlen($number) > 3) {
        $lastThree = substr($number, -3);
        $remaining = substr($number, 0, -3);

        $remaining = preg_replace(
            '/\B(?=(\d{2})+(?!\d))/',
            ',',
            $remaining
        );

        $number = $remaining . ',' . $lastThree;
    }

    return $number . '.' . $decimal;
}
?>

<?php include __DIR__ . '/include/header.php'; ?>


<h1>Expense Tracker Dashboard</h1>

<div class="summary-cards">
    <div class="summary-card">
        <h3>Total Income</h3>
        <p><?php echo displayCurrency($totalIncome); ?></p>
    </div>
    <div class="summary-card">
        <h3>Total Expense</h3>
        <p><?php echo displayCurrency($totalExpense); ?></p>
    </div>



    <div class="summary-card">
        <h3>Remaining Balance</h3>
        <p><?php echo displayCurrency($totalBalance); ?></p>
    </div>

</div>
<h2>Monthly Overview</h2>

<form method="GET" action="main.php" class="month-filter">

    <label for="month">Select Month:</label>

    <input
        type="month"
        name="month"
        id="month"
        value="<?= htmlspecialchars($currentMonth, ENT_QUOTES, 'UTF-8') ?>"
        required
    >

    <button type="submit">View Report</button>

</form>

<div class="summary-cards">
    <div class="summary-card">
        <h3>Monthly Income</h3>
        <p><?php echo displayCurrency($monthlyIncome); ?></p>
    </div>

    <div class="summary-card">
        <h3>Monthly Expense</h3>
        <p><?php echo displayCurrency($monthlyExpense); ?></p>
    </div>

    <div class="summary-card">
        <h3>Monthly Balance</h3>
        <p><?php echo displayCurrency($monthlyBalance); ?></p>
    </div>
</div>

<!-- Monthly Budget Summary -->

<div class="budget-dashboard-card">

    <div class="budget-dashboard-heading">
        <div>
            <h2>Monthly Budget</h2>
            <p>Your current month spending summary</p>
        </div>

        <a href="budget.php">Manage Budget</a>
    </div>

    <?php if ($budgetAmount > 0): ?>

        <div class="budget-dashboard-stats">

            <div>
                <span>Budget Limit</span>
                <h3><?= displayCurrency($budgetAmount) ?></h3>
            </div>

            <div>
                <span>Spent</span>
                <h3><?= displayCurrency($monthlyExpense) ?></h3>
            </div>

            <div>
                <span>Remaining</span>
                <h3 class="<?= $remainingBudget < 0 ? 'over-budget' : 'within-budget' ?>">
                    <?= displayCurrency($remainingBudget) ?>
                </h3>
            </div>

        </div>

        <div class="budget-dashboard-progress-info">
            <span>Budget Used</span>
            <strong><?= number_format($budgetPercentage, 1) ?>%</strong>
        </div>

        <div class="budget-dashboard-progress">
            <div
                class="budget-dashboard-progress-fill"
                style="
width: <?= $progressWidth ?>%;              
      background: <?= $remainingBudget < 0 ? '#dc2626' : '#16a34a' ?>;">
            </div>
        </div>

        <?php if ($remainingBudget < 0): ?>

            <p class="budget-dashboard-alert danger">
                Budget exceeded by
                <?= displayCurrency(abs($remainingBudget)) ?>!
            </p>

        <?php else: ?>

            <p class="budget-dashboard-alert success">
                You are within your monthly budget.
            </p>

        <?php endif; ?>

    <?php else: ?>

        <p class="budget-dashboard-alert">
            No budget set for this month.
            <a href="budget.php">Set your budget</a>
        </p>

    <?php endif; ?>

</div>

<?php if (isset($_SESSION['success'])) {
    echo '<div class="success-message">';
    echo htmlspecialchars($_SESSION['success'], ENT_QUOTES, 'UTF-8');
    echo '</div>';

    unset($_SESSION['success']);
}

if (isset($_SESSION['error'])) {
    echo '<div class="error-message">';
    echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8');
    echo '</div>';
    unset($_SESSION['error']);
}

if (isset($_SESSION['balance'])) {

    $balance = $_SESSION['balance'];

    if ($balance > 0) {
        $message = "Remaining Balance";
        $status = "positive";
    } elseif ($balance < 0) {
        $message = "Negative Balance";
        $status = "negative";
    } else {
        $message = "Your Balance";
        $status = "zero";
    }
?>

    <div class="balance-alert <?php echo $status; ?>">
        <h3><?php echo $message; ?></h3>
        <p><?php echo displayCurrency($balance); ?></p>
    </div>

<?php
    unset($_SESSION['balance']);
}
?>
<!-- STEP 8: HTML Form -->


<form action="" method="POST" class="transaction-form" novalidate>

    <input type="hidden" name="csrf_token"
        value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

    <label for="transaction_type">Transaction Type</label>
    <select name="transaction_type" id="transaction_type" required>
        <option value="">Select Type</option>
        <option value="income">Income</option>
        <option value="expense">Expense</option>
    </select>

    <label for="amount">Amount</label>
    <input type="number" id="amount" name="amount"
        min="0.01" step="0.01" placeholder="Enter amount" required>

    <label for="description">Description</label>

    <input type="text" id="description" name="description"
        placeholder="e.g. Monthly Salary or Grocery" required
        maxlength="255">

    <small id="charCount">0 / 255 characters</small>

    <p id="transactionPreview">
        Select type and enter amount to see preview.
    </p>
    <button type="submit">Add Transaction</button>

</form>


<?php include __DIR__ . '/include/footer.php'; ?>


<!-- // Learning Git - My first change -->