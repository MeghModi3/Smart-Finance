<?php
declare(strict_types=1);
ob_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes/Budget.php';

check_auth();

$db = Database::getConnection();
$budgetObj = new Budget($db);
$userId = (int)$_SESSION['user_id'];

// Handle GET requests (Fetch budget data for Edit form)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    if ($action === 'get') {
        $id = (int)($_GET['id'] ?? 0);
        $data = $budgetObj->getById($userId, $id);
        
        ob_clean();
        header('Content-Type: application/json');
        if (!empty($data)) {
            echo json_encode(['status' => true, 'data' => $data]);
        } else {
            echo json_encode(['status' => false, 'message' => 'Budget not found.']);
        }
        exit();
    }
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $result = $budgetObj->deleteBudget($userId, $id);
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $amountLimit = (float)($_POST['amount_limit'] ?? 0);
        
        if ($amountLimit <= 0) {
            ob_clean();
            header('Content-Type: application/json');
            echo json_encode(['status' => false, 'message' => 'Please enter a valid limit.']);
            exit();
        }

        $result = $budgetObj->updateBudget($userId, $id, $amountLimit);
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
    }

    if ($action === 'create') {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $amountLimit = (float)($_POST['amount_limit'] ?? 0);
        $month = (int)date('m');
        $year = (int)date('Y');

        if ($categoryId <= 0 || $amountLimit <= 0) {
            ob_clean();
            header('Content-Type: application/json');
            echo json_encode(['status' => false, 'message' => 'Please provide a valid category and budget limit.']);
            exit();
        }

        $result = $budgetObj->setBudget($userId, $categoryId, $amountLimit, $month, $year);
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
    }
}

ob_clean();
header('Content-Type: application/json');
echo json_encode(['status' => false, 'message' => 'Invalid request method.']);