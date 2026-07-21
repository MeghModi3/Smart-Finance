<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

check_auth();

$db = Database::getConnection();
$userId = (int)$_SESSION['user_id'];

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');
$typeFilter = $_GET['type'] ?? 'All';

$query = "
    SELECT t.*, c.name AS category_name, c.color, a.name AS account_name 
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    JOIN accounts a ON t.account_id = a.id
    WHERE t.user_id = :user_id AND t.transaction_date BETWEEN :start_date AND :end_date
";

$params = [':user_id' => $userId, ':start_date' => $startDate, ':end_date' => $endDate];

if ($typeFilter === 'Income' || $typeFilter === 'Expense') {
    $query .= " AND t.type = :type";
    $params[':type'] = $typeFilter;
}
$query .= " ORDER BY t.transaction_date DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$totalIncome = 0;
$totalExpense = 0;
foreach ($transactions as $t) {
    if ($t['type'] === 'Income') $totalIncome += $t['amount'];
    if ($t['type'] === 'Expense') $totalExpense += $t['amount'];
}

// Generate the base URL for the export buttons
$exportBaseUrl = "export.php?start_date=" . urlencode($startDate) . "&end_date=" . urlencode($endDate) . "&type=" . urlencode($typeFilter);

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0">Financial Reports</h3>
        
        <!-- NEW EXPORT BUTTONS HERE -->
        <div class="d-flex gap-2">
            <a href="<?= $exportBaseUrl ?>&format=csv" class="btn btn-outline-secondary fw-bold" title="Download CSV">
                <i class="bi bi-filetype-csv me-1"></i> CSV
            </a>
            <a href="<?= $exportBaseUrl ?>&format=excel" class="btn btn-success fw-bold" title="Download Excel">
                <i class="bi bi-file-earmark-excel me-1"></i> Excel
            </a>
            <a href="<?= $exportBaseUrl ?>&format=pdf" target="_blank" class="btn btn-danger fw-bold" title="Print / Save PDF">
                <i class="bi bi-file-earmark-pdf me-1"></i> PDF
            </a>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <form method="GET" action="reports.php" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($startDate) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($endDate) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Transaction Type</label>
                    <select name="type" class="form-select">
                        <option value="All" <?= $typeFilter === 'All' ? 'selected' : '' ?>>All Transactions</option>
                        <option value="Income" <?= $typeFilter === 'Income' ? 'selected' : '' ?>>Income Only</option>
                        <option value="Expense" <?= $typeFilter === 'Expense' ? 'selected' : '' ?>>Expense Only</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100 fw-bold">Apply Filter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Blocks -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-3 rounded-4 border-start border-success border-4">
                <span class="text-muted small fw-bold">TOTAL INCOME (FILTERED)</span>
                <h3 class="fw-bold text-success mt-1"><?= APP_CURRENCY . number_format($totalIncome, 2) ?></h3>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-3 rounded-4 border-start border-danger border-4">
                <span class="text-muted small fw-bold">TOTAL EXPENSE (FILTERED)</span>
                <h3 class="fw-bold text-danger mt-1"><?= APP_CURRENCY . number_format($totalExpense, 2) ?></h3>
            </div>
        </div>
    </div>

    <!-- Results Table -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
            <h6 class="fw-bold">Report Preview</h6>
        </div>
        <div class="card-body p-0 mt-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="py-3">Description</th>
                            <th class="py-3">Category</th>
                            <th class="py-3">Account</th>
                            <th class="py-3 text-end px-4">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    No transactions found for this period.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td class="px-4 text-muted small"><?= date('d M, Y', strtotime($t['transaction_date'])) ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($t['description']) ?: '—' ?></td>
                                    <td>
                                        <span class="badge" style="background-color: <?= $t['color'] ?>20; color: <?= $t['color'] ?>;">
                                            <?= htmlspecialchars($t['category_name']) ?>
                                        </span>
                                    </td>
                                    <td class="text-muted small"><?= htmlspecialchars($t['account_name']) ?></td>
                                    <td class="text-end px-4 fw-bold <?= $t['type'] === 'Income' ? 'text-success' : 'text-danger' ?>">
                                        <?= $t['type'] === 'Income' ? '+' : '-' ?><?= APP_CURRENCY . number_format((float)$t['amount'], 2) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>