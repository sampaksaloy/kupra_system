<?php

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function body() {
    $raw  = file_get_contents("php://input");
    $json = json_decode($raw, true);
    return is_array($json) ? $json : ($_POST ?: []);
}

function need($arr, $keys) {
    foreach ($keys as $key) {
        if (!isset($arr[$key]) || $arr[$key] === '') {
            respond(["error" => "Missing required field: \"$key\""], 400);
        }
    }
}

function only($data, $allowed) {
    $unknown = array_diff(array_keys($data), $allowed);
    if (!empty($unknown)) {
        respond([
            "error"   => "Unknown field(s): \"" . implode('", "', $unknown) . "\". Allowed: \"" . implode('", "', $allowed) . "\".",
            "unknown" => array_values($unknown),
            "allowed" => $allowed,
        ], 400);
    }
    return array_intersect_key($data, array_flip($allowed));
}

function valid_enum($data, $key, $values) {
    if (isset($data[$key]) && !in_array($data[$key], $values, true)) {
        respond([
            "error"   => "Field \"$key\" must be one of: \"" . implode('", "', $values) . "\".",
            "allowed" => $values,
        ], 400);
    }
}

function numeric_positive($data, $keys) {
    foreach ($keys as $key) {
        if (isset($data[$key]) && (!is_numeric($data[$key]) || (float)$data[$key] <= 0)) {
            respond(["error" => "Field \"$key\" must be a positive number."], 400);
        }
    }
}

function valid_dates($data, $keys) {
    foreach ($keys as $key) {
        if (isset($data[$key])) {
            $d = DateTime::createFromFormat('Y-m-d', $data[$key]);
            if (!$d || $d->format('Y-m-d') !== $data[$key]) {
                respond(["error" => "Field \"$key\" must be a valid date in YYYY-MM-DD format."], 400);
            }
        }
    }
}

function requireAuth() {
    $headers = getallheaders();
    $auth    = $headers['Authorization'] ?? $headers['authorization'] ?? '';

    if (!preg_match('/Bearer\s+(.+)/i', $auth, $matches)) {
        respond(["error" => "Unauthorized — no token provided."], 401);
    }

    try {
        $decoded = \Firebase\JWT\JWT::decode(
            trim($matches[1]),
            new \Firebase\JWT\Key(JWT_SECRET, 'HS256')
        );
        return (array) $decoded;
    } catch (\Firebase\JWT\ExpiredException $e) {
        respond(["error" => "Token has expired. Please log in again."], 401);
    } catch (\Exception $e) {
        respond(["error" => "Invalid token."], 401);
    }
}

function requireRole($role) {
    $auth = requireAuth();
    if ($auth['role'] !== $role) {
        respond(["error" => "Access denied. Required role: $role."], 403);
    }
    return $auth;
}