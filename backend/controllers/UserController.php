<?php
require_once __DIR__ . '/../models/UserModel.php';

class UserController {
    private $model;

    public function __construct($conn) {
        $this->model = new UserModel($conn);
    }

    public function index() {
        respond($this->model->getAll());
    }

    public function show($id) {
        $user = $this->model->getById($id);
        if (!$user) {
            respond(["error" => "User not found"], 404);
        }
        respond($user);
    }

    public function store($data) {
        only($data, ['full_name','username','password','role','status']);
        need($data, ['full_name','username','password']);
        $userId = $this->model->create($data);
        respond(["message" => "User added successfully", "user_id" => $userId], 201);
    }

    public function update($id, $data) {
        only($data, ['full_name','status']);
        need($data, ['full_name']);
        $this->model->update($id, $data);
        respond(["message" => "User updated successfully"]);
    }

    public function destroy($id) {
        $this->model->softDelete($id);
        respond(["message" => "User deleted successfully"]);
    }
}