<?php
declare(strict_types=1);

class Bill {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function add(int $userId, string $title, float $amount, string $dueDate, string $recurring): array {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO bills (user_id, title, amount, due_date, status, recurring) 
                VALUES (?, ?, ?, ?, 'Pending', ?)
            ");
            $stmt->execute([$userId, $title, $amount, $dueDate, $recurring]);
            return ['status' => true, 'message' => 'Bill reminder added successfully!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        }
    }

    public function getAll(int $userId): array {
        // Auto-update overdue status dynamically before fetching
        $this->db->prepare("
            UPDATE bills 
            SET status = 'Overdue' 
            WHERE user_id = ? AND status = 'Pending' AND due_date < CURDATE()
        ")->execute([$userId]);

        $stmt = $this->db->prepare("SELECT * FROM bills WHERE user_id = ? ORDER BY due_date ASC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $userId, int $billId): array {
        $stmt = $this->db->prepare("SELECT * FROM bills WHERE id = ? AND user_id = ?");
        $stmt->execute([$billId, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function update(int $userId, int $billId, string $title, float $amount, string $dueDate, string $recurring, string $status): array {
        try {
            $stmt = $this->db->prepare("
                UPDATE bills SET title = ?, amount = ?, due_date = ?, recurring = ?, status = ? 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$title, $amount, $dueDate, $recurring, $status, $billId, $userId]);
            return ['status' => true, 'message' => 'Bill updated successfully!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        }
    }

    public function delete(int $userId, int $billId): array {
        try {
            $stmt = $this->db->prepare("DELETE FROM bills WHERE id = ? AND user_id = ?");
            $stmt->execute([$billId, $userId]);
            return ['status' => true, 'message' => 'Bill deleted!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        }
    }

    public function markAsPaid(int $userId, int $billId): array {
        try {
            $stmt = $this->db->prepare("UPDATE bills SET status = 'Paid' WHERE id = ? AND user_id = ?");
            $stmt->execute([$billId, $userId]);
            return ['status' => true, 'message' => 'Bill marked as Paid!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        }
    }
}