<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/classes/Account.php';

check_auth();

$db = Database::getConnection();
$userId = (int)$_SESSION['user_id'];

$accObj = new Account($db);
$accounts = $accObj->getAll($userId);

$totalNetWorth = array_reduce($accounts, function($carry, $item) {
    return $carry + $item['balance'];
}, 0);

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">My Accounts</h3>
            <span class="text-muted small">Total Net Worth: <strong class="text-dark"><?= APP_CURRENCY . number_format($totalNetWorth, 2) ?></strong></span>
        </div>
        <button class="btn btn-primary fw-bold px-4" data-bs-toggle="modal" data-bs-target="#addAccountModal">
            <i class="bi bi-plus-lg me-2"></i> Add Account
        </button>
    </div>

    <!-- Accounts Grid -->
    <div class="row g-4">
        <?php if (empty($accounts)): ?>
            <div class="col-12 text-center py-5 text-muted">
                <i class="bi bi-bank fs-1 text-light"></i>
                <p class="mt-3 fw-semibold">No accounts found.</p>
            </div>
        <?php else: ?>
            <?php foreach ($accounts as $acc): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100 rounded-4">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                        <?php
                                            $icon = 'bi-bank';
                                            if ($acc['type'] === 'Wallet') $icon = 'bi-wallet2';
                                            if ($acc['type'] === 'Cash') $icon = 'bi-cash-coin';
                                            if ($acc['type'] === 'Credit Card') $icon = 'bi-credit-card';
                                            if ($acc['type'] === 'Business') $icon = 'bi-briefcase';
                                        ?>
                                        <i class="bi <?= $icon ?> fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0"><?= htmlspecialchars($acc['name']) ?></h6>
                                        <span class="text-muted small"><?= $acc['type'] ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if (!empty($acc['account_number'])): ?>
                                <p class="text-muted small mb-3 font-monospace">**** <?= substr(htmlspecialchars($acc['account_number']), -4) ?></p>
                            <?php else: ?>
                                <p class="text-muted small mb-3">&nbsp;</p>
                            <?php endif; ?>

                            <h3 class="fw-bold mb-0 <?= $acc['balance'] < 0 ? 'text-danger' : '' ?>">
                                <?= APP_CURRENCY . number_format((float)$acc['balance'], 2) ?>
                            </h3>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Add Account Modal -->
<div class="modal fade" id="addAccountModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Add New Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="accountForm">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Account Name</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g., SBI Checking, Paytm Wallet" required>
                    </div>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Account Type</label>
                            <select name="type" class="form-select" required>
                                <option value="Bank">Bank Account</option>
                                <option value="Wallet">Digital Wallet</option>
                                <option value="Credit Card">Credit Card</option>
                                <option value="Cash">Cash</option>
                                <option value="Business">Business</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Initial Balance (<?= APP_CURRENCY ?>)</label>
                            <input type="number" step="0.01" name="balance" class="form-control" value="0.00" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold">Account Number (Optional)</label>
                        <input type="text" name="account_number" class="form-control" placeholder="Last 4 digits or full number">
                    </div>

                    <div class="text-end">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4 fw-bold">Save Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('accountForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitBtn = this.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerText = 'Saving...';

        try {
            const response = await fetch('api/accounts.php', {
                method: 'POST',
                body: formData
            });
            
            const text = await response.text(); 
            
            try {
                const result = JSON.parse(text); 
                if (result.status) {
                    window.location.reload(); 
                } else {
                    alert(result.message);
                    submitBtn.disabled = false;
                    submitBtn.innerText = 'Save Account';
                }
            } catch (jsonError) {
                alert("Server Error: \n\n" + text);
                submitBtn.disabled = false;
                submitBtn.innerText = 'Save Account';
            }
        } catch (error) {
            alert('Network connection lost.');
            submitBtn.disabled = false;
            submitBtn.innerText = 'Save Account';
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>