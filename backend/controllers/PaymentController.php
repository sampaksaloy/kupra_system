<?php
require_once __DIR__ . '/../models/PaymentModel.php';

class PaymentController {
    private $model;

    public function __construct($conn) {
        $this->model = new PaymentModel($conn);
    }

    public function index(): void {
        $auth = requireAuth();
        if ($auth['role'] === 'admin') {
            respond($this->model->getAll());
        } else {
            respond($this->model->getByUserId((int)$auth['user_id']));
        }
    }

    public function update($id, array $data): void {
        requireAuth();
        only($data, ['payment_status']);
        need($data, ['payment_status']);
        valid_enum($data, 'payment_status', ['Pending', 'Paid']);
        $this->model->update((int)$id, $data['payment_status']);
        respond(['message' => 'Payment updated successfully.']);
    }
}