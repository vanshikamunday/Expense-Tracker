
<?php
// Authentication
require_once __DIR__ . '/include/auth.php';

$userId = (int) $_SESSION['user_id'];

include_once __DIR__ . '/include/currency.php';
require_once __DIR__ . '/config/db.php';

// Fetch only logged-in user's budgets and expenses
$sql = "SELECT
            b.month,
            b.budget_amount,
            COALESCE(SUM(t.amount), 0) AS total_expense
        FROM budgets b
        LEFT JOIN transactions t
            ON t.user_id = b.user_id
            AND t.created_at >= CONCAT(b.month, '-01')
            AND t.created_at < DATE_ADD(
                CONCAT(b.month, '-01'),
                INTERVAL 1 MONTH
            )
            AND t.type = 'expense'
        WHERE b.user_id = ?
        GROUP BY b.id, b.month, b.budget_amount
        ORDER BY b.month DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to prepare budget history query.");
}

mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die("Unable to fetch budget history.");
}

mysqli_stmt_close($stmt);


include __DIR__ . '/include/header.php';
?>

<div class="budget-page">

    <h1>Budget History</h1>
    <p>Compare your monthly budget and expenses.</p>

    <div class="budget-form-card">

        <h2>Monthly Records</h2>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Budget</th>
                        <th>Spent</th>
                        <th>Remaining</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <?php
                            $budget = (float)$row['budget_amount'];
                            $spent = (float)$row['total_expense'];
                            $remaining = $budget - $spent;
                            ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars(
                                        date('F Y', strtotime($row['month'] . '-01')),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td><?= displayCurrency($budget) ?></td>

                                <td><?= displayCurrency($spent) ?></td>

                                <td class="<?= $remaining < 0 ? 'over-budget' : 'within-budget' ?>">
                                    <?= displayCurrency($remaining) ?>
                                </td>

                                <td>
                                    <?php if ($remaining < 0): ?>
                                        <span class="over-budget">Exceeded</span>
                                    <?php else: ?>
                                        <span class="within-budget">Within Budget</span>
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5">No budget history available.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>

    </div>

</div>

<?php
mysqli_close($conn);
include __DIR__ . '/include/footer.php';
?>