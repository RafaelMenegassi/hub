<?php
declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/views/view.php';

require_once __DIR__ . '/app/controllers/HomeController.php';
require_once __DIR__ . '/app/controllers/AuthController.php';
require_once __DIR__ . '/app/controllers/VehicleController.php';
require_once __DIR__ . '/app/controllers/DashboardController.php';
require_once __DIR__ . '/app/controllers/AdminController.php';

$routes = [];

function route(string $method, string $pattern, $handler): void {
  // Permite passar o nome da função como string (ex.: 'auth_register_form')
  if (is_string($handler)) {
    if (function_exists($handler)) {
      $handler = $handler;
    } else {
      throw new Exception('Handler não encontrado: ' . $handler);
    }
  }
  if (!is_callable($handler)) {
    throw new Exception('Handler inválido para rota ' . $method . ' ' . $pattern);
  }
  global $routes;
  $routes[] = [$method, $pattern, $handler];
}

function match_route(string $method, string $path): array {
  global $routes;

  foreach ($routes as [$m, $pattern, $handler]) {
    if (strtoupper($m) !== strtoupper($method)) continue;

    // Convert /anuncio/{id} -> regex
    $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);
    $regex = '#^' . rtrim($regex, '/') . '/?$#';

    if (preg_match($regex, $path, $matches)) {
      $params = [];
      foreach ($matches as $k => $v) {
        if (is_string($k)) $params[$k] = $v;
      }
      return [$handler, $params];
    }
  }
  return [null, []];
}

// Rotas públicas
route('GET', '/', 'home_index');
route('GET', '/comprar', 'home_index');
route('GET', '/anuncio/{id}', fn($p) => vehicle_show($p));
route('POST', '/anuncio/{id}/lead', fn($p) => vehicle_lead($p));
route('POST', '/anuncio/{id}/fav', fn($p) => vehicle_toggle_fav($p));

// Auth
route('GET', '/login', 'auth_login_form');
route('POST', '/login', 'auth_login');
route('GET', '/cadastro', 'auth_register_form');
route('POST', '/cadastro', 'auth_register');
route('POST', '/logout', 'auth_logout');

// Painel / Seller
route('GET', '/painel', 'dashboard_index');
route('GET', '/painel/leads', 'dashboard_leads');
route('GET', '/painel/favoritos', 'dashboard_favorites');
route('GET', '/anunciar', 'dashboard_create_form');
route('POST', '/anunciar', 'dashboard_create');
route('GET', '/painel/editar/{id}', fn($p) => dashboard_edit_form($p));
route('POST', '/painel/editar/{id}', fn($p) => dashboard_update($p));
route('POST', '/painel/excluir/{id}', fn($p) => dashboard_delete($p));


route('POST', '/painel/midia/{id}/remover', fn($p) => dashboard_media_delete($p));
route('POST', '/painel/midia/{id}/trocar', fn($p) => dashboard_media_replace($p));
// Admin
route('GET', '/moderacao', 'admin_moderation');
route('POST', '/moderacao/{id}/{action}', fn($p) => admin_moderate($p));
route('GET', '/admin/usuarios', 'admin_users');
route('POST', '/admin/usuarios/criar', 'admin_users_create');
route('POST', '/admin/usuarios/{id}/reset', fn($p) => admin_users_reset($p));
route('POST', '/admin/usuarios/{id}/remover', fn($p) => admin_users_delete($p));

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = request_path();

[$handler, $params] = match_route($method, $path);

if (!$handler) {
  not_found();
  exit;
}

// chama handler
if (is_string($handler) && function_exists($handler)) {
  $handler();
  exit;
}

if (is_callable($handler)) {
  $handler($params);
  exit;
}

not_found();
