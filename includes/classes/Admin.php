<?php
declare(strict_types=1);

class Admin {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function getSystemStats(): array {
        $stats = [];
        $stats['total_users'] = $this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $stats['total_transactions'] = $this->db->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
        $stats['total_volume'] = $this->db->query("SELECT SUM(amount) FROM transactions")->fetchColumn() ?: 0;
        $stats['total_accounts'] = $this->db->query("SELECT COUNT(*) FROM accounts")->fetchColumn();
        return $stats;
    }

    public function getAllUsers(): array {
        return $this->db->query("
            SELECT id, full_name, email, phone, role, status, created_at,
            (SELECT COUNT(*) FROM transactions WHERE user_id = users.id) as tx_count
            FROM users 
            ORDER BY role ASC, created_at DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserById(int $id): array {
        $stmt = $this->db->prepare("SELECT id, full_name, email, phone, role, status FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function addUser(string $fullName, string $email, string $phone, string $password, string $role): array {
        try {
            // Check for duplicate email
            $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                return ['status' => false, 'message' => 'Email is already registered.'];
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$fullName, $email, $phone, $hash, $role]);
            return ['status' => true, 'message' => 'New user account created successfully!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        }
    }

    public function updateUser(int $id, string $fullName, string $email, string $phone, string $role): array {
        try {
            $stmt = $this->db->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, role = ? WHERE id = ?");
            $stmt->execute([$fullName, $email, $phone, $role, $id]);
            return ['status' => true, 'message' => 'User credentials updated!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        }
    }

    public function resetPassword(int $id, string $newPassword): array {
        try {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hash, $id]);
            return ['status' => true, 'message' => 'Password securely reset!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        }
    }

    public function toggleUserStatus(int $targetUserId): array {
        try {
            $stmt = $this->db->prepare("SELECT status, role FROM users WHERE id = ?");
            $stmt->execute([$targetUserId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) return ['status' => false, 'message' => 'User not found.'];
            // Prevent locking out the main super admin if needed, but for now we toggle
            
            $newStatus = $user['status'] === 'active' ? 'suspended' : 'active';
            $stmtUp = $this->db->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmtUp->execute([$newStatus, $targetUserId]);
            
            return ['status' => true, 'message' => "Account is now $newStatus."];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        }
    }

    public function deleteUser(int $targetUserId): array {
        try {
            $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$targetUserId]);
            return ['status' => true, 'message' => 'User completely deleted.'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        }
    }
}