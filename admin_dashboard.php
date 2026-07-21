<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/classes/Admin.php';

check_auth();

if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

$db = Database::getConnection();
$adminObj = new Admin($db);

$stats = $adminObj->getSystemStats();
$users = $adminObj->getAllUsers();

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0 text-dark">System Administration</h3>
            <span class="text-muted small">Global Overview & Identity Management</span>
        </div>
        <button class="btn btn-primary fw-bold px-4" data-bs-toggle="modal" data-bs-target="#userModal" onclick="openAddUserModal()">
            <i class="bi bi-person-plus-fill me-2"></i> Add User
        </button>
    </div>

    <!-- Global Stats Overview -->
    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-4 h-100 rounded-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-people-fill fs-4"></i>
                    </div>
                    <div>
                        <span class="text-muted small fw-bold">TOTAL USERS</span>
                        <h3 class="fw-bold mb-0"><?= number_format($stats['total_users']) ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-4 h-100 rounded-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-bank fs-4"></i>
                    </div>
                    <div>
                        <span class="text-muted small fw-bold">ACCOUNTS LINKED</span>
                        <h3 class="fw-bold mb-0"><?= number_format($stats['total_accounts']) ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-4 h-100 rounded-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-receipt fs-4"></i>
                    </div>
                    <div>
                        <span class="text-muted small fw-bold">TRANSACTIONS LOGGED</span>
                        <h3 class="fw-bold mb-0"><?= number_format($stats['total_transactions']) ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-4 h-100 rounded-4 border-start border-primary border-4">
                <span class="text-muted small fw-bold tracking-wide">GLOBAL TX VOLUME</span>
                <h3 class="fw-bold text-primary mt-2"><?= APP_CURRENCY . number_format((float)$stats['total_volume'], 2) ?></h3>
            </div>
        </div>
    </div>

    <!-- User Management Table -->
    <h5 class="fw-bold mb-3">Identity Management</h5>
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="px-4 py-3">User Details</th>
                            <th class="py-3">Contact</th>
                            <th class="py-3 text-center">Role</th>
                            <th class="py-3 text-center">Status</th>
                            <th class="py-3 text-center px-4">Admin Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">No registered users found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td class="px-4">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="bg-secondary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center fw-bold text-secondary" style="width: 40px; height: 40px;">
                                                <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?= htmlspecialchars($u['full_name']) ?></div>
                                                <div class="small text-muted">Joined <?= date('M Y', strtotime($u['created_at'])) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold"><?= htmlspecialchars($u['email']) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars((string)$u['phone']) ?: 'No phone' ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $u['role'] === 'admin' ? 'bg-primary' : 'bg-secondary text-light' ?>">
                                            <i class="bi <?= $u['role'] === 'admin' ? 'bi-shield-check' : 'bi-person' ?> me-1"></i>
                                            <?= strtoupper($u['role']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $u['status'] === 'active' ? 'bg-success' : 'bg-danger' ?>">
                                            <?= ucfirst($u['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center px-4">
                                        <!-- Edit User -->
                                        <button class="btn btn-sm btn-light text-primary me-1" onclick="openEditUserModal(<?= $u['id'] ?>)" title="Edit Identity">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <!-- Reset Password -->
                                        <button class="btn btn-sm btn-light text-dark me-1" onclick="openPasswordModal(<?= $u['id'] ?>)" title="Force Password Reset">
                                            <i class="bi bi-key-fill"></i>
                                        </button>
                                        <!-- Toggle Status -->
                                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                            <button class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-outline-warning' : 'btn-outline-success' ?> me-1" onclick="toggleStatus(<?= $u['id'] ?>)" title="<?= $u['status'] === 'active' ? 'Suspend Access' : 'Restore Access' ?>">
                                                <i class="bi <?= $u['status'] === 'active' ? 'bi-pause-circle' : 'bi-play-circle' ?>"></i>
                                            </button>
                                            <!-- Delete -->
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(<?= $u['id'] ?>)" title="Permanently Delete">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        <?php endif; ?>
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

<!-- Add/Edit User Modal -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalTitle">Identity Management</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="userForm">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="user_id" id="userId" value="">

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Full Name</label>
                        <input type="text" name="full_name" id="full_name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Email Address</label>
                        <input type="email" name="email" id="email" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Phone Number (Optional)</label>
                        <input type="text" name="phone" id="phone" class="form-control">
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <label class="form-label small fw-bold">System Role</label>
                            <select name="role" id="role" class="form-select">
                                <option value="user">Standard User</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                        <div class="col-6" id="passwordGroup">
                            <label class="form-label small fw-bold text-danger">Initial Password</label>
                            <input type="text" name="password" id="password" class="form-control" placeholder="Min 6 chars">
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4 fw-bold" id="saveUserBtn">Save Details</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="passwordModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold text-danger"><i class="bi bi-shield-lock me-2"></i>Force Reset Password</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="passwordForm">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="user_id" id="resetUserId" value="">

                    <div class="mb-4">
                        <label class="form-label small fw-bold">New Password</label>
                        <input type="text" name="new_password" class="form-control" placeholder="Enter new password" required minlength="6">
                        <div class="form-text" style="font-size:0.7rem;">Password will be cryptographically hashed.</div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-danger fw-bold" id="resetBtn">Apply New Hash</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function openAddUserModal() {
    document.getElementById('modalTitle').innerText = 'Register New Account';
    document.getElementById('formAction').value = 'create';
    document.getElementById('userId').value = '';
    document.getElementById('userForm').reset();
    document.getElementById('passwordGroup').style.display = 'block';
    document.getElementById('password').required = true;
}

async function openEditUserModal(id) {
    try {
        const response = await fetch(`api/admin.php?action=get_user&id=${id}`);
        const result = await response.json();
        if (result.status) {
            const data = result.data;
            document.getElementById('modalTitle').innerText = 'Edit User Identity';
            document.getElementById('formAction').value = 'update';
            document.getElementById('userId').value = data.id;
            
            document.getElementById('full_name').value = data.full_name;
            document.getElementById('email').value = data.email;
            document.getElementById('phone').value = data.phone;
            document.getElementById('role').value = data.role;
            
            // Hide password field when editing (use the reset modal instead)
            document.getElementById('passwordGroup').style.display = 'none';
            document.getElementById('password').required = false;
            
            bootstrap.Modal.getOrCreateInstance(document.getElementById('userModal')).show();
        } else { alert(result.message); }
    } catch (e) { alert("Network error."); }
}

function openPasswordModal(id) {
    document.getElementById('passwordForm').reset();
    document.getElementById('resetUserId').value = id;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('passwordModal')).show();
}

async function toggleStatus(userId) {
    if (confirm('Change this user\'s access status?')) {
        const fd = new FormData(); fd.append('action', 'toggle_status'); fd.append('user_id', userId);
        try {
            const res = await fetch('api/admin.php', { method: 'POST', body: fd });
            const result = await res.json();
            if (result.status) window.location.reload(); else alert(result.message);
        } catch (e) { alert("Network Error"); }
    }
}

async function deleteUser(userId) {
    const code = Math.floor(1000 + Math.random() * 9000);
    const input = prompt(`DANGER: Type ${code} to permanently wipe this user and ALL their data:`);
    if (input == code) {
        const fd = new FormData(); fd.append('action', 'delete'); fd.append('user_id', userId);
        try {
            const res = await fetch('api/admin.php', { method: 'POST', body: fd });
            const result = await res.json();
            if (result.status) window.location.reload(); else alert(result.message);
        } catch (e) { alert("Network Error"); }
    }
}

// Form Handlers
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('userForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('saveUserBtn'); btn.disabled = true; btn.innerText = 'Saving...';
        try {
            const res = await fetch('api/admin.php', { method: 'POST', body: new FormData(this) });
            const result = await res.json();
            if (result.status) window.location.reload(); else { alert(result.message); btn.disabled = false; btn.innerText = 'Save Details'; }
        } catch (e) { alert('Network error.'); btn.disabled = false; btn.innerText = 'Save Details'; }
    });

    document.getElementById('passwordForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('resetBtn'); btn.disabled = true; btn.innerText = 'Hashing...';
        try {
            const res = await fetch('api/admin.php', { method: 'POST', body: new FormData(this) });
            const result = await res.json();
            if (result.status) {
                alert(result.message);
                bootstrap.Modal.getInstance(document.getElementById('passwordModal')).hide();
                btn.disabled = false; btn.innerText = 'Apply New Hash';
            } else { alert(result.message); btn.disabled = false; btn.innerText = 'Apply New Hash'; }
        } catch (e) { alert('Network error.'); btn.disabled = false; btn.innerText = 'Apply New Hash'; }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>