<?php
declare(strict_types=1);

function e(?string $v): string {
  return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Alias usado em algumas views
function h(?string $v): string {
  return e($v);
}

function base_path(): string {
  // Permite fixar manualmente quando o servidor/proxy não expõe SCRIPT_NAME corretamente
  // Ex.: APP_BASE_PATH=/hub/public
  $forced = getenv('APP_BASE_PATH');
  if ($forced !== false && $forced !== '') {
    $forced = rtrim(str_replace('\\', '/', (string)$forced), '/');
    return $forced === '' ? '' : $forced;
  }

  // Alguns setups retornam SCRIPT_NAME sem o index.php (ex.: "/hub/public")
  // então não podemos usar dirname() cegamente.
  $sn = (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php');
  $sn = str_replace('\\', '/', $sn);

  if (str_ends_with($sn, '.php')) {
    $base = rtrim(dirname($sn), '/');
  } else {
    $base = rtrim($sn, '/');
  }

  return $base === '' ? '' : $base;
}

function request_path(): string {
  if (!empty($_GET['r'])) {
    $p = '/' . ltrim((string)$_GET['r'], '/');
    return $p === '' ? '/' : $p;
  }
  $uri = $_SERVER['REQUEST_URI'] ?? '/';
  $uri = strtok($uri, '?') ?: '/';
  $base = base_path();
  if ($base !== '' && str_starts_with($uri, $base)) {
    $uri = substr($uri, strlen($base));
  }
  $uri = '/' . ltrim($uri, '/');
  return $uri === '' ? '/' : $uri;
}

function is_pretty_urls_enabled(): bool {
  $v = getenv('APP_PRETTY_URLS');
  if ($v === false || $v === '') return false;
  return in_array(strtolower($v), ['1','true','yes','on'], true);
}

// Para rotas internas (controllers). Em modo compatível sem rewrite usa index.php?r=...
function url(string $path = '/', array $qs = []): string {
  $base = base_path();
  $path = '/' . ltrim($path, '/');
  if (is_pretty_urls_enabled()) {
    $out = ($base === '' ? '' : $base) . $path;
    if ($qs) $out .= '?' . http_build_query($qs);
    return $out;
  }
  $out = ($base === '' ? '' : $base) . '/index.php';
  $qs = array_merge(['r' => $path], $qs);
  $out .= '?' . http_build_query($qs);
  return $out;
}

// Para arquivos estáticos (CSS/JS/imagens), nunca deve virar index.php?r=...
function asset(string $path): string {
  $base = base_path();
  $path = '/' . ltrim($path, '/');
  return ($base === '' ? '' : $base) . $path;
}

function redirect(string $path, int $code = 302): void {
  header('Location: ' . url($path), true, $code);
  exit;
}


// Redirect com querystring e fragment (#) sem quebrar no modo index.php?r=...
function redirect_to(string $path, array $qs = [], string $fragment = '', int $code = 302): void {
  $u = url($path, $qs);
  if ($fragment !== '') $u .= '#' . ltrim($fragment, '#');
  header('Location: ' . $u, true, $code);
  exit;
}

function flash_set(string $type, string $msg): void {
  $_SESSION['flash'][] = ['type'=>$type,'msg'=>$msg,'ts'=>date('c')];
}

function flash_get(): array {
  $f = $_SESSION['flash'] ?? [];
  $_SESSION['flash'] = [];
  return is_array($f) ? $f : [];
}

function csrf_token(): string {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
  return (string)$_SESSION['csrf'];
}

function csrf_field(): string {
  $t = csrf_token();
  return '<input type="hidden" name="_csrf" value="' . h($t) . '">';
}


function csrf_verify(): void {
  $t = $_POST['_csrf'] ?? '';
  if (!is_string($t) || $t === '' || !hash_equals((string)($_SESSION['csrf'] ?? ''), $t)) {
    http_response_code(419);
    echo "419 — CSRF inválido";
    exit;
  }
}

function now(): string { return date('c'); }

function require_login(): void {
  if (empty($_SESSION['user'])) {
    flash_set('warn', 'Faça login para continuar.');
    redirect('/login');
  }
}

function is_admin(): bool {
  return !empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
}

function db(): PDO {
  static $pdo = null;
  if ($pdo instanceof PDO) return $pdo;

  // DB_PATH pode vir relativo no .env. Em alguns ambientes (Apache/Nginx),
  // caminhos relativos são resolvidos contra o *cwd* do processo, o que pode
  // variar entre requisições (e parecer que o cadastro "não salvou").
  // Para evitar isso, sempre ancoramos caminhos relativos na raiz do projeto.
  $root = realpath(__DIR__ . '/..') ?: (__DIR__ . '/..');
  $dbPath = getenv('DB_PATH') ?: ($root . '/storage/database/app.sqlite');

  $isAbsolute = false;
  if (is_string($dbPath) && $dbPath !== '') {
    if ($dbPath[0] === '/' || $dbPath[0] === '\\') $isAbsolute = true; // Linux/Unix/UNC
    // Windows: C:\... ou C:/...
    if (strlen($dbPath) >= 3 && ctype_alpha($dbPath[0]) && $dbPath[1] === ':' && ($dbPath[2] === '\\' || $dbPath[2] === '/')) {
      $isAbsolute = true;
    }
  }
  if (!$isAbsolute) {
    $dbPath = rtrim($root, '/\\') . '/' . ltrim((string)$dbPath, '/\\');
  }

  // Normaliza separador para o SQLite aceitar bem em Windows também.
  $dbPath = str_replace('\\', '/', (string)$dbPath);
  $dir = dirname($dbPath);
  if (!is_dir($dir)) @mkdir($dir, 0777, true);

  $pdo = new PDO('sqlite:' . $dbPath);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->exec('PRAGMA foreign_keys = ON');
  // WAL é ótimo para concorrência, mas alguns hosts/FS podem bloquear os arquivos -wal/-shm.
  // Se falhar, cai para DELETE (padrão) sem derrubar o site.
  try {
    $pdo->exec('PRAGMA journal_mode = WAL');
  } catch (Throwable $e) {
    try { $pdo->exec('PRAGMA journal_mode = DELETE'); } catch (Throwable $e2) { /* noop */ }
  }
  try {
    $pdo->exec('PRAGMA synchronous = NORMAL');
  } catch (Throwable $e) { /* noop */ }
  return $pdo;
}

function audit(?int $userId, string $action, array $meta = []): void {
  try {
    $st = db()->prepare("INSERT INTO audit_log(user_id, action, meta_json, ip, created_at) VALUES(?,?,?,?,?)");
    $st->execute([
      $userId,
      $action,
      json_encode($meta, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),
      $_SERVER['REMOTE_ADDR'] ?? null,
      now()
    ]);
  } catch (Throwable $e) { /* noop */ }
}


function db_count_approved_listings(): int {
  // O schema final usa a tabela `vehicles` (status: pending/approved/rejected).
  // Por segurança, não derruba o site se o banco estiver vazio/incompleto.
  try {
    $pdo = db();
    $stmt = $pdo->query("SELECT COUNT(*) AS c FROM vehicles WHERE status='approved'");
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['c'=>0];
    return (int)($row['c'] ?? 0);
  } catch (Throwable $e) {
    return 0;
  }
}

function db_count_user_favorites(int $userId): int {
  if ($userId <= 0) return 0;
  try {
    // Conta apenas favoritos de anúncios aprovados (mesma regra da listagem pública).
    $st = db()->prepare("SELECT COUNT(*) AS c\n      FROM favorites f\n      JOIN vehicles v ON v.id = f.vehicle_id\n      WHERE f.user_id = ? AND v.status = 'approved'");
    $st->execute([$userId]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: ['c'=>0];
    return (int)($row['c'] ?? 0);
  } catch (Throwable $e) {
    return 0;
  }
}

function money_br(?float $v): string {
  if ($v === null) return '—';
  return 'R$ ' . number_format((float)$v, 2, ',', '.');
}

function status_pill(string $status): string {
  return match($status){
    'approved' => 'ok',
    'pending' => 'pending',
    'rejected' => 'rejected',
    default => ''
  };
}

function status_label(string $status): string {
  $s = strtolower(trim($status));
  return match($s){
    'approved' => 'Aprovado',
    'pending' => 'Em análise',
    'rejected' => 'Reprovado',
    'draft' => 'Rascunho',
    'archived' => 'Arquivado',
    default => $status,
  };
}

function role_label(string $role): string {
  $r = strtolower(trim($role));
  return match($r){
    'admin' => 'Administrador',
    'seller' => 'Vendedor',
    'buyer' => 'Comprador',
    default => 'Visitante',
  };
}


// Política de senha (obrigatória)
// Regras (padrão, mais permissiva):
// - 8 a 15 caracteres
// - sem espaços
// - pelo menos 1 maiúscula e 1 minúscula
// - pelo menos 1 numeral (0-9)
// - aceita acentos e símbolos comuns (sem lista restritiva)
// - bloqueia caracteres de controle/invisíveis
function password_policy_errors(string $pw): array {
  $errors = [];

  $len = function_exists('mb_strlen') ? mb_strlen($pw, 'UTF-8') : strlen($pw);
  if ($len < 8)  $errors[] = 'A senha deve ter pelo menos 8 caracteres.';
  if ($len > 15) $errors[] = 'A senha não pode ter mais do que 15 caracteres.';

  if (preg_match('/\s/u', $pw)) $errors[] = 'A senha não pode conter espaços.';

  if (!preg_match('/[0-9]/', $pw)) $errors[] = 'A senha deve conter pelo menos um numeral (0-9).';
  if (!preg_match('/\p{Lu}/u', $pw)) $errors[] = 'A senha deve conter pelo menos uma letra maiúscula.';
  if (!preg_match('/\p{Ll}/u', $pw)) $errors[] = 'A senha deve conter pelo menos uma letra minúscula.';

  // Bloqueia caracteres de controle (evita invisíveis/artefatos)
  if ($pw !== '' && preg_match('/\p{Cc}/u', $pw)) {
    $errors[] = 'A senha contém caracteres inválidos/invisíveis. Remova e tente novamente.';
  }

  return $errors;
}

function password_policy_ok(string $pw): bool {
  return count(password_policy_errors($pw)) === 0;
}

