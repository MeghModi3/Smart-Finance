<?php
declare(strict_types=1);
ob_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes/Admin.php';

check_auth();

if ($_SESSION['role'] !== 'admin') {
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['status' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$db = Database::getConnection();
$adminObj = new Admin($db);

// Handle GET Requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    if ($action === 'get_user') {
        $id = (int)($_GET['id'] ?? 0);
        $data = $adminObj->getUserById($id);
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode(!empty($data) ? ['status' => true, 'data' => $data] : ['status' => false, 'message' => 'User not found.']);
        exit();
    }
}

// Handle POST Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $targetUserId = (int)($_POST['user_id'] ?? 0);

    if ($action === 'toggle_status' && $targetUserId > 0) {
        $result = $adminObj->toggleUserStatus($targetUserId);
        ob_clean(); header('Content-Type: application/json'); echo json_encode($result); exit();
    }

    if ($action === 'delete' && $targetUserId > 0) {
        $result = $adminObj->deleteUser($targetUserId);
        ob_clean(); header('Content-Type: application/json'); echo json_encode($result); exit();
    }

    if ($action === 'reset_password' && $targetUserId > 0) {
        $newPassword = trim($_POST['new_password'] ?? '');
        if (strlen($newPassword) < 6) {
            ob_clean(); header('Content-Type: application/json'); echo json_encode(['status' => false, 'message' => 'Password must be at least 6 characters.']); exit();
        }
        $result = $adminObj->resetPassword($targetUserId, $newPassword);
        ob_clean(); header('Content-Type: application/json'); echo json_encode($result); exit();
    }

    // Add or Update User
    $fullName = htmlspecialchars(trim($_POST['full_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $phone = htmlspecialchars(trim($_POST['phone'] ?? ''), ENT_QUOTES, 'UTF-8');
    $role = $_POST['role'] ?? 'user';

    if (empty($fullName) || empty($email) || !in_array($role, ['admin', 'user'])) {
        ob_clean(); header('Content-Type: application/json'); echo json_encode(['status' => false, 'message' => 'Please fill required fields properly.']); exit();
    }

    if ($action === 'create') {
        $password = trim($_POST['password'] ?? '');
        if (strlen($password) < 6) {
            ob_clean(); header('Content-Type: application/json'); echo json_encode(['status' => false, 'message' => 'Password required for new user (min 6 chars).']); exit();
        }
        $result = $adminObj->addUser($fullName, $email, $phone, $password, $role);
        ob_clean(); header('Content-Type: application/json'); echo json_encode($result); exit();
    }

    if ($action === 'update' && $targetUserId > 0) {
        $result = $adminObj->updateUser($targetUserId, $fullName, $email, $phone, $role);
        ob_clean(); header('Content-Type: application/json'); echo json_encode($result); exit();
    }
}

ob_clean();
header('Content-Type: application/json');
echo json_encode(['status' => false, 'message' => 'Invalid request.']);