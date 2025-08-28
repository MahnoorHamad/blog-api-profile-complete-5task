<?php
// public/index.php - Profile API entry point
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database/DB.php';
require_once __DIR__ . '/../src/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../src/Middleware/RoleMiddleware.php';
require_once __DIR__ . '/../src/Controllers/UsersController.php';
require_once __DIR__ . '/../src/Controllers/ProfileController.php';
require_once __DIR__ . '/../src/Models/PostModel.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scriptName = dirname($_SERVER['SCRIPT_NAME']);
$path = '/' . trim(str_replace($scriptName, '', $uri), '/');
$segments = array_values(array_filter(explode('/', $path)));
$method = $_SERVER['REQUEST_METHOD'];

$pc = new ProfileController();
$uc = new UsersController();
$pm = new PostModel();

try {
    // 👇 Show welcome JSON if no route segments
    if (count($segments) === 0) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'ok',
            'message' => 'Blog Profile API is running',
            'endpoints' => [
                'POST /users/register',
                'POST /users/login',
                'GET /profile',
                'PUT /profile',
                'PUT /profile/password',
                'DELETE /profile',
                'PUT /admin/users/{id}',
                'GET /posts'
            ]
        ]);
        exit;
    }

    // User auth routes
    if ($segments[0] === 'users') {
        if ($method === 'POST' && isset($segments[1]) && $segments[1] === 'register') {
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
            $uc->register($data); exit;
        }
        if ($method === 'POST' && isset($segments[1]) && $segments[1] === 'login') {
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
            $uc->login($data); exit;
        }
    }

    // Public posts
    if ($segments[0] === 'posts' && $method === 'GET') {
        $items = $pm->findAllPublic();
        header('Content-Type: application/json');
        echo json_encode(['status'=>'success','data'=>$items]);
        exit;
    }

    // Profile routes (require auth)
    if ($segments[0] === 'profile') {
        $payload = AuthMiddleware::authenticate(); if (!$payload) exit;
        if ($method === 'GET' && count($segments) === 1) { $pc->getProfile($payload); exit; }
        if ($method === 'PUT' && count($segments) === 1) {
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
            $pc->updateProfile($payload,$data); exit;
        }
        if ($method === 'PUT' && isset($segments[1]) && $segments[1] === 'password') {
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
            $pc->changePassword($payload,$data); exit;
        }
        if ($method === 'DELETE' && count($segments) === 1) {
            $pc->softDeleteProfile($payload); exit;
        }
    }

    // Admin: restore user (PUT /admin/users/{id})
    if ($segments[0] === 'admin' && isset($segments[1]) && $segments[1] === 'users') {
        $payload = AuthMiddleware::authenticate(); if (!$payload) exit;
        if (!RoleMiddleware::ensureRole($payload,['admin'])) exit;
        if ($method === 'PUT' && count($segments) === 3 && ctype_digit($segments[2])) {
            $id = (int)$segments[2];
            $pc->restoreUser($id,$payload); exit;
        }
    }

    http_response_code(404);
    echo json_encode(['status'=>'error','message'=>'Route not found']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status'=>'error',
        'message'=> APP_DEBUG ? $e->getMessage() : 'Server error'
    ]);
}
