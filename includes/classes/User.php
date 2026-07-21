<?php
declare(strict_types=1);

class User {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function register(string $fullName, string $email, string $password, string $phone = ''): array {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['status' => false, 'message' => 'An account with this email already exists.'];
        }

        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        try {
            $this->db->beginTransaction();

            $stmtUser = $this->db->prepare("
                INSERT INTO users (full_name, email, password, phone, role, status) 
                VALUES (?, ?, ?, ?, 'user', 'active')
            ");
            $stmtUser->execute([$fullName, $email, $hashedPassword, $phone]);
            $userId = (int)$this->db->lastInsertId();

            $stmtAcc = $this->db->prepare("
                INSERT INTO accounts (user_id, name, type, balance) 
                VALUES (?, 'Primary Bank Account', 'Bank', 0.00)
            ");
            $stmtAcc->execute([$userId]);

            $this->db->commit();
            return ['status' => true, 'message' => 'Registration successful! You can now log in.'];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['status' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }

    public function login(string $email, string $password): array {
        $stmt = $this->db->prepare("SELECT id, full_name, email, password, role, status FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            return ['status' => false, 'message' => 'Invalid email or password.'];
        }

        if ($user['status'] !== 'active') {
            return ['status' => false, 'message' => 'Your account is suspended. Please contact support.'];
        }

        $_SESSION['user_id']   = (int)$user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['email']     = $user['email'];
        $_SESSION['role']      = $user['role'];

        return ['status' => true, 'message' => 'Login successful!'];
    }

    // --- NEW METHODS FOR PROFILE MANAGEMENT ---

    public function getUserDetails(int $userId): array {
        $stmt = $this->db->prepare("SELECT full_name, email, phone FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: [];
    }

    public function updateProfile(int $userId, string $fullName, string $email, string $phone): array {
        // Check if the new email belongs to someone else
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $userId]);
        if ($stmt->fetch()) {
            return ['status' => false, 'message' => 'This email is already registered to another account.'];
        }

        try {
            $stmtUpdate = $this->db->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
            $stmtUpdate->execute([$fullName, $email, $phone, $userId]);
            
            // Update the live session so the UI changes immediately
            $_SESSION['full_name'] = $fullName;
            $_SESSION['email'] = $email;
            
            return ['status' => true, 'message' => 'Profile updated successfully!'];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Failed to update profile.'];
        }
    }

    public function updatePassword(int $userId, string $currentPassword, string $newPassword): array {
        $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        // Verify the old password before allowing a change
        if (!$user || !password_verify($currentPassword, $user['password'])) {
            return ['status' => false, 'message' => 'Incorrect current password.'];
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        
        try {
            $stmtUpdate = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmtUpdate->execute([$hashedPassword, $userId]);
            return ['status' => true, 'message' => 'Password changed successfully!'];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Failed to update password.'];
        }
    }
}