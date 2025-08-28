<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database/DB.php';
require_once __DIR__ . '/../src/Models/UserModel.php';

$u = new UserModel();
$pwd = 'password123';
$hash = password_hash($pwd, PASSWORD_DEFAULT);

$users = [
    ['Admin User','admin@example.com',$hash,'admin'],
    ['Editor User','editor1@example.com',$hash,'editor'],
    ['Viewer User','viewer1@example.com',$hash,'viewer'],
];

foreach ($users as $usr) {
    [$name,$email,$phash,$role] = $usr;
    $exists = $u->findByEmail($email);
    if ($exists) { echo "{$email} exists\n"; continue; }
    $id = $u->create($name,$email,$phash,$role);
    echo "Created {$email} (id={$id})\n";
}
echo "Done.\n";
