<?php
// src/Models/PostModel.php
require_once __DIR__ . '/../Database/DB.php';

class PostModel {
    private mysqli $db;
    public function __construct() { $this->db = DB::conn(); }

    public function findAllPublic(): array {
        $res = $this->db->query('SELECT id,title,content,author_id,created_at,updated_at FROM posts WHERE deleted_at IS NULL ORDER BY created_at DESC');
        return $res->fetch_all(MYSQLI_ASSOC);
    }
}
