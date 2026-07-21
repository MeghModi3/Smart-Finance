<?php
declare(strict_types=1);

class Account {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function add(int $userId, string $name, string $type, float $initialBalance, string $accountNumber = ''): array {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO accounts (user_id, name, type, balance, account_number) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $name, $type, $initialBalance, $accountNumber]);

            return ['status' => true, 'message' => 'Account created successfully!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Failed to create account: ' . $e->getMessage()];
        }
    }

    public function getAll(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT id, name, type, balance, account_number, created_at
            FROM accounts 
            WHERE user_id = ? 
            ORDER BY balance DESC, id ASC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}