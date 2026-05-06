<?php
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/FarmerModel.php';

class AuthController {
    private $conn;
    private $users;
    private $farmers;

    public function __construct($conn) {
        $this->conn    = $conn;
        $this->users   = new UserModel($conn);
        $this->farmers = new FarmerModel($conn);
    }

    public function register($data) {
        only($data, ['full_name','username','password','contact_number','address','farm_location']);
        need($data, ['full_name','username','password']);
        if ($this->users->usernameExists($data['username'])) {
            respond(["error" => "Username already taken"], 409);
        }
        $this->conn->beginTransaction();
        $userId   = $this->users->createPendingFarmerUser($data);
        $farmerId = $this->farmers->createFromRegistration($userId, $data);
        $this->conn->commit();
        respond([
            "message"   => "Registration successful. Please wait for admin approval.",
            "user_id"   => $userId,
            "farmer_id" => $farmerId,
            "status"    => "pending"
        ], 201);
    }

    public function login($data) {
        only($data, ['username','password']);
        need($data, ['username', 'password']);

        $user = $this->users->findByUsername($data['username']);
        if (!$user || !password_verify($data['password'], $user['password'])) {
            respond(["error" => "Invalid credentials"], 401);
        }
        if ($user['status'] !== 'active') {
            respond(["error" => "Account not active (status: {$user['status']})"], 403);
        }

        // FIX: fetch farmer_id and include it in JWT payload
        $farmer_id = null;
        if ($user['role'] === 'farmer') {
            $farmer = $this->farmers->getByUserId($user['user_id']);
            if (!$farmer ||
                empty(trim($farmer['contact_number'])) ||
                empty(trim($farmer['address'])) ||
                empty(trim($farmer['farm_location']))) {
                respond([
                    "error"   => "Profile incomplete. Please contact the admin to complete your contact number, address, and farm location before logging in.",
                    "missing" => array_values(array_filter([
                        empty(trim($farmer['contact_number'] ?? '')) ? 'contact_number' : null,
                        empty(trim($farmer['address']       ?? '')) ? 'address'        : null,
                        empty(trim($farmer['farm_location'] ?? '')) ? 'farm_location'  : null,
                    ]))
                ], 403);
            }
            $farmer_id = (int) $farmer['farmer_id'];
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role']    = $user['role'];
        }

        $payload = [
            'iss'       => 'copra_system',
            'iat'       => time(),
            'exp'       => time() + JWT_EXPIRY,
            'user_id'   => $user['user_id'],
            'role'      => $user['role'],
            'farmer_id' => $farmer_id,
        ];

        $token = \Firebase\JWT\JWT::encode($payload, JWT_SECRET, 'HS256');
        unset($user['password']);
        respond(["message" => "Login successful", "token" => $token, "user" => $user]);
    }
}