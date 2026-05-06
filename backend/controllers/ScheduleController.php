<?php
require_once __DIR__ . '/../models/ScheduleModel.php';

class ScheduleController {
    private $model;

    public function __construct($conn) {
        $this->model = new ScheduleModel($conn);
    }

    public function index($authUser) {
        // ✅ FIX: if the user is a farmer, only return THEIR schedules
        // if the user is an admin, return ALL schedules
        if ($authUser['role'] === 'admin') {
            respond($this->model->getAll());
        } else {
            // farmer_id must be stored in the JWT payload at login time
            $farmer_id = $authUser['farmer_id'] ?? null;
            if (!$farmer_id) {
                respond(["error" => "farmer_id not found in token. Re-login required."], 403);
            }
            respond($this->model->getByFarmer((int)$farmer_id));
        }
    }

    public function store($data) {
        only($data, ['farmer_id','delivery_date','estimated_weight','remarks']);
        need($data, ['farmer_id','delivery_date','estimated_weight']);
        $scheduleId = $this->model->create($data);
        respond(["message" => "Schedule added successfully", "schedule_id" => $scheduleId], 201);
    }

    public function update($id, $data) {
        only($data, ['status']);
        need($data, ['status']);
        $this->model->updateStatus($id, $data['status']);
        respond(["message" => "Schedule updated successfully"]);
    }

    public function destroy($id) {
        $this->model->delete($id);
        respond(["message" => "Schedule deleted successfully"]);
    }
}