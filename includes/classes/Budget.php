<?php
declare(strict_types=1);

class Budget {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function setBudget(int $userId, int $categoryId, float $limit, int $month, int $year): array {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO budgets (user_id, category_id, amount_limit, month, year) 
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE amount_limit = VALUES(amount_limit)
            ");
            $stmt->execute([$userId, $categoryId, $limit, $month, $year]);

            return ['status' => true, 'message' => 'Budget saved successfully!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Failed to set budget: ' . $e->getMessage()];
        }
    }

    public function updateBudget(int $userId, int $budgetId, float $limit): array {
        try {
            $stmt = $this->db->prepare("UPDATE budgets SET amount_limit = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$limit, $budgetId, $userId]);
            return ['status' => true, 'message' => 'Budget updated successfully!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Failed to update budget: ' . $e->getMessage()];
        }
    }

    public function deleteBudget(int $userId, int $budgetId): array {
        try {
            $stmt = $this->db->prepare("DELETE FROM budgets WHERE id = ? AND user_id = ?");
            $stmt->execute([$budgetId, $userId]);
            return ['status' => true, 'message' => 'Budget removed successfully!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Failed to delete budget: ' . $e->getMessage()];
        }
    }

    public function getMonthlyBudgets(int $userId, int $month, int $year): array {
        $stmt = $this->db->prepare("
            SELECT 
                b.id, b.category_id, b.amount_limit, 
                c.name as category_name, c.color, c.icon,
                COALESCE(SUM(t.amount), 0) as spent
            FROM budgets b
            JOIN categories c ON b.category_id = c.id
            LEFT JOIN transactions t ON t.category_id = b.category_id 
                                     AND t.user_id = b.user_id 
                                     AND MONTH(t.transaction_date) = b.month 
                                     AND YEAR(t.transaction_date) = b.year
                                     AND t.type = 'Expense'
            WHERE b.user_id = ? AND b.month = ? AND b.year = ?
            GROUP BY b.id, b.category_id, b.amount_limit, c.name, c.color, c.icon
            ORDER BY b.amount_limit DESC
        ");
        $stmt->execute([$userId, $month, $year]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $userId, int $budgetId): array {
        $stmt = $this->db->prepare("SELECT * FROM budgets WHERE id = ? AND user_id = ?");
        $stmt->execute([$budgetId, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}