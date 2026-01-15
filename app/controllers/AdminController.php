<?php
declare(strict_types=1);

function admin_moderation(): void {
  require_login();
  if (!is_admin()) { http_response_code(403); echo "403 — Sem permissão"; return; }

  $st = db()->query("SELECT v.*, u.name AS seller_name,
      (SELECT path FROM vehicle_media m WHERE m.vehicle_id=v.id ORDER BY m.sort ASC LIMIT 1) AS cover
    FROM vehicles v JOIN users u ON u.id=v.owner_user_id
    WHERE v.status='pending'
    ORDER BY v.created_at ASC
    LIMIT 200");
  $items = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

  render('moderation', [
    'title' => 'Moderação',
    'items' => $items,
  ]);
}

function admin_moderate(array $params): void {
  csrf_verify();
  require_login();
  if (!is_admin()) { http_response_code(403); echo "403 — Sem permissão"; return; }

  $id = (int)($params['id'] ?? 0);
  $action = (string)($params['action'] ?? '');
  $decision = $action === 'aprovar' ? 'approved' : ($action === 'reprovar' ? 'rejected' : '');
  if ($decision === '') { not_found(); return; }

  $notes = trim((string)($_POST['notes'] ?? ''));

  $pdo = db();
  $st = $pdo->prepare("UPDATE vehicles SET status=?, updated_at=? WHERE id=? AND status='pending'");
  $st->execute([$decision, now(), $id]);

  if ($st->rowCount() > 0) {
    $pdo->prepare("INSERT INTO moderation_log(vehicle_id, moderator_user_id, decision, notes, created_at) VALUES(?,?,?,?,?)")
      ->execute([$id, (int)$_SESSION['user_id'], $decision, $notes, now()]);
    audit((int)$_SESSION['user_id'], 'moderation.decision', ['vehicle_id'=>$id,'decision'=>$decision]);
    flash_set('ok', 'Decisão aplicada: ' . $decision);
  } else {
    flash_set('warn', 'Nada para moderar (talvez já tenha sido decidido).');
  }

  redirect('/moderacao');
}

function admin_users(): void {
  require_login();
  if (!is_admin()) { http_response_code(403); echo "403 — Sem permissão"; return; }

  $users = db()->query("SELECT id,name,email,role,created_at FROM users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
  render('users', [
    'title' => 'Usuários',
    'users' => $users,
  ]);
}

function admin_users_create(): void {
  csrf_verify();
  require_login();
  if (!is_admin()) { http_response_code(403); echo "403 — Sem permissão"; return; }

  $name = trim((string)($_POST['name'] ?? ''));
  $email = trim((string)($_POST['email'] ?? ''));
  $role = trim((string)($_POST['role'] ?? 'buyer'));
  $pass = (string)($_POST['password'] ?? '');

  if ($name === '' || $email === '' || $pass === '' || !in_array($role, ['admin','seller','buyer'], true)) {
    flash_set('err', 'Preencha nome, e-mail, senha e perfil corretamente.');
    redirect('/admin/usuarios');
  }

  try {
    db()->prepare("INSERT INTO users(name,email,password_hash,role,created_at) VALUES(?,?,?,?,?)")
      ->execute([$name,$email,password_hash($pass, PASSWORD_DEFAULT),$role,now()]);
    audit((int)$_SESSION['user_id'], 'user.create', ['email'=>$email,'role'=>$role]);
    flash_set('ok', 'Usuário criado.');
  } catch (Throwable $e) {
    flash_set('err', 'Não foi possível criar (e-mail já existe?).');
  }
  redirect('/admin/usuarios');
}

function admin_users_reset(array $params): void {
  csrf_verify();
  require_login();
  if (!is_admin()) { http_response_code(403); echo "403 — Sem permissão"; return; }

  $id = (int)($params['id'] ?? 0);
  $newPass = (string)($_POST['new_password'] ?? '');
  if ($newPass === '') {
    flash_set('err', 'Informe a nova senha.');
    redirect('/admin/usuarios');
  }

  db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($newPass, PASSWORD_DEFAULT), $id]);
  audit((int)$_SESSION['user_id'], 'user.reset_password', ['target_user_id'=>$id]);
  flash_set('ok', 'Senha atualizada.');
  redirect('/admin/usuarios');
}

function admin_users_delete(array $params): void {
  csrf_verify();
  require_login();
  if (!is_admin()) { http_response_code(403); echo "403 — Sem permissão"; return; }

  $id = (int)($params['id'] ?? 0);
  if ($id === (int)$_SESSION['user_id']) {
    flash_set('err', 'Você não pode excluir seu próprio usuário.');
    redirect('/admin/usuarios');
  }

  db()->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
  audit((int)$_SESSION['user_id'], 'user.delete', ['target_user_id'=>$id]);
  flash_set('ok', 'Usuário excluído.');
  redirect('/admin/usuarios');
}
