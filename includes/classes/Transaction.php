<?php
declare(strict_types=1);

class Transaction {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function add(int $userId, int $accountId, int $categoryId, string $type, float $amount, string $date, string $desc): array {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("INSERT INTO transactions (user_id, account_id, category_id, type, amount, transaction_date, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $accountId, $categoryId, $type, $amount, $date, $desc]);

            $balanceAdjustment = ($type === 'Income') ? $amount : -$amount;
            $stmtAcc = $this->db->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ? AND user_id = ?");
            $stmtAcc->execute([$balanceAdjustment, $accountId, $userId]);

            $this->db->commit();
            return ['status' => true, 'message' => 'Transaction added successfully!'];
        } catch (PDOException $e) {
            $this->db->rollBack();
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['status' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function getAll(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT t.*, c.name as category_name, c.color, a.name as account_name 
            FROM transactions t
            JOIN categories c ON t.category_id = c.id
            JOIN accounts a ON t.account_id = a.id
            WHERE t.user_id = ? 
            ORDER BY t.transaction_date DESC, t.id DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $userId, int $transactionId): array {
        $stmt = $this->db->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ?");
        $stmt->execute([$transactionId, $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: [];
    }

    public function delete(int $userId, int $transactionId): array {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("SELECT account_id, type, amount FROM transactions WHERE id = ? AND user_id = ?");
            $stmt->execute([$transactionId, $userId]);
            $oldTx = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$oldTx) {
                throw new Exception("Transaction not found.");
            }

            $reversal = ($oldTx['type'] === 'Income') ? -$oldTx['amount'] : $oldTx['amount'];
            $stmtAcc = $this->db->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ? AND user_id = ?");
            $stmtAcc->execute([$reversal, $oldTx['account_id'], $userId]);

            $stmtDel = $this->db->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
            $stmtDel->execute([$transactionId, $userId]);

            $this->db->commit();
            return ['status' => true, 'message' => 'Transaction deleted successfully!'];
        } catch (PDOException $e) {
            $this->db->rollBack();
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['status' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function update(int $userId, int $transactionId, int $newAccountId, int $newCategoryId, string $newType, float $newAmount, string $newDate, string $newDesc): array {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("SELECT account_id, type, amount FROM transactions WHERE id = ? AND user_id = ?");
            $stmt->execute([$transactionId, $userId]);
            $oldTx = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$oldTx) {
                throw new Exception("Transaction not found.");
            }

            $reversal = ($oldTx['type'] === 'Income') ? -$oldTx['amount'] : $oldTx['amount'];
            $stmtRev = $this->db->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ? AND user_id = ?");
            $stmtRev->execute([$reversal, $oldTx['account_id'], $userId]);

            $adjustment = ($newType === 'Income') ? $newAmount : -$newAmount;
            $stmtApply = $this->db->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ? AND user_id = ?");
            $stmtApply->execute([$adjustment, $newAccountId, $userId]);

            $stmtUpdate = $this->db->prepare("
                UPDATE transactions 
                SET account_id = ?, category_id = ?, type = ?, amount = ?, transaction_date = ?, description = ? 
                WHERE id = ? AND user_id = ?
            ");
            $stmtUpdate->execute([$newAccountId, $newCategoryId, $newType, $newAmount, $newDate, $newDesc, $transactionId, $userId]);

            $this->db->commit();
            return ['status' => true, 'message' => 'Transaction updated successfully!'];
        } catch (PDOException $e) {
            $this->db->rollBack();
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['status' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
}