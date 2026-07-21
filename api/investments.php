<?php
declare(strict_types=1);
ob_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes/Investment.php';

check_auth();

$db = Database::getConnection();
$invObj = new Investment($db);
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    if ($action === 'get') {
        $id = (int)($_GET['id'] ?? 0);
        $data = $invObj->getById($userId, $id);
        
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode(!empty($data) ? ['status' => true, 'data' => $data] : ['status' => false, 'message' => 'Not found.']);
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $result = $invObj->delete($userId, $id);
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
    }

    $name = htmlspecialchars(trim($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $type = $_POST['type'] ?? '';
    $purchaseAmount = (float)($_POST['purchase_amount'] ?? 0);
    $currentValue = (float)($_POST['current_value'] ?? 0);
    $annualRate = isset($_POST['annual_rate']) && $_POST['annual_rate'] !== '' ? (float)$_POST['annual_rate'] : null;
    $purchaseDate = $_POST['purchase_date'] ?? '';

    if (empty($name) || $purchaseAmount <= 0) {
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode(['status' => false, 'message' => 'Invalid investment details.']);
        exit();
    }

    if ($currentValue <= 0) $currentValue = $purchaseAmount;

    if ($action === 'create') {
        $result = $invObj->add($userId, $name, $type, $purchaseAmount, $currentValue, $annualRate, $purchaseDate);
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $result = $invObj->update($userId, $id, $name, $type, $purchaseAmount, $currentValue, $annualRate, $purchaseDate);
    }
    
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode($result ?? ['status' => false, 'message' => 'Action undefined.']);
    exit();
}

ob_clean();
header('Content-Type: application/json');
echo json_encode(['status' => false, 'message' => 'Invalid request.']);