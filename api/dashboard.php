<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
check_auth();

$db = Database::getConnection();
$userId = (int)$_SESSION['user_id'];
$currentMonth = (int)date('m');
$currentYear = (int)date('Y');

try {
    // 1. Get Total Balance across all accounts
    $stmtBalance = $db->prepare("SELECT SUM(balance) as total FROM accounts WHERE user_id = ?");
    $stmtBalance->execute([$userId]);
    $totalBalance = (float)($stmtBalance->fetch()['total'] ?? 0);

    // 2. Get Monthly Income & Expense
    $stmtMonthly = $db->prepare("
        SELECT type, SUM(amount) as total 
        FROM transactions 
        WHERE user_id = ? AND MONTH(transaction_date) = ? AND YEAR(transaction_date) = ?
        GROUP BY type
    ");
    $stmtMonthly->execute([$userId, $currentMonth, $currentYear]);
    
    $monthlyIncome = 0.0;
    $monthlyExpense = 0.0;
    foreach ($stmtMonthly->fetchAll() as $row) {
        if ($row['type'] === 'Income') $monthlyIncome = (float)$row['total'];
        if ($row['type'] === 'Expense') $monthlyExpense = (float)$row['total'];
    }

    // 3. Category Distribution (Pie Chart Data for current month)
    $stmtCat = $db->prepare("
        SELECT c.name, c.color, SUM(t.amount) as total 
        FROM transactions t
        JOIN categories c ON t.category_id = c.id
        WHERE t.user_id = ? AND t.type = 'Expense' AND MONTH(t.transaction_date) = ? AND YEAR(t.transaction_date) = ?
        GROUP BY c.id
        ORDER BY total DESC
    ");
    $stmtCat->execute([$userId, $currentMonth, $currentYear]);
    
    $catLabels = [];
    $catData = [];
    $catColors = [];
    foreach ($stmtCat->fetchAll() as $row) {
        $catLabels[] = $row['name'];
        $catData[] = (float)$row['total'];
        $catColors[] = $row['color'];
    }

    echo json_encode([
        'status' => true,
        'data' => [
            'kpi' => [
                'total_balance' => $totalBalance,
                'monthly_income' => $monthlyIncome,
                'monthly_expense' => $monthlyExpense
            ],
            'charts' => [
                'category' => [
                    'labels' => $catLabels,
                    'data' => $catData,
                    'colors' => $catColors
                ]
            ]
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => false, 'message' => $e->getMessage()]);
}