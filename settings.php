
<?php
// 1. Authentication
require_once __DIR__ . '/include/auth.php';

// 2. Currency and database
include_once __DIR__ . '/include/currency.php';
require_once __DIR__ . '/config/db.php';

// 3. CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$allowedCurrencies = [
    'INR' => '₹ Indian Rupee',
    'USD' => '$ US Dollar',
    'EUR' => '€ Euro'
];

// 4. Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit("Invalid CSRF Token!");
    }

    $currency = $_POST['currency'] ?? '';

    if (array_key_exists($currency, $allowedCurrencies)) {
        $_SESSION['currency'] = $currency;
        $_SESSION['success'] = "Currency preference saved successfully!";
    } else {
        $_SESSION['error'] = "Please select a valid currency.";
    }

    header("Location: settings.php");
    exit;
}

// 5. Current user's session currency
$currentCurrency = $_SESSION['currency'] ?? 'INR';

// 6. Load Header
include __DIR__ . '/include/header.php';
?>

<h1>Settings</h1>

<?php if (isset($_SESSION['success'])): ?>
    <div class="success-message">
        <?= htmlspecialchars($_SESSION['success']) ?>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="error-message">
        <?= htmlspecialchars($_SESSION['error']) ?>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<div class="summary-card">

    <h2>Currency Preference</h2>

    <p>Select your preferred currency.</p>

    <form method="POST" action="" class="transaction-form">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
        >

        <label for="currency">Select Currency</label>

        <select name="currency" id="currency" required>

            <?php foreach ($allowedCurrencies as $code => $name): ?>

                <option
                    value="<?= htmlspecialchars($code) ?>"
                    <?= $currentCurrency === $code ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($name) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit">Save Settings</button>

    </form>

</div>

<?php include __DIR__ . '/include/footer.php'; ?>
