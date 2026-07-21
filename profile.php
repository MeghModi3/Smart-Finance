<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/classes/User.php';

check_auth();

$db = Database::getConnection();
$userObj = new User($db);
$userId = (int)$_SESSION['user_id'];

$message = '';
$messageType = ''; // 'success' or 'danger'

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    
    if (!verify_csrf_token($token)) {
        $message = "Security validation failed. Please refresh the page.";
        $messageType = "danger";
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_profile') {
            $fullName = sanitize($_POST['full_name'] ?? '');
            $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
            $phone = sanitize($_POST['phone'] ?? '');

            if (!$fullName || !$email) {
                $message = "Full Name and valid Email are required.";
                $messageType = "danger";
            } else {
                $result = $userObj->updateProfile($userId, $fullName, $email, $phone);
                $message = $result['message'];
                $messageType = $result['status'] ? 'success' : 'danger';
            }
        } 
        elseif ($action === 'update_password') {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (empty($currentPassword) || empty($newPassword)) {
                $message = "Please fill out all password fields.";
                $messageType = "danger";
            } elseif ($newPassword !== $confirmPassword) {
                $message = "New passwords do not match.";
                $messageType = "danger";
            } elseif (strlen($newPassword) < 6) {
                $message = "New password must be at least 6 characters long.";
                $messageType = "danger";
            } else {
                $result = $userObj->updatePassword($userId, $currentPassword, $newPassword);
                $message = $result['message'];
                $messageType = $result['status'] ? 'success' : 'danger';
            }
        }
    }
}

$csrfToken = generate_csrf_token();
$userData = $userObj->getUserDetails($userId);

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid px-4 py-4">
    <h3 class="fw-bold mb-4">Profile Settings</h3>

    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?> alert-dismissible fade show rounded-4" role="alert">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Update Profile Details Card -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Personal Information</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="profile.php">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <input type="hidden" name="action" value="update_profile">

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Full Name</label>
                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($userData['full_name'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($userData['email'] ?? '') ?>" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold">Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($userData['phone'] ?? '') ?>">
                        </div>

                        <button type="submit" class="btn btn-primary px-4 fw-bold">Save Changes</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Change Password Card -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold"><i class="bi bi-shield-lock-fill me-2 text-danger"></i>Security</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="profile.php">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <input type="hidden" name="action" value="update_password">

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">New Password</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-danger px-4 fw-bold">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>