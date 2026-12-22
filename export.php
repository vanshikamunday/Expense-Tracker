
<?php
// 1. Authentication
require_once __DIR__ . '/include/auth.php';

$userId = (int) $_SESSION['user_id'];

// 2. Database connection
require_once __DIR__ . '/config/db.php';

// 3. Filters
$search = trim($_GET['search'] ?? '');
$type = $_GET['type'] ?? '';
$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';
if (strlen($search) > 100) {
    http_response_code(400);
    exit("Search text is too long.");
}
// 4. Date validation
function isValidDate($date) {
    if ($date === '') {
        return true;
    }

    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);
    $errors = DateTime::getLastErrors();

    return $dateObject !== false
        && $dateObject->format('Y-m-d') === $date
        && ($errors === false ||
            ($errors['warning_count'] === 0 &&
             $errors['error_count'] === 0));
}

if (!isValidDate($fromDate) || !isValidDate($toDate)) {
    http_response_code(400);
    exit("Invalid date format.");
}

if ($fromDate !== '' && $toDate !== '' && $fromDate > $toDate) {
    http_response_code(400);
    exit("Start date cannot be greater than end date.");
}

if (!in_array($type, ['', 'income', 'expense'], true)) {
    $type = '';
}

// 5. User-specific export query
$sql = "SELECT id, type, amount, description, created_at
        FROM transactions
        WHERE user_id = ?";

$params = [$userId];
$types = "i";

// Search filter
if ($search !== '') {
    $sql .= " AND description LIKE ?";
    $params[] = "%" . $search . "%";
    $types .= "s";
}

// Type filter
if ($type !== '') {
    $sql .= " AND type = ?";
    $params[] = $type;
    $types .= "s";
}

// From date filter
if ($fromDate !== '') {
    $sql .= " AND DATE(created_at) >= ?";
    $params[] = $fromDate;
    $types .= "s";
}

// To date filter
if ($toDate !== '') {
    $sql .= " AND DATE(created_at) <= ?";
    $params[] = $toDate;
    $types .= "s";
}

$sql .= " ORDER BY created_at DESC";

// 6. Prepare query
$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Export query failed.");
}

mysqli_stmt_bind_param($stmt, $types, ...$params);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    die("Unable to export transactions.");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    die("Unable to retrieve export data.");
}

// 7. CSV Download Headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="expensepro_transactions.csv"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$output = fopen('php://output', 'w');

if ($output === false) {
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    exit("Unable to create CSV output.");
}

// Excel-friendly UTF-8 BOM
fwrite($output, "\xEF\xBB\xBF");

// CSV headings
fputcsv($output, [
    'ID',
    'Type',
    'Amount',
    'Description',
    'Date'
]);

// 8. Protect CSV from formula injection
function safeCsvValue($value) {
    $value = (string)$value;

    // Remove leading control characters and spaces for checking
    if (preg_match('/^[\x00-\x20]*[=+\-@]/', $value)) {
        return "'" . $value;
    }

    return $value;
}
// 9. Export user transactions
while ($row = mysqli_fetch_assoc($result)) {
    fputcsv($output, [
        $row['id'],
        ucfirst($row['type']),
        $row['amount'],
        safeCsvValue($row['description']),
        $row['created_at']
    ]);
}

// 10. Close resources
fclose($output);
mysqli_stmt_close($stmt);
mysqli_close($conn);

exit;
