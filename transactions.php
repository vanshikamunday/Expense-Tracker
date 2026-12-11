
<?php
// 1. Authentication
require_once __DIR__ . '/include/auth.php';

$userId = (int) $_SESSION['user_id'];

include_once __DIR__ . '/include/currency.php';
require_once __DIR__ . '/config/db.php';

// 2. CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 3. Delete Transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_transaction'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        die("Invalid CSRF Token!");
    }

    $delete_id = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);

    if (!$delete_id || $delete_id <= 0) {
        $_SESSION['error'] = "Invalid transaction ID.";
        header("Location: transactions.php");
        exit;
    }

    // Delete only the logged-in user's transaction
    $stmtDelete = mysqli_prepare(
        $conn,
        "DELETE FROM transactions WHERE id = ? AND user_id = ?"
    );

    if (!$stmtDelete) {
        $_SESSION['error'] = "Unable to process delete request.";
        header("Location: transactions.php");
        exit;
    }

    mysqli_stmt_bind_param($stmtDelete, "ii", $delete_id, $userId);

    if (
        mysqli_stmt_execute($stmtDelete) &&
        mysqli_stmt_affected_rows($stmtDelete) > 0
    ) {
        $_SESSION['success'] = "Transaction deleted successfully!";
    } else {
        $_SESSION['error'] = "Transaction could not be deleted.";
    }

    mysqli_stmt_close($stmtDelete);

    header("Location: transactions.php");
    exit;
}

// 4. Search and Filters
$search = trim($_GET['search'] ?? '');
$type = $_GET['type'] ?? '';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

if (!in_array($type, ['', 'income', 'expense'], true)) {
    $type = '';
}

// Date validation
$validDate = function ($date) {
    if ($date === '') {
        return true;
    }

    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
    $errors = DateTime::getLastErrors();

    return $parsedDate !== false
        && $parsedDate->format('Y-m-d') === $date
        && ($errors === false ||
            ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
};

if (!$validDate($startDate) || !$validDate($endDate)) {
    $_SESSION['error'] = "Please enter valid dates.";
    header("Location: transactions.php");
    exit;
}

if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
    $_SESSION['error'] = "Start Date cannot be greater than End Date!";
    header("Location: transactions.php");
    exit;
}

// 5. Pagination
$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

// Base queries: only logged-in user's transactions
$sql = "SELECT * FROM transactions WHERE user_id = ?";
$countSql = "SELECT COUNT(*) AS total FROM transactions WHERE user_id = ?";

$params = [$userId];
$paramTypes = "i";

// Search filter
if ($search !== '') {
    $sql .= " AND description LIKE ?";
    $countSql .= " AND description LIKE ?";

    $params[] = "%" . $search . "%";
    $paramTypes .= "s";
}

// Type filter
if ($type !== '') {
    $sql .= " AND type = ?";
    $countSql .= " AND type = ?";

    $params[] = $type;
    $paramTypes .= "s";
}

// Start date filter
if ($startDate !== '') {
    $sql .= " AND DATE(created_at) >= ?";
    $countSql .= " AND DATE(created_at) >= ?";

    $params[] = $startDate;
    $paramTypes .= "s";
}

// End date filter
if ($endDate !== '') {
    $sql .= " AND DATE(created_at) <= ?";
    $countSql .= " AND DATE(created_at) <= ?";

    $params[] = $endDate;
    $paramTypes .= "s";
}

// 6. Count Records
$countStmt = mysqli_prepare($conn, $countSql);

mysqli_stmt_bind_param($countStmt, $paramTypes, ...$params);
mysqli_stmt_execute($countStmt);

$countResult = mysqli_stmt_get_result($countStmt);
$countRow = mysqli_fetch_assoc($countResult);

$totalRecords = (int) $countRow['total'];

mysqli_stmt_close($countStmt);

$totalPages = (int) ceil($totalRecords / $limit);

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $limit;

// 7. Fetch Records
$sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";

$finalParams = $params;
$finalTypes = $paramTypes . "ii";

$finalParams[] = $limit;
$finalParams[] = $offset;

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, $finalTypes, ...$finalParams);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<?php include __DIR__ . '/include/header.php'; ?>

    <main class="main-content">

        <h1>All Transactions</h1>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="success-message">
                <?php echo htmlspecialchars($_SESSION['success'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <form action="" method="GET" class="search-form">

            <input type="text"
                name="search"
                placeholder="Search by description..."
                value="<?php echo htmlspecialchars($search); ?>">

            <select name="type">
                <option value="">All Transactions</option>
                <option value="income" <?php echo $type === 'income' ? 'selected' : ''; ?>>
                    Income
                </option>
                <option value="expense" <?php echo $type === 'expense' ? 'selected' : ''; ?>>
                    Expense
                </option>
            </select>

            <input type="date" name="start_date"
                value="<?php echo htmlspecialchars($startDate); ?>">

            <input type="date" name="end_date"
                value="<?php echo htmlspecialchars($endDate); ?>">

            <button type="submit">Search</button>
            <a href="transactions.php" class="clear-btn">Clear</a>

<a href="export.php?search=<?= urlencode($_GET['search'] ?? '') ?>&type=<?= urlencode($_GET['type'] ?? '') ?>&from_date=<?= urlencode($_GET['from_date'] ?? '') ?>&to_date=<?= urlencode($_GET['to_date'] ?? '') ?>"
   class="export-btn">
    Download CSV
</a>
        </form>

        <p>Total Records: <?php echo $totalRecords; ?></p>

        <table class="transactions-table">
            <tr>
                <th>Type</th>
                <th>Amount</th>
                <th>Description</th>
                <th>Date</th>
                <th>Action</th>
            </tr>

            <?php if (mysqli_num_rows($result) > 0): ?>

                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td>
                            <span class="transaction-badge <?php echo htmlspecialchars($row['type']); ?>">
                                <?php echo ucfirst($row['type']); ?>
                            </span>
                        </td>

                        <td>₹<?php echo number_format((float)$row['amount'], 2); ?></td>

                        <td><?php echo htmlspecialchars($row['description']); ?></td>

                        <td><?php echo htmlspecialchars($row['created_at']); ?></td>

                        <td>
                            <div class="action-buttons">
                                <a href="edit.php?id=<?php echo (int)$row['id']; ?>"
                                   class="edit-btn">Edit</a>

                                <form action="" method="POST" class="delete-form">
                                    <input type="hidden" name="csrf_token"
                                        value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                    <input type="hidden" name="delete_id"
                                        value="<?php echo (int)$row['id']; ?>">

                                    <button type="submit" name="delete_transaction">
                                        Delete
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                    <td colspan="5" class="no-records">
                        No transactions found!
                    </td>
                </tr>
            <?php endif; ?>
        </table>

        <?php
        $queryParams = $_GET;
        unset($queryParams['page']);
        ?>

        <div class="pagination">

            <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($queryParams, ['page' => $page - 1])); ?>">
                    ← Previous
                </a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?<?php echo http_build_query(array_merge($queryParams, ['page' => $i])); ?>"
                   class="<?php echo $page === $i ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?<?php echo http_build_query(array_merge($queryParams, ['page' => $page + 1])); ?>">
                    Next →
                </a>
            <?php endif; ?>

        </div>

    </main>
<?php include __DIR__ . '/include/footer.php'; ?>