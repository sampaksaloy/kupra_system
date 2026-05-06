<?php

class FarmerModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAll() {
        return $this->conn->query("SELECT f.farmer_id, f.user_id, u.full_name,
                                          f.contact_number, f.address, f.farm_location
                                   FROM farmers f
                                   JOIN users u ON u.user_id = f.user_id
                                   WHERE u.status <> 'deleted'
                                   ORDER BY f.farmer_id")->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT f.*, u.full_name, u.username, u.status
                                      FROM farmers f JOIN users u ON u.user_id=f.user_id
                                      WHERE f.farmer_id=:id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $stmt = $this->conn->prepare("INSERT INTO farmers (user_id, contact_number, address, farm_location)
                                      VALUES (:u,:c,:a,:f) RETURNING farmer_id");
        $stmt->execute([
            ':u' => $data['user_id'],
            ':c' => $data['contact_number'],
            ':a' => $data['address'],
            ':f' => $data['farm_location'],
        ]);
        return $stmt->fetchColumn();
    }

    public function update($id, $data) {
        $stmt = $this->conn->prepare("UPDATE farmers SET
                                        contact_number = COALESCE(:c, contact_number),
                                        address        = COALESCE(:a, address),
                                        farm_location  = COALESCE(:f, farm_location)
                                      WHERE farmer_id=:id");
        $stmt->execute([
            ':c' => $data['contact_number'] ?? null,
            ':a' => $data['address'] ?? null,
            ':f' => $data['farm_location'] ?? null,
            ':id' => $id,
        ]);
    }

    public function getByUserId($userId) {
        $stmt = $this->conn->prepare("SELECT farmer_id, contact_number, address, farm_location
                                      FROM farmers WHERE user_id = :uid");
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetch();
    }

    public function createFromRegistration($userId, $data) {
        $stmt = $this->conn->prepare("INSERT INTO farmers (user_id, contact_number, address, farm_location)
                                      VALUES (:u,:c,:a,:f) RETURNING farmer_id");
        $stmt->execute([
            ':u' => $userId,
            ':c' => $data['contact_number'] ?? '',
            ':a' => $data['address'] ?? '',
            ':f' => $data['farm_location'] ?? '',
        ]);
        return $stmt->fetchColumn();
    }
}