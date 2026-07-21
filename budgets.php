<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/classes/Budget.php';

check_auth();

$db = Database::getConnection();
$userId = (int)$_SESSION['user_id'];
$currentMonth = (int)date('m');
$currentYear = (int)date('Y');
$monthName = date('F Y');

$stmtCat = $db->prepare("SELECT id, name FROM categories WHERE (user_id = ? OR user_id IS NULL) AND type = 'Expense'");
$stmtCat->execute([$userId]);
$categories = $stmtCat->fetchAll(PDO::FETCH_ASSOC);

$budgetObj = new Budget($db);
$budgets = $budgetObj->getMonthlyBudgets($userId, $currentMonth, $currentYear);

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Monthly Budgets</h3>
            <span class="text-muted small"><i class="bi bi-calendar3 me-1"></i> <?= $monthName ?></span>
        </div>
        <button class="btn btn-primary fw-bold px-4" data-bs-toggle="modal" data-bs-target="#budgetModal" onclick="openAddModal()">
            <i class="bi bi-plus-lg me-2"></i> Set Budget
        </button>
    </div>

    <div class="row g-4">
        <?php if (empty($budgets)): ?>
            <div class="col-12 text-center py-5 text-muted bg-white rounded-4 shadow-sm">
                <i class="bi bi-pie-chart fs-1 text-light"></i>
                <p class="mt-3 fw-semibold">No budgets set for this month.</p>
                <button class="btn btn-sm btn-outline-primary mt-2" data-bs-toggle="modal" data-bs-target="#budgetModal" onclick="openAddModal()">Set your first budget</button>
            </div>
        <?php else: ?>
            <?php foreach ($budgets as $b): 
                $limit = (float)$b['amount_limit'];
                $spent = (float)$b['spent'];
                $percentage = $limit > 0 ? min(100, ($spent / $limit) * 100) : 0;
                $remaining = max(0, $limit - $spent);
                
                $barColor = 'bg-success';
                if ($percentage >= 90) $barColor = 'bg-danger';
                elseif ($percentage >= 75) $barColor = 'bg-warning';
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100 rounded-4">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge" style="background-color: <?= $b['color'] ?>20; color: <?= $b['color'] ?>;">
                                        <i class="bi <?= htmlspecialchars($b['icon']) ?> me-1"></i> <?= htmlspecialchars($b['category_name']) ?>
                                    </span>
                                </div>
                                <div>
                                    <!-- Edit & Delete Actions -->
                                    <button class="btn btn-sm btn-light text-primary me-1" onclick="openEditModal(<?= $b['id'] ?>)" title="Edit Limit"><i class="bi bi-pencil-square"></i></button>
                                    <button class="btn btn-sm btn-light text-danger" onclick="deleteBudget(<?= $b['id'] ?>)" title="Delete Budget"><i class="bi bi-trash3"></i></button>
                                </div>
                            </div>
                            
                            <h4 class="fw-bold mb-1"><?= APP_CURRENCY . number_format($spent, 2) ?> <span class="fs-6 fw-normal text-muted">/ <?= APP_CURRENCY . number_format($limit, 2) ?></span></h4>
                            <p class="text-muted small mb-3 <?= $remaining == 0 ? 'text-danger fw-bold' : '' ?>"><?= APP_CURRENCY . number_format($remaining, 2) ?> left</p>
                            
                            <div class="progress" style="height: 10px; border-radius: 10px; background-color: #f1f5f9;">
                                <div class="progress-bar <?= $barColor ?>" role="progressbar" style="width: <?= $percentage ?>%;" aria-valuenow="<?= $percentage ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit Budget Modal -->
<div class="modal fade" id="budgetModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalTitle">Set Category Budget</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="budgetForm">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="budgetId" value="">

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Expense Category</label>
                        <select name="category_id" id="category_id" class="form-select" required>
                            <option value="" disabled selected>Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text" id="categoryHelp">Choose the category to limit.</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Monthly Limit (<?= APP_CURRENCY ?>)</label>
                        <input type="number" step="0.01" name="amount_limit" id="amount_limit" class="form-control" placeholder="0.00" required>
                    </div>

                    <div class="text-end">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4 fw-bold" id="saveBtn">Save Budget</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('modalTitle').innerText = 'Set Category Budget';
    document.getElementById('formAction').value = 'create';
    document.getElementById('budgetId').value = '';
    document.getElementById('budgetForm').reset();
    
    // Enable category dropdown on create
    document.getElementById('category_id').disabled = false;
    document.getElementById('categoryHelp').innerText = 'Choose the category to limit.';
}

async function openEditModal(id) {
    try {
        const response = await fetch(`api/budgets.php?action=get&id=${id}`);
        const text = await response.text(); 
        
        try {
            const result = JSON.parse(text); 
            if (result.status) {
                const data = result.data;
                document.getElementById('modalTitle').innerText = 'Update Budget Limit';
                document.getElementById('formAction').value = 'update';
                document.getElementById('budgetId').value = data.id;
                document.getElementById('amount_limit').value = data.amount_limit;
                
                // Set and lock the category dropdown so they only edit the amount
                const catDropdown = document.getElementById('category_id');
                catDropdown.value = data.category_id;
                catDropdown.disabled = true; 
                document.getElementById('categoryHelp').innerText = 'Category cannot be changed during an update.';
                
                const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('budgetModal'));
                modal.show();
            } else {
                alert(result.message);
            }
        } catch(error) {
            alert("Data processing error. Check console for details.\n\n" + text);
        }
    } catch (e) {
        alert("Network error failed to reach server.");
    }
}

async function deleteBudget(id) {
    if (confirm('Are you sure you want to remove this budget limit?')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);

        try {
            const response = await fetch('api/budgets.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.status) {
                window.location.reload();
            } else {
                alert(result.message);
            }
        } catch (e) {
            alert("Failed to delete budget limit.");
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('budgetForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const submitBtn = document.getElementById('saveBtn');
        submitBtn.disabled = true;
        submitBtn.innerText = 'Saving...';

        // Re-enable disabled fields momentarily so FormData captures them, though update only needs amount
        document.getElementById('category_id').disabled = false;
        const formData = new FormData(this);

        try {
            const response = await fetch('api/budgets.php', {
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
                    submitBtn.innerText = 'Save Budget';
                }
            } catch (jsonError) {
                alert("Server Error: \n\n" + text);
                submitBtn.disabled = false;
                submitBtn.innerText = 'Save Budget';
            }
        } catch (error) {
            alert('Network connection lost.');
            submitBtn.disabled = false;
            submitBtn.innerText = 'Save Budget';
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>