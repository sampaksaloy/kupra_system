<?php

class ScheduleModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // ✅ Admin: get ALL schedules
    public function getAll() {
        return $this->conn->query("
            SELECT s.schedule_id, u.full_name AS farmer, s.delivery_date,
                   s.estimated_weight, s.status, s.remarks
            FROM   delivery_schedule s
            JOIN   farmers f ON f.farmer_id = s.farmer_id
            JOIN   users   u ON u.user_id   = f.user_id
            ORDER  BY s.delivery_date DESC
        ")->fetchAll();
    }

    // ✅ Farmer: get ONLY their own schedules
    public function getByFarmer($farmer_id) {
        $stmt = $this->conn->prepare("
            SELECT s.schedule_id, u.full_name AS farmer, s.delivery_date,
                   s.estimated_weight, s.status, s.remarks
            FROM   delivery_schedule s
            JOIN   farmers f ON f.farmer_id = s.farmer_id
            JOIN   users   u ON u.user_id   = f.user_id
            WHERE  s.farmer_id = :fid
            ORDER  BY s.delivery_date DESC
        ");
        $stmt->execute([':fid' => $farmer_id]);
        return $stmt->fetchAll();
    }

    public function create($data) {
        $stmt = $this->conn->prepare("
            INSERT INTO delivery_schedule (farmer_id, delivery_date, estimated_weight, remarks)
            VALUES (:f, :d, :w, :r) RETURNING schedule_id
        ");
        $stmt->execute([
            ':f' => $data['farmer_id'],
            ':d' => $data['delivery_date'],
            ':w' => $data['estimated_weight'],
            ':r' => $data['remarks'] ?? null,
        ]);
        return $stmt->fetchColumn();
    }

    public function updateStatus($id, $status) {
        $stmt = $this->conn->prepare("UPDATE delivery_schedule SET status=:st WHERE schedule_id=:id");
        $stmt->execute([':st' => $status, ':id' => $id]);
    }

    public function delete($id) {
        $this->conn->prepare("DELETE FROM delivery_schedule WHERE schedule_id=:id")
                   ->execute([':id' => $id]);
    }
}