<?php
require_once __DIR__ . '/../models/FarmerModel.php';

class FarmerController {
    private $model;

    public function __construct($conn) {
        $this->model = new FarmerModel($conn);
    }

    public function index() {
        respond($this->model->getAll());
    }

    public function show($id) {
        $farmer = $this->model->getById($id);
        if (!$farmer) {
            respond(["error" => "Farmer not found"], 404);
        }
        respond($farmer);
    }

    public function store($data) {
        only($data, ['user_id','contact_number','address','farm_location']);
        need($data, ['user_id','contact_number','address','farm_location']);
        $farmerId = $this->model->create($data);
        respond(["message" => "Farmer added successfully", "farmer_id" => $farmerId], 201);
    }

    public function update($id, $data) {
        only($data, ['contact_number','address','farm_location']);
        $this->model->update($id, $data);
        respond(["message" => "Farmer updated successfully"]);
    }
}