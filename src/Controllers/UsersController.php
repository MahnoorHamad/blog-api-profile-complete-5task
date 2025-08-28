<?php
// src/Controllers/UsersController.php
require_once __DIR__ . '/../Models/UserModel.php';
require_once __DIR__ . '/../Database/JWT.php';
require_once __DIR__ . '/../Database/ActionLogger.php';

class UsersController {
    private UserModel $users;
    public function __construct() { $this->users = new UserModel(); }

    private function json($data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function register(array $data): void {
        if (!isset($data['name'],$data['email'],$data['password'])) { $this->json(['status'=>'error','message'=>'name,email,password required'],400); return; }
        if ($this->users->findByEmail($data['email'])) { $this->json(['status'=>'error','message'=>'Email exists'],400); return; }
        $hash = password_hash($data['password'], PASSWORD_DEFAULT);
        $id = $this->users->create($data['name'],$data['email'],$hash,$data['role'] ?? 'viewer');
        ActionLogger::log((int)$id,'user.register',$id,json_encode(['email'=>$data['email']]));
        $user = $this->users->findById($id);
        $this->json(['status'=>'success','data'=>$user],201);
    }

    public function login(array $data): void {
        if (!isset($data['email'],$data['password'])) { $this->json(['status'=>'error','message'=>'email,password required'],400); return; }
        $user = $this->users->findByEmail($data['email']);
        if (!$user || !password_verify($data['password'],$user['password'])) { $this->json(['status'=>'error','message'=>'Invalid credentials'],401); return; }
        $this->users->setLastLogin((int)$user['id']);
        $payload = ['sub'=>(int)$user['id'],'role'=>$user['role'],'email'=>$user['email'],'iat'=>time(),'exp'=>time()+JWT_EXP_SECONDS];
        $token = JWT::encode($payload);
        ActionLogger::log((int)$user['id'],'user.login',null,null);
        $this->json(['status'=>'success','token'=>$token]);
    }
}
