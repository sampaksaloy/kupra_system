<?php
require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../controllers/FarmerController.php';
require_once __DIR__ . '/../controllers/TransactionController.php';
require_once __DIR__ . '/../controllers/ScheduleController.php';
require_once __DIR__ . '/../controllers/PaymentController.php';
require_once __DIR__ . '/../controllers/PriceController.php';
require_once __DIR__ . '/../controllers/QualityController.php';
require_once __DIR__ . '/../controllers/AuthController.php';

$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri    = str_replace('index.php', '', $uri);
$parts  = explode('/', trim($uri, '/'));

$apiIndex = array_search('api', $parts);
if ($apiIndex !== false && isset($parts[$apiIndex + 1])) {
    $resource = $parts[$apiIndex + 1];
    $id       = $parts[$apiIndex + 2] ?? null;
} else {
    $resource = $parts[0] ?? '';
    $id       = $parts[1] ?? null;
}

$data = body();

switch ($resource) {

    case 'login':
        if ($method === 'POST') (new AuthController($conn))->login($data);
        break;

    case 'register':
        if ($method === 'POST') (new AuthController($conn))->register($data);
        break;

    case 'users':
        $controller = new UserController($conn);
        if ($method === 'GET'    && !$id) $controller->index();
        if ($method === 'GET'    &&  $id) $controller->show($id);
        if ($method === 'POST')           $controller->store($data);
        if ($method === 'PUT'    &&  $id) $controller->update($id, $data);
        if ($method === 'DELETE' &&  $id) $controller->destroy($id);
        break;

    case 'farmers':
        $controller = new FarmerController($conn);
        if ($method === 'GET'  && !$id) $controller->index();
        if ($method === 'GET'  &&  $id) $controller->show($id);
        if ($method === 'POST')         $controller->store($data);
        if ($method === 'PUT'  &&  $id) $controller->update($id, $data);
        break;

    case 'transactions':
        $controller = new TransactionController($conn);
        if ($method === 'GET')           $controller->index();
        if ($method === 'POST')          $controller->store($data);
        if ($method === 'DELETE' && $id) $controller->destroy($id);
        break;

    case 'schedules':
        //  FIX: capture the decoded token so we know WHO is requesting
        $authUser   = requireAuth();
        $controller = new ScheduleController($conn);
        if ($method === 'GET')           $controller->index($authUser);   // ← pass auth user
        if ($method === 'POST')          $controller->store($data);
        if ($method === 'PUT'    && $id) $controller->update($id, $data);
        if ($method === 'DELETE' && $id) $controller->destroy($id);
        break;

    case 'payments':
        $authUser   = requireAuth();
        $controller = new PaymentController($conn);
        if ($method === 'GET')         $controller->index();
        if ($method === 'PUT'  && $id) $controller->update($id, $data);
        break;

    case 'prices':
        $controller = new PriceController($conn);
        if ($method === 'GET')  $controller->index();
        if ($method === 'POST') $controller->store($data);
        break;

        case 'quality':
        $authUser   = requireAuth();
        $controller = new QualityController($conn);
        if ($method === 'GET')  $controller->index($authUser);
        if ($method === 'POST') $controller->store($data, $authUser);
        break;


    case '':
        respond(["name" => "Copra System API", "status" => "Running"]);
        break;

    default:
        respond(["error" => "Endpoint '$resource' not found"], 404);
        break;
}