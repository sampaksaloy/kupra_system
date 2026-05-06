<?php

class PaymentModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAll(): array {
        return $this->conn->query(
            "SELECT p.payment_id, p.transaction_id,
                    u.full_name AS farmer,
                    ROUND(t.weight_kg * t.price_per_kg, 2) AS amount,
                    p.payment_status, p.payment_date
             FROM payments p
             JOIN copra_transactions t ON t.transaction_id = p.transaction_id
             JOIN farmers f ON f.farmer_id = t.farmer_id
             JOIN users   u ON u.user_id   = f.user_id
             ORDER BY p.payment_id DESC"
        )->fetchAll();
    }

    public function getByUserId(int $userId): array {
        $stmt = $this->conn->prepare(
            "SELECT p.payment_id, p.transaction_id,
                    u.full_name AS farmer,
                    ROUND(t.weight_kg * t.price_per_kg, 2) AS amount,
                    p.payment_status, p.payment_date
             FROM payments p
             JOIN copra_transactions t ON t.transaction_id = p.transaction_id
             JOIN farmers f ON f.farmer_id = t.farmer_id
             JOIN users   u ON u.user_id   = f.user_id
             WHERE u.user_id = :uid
             ORDER BY p.payment_id DESC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array {
        $stmt = $this->conn->prepare("SELECT payment_id FROM payments WHERE payment_id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function update(int $id, string $status): void {
        $this->conn->prepare(
            "UPDATE payments
             SET payment_status = :st,
                 payment_date   = CASE WHEN :st = 'Paid' THEN CURRENT_DATE ELSE payment_date END
             WHERE payment_id = :id"
        )->execute([':st' => $status, ':id' => $id]);
    }
}