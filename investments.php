<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/classes/Investment.php';

check_auth();

$db = Database::getConnection();
$userId = (int)$_SESSION['user_id'];

$invObj = new Investment($db);
$investments = $invObj->getAll($userId);

$totalInvested = 0;
$totalCurrentValue = 0;

foreach ($investments as $inv) {
    $totalInvested += $inv['purchase_amount'];
    $totalCurrentValue += $inv['current_value'];
}

$totalPL = $totalCurrentValue - $totalInvested;
$totalPLPercent = $totalInvested > 0 ? ($totalPL / $totalInvested) * 100 : 0;
$isProfit = $totalPL >= 0;

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0">Portfolio Tracker</h3>
        <button class="btn btn-primary fw-bold px-4" data-bs-toggle="modal" data-bs-target="#investmentModal" onclick="openAddModal()">
            <i class="bi bi-plus-lg me-2"></i> Add Asset
        </button>
    </div>

    <!-- Portfolio Summary Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 h-100 rounded-4 bg-primary text-white">
                <span class="small fw-bold tracking-wide text-white-50">CURRENT VALUE</span>
                <h2 class="fw-bold mt-2"><?= APP_CURRENCY . number_format($totalCurrentValue, 2) ?></h2>
                <span class="small fw-semibold">Auto-calculated to today's date</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 h-100 rounded-4">
                <span class="text-muted small fw-bold tracking-wide">TOTAL INVESTED</span>
                <h2 class="fw-bold mt-2"><?= APP_CURRENCY . number_format($totalInvested, 2) ?></h2>
                <span class="text-muted small">Initial capital</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 h-100 rounded-4">
                <span class="text-muted small fw-bold tracking-wide">TOTAL RETURNS</span>
                <h2 class="fw-bold mt-2 <?= $isProfit ? 'text-success' : 'text-danger' ?>">
                    <?= $isProfit ? '+' : '' ?><?= APP_CURRENCY . number_format($totalPL, 2) ?>
                </h2>
                <span class="small fw-bold <?= $isProfit ? 'text-success' : 'text-danger' ?>">
                    <i class="bi <?= $isProfit ? 'bi-arrow-up-right' : 'bi-arrow-down-right' ?>"></i> 
                    <?= number_format($totalPLPercent, 2) ?>% All Time
                </span>
            </div>
        </div>
    </div>

    <h5 class="fw-bold mb-3 mt-5">Your Assets</h5>
    <div class="row g-4">
        <?php if (empty($investments)): ?>
            <div class="col-12 text-center py-5 text-muted bg-white rounded-4 shadow-sm">
                <i class="bi bi-graph-up fs-1 text-light"></i>
                <p class="mt-3 fw-semibold">Your portfolio is empty.</p>
                <p class="small">Track your stocks, mutual funds, FDs, or crypto here.</p>
            </div>
        <?php else: ?>
            <?php foreach ($investments as $inv): 
                $assetProfit = (float)$inv['profit_loss'] >= 0;
                $isAutoCalculated = !empty($inv['annual_rate']) && $inv['annual_rate'] > 0;
                
                $icon = 'bi-briefcase';
                $iconColor = '#6366F1';
                if ($inv['type'] === 'Stocks') { $icon = 'bi-graph-up-arrow'; $iconColor = '#3B82F6'; }
                if ($inv['type'] === 'Mutual Funds') { $icon = 'bi-pie-chart'; $iconColor = '#8B5CF6'; }
                if ($inv['type'] === 'Crypto') { $icon = 'bi-currency-bitcoin'; $iconColor = '#F59E0B'; }
                if ($inv['type'] === 'Gold') { $icon = 'bi-record-circle'; $iconColor = '#EAB308'; }
                if ($inv['type'] === 'Fixed Deposit') { $icon = 'bi-bank'; $iconColor = '#10B981'; }
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100 rounded-4">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start mb-4">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; background-color: <?= $iconColor ?>20; color: <?= $iconColor ?>;">
                                        <i class="bi <?= $icon ?> fs-5"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-truncate" style="max-width: 150px;"><?= htmlspecialchars($inv['name']) ?></h6>
                                        <span class="text-muted small"><?= $inv['type'] ?></span>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold d-flex align-items-center justify-content-end gap-1">
                                        <?= APP_CURRENCY . number_format((float)$inv['current_value'], 2) ?>
                                        <?php if($isAutoCalculated): ?>
                                            <i class="bi bi-robot text-primary fs-6" title="Auto-calculated at <?= $inv['annual_rate'] ?>% per year"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small fw-bold <?= $assetProfit ? 'text-success' : 'text-danger' ?>">
                                        <?= $assetProfit ? '+' : '' ?><?= number_format((float)$inv['return_percentage'], 2) ?>%
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center text-muted small border-top pt-3 mt-2">
                                <div>
                                    <span>Inv: <?= APP_CURRENCY . number_format((float)$inv['purchase_amount'], 2) ?></span><br>
                                    <span><?= date('d M Y', strtotime($inv['purchase_date'])) ?></span>
                                </div>
                                <div>
                                    <button class="btn btn-sm btn-light text-primary me-1" onclick="openEditModal(<?= $inv['id'] ?>)" title="Edit"><i class="bi bi-pencil-square"></i></button>
                                    <button class="btn btn-sm btn-light text-danger" onclick="deleteInvestment(<?= $inv['id'] ?>)" title="Delete"><i class="bi bi-trash3"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Shared Add/Edit Investment Modal -->
