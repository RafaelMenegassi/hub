<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

// Carrega .env simples (key=value)
$envFile = __DIR__ . '/../.env';
if (is_file($envFile)) {
  $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
  foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#')) continue;
    $pos = strpos($line, '=');
    if ($pos === false) continue;
    $k = trim(substr($line, 0, $pos));
    $v = trim(substr($line, $pos+1));
    $v = preg_replace('/^([\'"])(.*)\1$/', '$2', $v);
    putenv($k . '=' . $v);
    $_ENV[$k] = $v;
  }
}

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/schema.php';

ensure_schema();
ensure_demo_baseline();

// user da sessão
if (!empty($_SESSION['user_id']) && empty($_SESSION['user'])) {
  $st = db()->prepare("SELECT id,name,email,role,created_at FROM users WHERE id=?");
  $st->execute([(int)$_SESSION['user_id']]);
  $u = $st->fetch(PDO::FETCH_ASSOC);
  if ($u) $_SESSION['user'] = $u; else unset($_SESSION['user_id'], $_SESSION['user']);
}
