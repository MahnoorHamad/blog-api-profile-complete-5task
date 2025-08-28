<?php
// src/Middleware/RoleMiddleware.php
class RoleMiddleware {
    public static function ensureRole(array $payload, array $allowedRoles): bool {
        if (!isset($payload['role']) || !in_array($payload['role'], $allowedRoles, true)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['status'=>'error','message'=>'Forbidden']);
            return false;
        }
        return true;
    }
}
