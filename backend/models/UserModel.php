<?php

class UserModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAll() {
        return $this->conn->query("SELECT user_id, full_name, username, role, status
                                   FROM users WHERE status <> 'deleted'
                                   ORDER BY user_id")->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT user_id, full_name, username, role, status
                                      FROM users WHERE user_id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $hashed = password_hash($data['password'], PASSWORD_DEFAULT);
        $role = $data['role'] ?? 'farmer';
        $status = $data['status'] ?? 'active';
        $stmt = $this->conn->prepare("INSERT INTO users (full_name, username, password, role, status)
                                      VALUES (:fn,:un,:pw,:r,:s) RETURNING user_id");
        $stmt->execute([
            ':fn' => $data['full_name'],
            ':un' => $data['username'],
            ':pw' => $hashed,
            ':r' => $role,
            ':s' => $status,
        ]);
        return $stmt->fetchColumn();
    }

    public function update($id, $data) {
        $stmt = $this->conn->prepare("UPDATE users SET full_name=:fn, status=COALESCE(:st,status)
                                      WHERE user_id=:id");
        $stmt->execute([
            ':fn' => $data['full_name'],
            ':st' => $data['status'] ?? null,
            ':id' => $id,
        ]);
    }

    public function softDelete($id) {
        $stmt = $this->conn->prepare("UPDATE users SET status='deleted' WHERE user_id=:id");
        $stmt->execute([':id' => $id]);
    }

    public function findByUsername($username) {
        $stmt = $this->conn->prepare("SELECT user_id, full_name, username, password, role, status
                                      FROM users WHERE username=:u");
        $stmt->execute([':u' => $username]);
        return $stmt->fetch();
    }

    public function usernameExists($username) {
        $stmt = $this->conn->prepare("SELECT user_id FROM users WHERE username = :u");
        $stmt->execute([':u' => $username]);
        return $stmt->fetchColumn();
    }

    public function createPendingFarmerUser($data) {
        $hashed = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare("INSERT INTO users (full_name, username, password, role, status)
                                      VALUES (:fn,:un,:pw,'farmer','pending') RETURNING user_id");
        $stmt->execute([
            ':fn' => $data['full_name'],
            ':un' => $data['username'],
            ':pw' => $hashed,
        ]);
        return $stmt->fetchColumn();
    }
}
