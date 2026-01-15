<?php
declare(strict_types=1);

function home_index(): void {
  $q = trim((string)($_GET['q'] ?? ''));
  $city = trim((string)($_GET['city'] ?? ''));
  $uf = strtoupper(trim((string)($_GET['uf'] ?? '')));
  $brand = trim((string)($_GET['brand'] ?? ''));
  $armor = trim((string)($_GET['armor'] ?? ''));
  $min = trim((string)($_GET['min'] ?? ''));
  $max = trim((string)($_GET['max'] ?? ''));
  $sort = trim((string)($_GET['sort'] ?? 'newest'));

  // Paginação (Comprar vs Home)
  // - /comprar: default 25, opções 20/25/50/100 (padrão marketplace)
  // - / (home): default 9 para manter a página curta
  $path = request_path();
  $isHome = ($path === '/');

  $perPageOptions = $isHome ? [9, 15, 25, 30, 50, 0] : [20, 25, 50, 100, 0]; // 0 = Todos
  $defaultPerPage = $isHome ? 9 : 25;

  $per_page = (int)($_GET['per_page'] ?? $defaultPerPage);
  if (!in_array($per_page, $perPageOptions, true)) $per_page = $defaultPerPage;

  $page = (int)($_GET['page'] ?? 1);
  if ($page < 1) $page = 1;

  $where = [];
  $params = [];

  $user = $_SESSION['user'] ?? null;
  $uid = (int)($_SESSION['user_id'] ?? 0);
  $role = is_array($user) ? (string)($user['role'] ?? '') : '';

  // Visitante: só publicados. Seller: publicados + próprios pendentes/rejeitados. Admin: tudo.
  if (is_admin()) {
    $where[] = '1=1';
  } elseif ($role === 'seller' && $uid > 0) {
    $where[] = "(v.status='approved' OR v.owner_user_id=:uid_owner)";
    $params[':uid_owner'] = $uid;
  } else {
    $where[] = "v.status='approved'";
  }

  $baseWhere = $where; // usado para contagem do estoque visível (sem filtros)

  // Filtros
  if ($q !== '') {
    $where[] = "(LOWER(v.brand) LIKE LOWER(:q) OR LOWER(v.model) LIKE LOWER(:q) OR LOWER(COALESCE(v.version,'')) LIKE LOWER(:q))";
    $params[':q'] = '%' . $q . '%';
  }
  if ($city !== '') {
    $where[] = "LOWER(v.city) LIKE LOWER(:city)";
    $params[':city'] = '%' . $city . '%';
  }
  if ($uf !== '') {
    $where[] = "v.uf = :uf";
    $params[':uf'] = $uf;
  }
  if ($brand !== '') {
    $where[] = "LOWER(TRIM(v.brand)) = LOWER(TRIM(:brand))";
    $params[':brand'] = $brand;
  }
  if ($armor !== '') {
    $where[] = "LOWER(v.armor_level) LIKE LOWER(:armor)";
    $params[':armor'] = '%' . $armor . '%';
  }
  if ($min !== '' && is_numeric($min)) {
    $where[] = "v.price >= :min";
    $params[':min'] = (float)$min;
  }
  if ($max !== '' && is_numeric($max)) {
    $where[] = "v.price <= :max";
    $params[':max'] = (float)$max;
  }

  // Ordenação
  $orderBy = "v.created_at DESC";
  switch ($sort) {
    case 'price_asc':
      $orderBy = "v.price ASC, v.created_at DESC";
      break;
    case 'year_desc':
      $orderBy = "v.year DESC, v.created_at DESC";
      break;
    case 'km_asc':
      // SQLite: jogar NULL para o fim
      $orderBy = "(v.km IS NULL) ASC, v.km ASC, v.created_at DESC";
      break;
    case 'newest':
    default:
      $orderBy = "v.created_at DESC";
      break;
  }

  // Contagens (para exibir: "Estoque disponível (N)" e resultados filtrados)
  $stc1 = db()->prepare("SELECT COUNT(*) FROM vehicles v WHERE " . implode(' AND ', $baseWhere));
  $stc1->execute(array_intersect_key($params, array_flip([':uid_owner'])));
  $visible_count = (int)$stc1->fetchColumn();

  $stc2 = db()->prepare("SELECT COUNT(*) FROM vehicles v WHERE " . implode(' AND ', $where));
  $stc2->execute($params);
  $filtered_count = (int)$stc2->fetchColumn();
  // Paginação: calcula páginas e ajusta page dentro do intervalo
  $show_all = ($per_page === 0);
  if ($show_all) {
    $page = 1;
    $total_pages = 1;
    $offset = 0;
    $limit = 1000000;
  } else {
    $total_pages = (int)max(1, (int)ceil($filtered_count / max(1, $per_page)));
    if ($page > $total_pages) $page = $total_pages;
    $offset = ($page - 1) * $per_page;
    $limit = $per_page;
  }

  // Busca paginada
  $sql = "SELECT v.*, u.name AS seller_name,
            (SELECT path FROM vehicle_media m WHERE m.vehicle_id=v.id ORDER BY m.sort ASC LIMIT 1) AS cover
          FROM vehicles v
          JOIN users u ON u.id=v.owner_user_id
          WHERE " . implode(' AND ', $where) . "
          ORDER BY " . $orderBy . "
          LIMIT :limit OFFSET :offset";

  $st = db()->prepare($sql);
  foreach ($params as $k => $v) {
    $st->bindValue($k, $v);
  }
  $st->bindValue(':limit', $limit, PDO::PARAM_INT);
  $st->bindValue(':offset', $offset, PDO::PARAM_INT);
  $st->execute();
  $items = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

  $brands = db()->query("SELECT DISTINCT brand FROM vehicles WHERE status='approved' ORDER BY brand")->fetchAll(PDO::FETCH_COLUMN) ?: [];
  $armors = db()->query("SELECT DISTINCT armor_level FROM vehicles WHERE status='approved' ORDER BY armor_level")->fetchAll(PDO::FETCH_COLUMN) ?: [];

  render('home', [
    'title' => 'Comprar blindados',
    'items' => $items,
    'visible_count' => $visible_count,
    'filtered_count' => $filtered_count,
    'filters' => ['q'=>$q,'city'=>$city,'uf'=>$uf,'brand'=>$brand,'armor'=>$armor,'min'=>$min,'max'=>$max,'sort'=>$sort],
    'brands' => $brands,
    'armors' => $armors,
    'page' => $page,
    'per_page' => $per_page,
    'per_page_options' => $perPageOptions,
    'total_pages' => $total_pages,
    'offset' => $offset,
  ]);
}
