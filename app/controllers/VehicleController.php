<?php
declare(strict_types=1);

function vehicle_show(array $params): void {
  $id = (int)($params['id'] ?? 0);

  $st = db()->prepare("SELECT v.*, u.name AS seller_name, u.email AS seller_email
      FROM vehicles v JOIN users u ON u.id=v.owner_user_id WHERE v.id=?");
  $st->execute([$id]);
  $v = $st->fetch(PDO::FETCH_ASSOC);
  if (!$v || ($v['status'] !== 'approved' && !is_admin() && (int)$v['owner_user_id'] !== (int)($_SESSION['user_id'] ?? 0))) {
    not_found();
    return;
  }

  $m = db()->prepare("SELECT * FROM vehicle_media WHERE vehicle_id=? ORDER BY sort ASC, id ASC");
  $m->execute([$id]);
  $media = $m->fetchAll(PDO::FETCH_ASSOC) ?: [];

  $isFav = false;
  if (!empty($_SESSION['user_id'])) {
    $f = db()->prepare("SELECT 1 FROM favorites WHERE user_id=? AND vehicle_id=?");
    $f->execute([(int)$_SESSION['user_id'], $id]);
    $isFav = (bool)$f->fetchColumn();
  }

  render('vehicle', [
    'title' => e($v['brand'].' '.$v['model'].' '.$v['year']),
    'v' => $v,
    'media' => $media,
    'isFav' => $isFav,
  ]);
}

function vehicle_lead(array $params): void {
  csrf_verify();
  $id = (int)($params['id'] ?? 0);

  $st = db()->prepare("SELECT id, owner_user_id, status FROM vehicles WHERE id=?");
  $st->execute([$id]);
  $v = $st->fetch(PDO::FETCH_ASSOC);
  if (!$v || $v['status'] !== 'approved') { not_found(); return; }

  $name = trim((string)($_POST['name'] ?? ''));
  $email = trim((string)($_POST['email'] ?? ''));
  $phone = trim((string)($_POST['phone'] ?? ''));
  $msg = trim((string)($_POST['message'] ?? ''));
  $lgpd = (int)($_POST['lgpd'] ?? 0);

  if ($name === '' || $email === '' || $lgpd !== 1) {
    flash_set('err', 'Preencha nome, e-mail e aceite LGPD.');
    redirect('/anuncio/'.$id);
  }

  $ins = db()->prepare("INSERT INTO leads(vehicle_id,owner_user_id,name,email,phone,message,lgpd_consent,ip,created_at)
                        VALUES(?,?,?,?,?,?,?,?,?)");
  $ins->execute([$id, (int)$v['owner_user_id'], $name, $email, $phone, $msg, 1, $_SERVER['REMOTE_ADDR'] ?? null, now()]);

  audit(!empty($_SESSION['user_id'])?(int)$_SESSION['user_id']:null, 'lead.create', ['vehicle_id'=>$id]);

  flash_set('ok', 'Contato enviado. Em breve o vendedor responde.');
  redirect('/anuncio/'.$id);
}

function vehicle_toggle_fav(array $params): void {
  csrf_verify();
  require_login();
  $id = (int)($params['id'] ?? 0);
  $uid = (int)$_SESSION['user_id'];

  $st = db()->prepare("SELECT status FROM vehicles WHERE id=?");
  $st->execute([$id]);
  $status = (string)($st->fetchColumn() ?: '');
  if ($status !== 'approved') { not_found(); return; }

  $exists = db()->prepare("SELECT id FROM favorites WHERE user_id=? AND vehicle_id=?");
  $exists->execute([$uid, $id]);
  $fid = $exists->fetchColumn();

  $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');

  if ($fid) {
    db()->prepare("DELETE FROM favorites WHERE id=?")->execute([(int)$fid]);
    audit($uid, 'favorite.remove', ['vehicle_id'=>$id]);
    $count = db_count_user_favorites($uid);
    flash_set('ok', 'Removido dos favoritos. Total: ' . $count);
    // Se removeu a partir da lista de favoritos, fica na mesma página.
    if ($ref && str_contains($ref, 'painel/favoritos')) {
      redirect('/painel/favoritos');
    }
    redirect('/anuncio/'.$id);
  }

  db()->prepare("INSERT INTO favorites(user_id,vehicle_id,created_at) VALUES(?,?,?)")->execute([$uid,$id,now()]);
  audit($uid, 'favorite.add', ['vehicle_id'=>$id]);
  $count = db_count_user_favorites($uid);
  flash_set('ok', 'Adicionado aos favoritos. Total: ' . $count);
  // Leva direto para favoritos (o usuário quer ver o total imediatamente).
  redirect('/painel/favoritos');
}