<div class="modal fade" id="investmentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalTitle">Add New Asset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="investmentForm">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="investmentId" value="">

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Asset Name</label>
                        <input type="text" name="name" id="name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Asset Type</label>
                        <select name="type" id="type" class="form-select" required>
                            <option value="Fixed Deposit">Fixed Deposit (FD)</option>
                            <option value="PPF">PPF / Provident Fund</option>
                            <option value="Mutual Funds">Mutual Funds / SIP</option>
                            <option value="Stocks">Stocks / Equity</option>
                            <option value="Gold">Gold</option>
                            <option value="Crypto">Cryptocurrency</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Invested Amount (Principal)</label>
                        <input type="number" step="0.01" name="purchase_amount" id="purchase_amount" class="form-control" required>
                    </div>

                    <div class="row g-3 mb-3 p-3 bg-light rounded border border-primary border-opacity-25">
                        <p class="small text-muted mb-0 fw-semibold"><i class="bi bi-info-circle me-1"></i> Calculation Mode: Fill ONE of the boxes below.</p>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-primary">Expected Annual Rate (%)</label>
                            <input type="number" step="0.01" name="annual_rate" id="annual_rate" class="form-control" placeholder="e.g. 7.1">
                            <div class="form-text" style="font-size: 0.7rem;">Auto-compounds daily.</div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">OR Manual Value</label>
                            <input type="number" step="0.01" name="current_value" id="current_value" class="form-control" placeholder="0.00">
                            <div class="form-text" style="font-size: 0.7rem;">Static current value.</div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold">Purchase Date</label>
                        <input type="date" name="purchase_date" id="purchase_date" class="form-control" required>
                    </div>

                    <div class="text-end">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4 fw-bold" id="saveBtn">Save Asset</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('modalTitle').innerText = 'Add New Asset';
    document.getElementById('formAction').value = 'create';
    document.getElementById('investmentId').value = '';
    document.getElementById('investmentForm').reset();
    document.getElementById('purchase_date').value = new Date().toISOString().split('T')[0];
}

async function openEditModal(id) {
    try {
        const response = await fetch(`api/investments.php?action=get&id=${id}`);
        const text = await response.text(); 
        try {
            const result = JSON.parse(text); 
            if (result.status) {
                const data = result.data;
                document.getElementById('modalTitle').innerText = 'Update Asset';
                document.getElementById('formAction').value = 'update';
                document.getElementById('investmentId').value = data.id;
                
                document.getElementById('name').value = data.name;
                document.getElementById('type').value = data.type;
                document.getElementById('purchase_amount').value = data.purchase_amount;
                document.getElementById('current_value').value = data.current_value;
                document.getElementById('annual_rate').value = data.annual_rate || '';
                document.getElementById('purchase_date').value = data.purchase_date;
                
                const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('investmentModal'));
                modal.show();
            } else {
                alert(result.message);
            }
        } catch(error) { alert("Data error.\n\n" + text); }
    } catch (e) { alert("Network error."); }
}

async function deleteInvestment(id) {
    if (confirm('Are you sure you want to delete this asset?')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);

        try {
            const response = await fetch('api/investments.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.status) window.location.reload();
            else alert(result.message);
        } catch (e) { alert("Failed to delete."); }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('investmentForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const submitBtn = document.getElementById('saveBtn');
        submitBtn.disabled = true;
        submitBtn.innerText = 'Saving...';

        try {
            const response = await fetch('api/investments.php', { method: 'POST', body: new FormData(this) });
            const text = await response.text(); 
            try {
                const result = JSON.parse(text); 
                if (result.status) window.location.reload();
                else { alert(result.message); submitBtn.disabled = false; submitBtn.innerText = 'Save Asset'; }
            } catch (jsonError) { alert("Server Error: \n\n" + text); submitBtn.disabled = false; submitBtn.innerText = 'Save Asset'; }
        } catch (error) { alert('Network connection lost.'); submitBtn.disabled = false; submitBtn.innerText = 'Save Asset'; }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>