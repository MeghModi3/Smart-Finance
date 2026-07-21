<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/classes/Transaction.php';

check_auth();

$db = Database::getConnection();
$userId = (int)$_SESSION['user_id'];

// Fetch latest 5 transactions for the preview table
$transObj = new Transaction($db);
$recentTransactions = array_slice($transObj->getAll($userId), 0, 5);

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid px-4 py-4">
    <h3 class="fw-bold mb-4">Dashboard Overview</h3>
    
    <!-- KPI Statistic Cards (IDs added for JS) -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 h-100 rounded-4">
                <span class="text-muted small fw-bold tracking-wide">TOTAL NET WORTH</span>
                <h2 class="fw-bold mt-2" id="kpi-balance">₹ 0.00</h2>
                <span class="text-success small fw-semibold"><i class="bi bi-shield-check me-1"></i>Across all accounts</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 h-100 rounded-4">
                <span class="text-muted small fw-bold tracking-wide">MONTHLY INCOME</span>
                <h2 class="fw-bold mt-2 text-success" id="kpi-income">₹ 0.00</h2>
                <span class="text-muted small"><i class="bi bi-calendar-check me-1"></i>This Month</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 h-100 rounded-4">
                <span class="text-muted small fw-bold tracking-wide">MONTHLY EXPENSES</span>
                <h2 class="fw-bold mt-2 text-danger" id="kpi-expense">₹ 0.00</h2>
                <span class="text-muted small"><i class="bi bi-calendar-x me-1"></i>This Month</span>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Chart Area -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm p-4 rounded-4 h-100">
                <h5 class="fw-bold mb-4">Expense Distribution</h5>
                <div id="chart-container" style="height: 300px;">
                    <canvas id="expensePieChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Recent Transactions Area -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm p-4 rounded-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Recent Transactions</h5>
                    <a href="transactions.php" class="btn btn-sm btn-outline-primary fw-semibold">View All</a>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <tbody>
                            <?php if (empty($recentTransactions)): ?>
                                <tr>
                                    <td class="text-center py-4 text-muted border-0">No recent transactions.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentTransactions as $t): ?>
                                    <tr>
                                        <td class="border-0">
                                            <div class="d-flex align-items-center">
                                                <div class="rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 40px; height: 40px; background-color: <?= $t['color'] ?>20; color: <?= $t['color'] ?>;">
                                                    <i class="bi bi-receipt"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-semibold"><?= htmlspecialchars($t['category_name']) ?></div>
                                                    <div class="text-muted small"><?= date('d M, Y', strtotime($t['transaction_date'])) ?> &bull; <?= htmlspecialchars($t['account_name']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-end border-0 fw-bold <?= $t['type'] === 'Income' ? 'text-success' : 'text-danger' ?>">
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
</div>

<!-- Load Chart.js and Custom Dashboard Logic -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="assets/js/dashboard.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>