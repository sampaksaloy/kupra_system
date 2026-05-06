<?php
require_once __DIR__ . '/../models/TransactionModel.php';

class TransactionController {
    private $model;

    public function __construct($conn) {
        $this->model = new TransactionModel($conn);
    }

    public function index() {
        $auth = requireAuth();
        if ($auth['role'] === 'admin') {
            respond($this->model->getAll());
        } else {
            respond($this->model->getByUserId($auth['user_id']));
        }
    }

    public function store($data) {
        requireAuth();
        only($data, ['farmer_id','weight_kg','price_per_kg','schedule_id','transaction_date','recorded_by']);
        need($data, ['farmer_id','weight_kg','price_per_kg']);
        $transactionId = $this->model->create($data);
        respond(["message" => "Transaction recorded successfully", "transaction_id" => $transactionId], 201);
    }

    public function destroy($id) {
        requireAuth();
        $this->model->delete($id);
        respond(["message" => "Transaction deleted successfully"]);
    }
}