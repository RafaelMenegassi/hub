<?php
/** @var string $title */
/** @var string $viewFile */
/** @var array $data */
$flashes = flash_get();
$user = $_SESSION['user'] ?? null;
$favCount = $user ? db_count_user_favorites((int)($user['id'] ?? 0)) : 0;
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="app-build" content="v38">
  <title><?= e($title ?? 'Hub dos Blindados') ?></title>
  <?php $cssV = @filemtime(__DIR__ . '/../../assets/style.css') ?: time(); ?>
  <?php $jsV = @filemtime(__DIR__ . '/../../assets/app.js') ?: time(); ?>
  <link rel="stylesheet" href="<?= asset('/assets/style.css?v=' . $cssV) ?>">
</head>
<body>
<header>
  <div class="container header-inner">
    <a class="brand" href="<?= url('/') ?>">
      <img class="logo-img" src="<?= asset('/assets/logo.png') ?>" alt="Hub dos Blindados">
      <div>
        <h1>Hub dos Blindados</h1>
        <small>Marketplace especializado em veículos blindados</small>
      </div>
    </a>
    <div class="nav-overlay" id="navOverlay" aria-hidden="true"></div>
    <nav class="nav" id="site-nav">
      <div class="nav-head">
        <?php if ($user): ?>
          <div class="nav-userbar">
            <div class="nav-user-left">
              <div class="nav-avatar" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M12 12c2.761 0 5-2.239 5-5S14.761 2 12 2 7 4.239 7 7s2.239 5 5 5Z" stroke="currentColor" stroke-width="2"/>
                  <path d="M4 22c0-4.418 3.582-8 8-8s8 3.582 8 8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
              </div>
              <div class="nav-usertext">
                <div class="nav-hello"><?= htmlspecialchars((string)($user['name'] ?? $user['email'] ?? 'Conta')) ?></div>
                <?php if (!empty($user['role'])): ?>
                  <div class="nav-role"><?= htmlspecialchars((string)$user['role']) ?></div>
                <?php endif; ?>
              </div>
            </div>
            <button class="nav-close" type="button" aria-label="Fechar menu">
              <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M18.3 5.7a1 1 0 0 0-1.4 0L12 10.6 7.1 5.7a1 1 0 1 0-1.4 1.4L10.6 12l-4.9 4.9a1 1 0 0 0 1.4 1.4L12 13.4l4.9 4.9a1 1 0 0 0 1.4-1.4L13.4 12l4.9-4.9a1 1 0 0 0 0-1.4z"/>
              </svg>
            </button>
          </div>
        <?php else: ?>
          <div class="nav-title-row">
            <span class="nav-title">Menu</span>
            <button class="nav-close" type="button" aria-label="Fechar menu">
              <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M18.3 5.7a1 1 0 0 0-1.4 0L12 10.6 7.1 5.7a1 1 0 1 0-1.4 1.4L10.6 12l-4.9 4.9a1 1 0 0 0 1.4 1.4L12 13.4l4.9 4.9a1 1 0 0 0 1.4-1.4L13.4 12l4.9-4.9a1 1 0 0 0 0-1.4z"/>
              </svg>
            </button>
          </div>
        <?php endif; ?>
      </div>

      <div class="nav-links">
        <a href="<?= url('/') ?>">Comprar</a>
        <?php if ($user): ?>
          <a href="<?= url('/anunciar') ?>">Anunciar</a>
          <a href="<?= url('/painel') ?>">Painel</a>
          <a href="<?= url('/painel/leads') ?>">Contatos</a>
          <a href="<?= url('/painel/favoritos') ?>">Favoritos <span class="nav-badge"><?= (int)$favCount ?></span></a>
          <?php if (is_admin()): ?>
            <a href="<?= url('/moderacao') ?>">Moderação</a>
            <a href="<?= url('/admin/usuarios') ?>">Usuários</a>
          <?php endif; ?>
        <?php else: ?>
          <a class="btn secondary small" href="<?= url('/login') ?>">Entrar</a>
        <?php endif; ?>
      </div>

      <?php if ($user): ?>
        <div class="nav-footer">
          <form method="post" action="<?= url('/logout') ?>">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <button class="nav-logout" type="submit">Sair</button>
          </form>
        </div>
      <?php endif; ?>
    </nav>

    <div class="header-actions">
      <?php if ($user): ?>
        <div class="user-menu" data-user-menu>
          <button class="user-btn" type="button" aria-haspopup="menu" aria-expanded="false" title="Conta">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
              <path d="M12 12c2.761 0 5-2.239 5-5S14.761 2 12 2 7 4.239 7 7s2.239 5 5 5Z" stroke="currentColor" stroke-width="2"/>
              <path d="M4 22c0-4.418 3.582-8 8-8s8 3.582 8 8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <span class="user-name"><?= htmlspecialchars((string)($user['name'] ?? $user['email'] ?? 'Conta')) ?></span>
            <svg class="caret" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
              <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </button>

          <div class="user-dropdown" role="menu" aria-label="Menu do usuário">
            <form method="post" action="<?= url('/logout') ?>">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <button class="dropdown-item danger" type="submit">Sair</button>
            </form>
          </div>
        </div>
      <?php endif; ?>

      <button class="nav-toggle" type="button" aria-controls="site-nav" aria-expanded="false" aria-label="Menu" title="Menu">
        <span class="burger" aria-hidden="true"><span></span><span></span><span></span></span>
      </button>
    </div>
  </div>
