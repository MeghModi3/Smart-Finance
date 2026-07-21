<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/classes/Bill.php';

check_auth();

$db = Database::getConnection();
$userId = (int)$_SESSION['user_id'];

$billObj = new Bill($db);
$bills = $billObj->getAll($userId);

$totalPending = 0;
$totalOverdue = 0;
foreach ($bills as $b) {
    if ($b['status'] === 'Pending') $totalPending += $b['amount'];
    if ($b['status'] === 'Overdue') $totalOverdue += $b['amount'];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0">Bill Reminders</h3>
        <button class="btn btn-primary fw-bold px-4" data-bs-toggle="modal" data-bs-target="#billModal" onclick="openAddModal()">
            <i class="bi bi-plus-lg me-2"></i> Add Bill
        </button>
    </div>

    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-4 h-100 rounded-4 border-start border-warning border-4">
                <span class="small fw-bold text-muted tracking-wide">TOTAL PENDING</span>
                <h2 class="fw-bold text-warning mt-2"><?= APP_CURRENCY . number_format($totalPending, 2) ?></h2>
                <span class="small fw-semibold text-muted">Upcoming payments</span>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-4 h-100 rounded-4 border-start border-danger border-4">
                <span class="small fw-bold text-muted tracking-wide">TOTAL OVERDUE</span>
                <h2 class="fw-bold text-danger mt-2"><?= APP_CURRENCY . number_format($totalOverdue, 2) ?></h2>
                <span class="small fw-semibold text-muted">Action required immediately</span>
            </div>
        </div>
    </div>

    <!-- Bills Table -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="px-4 py-3">Due Date</th>
                            <th class="py-3">Bill Title</th>
                            <th class="py-3">Amount</th>
                            <th class="py-3">Recurring</th>
                            <th class="py-3">Status</th>
                            <th class="py-3 text-center px-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($bills)): ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">No bill reminders tracked yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($bills as $b): 
                                $badge = 'bg-secondary';
                                if ($b['status'] === 'Pending') $badge = 'bg-warning text-dark';
                                if ($b['status'] === 'Paid') $badge = 'bg-success';
                                if ($b['status'] === 'Overdue') $badge = 'bg-danger';
                            ?>
                                <tr>
                                    <td class="px-4 text-muted small fw-bold <?= $b['status'] === 'Overdue' ? 'text-danger' : '' ?>">
                                        <?= date('d M, Y', strtotime($b['due_date'])) ?>
                                    </td>
                                    <td class="fw-semibold">
                                        <i class="bi bi-receipt text-secondary me-2"></i><?= htmlspecialchars($b['title']) ?>
                                    </td>
                                    <td class="fw-bold"><?= APP_CURRENCY . number_format((float)$b['amount'], 2) ?></td>
                                    <td class="text-muted small"><?= $b['recurring'] ?></td>
                                    <td><span class="badge <?= $badge ?>"><?= $b['status'] ?></span></td>
                                    <td class="text-center px-4">
                                        <?php if($b['status'] !== 'Paid'): ?>
                                            <button class="btn btn-sm btn-outline-success me-1" onclick="markPaid(<?= $b['id'] ?>)" title="Mark as Paid"><i class="bi bi-check2-circle"></i></button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-light text-primary me-1" onclick="openEditModal(<?= $b['id'] ?>)" title="Edit"><i class="bi bi-pencil-square"></i></button>
                                        <button class="btn btn-sm btn-light text-danger" onclick="deleteBill(<?= $b['id'] ?>)" title="Delete"><i class="bi bi-trash3"></i></button>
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

<!-- Modal -->
<div class="modal fade" id="billModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalTitle">Add Bill Reminder</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="billForm">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="billId" value="">

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Bill Title (e.g. Netflix, Electricity)</label>
                        <input type="text" name="title" id="title" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Amount (<?= APP_CURRENCY ?>)</label>
                        <input type="number" step="0.01" name="amount" id="amount" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Due Date</label>
                        <input type="date" name="due_date" id="due_date" class="form-control" required>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Recurring</label>
                            <select name="recurring" id="recurring" class="form-select">
                                <option value="None">One-time</option>
                                <option value="Monthly">Monthly</option>
                                <option value="Yearly">Yearly</option>
                            </select>
                        </div>
                        <div class="col-6" id="statusDiv" style="display:none;">
                            <label class="form-label small fw-bold">Status</label>
                            <select name="status" id="status" class="form-select">
                                <option value="Pending">Pending</option>
                                <option value="Paid">Paid</option>
                                <option value="Overdue">Overdue</option>
                            </select>
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4 fw-bold" id="saveBtn">Save Bill</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('modalTitle').innerText = 'Add Bill Reminder';
    document.getElementById('formAction').value = 'create';
    document.getElementById('billId').value = '';
    document.getElementById('billForm').reset();
    document.getElementById('statusDiv').style.display = 'none';
    document.getElementById('due_date').value = new Date().toISOString().split('T')[0];
}

async function openEditModal(id) {
    try {
        const response = await fetch(`api/bills.php?action=get&id=${id}`);
        const text = await response.text(); 
        try {
            const result = JSON.parse(text); 
            if (result.status) {
                const data = result.data;
                document.getElementById('modalTitle').innerText = 'Update Bill';
                document.getElementById('formAction').value = 'update';
                document.getElementById('billId').value = data.id;
                
                document.getElementById('title').value = data.title;
                document.getElementById('amount').value = data.amount;
                document.getElementById('due_date').value = data.due_date;
                document.getElementById('recurring').value = data.recurring;
                document.getElementById('status').value = data.status;
                document.getElementById('statusDiv').style.display = 'block';
                
                const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('billModal'));
                modal.show();
            } else { alert(result.message); }
        } catch(error) { alert("Data error.\n\n" + text); }
    } catch (e) { alert("Network error."); }
}

async function deleteBill(id) {
    if (confirm('Delete this bill?')) {
        const formData = new FormData(); formData.append('action', 'delete'); formData.append('id', id);
        try {
            const response = await fetch('api/bills.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.status) window.location.reload(); else alert(result.message);
        } catch (e) { alert("Failed to delete."); }
    }
}

async function markPaid(id) {
    if (confirm('Mark this bill as paid?')) {
        const formData = new FormData(); formData.append('action', 'mark_paid'); formData.append('id', id);
        try {
            const response = await fetch('api/bills.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.status) window.location.reload(); else alert(result.message);
        } catch (e) { alert("Failed to mark as paid."); }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('billForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const submitBtn = document.getElementById('saveBtn');
        submitBtn.disabled = true; submitBtn.innerText = 'Saving...';
        try {
            const response = await fetch('api/bills.php', { method: 'POST', body: new FormData(this) });
            const text = await response.text(); 
            try {
                const result = JSON.parse(text); 
                if (result.status) window.location.reload();
                else { alert(result.message); submitBtn.disabled = false; submitBtn.innerText = 'Save Bill'; }
            } catch (jsonError) { alert("Server Error: \n\n" + text); submitBtn.disabled = false; submitBtn.innerText = 'Save Bill'; }
        } catch (error) { alert('Network connection lost.'); submitBtn.disabled = false; submitBtn.innerText = 'Save Bill'; }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>