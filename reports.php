
<?php
// 1. Authentication
require_once __DIR__ . '/include/auth.php';

$userId = (int) $_SESSION['user_id'];

// 2. Currency and database
include_once __DIR__ . '/include/currency.php';
require_once __DIR__ . '/config/db.php';

// 3. Monthly Report - logged-in user only
$sqlMonthly = "SELECT
    DATE_FORMAT(created_at, '%Y-%m') AS month,
    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income,
    COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense
    FROM transactions
    WHERE user_id = ?
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC";

$stmtMonthly = mysqli_prepare($conn, $sqlMonthly);
mysqli_stmt_bind_param($stmtMonthly, "i", $userId);
mysqli_stmt_execute($stmtMonthly);

$resultMonthly = mysqli_stmt_get_result($stmtMonthly);

if (!$resultMonthly) {
    die("Unable to fetch monthly report.");
}

$monthlyRows = [];

while ($row = mysqli_fetch_assoc($resultMonthly)) {
    $monthlyRows[] = $row;
}

mysqli_stmt_close($stmtMonthly);

// 4. Overall Totals - logged-in user only
$sqlTotals = "SELECT
    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income,
    COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense
    FROM transactions
    WHERE user_id = ?";

$stmtTotals = mysqli_prepare($conn, $sqlTotals);
mysqli_stmt_bind_param($stmtTotals, "i", $userId);
mysqli_stmt_execute($stmtTotals);

$resultTotals = mysqli_stmt_get_result($stmtTotals);

if (!$resultTotals) {
    die("Unable to fetch financial totals.");
}

$totals = mysqli_fetch_assoc($resultTotals);

$totalIncome = (float)$totals['income'];
$totalExpense = (float)$totals['expense'];
$totalBalance = $totalIncome - $totalExpense;

mysqli_stmt_close($stmtTotals);

// 5. Yearly Report - logged-in user only
$sqlYearly = "SELECT
    YEAR(created_at) AS year,
    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income,
    COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense
    FROM transactions
    WHERE user_id = ?
    GROUP BY YEAR(created_at)
    ORDER BY year DESC";

$stmtYearly = mysqli_prepare($conn, $sqlYearly);
mysqli_stmt_bind_param($stmtYearly, "i", $userId);
mysqli_stmt_execute($stmtYearly);

$resultYearly = mysqli_stmt_get_result($stmtYearly);

if (!$resultYearly) {
    die("Unable to fetch yearly report.");
}

// 6. Chart Data - chronological order
$chartRows = array_reverse($monthlyRows);

$chartLabels = [];
$incomeData = [];
$expenseData = [];
$balanceData = [];

foreach ($chartRows as $row) {

    $chartLabels[] = date(
        'M Y',
        strtotime($row['month'] . '-01')
    );

    $incomeData[] = (float)$row['income'];
    $expenseData[] = (float)$row['expense'];

    $balanceData[] =
        (float)$row['income'] - (float)$row['expense'];
}

// 7. Currency symbol for chart tooltips
$currency = $_SESSION['currency'] ?? 'INR';

$currencySymbols = [
    'INR' => '₹',
    'USD' => '$',
    'EUR' => '€'
];

$currencySymbol = $currencySymbols[$currency] ?? '₹';

?>

<?php include __DIR__ . '/include/header.php'; ?>

<h1>Financial Reports</h1>

<!-- Summary Cards -->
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
        <h3>Net Balance</h3>
        <p><?php echo displayCurrency($totalBalance); ?></p>
    </div>

</div>

<!-- Analytics Charts -->
<h2>Financial Analytics</h2>

<div class="summary-cards">

    <div class="summary-card">
        <h3>Monthly Income vs Expense</h3>
        <canvas id="incomeExpenseChart"></canvas>
    </div>

    <div class="summary-card">
        <h3>Income vs Expense Distribution</h3>
        <canvas id="distributionChart"></canvas>
    </div>

</div>

<div class="summary-card">
    <h3>Monthly Balance Trend</h3>
    <canvas id="balanceChart"></canvas>
