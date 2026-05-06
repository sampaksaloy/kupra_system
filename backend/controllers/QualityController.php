<?php
require_once __DIR__ . '/../models/QualityModel.php';

class QualityController {
    private $model;

    public function __construct($conn) {
        $this->model = new QualityModel($conn);
    }

    public function index($authUser) {
        $role = $authUser['role'] ?? null;

        // Farmer → iya ra nga quality checks
        if ($role === 'farmer') {
            $farmerId = $authUser['farmer_id'] ?? null;
            if (!$farmerId) {
                respond(["error" => "No farmer profile linked to this account."], 403);
            }
            respond($this->model->getAllByFarmer((int) $farmerId));
        }

        // Admin / inspector → tanan
        if (in_array($role, ['admin', 'inspector', 'staff'], true)) {
            respond($this->model->getAll());
        }

        respond(["error" => "Access denied."], 403);
    }

    public function store($data, $authUser) {
        only($data, ['transaction_id','quality_grade','moisture_pct','dryness','inspector_notes']);
        need($data, ['transaction_id','quality_grade']);

        if (!in_array($authUser['role'] ?? '', ['admin','inspector'], true)) {
            respond(["error" => "Only inspectors or admins may add quality checks."], 403);
        }

        $qcId = $this->model->create($data);
        respond(["message" => "Quality check added successfully", "qc_id" => $qcId], 201);
    }
}
