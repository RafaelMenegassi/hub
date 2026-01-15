<?php
declare(strict_types=1);

function ensure_schema(): void {
  $pdo = db();

  $pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL CHECK(role IN ('admin','seller','buyer')),
    created_at TEXT NOT NULL
  )");

  $pdo->exec("CREATE TABLE IF NOT EXISTS vehicles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    owner_user_id INTEGER NOT NULL,
    brand TEXT NOT NULL,
    model TEXT NOT NULL,
    year INTEGER NOT NULL,
    version TEXT,
    km INTEGER,
    fuel TEXT,
    transmission TEXT,
    color TEXT,
    city TEXT,
    uf TEXT,
    price REAL NOT NULL,
    armor_level TEXT,
    armor_year INTEGER,
    armorer_company TEXT,
    glass_condition TEXT,
    last_review TEXT,
    notes TEXT,
    status TEXT NOT NULL CHECK(status IN ('pending','approved','rejected')),
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    FOREIGN KEY(owner_user_id) REFERENCES users(id) ON DELETE CASCADE
  )");

  $pdo->exec("CREATE TABLE IF NOT EXISTS vehicle_media (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    vehicle_id INTEGER NOT NULL,
    path TEXT NOT NULL,
    sort INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL,
    FOREIGN KEY(vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
  )");

  $pdo->exec("CREATE TABLE IF NOT EXISTS leads (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    vehicle_id INTEGER NOT NULL,
    owner_user_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    email TEXT NOT NULL,
    phone TEXT,
    message TEXT,
    lgpd_consent INTEGER NOT NULL DEFAULT 0,
    ip TEXT,
    created_at TEXT NOT NULL,
    FOREIGN KEY(vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY(owner_user_id) REFERENCES users(id) ON DELETE CASCADE
  )");

  $pdo->exec("CREATE TABLE IF NOT EXISTS favorites (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    vehicle_id INTEGER NOT NULL,
    created_at TEXT NOT NULL,
    UNIQUE(user_id, vehicle_id),
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
  )");

  $pdo->exec("CREATE TABLE IF NOT EXISTS moderation_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    vehicle_id INTEGER NOT NULL,
    moderator_user_id INTEGER NOT NULL,
    decision TEXT NOT NULL CHECK(decision IN ('approved','rejected')),
    notes TEXT,
    created_at TEXT NOT NULL,
    FOREIGN KEY(vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY(moderator_user_id) REFERENCES users(id) ON DELETE CASCADE
  )");

  $pdo->exec("CREATE TABLE IF NOT EXISTS audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    action TEXT NOT NULL,
    meta_json TEXT,
    ip TEXT,
    created_at TEXT NOT NULL
  )");

  $pdo->exec("CREATE INDEX IF NOT EXISTS idx_vehicles_status ON vehicles(status)");
  $pdo->exec("CREATE INDEX IF NOT EXISTS idx_vehicles_cityuf ON vehicles(city, uf)");
  $pdo->exec("CREATE INDEX IF NOT EXISTS idx_vehicles_brandmodel ON vehicles(brand, model)");
  $pdo->exec("CREATE INDEX IF NOT EXISTS idx_leads_owner ON leads(owner_user_id, created_at)");
  $pdo->exec("CREATE INDEX IF NOT EXISTS idx_media_vehicle ON vehicle_media(vehicle_id, sort)");

  $countUsers = (int)($pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() ?: 0);
  if ($countUsers === 0) seed_demo();
}

function seed_demo(): void {
  $pdo = db();
  $now = now();

  // Contas demo precisam bater com a tela de login (para não parecer "quebrado").
  $users = [
    ['Administrador', 'admin@blindados.com.br', 'admin123', 'admin'],
    ['Vendedor 1', 'vendedor@blindados.com.br', 'vendedor123', 'seller'],
    ['Vendedor 2', 'loja@blindados.com.br', 'loja123', 'seller'],
    ['Comprador Demo', 'comprador@blindados.com.br', 'comprador123', 'buyer'],
  ];

  $insU = $pdo->prepare("INSERT INTO users(name,email,password_hash,role,created_at) VALUES(?,?,?,?,?)");
  foreach ($users as $u) {
    [$name,$email,$pass,$role] = $u;
    $insU->execute([$name,$email,password_hash($pass, PASSWORD_DEFAULT),$role,$now]);
  }

  $seller1 = (int)$pdo->query("SELECT id FROM users WHERE email='vendedor@blindados.com.br'")->fetchColumn();
  $seller2 = (int)$pdo->query("SELECT id FROM users WHERE email='loja@blindados.com.br'")->fetchColumn();

  $brands = [
    'Toyota' => ['Corolla','Hilux','SW4'],
    'Honda' => ['Civic','HR-V','CR-V'],
    'BMW' => ['X1','X3','320i'],
    'Audi' => ['A3','Q3','A4'],
    'Mercedes-Benz' => ['GLA 200','C 200','GLC 300'],
    'Jeep' => ['Compass','Renegade'],
    'Volvo' => ['XC60','XC40'],
    'Land Rover' => ['Evoque','Discovery Sport'],
  ];
  $cities = [
    ['São Paulo','SP'],['Barueri','SP'],['Campinas','SP'],['Santo André','SP'],
    ['Rio de Janeiro','RJ'],['Niterói','RJ'],
    ['Belo Horizonte','MG'],['Contagem','MG'],
    ['Curitiba','PR'],['Londrina','PR'],
    ['Brasília','DF'],['Goiânia','GO'],
  ];
  $levels = ['III-A','III-A (cert.)','III-A / vidros ok','Nível III-A','III-A (VR7 vidro)'];
  $fuels = ['Flex','Gasolina','Diesel','Híbrido'];
  $trans = ['Automático','CVT','Automático 8 marchas'];
  $colors = ['Preto','Branco','Prata','Cinza','Azul','Vermelho'];

  $armorerCompanies = ['Carbon','BSS','Inbra','Target','Cart','Defense','T4','Truffi'];
  $glassCond = ['Ok','Ok (sem delaminação)','Leve delaminação','Bom estado','Revisado'];

  $insV = $pdo->prepare("INSERT INTO vehicles
    (owner_user_id,brand,model,year,version,km,fuel,transmission,color,city,uf,price,armor_level,armor_year,armorer_company,glass_condition,last_review,notes,status,created_at,updated_at)
    VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

  $insM = $pdo->prepare("INSERT INTO vehicle_media(vehicle_id,path,sort,created_at) VALUES(?,?,?,?)");

  mt_srand(570);

  $i = 0;
  foreach (range(1, 34) as $n) {
    $i++;

    $brandKeys = array_keys($brands);
    $brand = $brandKeys[mt_rand(0, count($brandKeys)-1)];
    $model = $brands[$brand][mt_rand(0, count($brands[$brand])-1)];
    [$city,$uf] = $cities[mt_rand(0, count($cities)-1)];

    $year = mt_rand(2014, 2023);
    $km = mt_rand(25000, 140000);
    $fuel = $fuels[mt_rand(0, count($fuels)-1)];
    $tr = $trans[mt_rand(0, count($trans)-1)];
    $color = $colors[mt_rand(0, count($colors)-1)];
    $armorLevel = $levels[mt_rand(0, count($levels)-1)];
    $armorYear = max(2016, $year + mt_rand(0, 2));
    $armorer = $armorerCompanies[mt_rand(0, count($armorerCompanies)-1)];
    $glass = $glassCond[mt_rand(0, count($glassCond)-1)];
    $price = (float)mt_rand(110000, 420000);
    $version = 'Blindado ' . $armorLevel;
    $lastReview = date('Y-m-d', strtotime('-'.mt_rand(10, 420).' days'));
    $notes = 'Laudo e notas disponíveis sob consulta. Vistoria recomendada.';

    $status = 'approved';
    if ($i % 9 === 0) $status = 'pending';
    if ($i % 17 === 0) $status = 'rejected';

    // Garante demo com Jeep publicado (evita parecer que a busca não funciona)
    if ($brand === 'Jeep') $status = 'approved';

    $owner = ($i % 2 === 0) ? $seller1 : $seller2;

    $insV->execute([
      $owner,$brand,$model,$year,$version,$km,$fuel,$tr,$color,$city,$uf,$price,
      $armorLevel,$armorYear,$armorer,$glass,$lastReview,$notes,$status,$now,$now
    ]);

    $vid = (int)$pdo->lastInsertId();
    // 3 imagens (placeholder) por veículo
    foreach ([0,1,2] as $s) {
      $insM->execute([$vid, '/assets/placeholder.svg', $s, $now]);
    }
  }

  // Seed de alguns leads em veículos aprovados
  $approvedIds = $pdo->query("SELECT id, owner_user_id FROM vehicles WHERE status='approved' LIMIT 6")->fetchAll(PDO::FETCH_ASSOC) ?: [];
  $insL = $pdo->prepare("INSERT INTO leads(vehicle_id,owner_user_id,name,email,phone,message,lgpd_consent,ip,created_at) VALUES(?,?,?,?,?,?,?,?,?)");
  foreach ($approvedIds as $row) {
    $insL->execute([(int)$row['id'], (int)$row['owner_user_id'], 'Cliente Interessado', 'lead@exemplo.com', '(11) 99999-9999', 'Tenho interesse. Pode me passar laudo e mais fotos?', 1, '127.0.0.1', $now]);
  }
}


function ensure_demo_baseline(): void {
  // Mantém o MVP "à prova de teste": se o banco já existia de versões anteriores,
  // garante pelo menos 1 Jeep aprovado para validar a busca.
  $pdo = db();

  // Se não existir tabela (deu algum problema), sai silenciosamente
  try {
    $pdo->query("SELECT 1 FROM users LIMIT 1");
    $pdo->query("SELECT 1 FROM vehicles LIMIT 1");
  } catch (Throwable $e) {
    return;
  }

  // garante usuários base (sem duplicar)
  $defaults = [
    ['Administrador', 'admin@blindados.com.br', 'admin123', 'admin'],
    ['Vendedor 1', 'vendedor@blindados.com.br', 'vendedor123', 'seller'],
    ['Vendedor 2', 'loja@blindados.com.br', 'loja123', 'seller'],
    ['Comprador Demo', 'comprador@blindados.com.br', 'comprador123', 'buyer'],
  ];
  $insU = $pdo->prepare("INSERT OR IGNORE INTO users(name,email,password_hash,role,created_at) VALUES(?,?,?,?,?)");
  $now = now();
  foreach ($defaults as [$name,$email,$pass,$role]) {
    $insU->execute([$name,$email,password_hash($pass, PASSWORD_DEFAULT),$role,$now]);
  }

  // Em ambiente local, força as credenciais demo para evitar banco "sujo" de versões anteriores.
  // (Quando a tabela já existe, INSERT OR IGNORE não atualiza o hash antigo.)
  if ((string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?? 'local') === 'local') {
    $up = $pdo->prepare("UPDATE users SET name=?, role=?, password_hash=? WHERE email=?");
    foreach ($defaults as [$name,$email,$pass,$role]) {
      $up->execute([$name,$role,password_hash($pass, PASSWORD_DEFAULT),$email]);
    }
  }

  $owner = (int)$pdo->query("SELECT id FROM users WHERE email='vendedor@blindados.com.br'")->fetchColumn();
  if ($owner <= 0) $owner = (int)$pdo->query("SELECT id FROM users WHERE email='admin@blindados.com.br'")->fetchColumn();

  // Já existe Jeep aprovado?
  $st = $pdo->prepare("SELECT COUNT(1) FROM vehicles WHERE LOWER(brand)=LOWER(?) AND status='approved'");
  $st->execute(['Jeep']);
  $hasJeep = (int)$st->fetchColumn();

  if ($hasJeep > 0) return;

  // Insere 1 anúncio Jeep aprovado
  $now = now();
  $insV = $pdo->prepare("INSERT INTO vehicles
    (owner_user_id,brand,model,year,version,km,fuel,transmission,color,city,uf,price,armor_level,armor_year,armorer_company,glass_condition,last_review,notes,status,created_at,updated_at)
    VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
  $insV->execute([
    $owner,'Jeep','Compass',2020,'Blindado III-A',65000,'Flex','Automático','Preto','São Paulo','SP',219900.00,
    'III-A',2021,'Carbon','Ok',date('Y-m-d', strtotime('-60 days')),'Anúncio demo gerado automaticamente para validar busca.','approved',$now,$now
  ]);
  $vid = (int)$pdo->lastInsertId();

  $insM = $pdo->prepare("INSERT INTO vehicle_media(vehicle_id,path,sort,created_at) VALUES(?,?,?,?)");
  foreach ([0,1,2] as $s) $insM->execute([$vid,'/assets/placeholder.svg',$s,$now]);
}

