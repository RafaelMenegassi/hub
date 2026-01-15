<?php
declare(strict_types=1);


function safe_return_url($url){
  $url = trim((string)$url);
  if ($url === '') return '';
  // Evita open redirect
  if ($url[0] !== '/') return '';
  if (strpos($url, '//') !== false) return '';
  return $url;
}

function auth_login_form(): void {
  render('login', [
    'title' => 'Entrar',
  ]);
}

function auth_login(): void {
  csrf_verify();

  
  $return = safe_return_url($_POST['return'] ?? '');
$email = trim((string)($_POST['email'] ?? ''));
  $pass = (string)($_POST['password'] ?? '');

  if ($email === '' || $pass === '') {
    flash_set('err', 'Informe e-mail e senha.');
    redirect('/login');
  }

  $st = db()->prepare("SELECT id,name,email,role,password_hash FROM users WHERE email=?");
  $st->execute([$email]);
  $u = $st->fetch(PDO::FETCH_ASSOC);

  if (!$u || !password_verify($pass, (string)$u['password_hash'])) {
    audit(null, 'auth.login_failed', ['email'=>$email]);
    flash_set('err', 'Credenciais inválidas.');
    redirect('/login');
  }

  unset($u['password_hash']);
  $_SESSION['user_id'] = (int)$u['id'];
  $_SESSION['user'] = $u;

  audit((int)$u['id'], 'auth.login', ['role'=>$u['role']]);
  flash_set('ok','Login efetuado com sucesso.');
  redirect($return ?: '/painel');
}

function auth_logout(): void {
  csrf_verify();
  $uid = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
  session_unset();
  session_destroy();
  session_start();
  if ($uid) audit($uid, 'auth.logout');
  flash_set('ok', 'Você saiu do sistema.');
  redirect('/');
}

function auth_register_form(): void {
  redirect_to('/login', ['tab'=>'cadastro'], 'cadastro');
}

function auth_register(): void {
  csrf_verify();

  
  $return = safe_return_url($_POST['return'] ?? '');
$name  = trim((string)($_POST['name'] ?? ''));
  $email = trim((string)($_POST['email'] ?? ''));
  $pass1 = (string)($_POST['password'] ?? '');
  $pass2 = (string)($_POST['password2'] ?? '');
  $lgpd = !empty($_POST['lgpd']) ? 1 : 0;

  if ($name === '' || $email === '' || $pass1 === '' || $pass2 === '') {
    flash_set('err', 'Preencha nome, e-mail e senha.');
    redirect_to('/login', ['tab'=>'cadastro'], 'cadastro');
  }
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash_set('err', 'Informe um e-mail válido.');
    redirect_to('/login', ['tab'=>'cadastro'], 'cadastro');
  }

  // Política de senha (centralizada; mesma regra do frontend)
  $pwErrors = password_policy_errors($pass1);
  if (!empty($pwErrors)) {
    // Mostra somente a primeira regra violada (feedback objetivo).
    flash_set('err', $pwErrors[0]);
    redirect_to('/login', ['tab'=>'cadastro'], 'cadastro');
  }

  if ($pass1 !== $pass2) {
    flash_set('err', 'As senhas não conferem.');
    redirect_to('/login', ['tab'=>'cadastro'], 'cadastro');
  }
  if (!$lgpd) {
    flash_set('err', 'Você precisa concordar com o uso dos dados (LGPD).');
    redirect_to('/login', ['tab'=>'cadastro'], 'cadastro');
  }
  $role = 'seller';

  try {
    $pdo = db();
    $st = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?)");
    $st->execute([
      $name,
      mb_strtolower($email),
      password_hash($pass1, PASSWORD_DEFAULT),
      $role,
      now(),
    ]);

    $uid = (int)$pdo->lastInsertId();
    $st2 = $pdo->prepare("SELECT id, name, email, role, created_at FROM users WHERE id = ?");
    $st2->execute([$uid]);
    $u = $st2->fetch(PDO::FETCH_ASSOC);

    $_SESSION['user_id'] = $uid;
    $_SESSION['user'] = $u;

    audit($uid, 'auth.register', ['role'=>$role]);

    flash_set('ok', 'Conta criada com sucesso.');
    redirect($return ?: '/painel');
  } catch (PDOException $e) {
    // e-mail duplicado (UNIQUE)
    if (strpos((string)$e->getMessage(), 'UNIQUE') !== false) {
      flash_set('err', 'Este e-mail já está cadastrado. Faça login.');
      redirect_to('/login', ['tab'=>'cadastro'], 'cadastro');
    }
    // Mensagem amigável (evita tela branca em ambiente sem extensão / permissão de escrita)
    $msg = (string)$e->getMessage();
    if (stripos($msg, 'could not find driver') !== false) {
      flash_set('err', 'O servidor está sem o driver do banco (PDO/SQLite). Ative pdo_sqlite para concluir o cadastro.');
      redirect_to('/login', ['tab'=>'cadastro'], 'cadastro');
    }
    if (stripos($msg, 'unable to open database file') !== false) {
      flash_set('err', 'Não foi possível gravar no banco de dados. Verifique permissão de escrita na pasta storage/.');
      redirect_to('/login', ['tab'=>'cadastro'], 'cadastro');
    }
    throw $e;
  }
}
