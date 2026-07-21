<?php
declare(strict_types=1);
ob_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes/Bill.php';

check_auth();

$db = Database::getConnection();
$billObj = new Bill($db);
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    if ($action === 'get') {
        $id = (int)($_GET['id'] ?? 0);
        $data = $billObj->getById($userId, $id);
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode(!empty($data) ? ['status' => true, 'data' => $data] : ['status' => false, 'message' => 'Not found.']);
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $result = $billObj->delete($userId, $id);
        ob_clean(); header('Content-Type: application/json'); echo json_encode($result); exit();
    }

    if ($action === 'mark_paid') {
        $result = $billObj->markAsPaid($userId, $id);
        ob_clean(); header('Content-Type: application/json'); echo json_encode($result); exit();
    }

    $title = htmlspecialchars(trim($_POST['title'] ?? ''), ENT_QUOTES, 'UTF-8');
    $amount = (float)($_POST['amount'] ?? 0);
    $dueDate = $_POST['due_date'] ?? '';
    $recurring = $_POST['recurring'] ?? 'None';
    $status = $_POST['status'] ?? 'Pending';

    if (empty($title) || $amount <= 0 || empty($dueDate)) {
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode(['status' => false, 'message' => 'Invalid bill details.']);
        exit();
    }

    if ($action === 'create') {
        $result = $billObj->add($userId, $title, $amount, $dueDate, $recurring);
    } elseif ($action === 'update') {
        $result = $billObj->update($userId, $id, $title, $amount, $dueDate, $recurring, $status);
    }

    ob_clean();
    header('Content-Type: application/json');
    echo json_encode($result ?? ['status' => false, 'message' => 'Action undefined.']);
    exit();
}

ob_clean();
header('Content-Type: application/json');
echo json_encode(['status' => false, 'message' => 'Invalid request.']);