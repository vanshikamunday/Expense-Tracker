
<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar">

    <div class="sidebar-brand">
        <div class="brand-icon">E</div>
        <h2>Expense<span>Pro</span></h2>
    </div>

    <p class="sidebar-label">MAIN MENU</p>

    <nav class="sidebar-nav">

        <a href="main.php"
           class="<?= $currentPage === 'main.php' ? 'active' : '' ?>">
            <span class="nav-icon">▦</span>
            <span>Dashboard</span>
        </a>

        <a href="transactions.php"
           class="<?= $currentPage === 'transactions.php' ? 'active' : '' ?>">
            <span class="nav-icon">↔</span>
            <span>Transactions</span>
        </a>

        <a href="reports.php"
           class="<?= $currentPage === 'reports.php' ? 'active' : '' ?>">
            <span class="nav-icon">▥</span>
            <span>Reports</span>
        </a>

        <p class="sidebar-label secondary-label">FINANCE</p>

        <a href="budget.php"
           class="<?= $currentPage === 'budget.php' ? 'active' : '' ?>">
            <span class="nav-icon">◎</span>
            <span>Monthly Budget</span>
        </a>

        <a href="budget-history.php"
           class="<?= $currentPage === 'budget-history.php' ? 'active' : '' ?>">
            <span class="nav-icon">◷</span>
            <span>Budget History</span>
        </a>

        <p class="sidebar-label secondary-label">PREFERENCES</p>

        <a href="settings.php"
           class="<?= $currentPage === 'settings.php' ? 'active' : '' ?>">
            <span class="nav-icon">⚙</span>
            <span>Settings</span>
        </a>

        <form action="/expense-tracker/logout.php" method="POST">
    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>"
    >

    <button type="submit" class="logout-link">
        <span class="nav-icon">↪</span>
        <span>Logout</span>
    </button>
</form>

    </nav>

    <div class="sidebar-footer">
        <div class="footer-icon">₹</div>
        <div>
            <strong>
                <?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?>
            </strong>
            <small>Manage your money better</small>
        </div>
    </div>

</aside>
