<?php

class PriceModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAll() {
        return $this->conn->query("SELECT price_id, price_date, price_per_kg, set_by
                                   FROM buying_prices
                                   ORDER BY price_date DESC, price_id DESC")->fetchAll();
    }

    public function create($data) {
        $stmt = $this->conn->prepare("INSERT INTO buying_prices (price_date, price_per_kg, set_by)
                                      VALUES (:d,:p,:u) RETURNING price_id");
        $stmt->execute([
            ':d' => $data['price_date'],
            ':p' => $data['price_per_kg'],
            ':u' => $data['set_by'] ?? null,
        ]);
        return $stmt->fetchColumn();
    }
}
