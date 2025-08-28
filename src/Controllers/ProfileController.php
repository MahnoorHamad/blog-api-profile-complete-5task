<?php
// src/Controllers/ProfileController.php
require_once __DIR__ . '/../Models/UserModel.php';
require_once __DIR__ . '/../Database/ActionLogger.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../Database/DB.php';

class ProfileController {
    private UserModel $users;
    public function __construct() { $this->users = new UserModel(); }

    private function json($data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function getProfile(array $payload): void {
        $user = $this->users->findById((int)$payload['sub']);
        if (!$user) { $this->json(['status'=>'error','message'=>'User not found'],404); return; }
        $this->json(['status'=>'success','data'=>$user]);
    }

    public function updateProfile(array $payload, array $data): void {
        $id = (int)$payload['sub'];
        if (!isset($data['name']) || !isset($data['email'])) { $this->json(['status'=>'error','message'=>'name and email required'],400); return; }
        $this->users->updateProfile($id,$data);
        ActionLogger::log($id,'profile.update',$id,json_encode(['email'=>$data['email']]));
        $this->json(['status'=>'success','message'=>'Profile updated']);
    }

    public function changePassword(array $payload, array $data): void {
        $id = (int)$payload['sub'];
        if (!isset($data['current_password']) || !isset($data['new_password'])) { $this->json(['status'=>'error','message'=>'current_password and new_password required'],400); return; }
        if (strlen($data['new_password']) < 8) { $this->json(['status'=>'error','message'=>'Password too weak (min 8 chars)'],400); return; }
        $db = DB::conn();
        $stmt = $db->prepare('SELECT password,email FROM users WHERE id = ?');
        $stmt->bind_param('i',$id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        if (!$res || !password_verify($data['current_password'],$res['password'])) { $this->json(['status'=>'error','message'=>'Current password is incorrect'],401); return; }
        $newHash = password_hash($data['new_password'], PASSWORD_DEFAULT);
        $this->users->changePassword($id,$newHash);
        ActionLogger::log($id,'profile.change_password',$id,null);
        $to = $res['email'] ?? null;
        if ($to) {
            $subject = 'Your password was changed';
            $message = 'Your account password was successfully changed. If this was not you, contact support.';
            @mail($to, $subject, $message, 'From: ' . MAIL_FROM);
        }
        $this->json(['status'=>'success','message'=>'Password changed']);
    }

    public function softDeleteProfile(array $payload): void {
        $id = (int)$payload['sub'];
        $this->users->softDelete($id);
        ActionLogger::log($id,'profile.soft_delete',$id,null);
        $this->json(['status'=>'success','message'=>'Account deactivated']);
    }

    public function restoreUser(int $id, array $payload): void {
        $ok = $this->users->restore($id);
        if (!$ok) { $this->json(['status'=>'error','message'=>'User not found or not restored'],404); return; }
        ActionLogger::log($payload['sub'],'user.restore',$id,null);
        $this->json(['status'=>'success','message'=>'User restored']);
    }
}
