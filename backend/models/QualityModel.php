<?php

class QualityModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAll() {
        return $this->conn->query("
            SELECT q.qc_id, q.transaction_id, q.moisture_pct,
                   q.dryness, q.quality_grade, q.inspector_notes
            FROM quality_check q
            ORDER BY q.qc_id DESC
        ")->fetchAll();
    }

    public function getAllByFarmer($farmerId) {
        $stmt = $this->conn->prepare("
            SELECT q.qc_id, q.transaction_id, q.moisture_pct,
                   q.dryness, q.quality_grade, q.inspector_notes
            FROM quality_check q
            INNER JOIN copra_transactions t ON t.transaction_id = q.transaction_id
            WHERE t.farmer_id = :fid
            ORDER BY q.qc_id DESC
        ");
        $stmt->execute([':fid' => $farmerId]);
        return $stmt->fetchAll();
    }

    public function create($data) {
        $stmt = $this->conn->prepare("
            INSERT INTO quality_check
                (transaction_id, moisture_pct, dryness, quality_grade, inspector_notes)
            VALUES (:t,:m,:d,:g,:n) RETURNING qc_id
        ");
        $stmt->execute([
            ':t' => $data['transaction_id'],
            ':m' => $data['moisture_pct']    ?? null,
            ':d' => $data['dryness']         ?? null,
            ':g' => $data['quality_grade'],
            ':n' => $data['inspector_notes'] ?? null,
        ]);
        return $stmt->fetchColumn();
    }
}
