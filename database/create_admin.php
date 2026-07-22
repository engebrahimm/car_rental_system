<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/config/database.php';
$email = strtolower(trim((string)($argv[1] ?? '')));
$password = (string)($argv[2] ?? '');
$firstName = trim((string)($argv[3] ?? 'System'));
$lastName = trim((string)($argv[4] ?? 'Administrator'));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
    fwrite(STDERR, "Usage: php database/create_admin.php email@example.com strong-password [first-name] [last-name]\nPassword must contain at least 12 characters.\n");exit(1);
}
$role=$pdo->query("SELECT id FROM roles WHERE name='super_admin' LIMIT 1")->fetchColumn();
if(!$role){fwrite(STDERR,"Run database/seed.sql first.\n");exit(1);}
$stmt=$pdo->prepare("INSERT INTO users(role_id,first_name,last_name,email,password_hash,status,created_at,updated_at) VALUES(?,?,?,?,?,'active',NOW(),NOW()) ON DUPLICATE KEY UPDATE role_id=VALUES(role_id),first_name=VALUES(first_name),last_name=VALUES(last_name),password_hash=VALUES(password_hash),status='active',updated_at=NOW()");
$stmt->execute([$role,$firstName,$lastName,$email,password_hash($password,PASSWORD_DEFAULT)]);
echo "Administrator account is ready.\n";