</div>


<!-- Monthly Report -->
<h2>Monthly Report</h2>

<table class="transactions-table">
    <tr>
        <th>Month</th>
        <th>Income</th>
        <th>Expense</th>
        <th>Balance</th>
    </tr>

    <?php if (!empty($monthlyRows)): ?>

        <?php foreach ($monthlyRows as $row): ?>

            <tr>
                <td>
                    <?php echo date(
                        'F Y',
                        strtotime($row['month'] . '-01')
                    ); ?>
                </td>

                <td>
                    <?php echo displayCurrency($row['income']); ?>
                </td>

                <td>
                    <?php echo displayCurrency($row['expense']); ?>
                </td>

                <td>
                    <?php echo displayCurrency(
                        $row['income'] - $row['expense']
                    ); ?>
                </td>
            </tr>

        <?php endforeach; ?>

    <?php else: ?>

        <tr>
            <td colspan="4">No report data available.</td>
        </tr>

    <?php endif; ?>

</table>


<!-- Yearly Report -->
<h2>Yearly Report</h2>

<table class="transactions-table">

    <tr>
        <th>Year</th>
        <th>Income</th>
        <th>Expense</th>
        <th>Balance</th>
    </tr>

    <?php if (mysqli_num_rows($resultYearly) > 0): ?>

        <?php while ($row = mysqli_fetch_assoc($resultYearly)): ?>

            <tr>
                <td><?php echo (int)$row['year']; ?></td>

                <td>
                    <?php echo displayCurrency($row['income']); ?>
                </td>

                <td>
                    <?php echo displayCurrency($row['expense']); ?>
                </td>

                <td>
                    <?php echo displayCurrency(
                        $row['income'] - $row['expense']
                    ); ?>
                </td>
            </tr>

        <?php endwhile; ?>

    <?php else: ?>

        <tr>
            <td colspan="4">No yearly data available.</td>
        </tr>

    <?php endif; ?>

</table>


<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

// PHP data to JavaScript
const labels = <?php echo json_encode($chartLabels); ?>;

const incomeData = <?php echo json_encode($incomeData); ?>;
const expenseData = <?php echo json_encode($expenseData); ?>;
const balanceData = <?php echo json_encode($balanceData); ?>;

const totalIncome = <?php echo json_encode($totalIncome); ?>;
const totalExpense = <?php echo json_encode($totalExpense); ?>;

const currencySymbol = <?php echo json_encode($currencySymbol); ?>;
const currencyTooltip = {
    callbacks: {
        label: function(context) {
            const label = context.dataset.label || context.label;

            return label + ': ' +
                currencySymbol +
                Number(context.raw).toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
        }
    }
};

// 1. Monthly Income vs Expense Bar Chart
new Chart(document.getElementById("incomeExpenseChart"), {

    type: "bar",

    data: {
        labels: labels,

        datasets: [
            {
                label: "Income",
                data: incomeData
            },
            {
                label: "Expense",
                data: expenseData
            }
        ]
    },

options: {
    responsive: true,
    plugins: {
        tooltip: currencyTooltip
    },
    scales: {
        y: {
            beginAtZero: true
        }
    }
}
});


// 2. Income vs Expense Doughnut Chart
new Chart(document.getElementById("distributionChart"), {

    type: "doughnut",

    data: {
        labels: ["Income", "Expense"],

        datasets: [{
            data: [totalIncome, totalExpense]
        }]
    },

    options: {
    responsive: true,
    plugins: {
        tooltip: currencyTooltip
    }
}

});

// 3. Monthly Balance Trend
new Chart(document.getElementById("balanceChart"), {

    type: "line",

    data: {
        labels: labels,

        datasets: [{
            label: "Monthly Balance",
            data: balanceData,
            tension: 0.3,
            fill: false
        }]
    },

   options: {
    responsive: true,
    plugins: {
        tooltip: currencyTooltip
    },
    scales: {
        y: {
            beginAtZero: true
        }
    }
}

});

</script>

<?php include __DIR__ . '/include/footer.php'; ?>
