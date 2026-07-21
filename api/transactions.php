<?php
declare(strict_types=1);
ob_start(); // Buffer output to prevent warnings from corrupting JSON

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes/Transaction.php';

check_auth();

$db = Database::getConnection();
$transObj = new Transaction($db);
$userId = (int)$_SESSION['user_id'];

// Handle GET Requests (Fetch Single Transaction for Edit Form)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    if ($action === 'get') {
        $id = (int)($_GET['id'] ?? 0);
        $data = $transObj->getById($userId, $id);
        
        ob_clean(); // Wipe any hidden warnings
        header('Content-Type: application/json');
        if (!empty($data)) {
            echo json_encode(['status' => true, 'data' => $data]);
        } else {
            echo json_encode(['status' => false, 'message' => 'Transaction not found.']);
        }
        exit();
    }
}

// Handle POST Requests (Create, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $result = $transObj->delete($userId, $id);
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
    }

    $type = $_POST['type'] ?? '';
    $amount = (float)($_POST['amount'] ?? 0);
    $accountId = (int)($_POST['account_id'] ?? 0);
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $date = $_POST['transaction_date'] ?? '';
    $desc = htmlspecialchars(trim($_POST['description'] ?? ''), ENT_QUOTES, 'UTF-8');

    if ($amount <= 0 || !$accountId || !$categoryId || empty($date)) {
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode(['status' => false, 'message' => 'Please fill all required fields correctly.']);
        exit();
    }

    if ($action === 'create') {
        $result = $transObj->add($userId, $accountId, $categoryId, $type, $amount, $date, $desc);
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $result = $transObj->update($userId, $id, $accountId, $categoryId, $type, $amount, $date, $desc);
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
    }
}

ob_clean();
header('Content-Type: application/json');
echo json_encode(['status' => false, 'message' => 'Invalid request.']);