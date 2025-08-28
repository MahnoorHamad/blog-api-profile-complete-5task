<?php
// src/Models/UserModel.php
require_once __DIR__ . '/../Database/DB.php';

class UserModel {
    private mysqli $db;
    public function __construct() { $this->db = DB::conn(); }

    public function create(string $name, string $email, string $password_hash, string $role = 'viewer'): int {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare('INSERT INTO users (name,email,password,role,created_at,updated_at) VALUES (?,?,?,?,?,?)');
        $stmt->bind_param('ssssss', $name, $email, $password_hash, $role, $now, $now);
        $stmt->execute();
        return (int)$this->db->insert_id;
    }

    public function findByEmail(string $email): ?array {
        $stmt = $this->db->prepare('SELECT id,name,email,password,role,deleted_at,created_at,updated_at FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        return $res ?: null;
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare('SELECT id,name,email,role,deleted_at,last_login,created_at,updated_at FROM users WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        return $res ?: null;
    }

    public function updateProfile(int $id, array $data): bool {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare('UPDATE users SET name = ?, email = ?, updated_at = ? WHERE id = ?');
        $stmt->bind_param('sssi', $data['name'], $data['email'], $now, $id);
        $stmt->execute();
        return $stmt->affected_rows >= 0;
    }

    public function changePassword(int $id, string $new_hash): bool {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare('UPDATE users SET password = ?, updated_at = ? WHERE id = ?');
        $stmt->bind_param('ssi', $new_hash, $now, $id);
        $stmt->execute();
        return $stmt->affected_rows >= 0;
    }

    public function softDelete(int $id): bool {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare('UPDATE users SET deleted_at = ?, updated_at = ? WHERE id = ?');
        $stmt->bind_param('ssi', $now, $now, $id);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }

    public function restore(int $id): bool {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare('UPDATE users SET deleted_at = NULL, updated_at = ? WHERE id = ?');
        $stmt->bind_param('si', $now, $id);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }

    public function setLastLogin(int $id): void {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare('UPDATE users SET last_login = ? WHERE id = ?');
        $stmt->bind_param('si', $now, $id);
        $stmt->execute();
    }

    public function findAllWithDeleted(bool $includeDeleted = false): array {
        if ($includeDeleted) {
            $res = $this->db->query('SELECT id,name,email,role,deleted_at,created_at,updated_at,last_login FROM users ORDER BY created_at DESC');
        } else {
            $res = $this->db->query('SELECT id,name,email,role,deleted_at,created_at,updated_at,last_login FROM users WHERE deleted_at IS NULL ORDER BY created_at DESC');
        }
        return $res->fetch_all(MYSQLI_ASSOC);
    }
}
