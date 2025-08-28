<?php
// src/Middleware/AuthMiddleware.php
require_once __DIR__ . '/../Database/JWT.php';
require_once __DIR__ . '/../Models/UserModel.php';

class AuthMiddleware {
    public static function authenticate(): ?array {
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        if (!isset($headers['Authorization']) && !isset($headers['authorization'])) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['status'=>'error','message'=>'Missing Authorization header']);
            return null;
        }
        $auth = $headers['Authorization'] ?? $headers['authorization'];
        if (!preg_match('/Bearer\s+(.*)$/i', $auth, $matches)) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['status'=>'error','message'=>'Invalid Authorization header']);
            return null;
        }
        $token = $matches[1];
        $payload = JWT::decode($token);
        if (!$payload) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['status'=>'error','message'=>'Invalid token']);
            return null;
        }
        if (isset($payload['exp']) && time() > (int)$payload['exp']) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['status'=>'error','message'=>'Token expired']);
            return null;
        }
        $um = new UserModel();
        $user = $um->findById((int)$payload['sub']);
        if (!$user || $user['deleted_at'] !== null) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['status'=>'error','message'=>'User inactive or not found']);
            return null;
        }
        // merge user info into payload for convenience
        $payload['email'] = $user['email'] ?? null;
        $payload['role'] = $user['role'] ?? null;
        return $payload;
    }
}
