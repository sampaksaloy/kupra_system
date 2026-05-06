<?php

class TransactionModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAll() {
        return $this->conn->query(
            "SELECT t.transaction_id, t.farmer_id, t.transaction_date, u.full_name AS farmer,
                    t.weight_kg, t.price_per_kg,
                    (t.weight_kg * t.price_per_kg) AS total
             FROM copra_transactions t
             JOIN farmers f ON f.farmer_id = t.farmer_id
             JOIN users   u ON u.user_id   = f.user_id
             ORDER BY t.transaction_date DESC"
        )->fetchAll();
    }

    public function getByUserId($userId) {
        $stmt = $this->conn->prepare(
            "SELECT t.transaction_id, t.farmer_id, t.transaction_date, u.full_name AS farmer,
                    t.weight_kg, t.price_per_kg,
                    (t.weight_kg * t.price_per_kg) AS total
             FROM copra_transactions t
             JOIN farmers f ON f.farmer_id = t.farmer_id
             JOIN users   u ON u.user_id   = f.user_id
             WHERE u.user_id = :uid
             ORDER BY t.transaction_date DESC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function create($data) {
        $stmt = $this->conn->prepare(
            "INSERT INTO copra_transactions
                (farmer_id, schedule_id, transaction_date, weight_kg, price_per_kg, recorded_by)
             VALUES (:f, :s, COALESCE(:d, CURRENT_DATE), :w, :p, :u)
             RETURNING transaction_id"
        );
        $stmt->execute([
            ':f' => $data['farmer_id'],
            ':s' => $data['schedule_id'] ?? null,
            ':d' => $data['transaction_date'] ?? null,
            ':w' => $data['weight_kg'],
            ':p' => $data['price_per_kg'],
            ':u' => $data['recorded_by'] ?? null,
        ]);
        $transactionId = $stmt->fetchColumn();
        $this->conn->prepare(
            "INSERT INTO payments (transaction_id, payment_status) VALUES (:t, 'Pending')"
        )->execute([':t' => $transactionId]);
        return $transactionId;
    }

    public function delete($id) {
        $this->conn->prepare("DELETE FROM copra_transactions WHERE transaction_id = :id")
                   ->execute([':id' => $id]);
    }
}