</header>

<?php
  $heroBgs = [
  asset('/assets/hero-bg-1.svg'),
  asset('/assets/hero-bg-2.svg'),
  asset('/assets/hero-bg-3.svg'),
];
  $heroAds = [
    [
      'label' => 'Publicidade',
      'title' => 'Blindagem certificada',
      'text'  => 'Divulgue sua blindadora, revenda ou serviço premium no Hub dos Blindados.',
      'cta'   => 'Anunciar agora',
      'href'  => url('/anunciar'),
      'img'   => asset('/assets/ad-1.svg'),
    ],
    [
      'label' => 'Destaque',
      'title' => 'Revisão e laudo',
      'text'  => 'Aumente a confiança do comprador com revisão, laudo e histórico da blindagem.',
      'cta'   => 'Ver dicas',
      'href'  => url('/comprar', ['q' => 'Blindagem']),
      'img'   => asset('/assets/ad-2.svg'),
    ],
    [
      'label' => 'Parceria',
      'title' => 'Financiamento e seguro',
      'text'  => 'Ofertas premium com simulação rápida. Transforme contatos em propostas.',
      'cta'   => 'Quero proposta',
      'href'  => url('/comprar'),
      'img'   => asset('/assets/ad-3.svg'),
    ],
  ];
?>

<section class="global-hero" id="hero"
  data-hero-bgs="<?= e(json_encode($heroBgs, JSON_UNESCAPED_SLASHES)) ?>"
  data-hero-ads="<?= e(json_encode($heroAds, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)) ?>">
  <div class="hero-bg" aria-hidden="true"></div>
  <div class="hero-overlay" aria-hidden="true"></div>

  <div class="global-hero-inner container">
    <div class="global-hero-left">
      <h2 class="gh-title">Hub dos Blindados</h2>
      <p class="gh-sub">Marketplace premium de veículos blindados. Anúncios verificados, transparência e contato rápido.</p>
      <div class="global-hero-badges">
        <span class="pill"><span class="dot"></span><b><?= (int)db_count_approved_listings() ?></b> em estoque</span>
        <span class="pill"><span class="dot" style="background:var(--accent)"></span>Publicidade em todas as páginas</span>
        <span class="pill"><span class="dot" style="background:var(--ok)"></span>Moderação + LGPD</span>
      </div>
    </div>

    <div class="global-hero-right">
      <a class="ad-card" id="heroAd" href="<?= e($heroAds[0]['href']) ?>">
        <div class="ad-badge" id="heroAdBadge"><?= e($heroAds[0]['label']) ?></div>
        <div class="ad-media"><img id="heroAdImg" src="<?= e($heroAds[0]['img']) ?>" alt="Publicidade"></div>
        <div class="ad-body">
          <div class="ad-title" id="heroAdTitle"><?= e($heroAds[0]['title']) ?></div>
          <div class="ad-text" id="heroAdText"><?= e($heroAds[0]['text']) ?></div>
          <div class="ad-cta" id="heroAdCta"><?= e($heroAds[0]['cta']) ?></div>
        </div>
      </a>

      <div class="hero-dots" aria-label="Destaques">
        <button type="button" class="hero-dot active" data-hero-dot="0" aria-label="Slide 1"></button>
        <button type="button" class="hero-dot" data-hero-dot="1" aria-label="Slide 2"></button>
        <button type="button" class="hero-dot" data-hero-dot="2" aria-label="Slide 3"></button>
      </div>
    </div>
  </div>
</section>


<div class="container">
  <?php foreach ($flashes as $f): ?>
    <div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>

  <?php include $viewFile; ?>
  <div class="footer">
    © <?= date('Y') ?> Hub dos Blindados. LGPD: seus dados são usados apenas para contato sobre o anúncio.
  </div>
</div>




<script src="<?= asset('/assets/app.js?v=' . $jsV) ?>" defer></script>
</body>
</html>