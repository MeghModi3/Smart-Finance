<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/classes/Transaction.php';

check_auth();

$db = Database::getConnection();
$userId = (int)$_SESSION['user_id'];

$accounts = $db->prepare("SELECT id, name FROM accounts WHERE user_id = ?");
$accounts->execute([$userId]);
$accountsList = $accounts->fetchAll(PDO::FETCH_ASSOC);

$categories = $db->prepare("SELECT id, name, type FROM categories WHERE user_id = ? OR user_id IS NULL");
$categories->execute([$userId]);
$categoriesList = $categories->fetchAll(PDO::FETCH_ASSOC);

$transObj = new Transaction($db);
$transactions = $transObj->getAll($userId);

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0">Transactions</h3>
        <button class="btn btn-primary fw-bold px-4" data-bs-toggle="modal" data-bs-target="#transactionModal" onclick="openAddModal()">
            <i class="bi bi-plus-lg me-2"></i> Add New
        </button>
    </div>

    <!-- Transactions Table -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="py-3">Description</th>
                            <th class="py-3">Category</th>
                            <th class="py-3">Account</th>
                            <th class="py-3 text-end">Amount</th>
                            <th class="py-3 text-center px-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">No transactions recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td class="px-4 text-muted small"><?= date('d M, Y', strtotime($t['transaction_date'])) ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars((string)$t['description']) ?: '—' ?></td>
                                    <td>
                                        <span class="badge" style="background-color: <?= $t['color'] ?>20; color: <?= $t['color'] ?>;">
                                            <?= htmlspecialchars($t['category_name']) ?>
                                        </span>
                                    </td>
                                    <td class="text-muted small"><?= htmlspecialchars($t['account_name']) ?></td>
                                    <td class="text-end fw-bold <?= $t['type'] === 'Income' ? 'text-success' : 'text-danger' ?>">
                                        <?= $t['type'] === 'Income' ? '+' : '-' ?><?= APP_CURRENCY . number_format((float)$t['amount'], 2) ?>
                                    </td>
                                    <td class="text-center px-4">
                                        <button class="btn btn-sm btn-light text-primary me-1" onclick="openEditModal(<?= $t['id'] ?>)" title="Edit">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <button class="btn btn-sm btn-light text-danger" onclick="deleteTransaction(<?= $t['id'] ?>)" title="Delete">
                                            <i class="bi bi-trash3"></i>
                                        </button>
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

<!-- Shared Add/Edit Transaction Modal -->
<div class="modal fade" id="transactionModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalTitle">Add Transaction</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="transactionForm">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="transactionId" value="">
                    
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Type</label>
                            <select name="type" id="type" class="form-select" required>
                                <option value="Expense">Expense</option>
                                <option value="Income">Income</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Amount (<?= APP_CURRENCY ?>)</label>
                            <input type="number" step="0.01" name="amount" id="amount" class="form-control" placeholder="0.00" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Category</label>
                            <select name="category_id" id="category_id" class="form-select" required>
                                <option value="" disabled selected>Select Category</option>
                                <?php foreach ($categoriesList as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?> (<?= $cat['type'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Account</label>
                            <select name="account_id" id="account_id" class="form-select" required>
                                <?php foreach ($accountsList as $acc): ?>
                                    <option value="<?= $acc['id'] ?>"><?= htmlspecialchars($acc['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Date</label>
                            <input type="date" name="transaction_date" id="transaction_date" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Description</label>
                            <input type="text" name="description" id="description" class="form-control" placeholder="Optional notes">
                        </div>
                    </div>
                    <div class="mt-4 text-end">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4 fw-bold" id="saveBtn">Save Transaction</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('modalTitle').innerText = 'Add Transaction';
    document.getElementById('formAction').value = 'create';
    document.getElementById('transactionForm').reset();
    document.getElementById('transaction_date').value = new Date().toISOString().split('T')[0];
    document.getElementById('transactionId').value = '';
}

async function openEditModal(id) {
    try {
        const response = await fetch(`api/transactions.php?action=get&id=${id}`);
        const text = await response.text(); 
        
        try {
            const result = JSON.parse(text); 
            if (result.status) {
                const data = result.data;
                document.getElementById('modalTitle').innerText = 'Edit Transaction';
                document.getElementById('formAction').value = 'update';
                document.getElementById('transactionId').value = data.id;
                
                document.getElementById('type').value = data.type;
                document.getElementById('amount').value = data.amount;
                document.getElementById('category_id').value = data.category_id;
                document.getElementById('account_id').value = data.account_id;
                document.getElementById('transaction_date').value = data.transaction_date;
                document.getElementById('description').value = data.description;
                
                // Dynamically grab the modal instance so it doesn't crash on load
                const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('transactionModal'));
                modal.show();
            } else {
                alert(result.message);
            }
        } catch(error) {
            console.error(error);
            alert("Data processing error. Check console for details.\n\n" + text);
        }
    } catch (e) {
        alert("Network error failed to reach server.");
    }
}

async function deleteTransaction(id) {
    if (confirm('Are you sure you want to delete this transaction? Your account balances will be recalculated.')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);

        try {
            const response = await fetch('api/transactions.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.status) {
                window.location.reload();
            } else {
                alert(result.message);
            }
        } catch (e) {
            alert("Failed to delete transaction.");
        }
    }
}

// Safely attach the submit listener after the page is fully loaded
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('transactionForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const submitBtn = document.getElementById('saveBtn');
        submitBtn.disabled = true;
        submitBtn.innerText = 'Saving...';

        try {
            const response = await fetch('api/transactions.php', {
                method: 'POST',
                body: new FormData(this)
            });
            
            const text = await response.text(); 
            
            try {
                const result = JSON.parse(text); 
                if (result.status) {
                    window.location.reload();
                } else {
                    alert(result.message);
                    submitBtn.disabled = false;
                    submitBtn.innerText = 'Save Transaction';
                }
            } catch (jsonError) {
                alert("Server Error: \n\n" + text);
                submitBtn.disabled = false;
                submitBtn.innerText = 'Save Transaction';
            }
        } catch (error) {
            alert('Network connection lost.');
            submitBtn.disabled = false;
            submitBtn.innerText = 'Save Transaction';
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>