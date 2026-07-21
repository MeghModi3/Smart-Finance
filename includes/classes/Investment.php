<?php
declare(strict_types=1);

class Investment {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function add(int $userId, string $name, string $type, float $purchaseAmount, float $currentValue, ?float $annualRate, string $date): array {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO investments (user_id, name, type, purchase_amount, annual_rate, current_value, purchase_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $name, $type, $purchaseAmount, $annualRate, $currentValue, $date]);
            return ['status' => true, 'message' => 'Investment added successfully!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        }
    }

    public function getAll(int $userId): array {
        $stmt = $this->db->prepare("SELECT * FROM investments WHERE user_id = ? ORDER BY purchase_date DESC");
        $stmt->execute([$userId]);
        $investments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $today = new DateTime();
        
        // Dynamically calculate compound interest for assets with an annual rate
        foreach ($investments as &$inv) {
            if (!empty($inv['annual_rate']) && (float)$inv['annual_rate'] > 0) {
                $purchaseDate = new DateTime($inv['purchase_date']);
                $daysElapsed = $today->diff($purchaseDate)->days;
                $fractionalYears = $daysElapsed / 365.25;
                
                $rateDecimal = (float)$inv['annual_rate'] / 100;
                
                // Real-time compound interest calculation
                $calculatedValue = $inv['purchase_amount'] * pow((1 + $rateDecimal), $fractionalYears);
                $inv['current_value'] = round($calculatedValue, 2);
            }

            // Calculate metrics based on the (possibly newly calculated) current value
            $inv['profit_loss'] = $inv['current_value'] - $inv['purchase_amount'];
            $inv['return_percentage'] = $inv['purchase_amount'] > 0 
                ? round(($inv['profit_loss'] / $inv['purchase_amount']) * 100, 2) 
                : 0;
        }

        return $investments;
    }

    public function getById(int $userId, int $investmentId): array {
        $stmt = $this->db->prepare("SELECT * FROM investments WHERE id = ? AND user_id = ?");
        $stmt->execute([$investmentId, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function update(int $userId, int $investmentId, string $name, string $type, float $purchaseAmount, float $currentValue, ?float $annualRate, string $date): array {
        try {
            $stmt = $this->db->prepare("
                UPDATE investments 
                SET name = ?, type = ?, purchase_amount = ?, current_value = ?, annual_rate = ?, purchase_date = ? 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$name, $type, $purchaseAmount, $currentValue, $annualRate, $date, $investmentId, $userId]);
            return ['status' => true, 'message' => 'Investment updated successfully!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        }
    }

    public function delete(int $userId, int $investmentId): array {
        try {
            $stmt = $this->db->prepare("DELETE FROM investments WHERE id = ? AND user_id = ?");
            $stmt->execute([$investmentId, $userId]);
            return ['status' => true, 'message' => 'Investment deleted successfully!'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Database Error: ' . $e->getMessage()];
        }
    }
}