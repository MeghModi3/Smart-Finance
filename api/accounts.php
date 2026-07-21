<?php
declare(strict_types=1);
ob_start(); // Buffer output to prevent warnings from corrupting JSON

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes/Account.php';

check_auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)$_SESSION['user_id'];
    
    $name = htmlspecialchars(trim($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $type = $_POST['type'] ?? '';
    $balance = (float)($_POST['balance'] ?? 0);
    $accountNumber = htmlspecialchars(trim($_POST['account_number'] ?? ''), ENT_QUOTES, 'UTF-8');

    $validTypes = ['Bank', 'Wallet', 'Cash', 'Credit Card', 'Business'];

    if (empty($name) || !in_array($type, $validTypes)) {
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode(['status' => false, 'message' => 'Invalid account name or type.']);
        exit();
    }

    $db = Database::getConnection();
    $accObj = new Account($db);
    
    $result = $accObj->add($userId, $name, $type, $balance, $accountNumber);
    
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode($result);
    exit();
}

ob_clean();
header('Content-Type: application/json');
echo json_encode(['status' => false, 'message' => 'Invalid request method.']);