<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

check_auth();

$db = Database::getConnection();
$userId = (int)$_SESSION['user_id'];

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');
$type = $_GET['type'] ?? 'All';
$format = $_GET['format'] ?? 'csv'; // default to csv

// Build the query
$query = "
    SELECT t.transaction_date, t.type, c.name AS category, a.name AS account, t.amount, t.description 
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    JOIN accounts a ON t.account_id = a.id
    WHERE t.user_id = :user_id AND t.transaction_date BETWEEN :start_date AND :end_date
";
$params = [':user_id' => $userId, ':start_date' => $startDate, ':end_date' => $endDate];

if ($type === 'Income' || $type === 'Expense') {
    $query .= " AND t.type = :type";
    $params[':type'] = $type;
}
$query .= " ORDER BY t.transaction_date DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate Totals
$totalIncome = 0;
$totalExpense = 0;
foreach ($transactions as $t) {
    if ($t['type'] === 'Income') $totalIncome += $t['amount'];
    if ($t['type'] === 'Expense') $totalExpense += $t['amount'];
}

// ---------------------------------------------------------
// EXPORT FORMAT LOGIC
// ---------------------------------------------------------

$filenameDate = date('Ymd_Hi');

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="SmartFinance_Report_' . $filenameDate . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Date', 'Type', 'Category', 'Account', 'Amount (' . APP_CURRENCY . ')', 'Description']);
    foreach ($transactions as $row) {
        fputcsv($output, [
            $row['transaction_date'], $row['type'], $row['category'], $row['account'], 
            number_format((float)$row['amount'], 2, '.', ''), $row['description']
        ]);
    }
    fclose($output);
    exit();

} elseif ($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="SmartFinance_Report_' . $filenameDate . '.xls"');
    echo '<table border="1">';
    echo '<tr><th colspan="6" style="background-color:#2563EB; color:white; font-size:18px;">SmartFinance Statement (' . $startDate . ' to ' . $endDate . ')</th></tr>';
    echo '<tr><th>Date</th><th>Type</th><th>Category</th><th>Account</th><th>Amount</th><th>Description</th></tr>';
    foreach ($transactions as $row) {
        $color = $row['type'] === 'Income' ? '#10B981' : '#EF4444';
        echo '<tr>';
        echo '<td>' . $row['transaction_date'] . '</td>';
        echo '<td style="color:' . $color . ';">' . $row['type'] . '</td>';
        echo '<td>' . $row['category'] . '</td>';
        echo '<td>' . $row['account'] . '</td>';
        echo '<td>' . number_format((float)$row['amount'], 2, '.', '') . '</td>';
        echo '<td>' . htmlspecialchars((string)$row['description']) . '</td>';
        echo '</tr>';
    }
    echo '<tr><td colspan="4" style="text-align:right; font-weight:bold;">Total Income</td><td colspan="2" style="color:#10B981; font-weight:bold;">' . number_format($totalIncome, 2, '.', '') . '</td></tr>';
    echo '<tr><td colspan="4" style="text-align:right; font-weight:bold;">Total Expense</td><td colspan="2" style="color:#EF4444; font-weight:bold;">' . number_format($totalExpense, 2, '.', '') . '</td></tr>';
    echo '</table>';
    exit();

} elseif ($format === 'pdf') {
    // Generate a clean print-ready HTML page (User can "Save as PDF")
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Financial Report</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 40px; color: #333; }
            .header { text-align: center; border-bottom: 2px solid #2563EB; padding-bottom: 20px; margin-bottom: 30px; }
            .summary { display: flex; justify-content: space-between; margin-bottom: 30px; }
            .summary-box { padding: 15px; border: 1px solid #ddd; width: 45%; border-radius: 8px; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
            th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
            th { background-color: #f8fafc; }
            .text-success { color: #10B981; }
            .text-danger { color: #EF4444; }
            .text-end { text-align: right; }
            @media print { body { padding: 0; } }
        </style>
    </head>
    <body onload="window.print()">
        <div class="header">
            <h2>SmartFinance Statement</h2>
            <p>Period: <strong><?= $startDate ?></strong> to <strong><?= $endDate ?></strong></p>
        </div>
        <div class="summary">
            <div class="summary-box">
                <h4>Total Income</h4>
                <h2 class="text-success"><?= APP_CURRENCY . number_format($totalIncome, 2) ?></h2>
            </div>
            <div class="summary-box">
                <h4>Total Expenses</h4>
                <h2 class="text-danger"><?= APP_CURRENCY . number_format($totalExpense, 2) ?></h2>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Category</th>
                    <th>Account</th>
                    <th>Description</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $t): ?>
                    <tr>
                        <td><?= $t['transaction_date'] ?></td>
                        <td><?= $t['type'] ?></td>
                        <td><?= $t['category'] ?></td>
                        <td><?= $t['account'] ?></td>
                        <td><?= htmlspecialchars((string)$t['description']) ?></td>
                        <td class="text-end <?= $t['type'] === 'Income' ? 'text-success' : 'text-danger' ?>">
                            <?= APP_CURRENCY . number_format((float)$t['amount'], 2) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if(empty($transactions)): ?>
                    <tr><td colspan="6" style="text-align:center;">No transactions found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <p style="text-align:center; font-size:12px; color:#777;">Generated on <?= date('Y-m-d H:i:s') ?> | <?= APP_NAME ?></p>
    </body>
    </html>
    <?php
    exit();
}