<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$userRole = $_SESSION['role'] ?? 'user';
?>
<div id="sidebar-wrapper" class="bg-white border-end" style="min-height: 100vh;">
    <div class="p-4 fs-5 fw-bold text-primary border-bottom">
        <i class="bi bi-wallet-fill me-2"></i>SmartFinance
    </div>
    <div class="list-group list-group-flush mt-3">
        
        <?php if ($userRole === 'admin'): ?>
            <div class="px-4 py-2 small text-muted fw-bold">ADMINISTRATION</div>
            <a href="admin_dashboard.php" class="list-group-item list-group-item-action border-0 py-3 <?= $currentPage == 'admin_dashboard.php' ? 'active text-primary fw-bold' : 'text-secondary fw-semibold' ?>">
                <i class="bi bi-shield-lock-fill me-3 fs-5 align-middle"></i> Admin Portal
            </a>
            <hr class="mx-3 my-1 border-secondary opacity-25">
        <?php endif; ?>

        <a href="dashboard.php" class="list-group-item list-group-item-action border-0 py-3 <?= $currentPage == 'dashboard.php' ? 'active text-primary fw-bold' : 'text-secondary fw-semibold' ?>">
            <i class="bi bi-speedometer2 me-3 fs-5 align-middle"></i> Dashboard
        </a>
        <a href="transactions.php" class="list-group-item list-group-item-action border-0 py-3 <?= $currentPage == 'transactions.php' ? 'active text-primary fw-bold' : 'text-secondary fw-semibold' ?>">
            <i class="bi bi-receipt me-3 fs-5 align-middle"></i> Transactions
        </a>
        <a href="accounts.php" class="list-group-item list-group-item-action border-0 py-3 <?= $currentPage == 'accounts.php' ? 'active text-primary fw-bold' : 'text-secondary fw-semibold' ?>">
            <i class="bi bi-bank me-3 fs-5 align-middle"></i> Accounts
        </a>
        <a href="budgets.php" class="list-group-item list-group-item-action border-0 py-3 <?= $currentPage == 'budgets.php' ? 'active text-primary fw-bold' : 'text-secondary fw-semibold' ?>">
            <i class="bi bi-pie-chart me-3 fs-5 align-middle"></i> Budgets
        </a>
        <a href="investments.php" class="list-group-item list-group-item-action border-0 py-3 <?= $currentPage == 'investments.php' ? 'active text-primary fw-bold' : 'text-secondary fw-semibold' ?>">
            <i class="bi bi-graph-up-arrow me-3 fs-5 align-middle"></i> Investments
        </a>
        <a href="bills.php" class="list-group-item list-group-item-action border-0 py-3 <?= $currentPage == 'bills.php' ? 'active text-primary fw-bold' : 'text-secondary fw-semibold' ?>">
            <i class="bi bi-calendar2-check me-3 fs-5 align-middle"></i> Bill Reminders
        </a>
        <a href="reports.php" class="list-group-item list-group-item-action border-0 py-3 <?= $currentPage == 'reports.php' ? 'active text-primary fw-bold' : 'text-secondary fw-semibold' ?>">
            <i class="bi bi-file-earmark-bar-graph me-3 fs-5 align-middle"></i> Reports
        </a>
        
        <a href="logout.php" class="list-group-item list-group-item-action border-0 py-3 text-danger fw-semibold mt-4">
            <i class="bi bi-box-arrow-right me-3 fs-5 align-middle"></i> Logout
        </a>
    </div>
</div>