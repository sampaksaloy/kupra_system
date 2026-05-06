<?php
require_once __DIR__ . '/../models/PriceModel.php';

class PriceController {
    private $model;

    public function __construct($conn) {
        $this->model = new PriceModel($conn);
    }

    public function index() {
        respond($this->model->getAll());
    }

    public function store($data) {
        only($data, ['price_date','price_per_kg','set_by']);
        need($data, ['price_date','price_per_kg']);
        $priceId = $this->model->create($data);
        respond(["message" => "Price added successfully", "price_id" => $priceId], 201);
    }
}