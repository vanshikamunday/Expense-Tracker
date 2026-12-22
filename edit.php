
<?php
// 1. Authentication
require_once __DIR__ . '/include/auth.php';

$userId = (int) $_SESSION['user_id'];

// 2. Load currency and database
include_once __DIR__ . '/include/currency.php';
require_once __DIR__ . '/config/db.php';

// 3. CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 4. Validate transaction ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    die("Invalid transaction ID!");
}

// 5. Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF verification
   if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit("Invalid CSRF Token!");
}

    $type = $_POST['type'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $description = trim($_POST['description'] ?? '');

    // Server-side validation
    if (
        !in_array($type, ['income', 'expense'], true) ||
        !preg_match('/^\d+(\.\d{1,2})?$/', (string)$amount) ||
        (float)$amount <= 0 ||
        (float)$amount > 99999999.99 ||
        $description === '' ||
        strlen($description) > 255
    ) {
        $_SESSION['error'] = "Please enter valid transaction details.";
        header("Location: edit.php?id=" . $id);
        exit;
    }

    // Update only the logged-in user's transaction
    $stmtUpdate = mysqli_prepare(
        $conn,
        "UPDATE transactions
         SET type = ?, amount = ?, description = ?
         WHERE id = ? AND user_id = ?"
    );

    if (!$stmtUpdate) {
        $_SESSION['error'] = "Unable to prepare update.";
        header("Location: edit.php?id=" . $id);
        exit;
    }

    mysqli_stmt_bind_param(
        $stmtUpdate,
        "sdsii",
        $type,
        $amount,
        $description,
        $id,
        $userId
    );

    if (mysqli_stmt_execute($stmtUpdate)) {
        if (mysqli_stmt_affected_rows($stmtUpdate) >= 0) {
            $_SESSION['success'] = "Transaction updated successfully!";
        } else {
            $_SESSION['error'] = "Unable to update transaction.";
        }
    } else {
        $_SESSION['error'] = "Unable to update transaction.";
    }

    mysqli_stmt_close($stmtUpdate);

    header("Location: transactions.php");
    exit;
}

// 6. Fetch only the logged-in user's transaction
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM transactions WHERE id = ? AND user_id = ?"
);

if (!$stmt) {
    die("Unable to prepare transaction query.");
}

mysqli_stmt_bind_param($stmt, "ii", $id, $userId);

if (!mysqli_stmt_execute($stmt)) {
    die("Unable to fetch transaction.");
}

$result = mysqli_stmt_get_result($stmt);
$transaction = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$transaction) {
    http_response_code(404);
    die("Transaction not found!");
}
?>

<?php include __DIR__ . '/include/header.php'; ?>

    <main class="main-content">

        <h1>Edit Transaction</h1>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="error-message">
               <?php
echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8');
unset($_SESSION['error']);
?>
            </div>
        <?php endif; ?>

        <form method="POST" class="transaction-form" novalidate>

           <input
    type="hidden"
    name="csrf_token"
    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
>

            <label for="type">Transaction Type</label>

            <select name="type" id="type" required>
                <option value="income"
                    <?php echo $transaction['type'] === 'income' ? 'selected' : ''; ?>>
                    Income
                </option>

                <option value="expense"
                    <?php echo $transaction['type'] === 'expense' ? 'selected' : ''; ?>>
                    Expense
                </option>
            </select>

            <label for="amount">Amount</label>

            <input type="number"
                name="amount"
                id="amount"
                step="0.01"
                min="0.01"
                required
                value="<?= htmlspecialchars((string)$transaction['amount'], ENT_QUOTES, 'UTF-8') ?>">

            <label for="description">Description</label>

            <input type="text"
                name="description"
                id="description"
                maxlength="255"
                required
                value="<?= htmlspecialchars($transaction['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit">Save Changes</button>

            <a href="main.php">Cancel and Go Back</a>

        </form>

    </main>

<?php include __DIR__ . '/include/footer.php'; ?>