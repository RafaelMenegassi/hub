<?php
declare(strict_types=1);

function dashboard_index(): void {
  require_login();
  $uid = (int)$_SESSION['user_id'];

  $where = is_admin() ? "1=1" : "v.owner_user_id=:uid";
  $params = is_admin() ? [] : [':uid'=>$uid];

  $st = db()->prepare("SELECT v.*,
        (SELECT path FROM vehicle_media m WHERE m.vehicle_id=v.id ORDER BY m.sort ASC LIMIT 1) AS cover
      FROM vehicles v
      WHERE $where
      ORDER BY v.created_at DESC
      LIMIT 200");
  $st->execute($params);
  $vehicles = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

  $k = db()->prepare("SELECT
        SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status='rejected' THEN 1 ELSE 0 END) as rejected
      FROM vehicles v WHERE $where");
  $k->execute($params);
  $kpis = $k->fetch(PDO::FETCH_ASSOC) ?: ['approved'=>0,'pending'=>0,'rejected'=>0];

  render('dashboard', [
    'title' => 'Painel',
    'vehicles' => $vehicles,
    'kpis' => $kpis,
  ]);
}

function dashboard_leads(): void {
  require_login();
  $uid = (int)$_SESSION['user_id'];

  $where = is_admin() ? "1=1" : "l.owner_user_id=:uid";
  $params = is_admin() ? [] : [':uid'=>$uid];

  $st = db()->prepare("SELECT l.*, v.brand, v.model, v.year
      FROM leads l JOIN vehicles v ON v.id=l.vehicle_id
      WHERE $where
      ORDER BY l.created_at DESC
      LIMIT 300");
  $st->execute($params);
  $leads = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

  render('leads', [
    'title' => 'Leads',
    'leads' => $leads,
  ]);
}

function dashboard_favorites(): void {
  require_login();
  $uid = (int)$_SESSION['user_id'];

  $st = db()->prepare("SELECT v.*,
        (SELECT path FROM vehicle_media m WHERE m.vehicle_id=v.id ORDER BY m.sort ASC LIMIT 1) AS cover
      FROM favorites f JOIN vehicles v ON v.id=f.vehicle_id
      WHERE f.user_id=? AND v.status='approved'
      ORDER BY f.created_at DESC
      LIMIT 200");
  $st->execute([$uid]);
  $items = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

  render('favorites', [
    'title' => 'Favoritos',
    'items' => $items,
  ]);
}

function dashboard_create_form(): void {
  require_login();
  if (!is_admin() && (($_SESSION['user']['role'] ?? '') !== 'seller')) {
    flash_set('err', 'Apenas vendedores podem anunciar.');
    redirect('/painel');
  }
  render('vehicle_form', [
    'title' => 'Anunciar veículo',
    'mode' => 'create',
    'v' => null,
    'media' => [],
  ]);
}

function dashboard_create(): void {
  csrf_verify();
  require_login();

  if (!is_admin() && (($_SESSION['user']['role'] ?? '') !== 'seller')) {
    flash_set('err', 'Apenas vendedores podem anunciar.');
    redirect('/painel');
  }

  $uid = (int)$_SESSION['user_id'];

  $data = vehicle_form_data();
  $data['owner_user_id'] = $uid;
  $data['status'] = is_admin() ? 'approved' : 'pending';
  $data['created_at'] = now();
  $data['updated_at'] = now();

  $pdo = db();
  $ins = $pdo->prepare("INSERT INTO vehicles
    (owner_user_id,brand,model,year,version,km,fuel,transmission,color,city,uf,price,armor_level,armor_year,armorer_company,glass_condition,last_review,notes,status,created_at,updated_at)
    VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

  $ins->execute([
    $data['owner_user_id'],$data['brand'],$data['model'],$data['year'],$data['version'],$data['km'],$data['fuel'],$data['transmission'],$data['color'],
    $data['city'],$data['uf'],$data['price'],$data['armor_level'],$data['armor_year'],$data['armorer_company'],$data['glass_condition'],$data['last_review'],$data['notes'],
    $data['status'],$data['created_at'],$data['updated_at']
  ]);

  $vid = (int)$pdo->lastInsertId();
  save_uploads($vid);
  ensure_cover($vid);

  audit($uid, 'vehicle.create', ['vehicle_id'=>$vid,'status'=>$data['status']]);

  flash_set('ok', 'Anúncio criado. ' . ($data['status']==='pending' ? 'Aguardando aprovação.' : 'Publicado.'));
  redirect('/painel');
}

function dashboard_edit_form(array $params): void {
  require_login();
  $id = (int)($params['id'] ?? 0);
  $uid = (int)$_SESSION['user_id'];

  $st = db()->prepare("SELECT * FROM vehicles WHERE id=?");
  $st->execute([$id]);
  $v = $st->fetch(PDO::FETCH_ASSOC);
  if (!$v) { not_found(); return; }

  if (!is_admin() && (int)$v['owner_user_id'] !== $uid) {
    http_response_code(403);
    echo "403 — Sem permissão";
    return;
  }

  $m = db()->prepare("SELECT * FROM vehicle_media WHERE vehicle_id=? ORDER BY sort ASC, id ASC");
  $m->execute([$id]);
  $media = $m->fetchAll(PDO::FETCH_ASSOC) ?: [];

  render('vehicle_form', [
    'title' => 'Editar anúncio',
    'mode' => 'edit',
    'v' => $v,
    'media' => $media,
  ]);
}

function dashboard_update(array $params): void {
  csrf_verify();
  require_login();
  $id = (int)($params['id'] ?? 0);
  $uid = (int)$_SESSION['user_id'];

  $st = db()->prepare("SELECT * FROM vehicles WHERE id=?");
  $st->execute([$id]);
  $v = $st->fetch(PDO::FETCH_ASSOC);
  if (!$v) { not_found(); return; }

  if (!is_admin() && (int)$v['owner_user_id'] !== $uid) {
    http_response_code(403);
    echo "403 — Sem permissão";
    return;
  }

  $data = vehicle_form_data();
  $data['updated_at'] = now();

  // Se vendedor editar, volta para pending (revisão) – opcional. Aqui: mantém status.
  $upd = db()->prepare("UPDATE vehicles SET
      brand=?,model=?,year=?,version=?,km=?,fuel=?,transmission=?,color=?,city=?,uf=?,price=?,
      armor_level=?,armor_year=?,armorer_company=?,glass_condition=?,last_review=?,notes=?,
      updated_at=?
    WHERE id=?");
  $upd->execute([
    $data['brand'],$data['model'],$data['year'],$data['version'],$data['km'],$data['fuel'],$data['transmission'],$data['color'],$data['city'],$data['uf'],$data['price'],
    $data['armor_level'],$data['armor_year'],$data['armorer_company'],$data['glass_condition'],$data['last_review'],$data['notes'],
    $data['updated_at'],$id
  ]);

  save_uploads($id);
  ensure_cover($id);

  audit($uid, 'vehicle.update', ['vehicle_id'=>$id]);

  flash_set('ok', 'Anúncio atualizado.');
  redirect('/painel');
}

function dashboard_delete(array $params): void {
  csrf_verify();
  require_login();
  $id = (int)($params['id'] ?? 0);
  $uid = (int)$_SESSION['user_id'];

  $st = db()->prepare("SELECT owner_user_id FROM vehicles WHERE id=?");
  $st->execute([$id]);
  $owner = $st->fetchColumn();
  if (!$owner) { not_found(); return; }

  if (!is_admin() && (int)$owner !== $uid) {
    http_response_code(403);
    echo "403 — Sem permissão";
    return;
  }

  db()->prepare("DELETE FROM vehicles WHERE id=?")->execute([$id]);
  audit($uid, 'vehicle.delete', ['vehicle_id'=>$id]);
  flash_set('ok', 'Anúncio excluído.');
  redirect('/painel');
}

/* ===== helpers ===== */

function vehicle_form_data(): array {
  $brand = trim((string)($_POST['brand'] ?? ''));
  $model = trim((string)($_POST['model'] ?? ''));
  $year = (int)($_POST['year'] ?? 0);
  $price = (float)($_POST['price'] ?? 0);

  if ($brand === '' || $model === '' || $year < 1900 || $price <= 0) {
    flash_set('err', 'Preencha Marca, Modelo, Ano e Preço corretamente.');
    redirect('/anunciar');
  }

  return [
    'brand' => $brand,
    'model' => $model,
    'year' => $year,
    'version' => trim((string)($_POST['version'] ?? '')),
    'km' => ($_POST['km'] ?? '') === '' ? null : (int)$_POST['km'],
    'fuel' => trim((string)($_POST['fuel'] ?? '')),
    'transmission' => trim((string)($_POST['transmission'] ?? '')),
    'color' => trim((string)($_POST['color'] ?? '')),
    'city' => trim((string)($_POST['city'] ?? '')),
    'uf' => strtoupper(trim((string)($_POST['uf'] ?? ''))),
    'price' => $price,
    'armor_level' => trim((string)($_POST['armor_level'] ?? '')),
    'armor_year' => ($_POST['armor_year'] ?? '') === '' ? null : (int)$_POST['armor_year'],
    'armorer_company' => trim((string)($_POST['armorer_company'] ?? '')),
    'glass_condition' => trim((string)($_POST['glass_condition'] ?? '')),
    'last_review' => trim((string)($_POST['last_review'] ?? '')),
    'notes' => trim((string)($_POST['notes'] ?? '')),
  ];
}

function save_uploads(int $vehicleId): void {
  if (empty($_FILES['photos']) || !is_array($_FILES['photos']['name'])) return;

  $names = $_FILES['photos']['name'];
  $tmp = $_FILES['photos']['tmp_name'];
  $err = $_FILES['photos']['error'];

  $allowed = ['jpg','jpeg','png','webp','gif','svg'];
  $destDir = __DIR__ . '/../../uploads/media';
  if (!is_dir($destDir)) @mkdir($destDir, 0777, true);

  $pdo = db();
  $ins = $pdo->prepare("INSERT INTO vehicle_media(vehicle_id,path,sort,created_at) VALUES(?,?,?,?)");

  $sortBase = (int)($pdo->query("SELECT COALESCE(MAX(sort), -1) FROM vehicle_media WHERE vehicle_id=".(int)$vehicleId)->fetchColumn() ?: -1) + 1;

  for ($i=0; $i<count($names); $i++) {
    if ((int)$err[$i] !== UPLOAD_ERR_OK) continue;
    $orig = (string)$names[$i];
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) continue;

    $safe = preg_replace('/[^a-zA-Z0-9_\-\.]+/', '_', pathinfo($orig, PATHINFO_FILENAME));
    $filename = 'v'.$vehicleId.'_'.date('Ymd_His').'_'.bin2hex(random_bytes(3)).'_'.$safe.'.'.$ext;
    $dest = $destDir . '/' . $filename;

    if (@move_uploaded_file($tmp[$i], $dest)) {
      $rel = '/uploads/media/' . $filename;
      $ins->execute([$vehicleId, $rel, $sortBase++, now()]);
    }
  }
}

function ensure_cover(int $vehicleId): void {
  $pdo = db();
  $has = (string)($pdo->query("SELECT path FROM vehicle_media WHERE vehicle_id=".(int)$vehicleId." ORDER BY sort ASC LIMIT 1")->fetchColumn() ?: '');
  if ($has === '') {
    $pdo->prepare("INSERT INTO vehicle_media(vehicle_id,path,sort,created_at) VALUES(?,?,?,?)")
      ->execute([$vehicleId,'/assets/placeholder.svg',0,now()]);
  }
}


function dashboard_media_delete(array $params): void {
  csrf_verify();
  require_login();

  $uid = (int)($_SESSION['user_id'] ?? 0);
  $mid = (int)($params['id'] ?? 0);
  if ($mid <= 0) { http_response_code(400); echo "400 — ID inválido"; return; }

  $pdo = db();
  $st = $pdo->prepare("SELECT m.id, m.vehicle_id, m.path, v.owner_user_id
                       FROM vehicle_media m
                       JOIN vehicles v ON v.id=m.vehicle_id
                       WHERE m.id=? LIMIT 1");
  $st->execute([$mid]);
  $row = $st->fetch(PDO::FETCH_ASSOC);
  if (!$row) { http_response_code(404); echo "404 — Mídia não encontrada"; return; }

  $vehicleId = (int)$row['vehicle_id'];
  $ownerId = (int)$row['owner_user_id'];

  if (!is_admin() && $ownerId !== $uid) {
    http_response_code(403);
    echo "403 — Sem permissão";
    return;
  }

  // Remove registro
  $pdo->prepare("DELETE FROM vehicle_media WHERE id=?")->execute([$mid]);

  // Remove arquivo físico (apenas uploads)
  $path = (string)$row['path'];
  if (str_starts_with($path, '/uploads/')) {
    $file = __DIR__ . '/../../' . ltrim($path, '/');
    if (is_file($file)) @unlink($file);
  }

  ensure_cover($vehicleId);
  audit($uid, 'vehicle.media.delete', ['media_id'=>$mid,'vehicle_id'=>$vehicleId]);

  flash_set('ok', 'Foto removida.');
  redirect('/painel/editar/' . $vehicleId);
}


function dashboard_media_replace(array $params): void {
csrf_verify();
require_login();

// Detecta requisição AJAX/JSON (para troca em tempo real)
$isAjax = false;
$xrw = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
if (strcasecmp($xrw, 'XMLHttpRequest') === 0) $isAjax = true;
if (stripos($accept, 'application/json') !== false) $isAjax = true;

$uid = (int)($_SESSION['user_id'] ?? 0);
$mid = (int)($params['id'] ?? 0);
if ($mid <= 0) { http_response_code(400); echo "400 — ID inválido"; return; }

$pdo = db();
$st = $pdo->prepare("SELECT m.id, m.vehicle_id, m.path, v.owner_user_id
                     FROM vehicle_media m
                     JOIN vehicles v ON v.id=m.vehicle_id
                     WHERE m.id=? LIMIT 1");
$st->execute([$mid]);
$row = $st->fetch(PDO::FETCH_ASSOC);
if (!$row) { http_response_code(404); echo "404 — Mídia não encontrada"; return; }

$vehicleId = (int)$row['vehicle_id'];
$ownerId = (int)$row['owner_user_id'];

if (!is_admin() && $ownerId !== $uid) {
  http_response_code(403);
  echo "403 — Sem permissão";
  return;
}

if (empty($_FILES['photo']) || !is_array($_FILES['photo']) || (int)($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
  if ($isAjax) {
    http_response_code(422);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok'=>false,'error'=>'Selecione uma imagem válida para trocar.']);
    return;
  }
  flash_set('err', 'Selecione uma imagem válida para trocar.');
  redirect('/painel/editar/' . $vehicleId);
}

$orig = (string)($_FILES['photo']['name'] ?? '');
$tmp = (string)($_FILES['photo']['tmp_name'] ?? '');

$ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
$allowed = ['jpg','jpeg','png','webp','gif','svg'];
if (!in_array($ext, $allowed, true)) {
  if ($isAjax) {
    http_response_code(415);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok'=>false,'error'=>'Formato não suportado. Use JPG, PNG ou WEBP.']);
    return;
  }
  flash_set('err', 'Formato não suportado. Use JPG, PNG ou WEBP.');
  redirect('/painel/editar/' . $vehicleId);
}

$destDir = __DIR__ . '/../../uploads/media';
if (!is_dir($destDir)) @mkdir($destDir, 0777, true);

$safe = preg_replace('/[^a-zA-Z0-9_\-\.]+/', '_', pathinfo($orig, PATHINFO_FILENAME));
$filename = 'v'.$vehicleId.'_'.date('Ymd_His').'_'.bin2hex(random_bytes(3)).'_'.$safe.'.'.$ext;
$dest = $destDir . '/' . $filename;

if (!@move_uploaded_file($tmp, $dest)) {
  if ($isAjax) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok'=>false,'error'=>'Não foi possível salvar a imagem enviada.']);
    return;
  }
  flash_set('err', 'Não foi possível salvar a imagem enviada.');
  redirect('/painel/editar/' . $vehicleId);
}

$newRel = '/uploads/media/' . $filename;

// Atualiza registro
$pdo->prepare("UPDATE vehicle_media SET path=? WHERE id=?")->execute([$newRel, $mid]);

// Remove arquivo antigo (apenas uploads)
$oldPath = (string)$row['path'];
if (str_starts_with($oldPath, '/uploads/')) {
  $oldFile = __DIR__ . '/../../' . ltrim($oldPath, '/');
  if (is_file($oldFile)) @unlink($oldFile);
}

ensure_cover($vehicleId);
audit($uid, 'vehicle.media.replace', ['media_id'=>$mid,'vehicle_id'=>$vehicleId]);

flash_set('ok', 'Foto substituída.');

if ($isAjax) {
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok'=>true,'path'=>asset($newRel)]);
  return;
}

redirect('/painel/editar/' . $vehicleId);

}
