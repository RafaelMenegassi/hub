<?php
/** @var array $items */
/** @var array $filters */
/** @var array $brands */
/** @var array $armors */
/** @var int $visible_count */
/** @var int $filtered_count */
/** @var int $page */
/** @var int $per_page */
/** @var int $total_pages */
/** @var int $offset */
/** @var array $per_page_options */

$user = $_SESSION['user'] ?? null;

$hasFilters = false;
foreach (['q','city','uf','brand','armor','min','max'] as $k) {
  if (!empty((string)($filters[$k] ?? ''))) { $hasFilters = true; break; }
}

$labelParts = [];
if (!empty($filters['brand'])) $labelParts[] = $filters['brand'];
if (!empty($filters['q'])) $labelParts[] = $filters['q'];
if (!empty($filters['city'])) $labelParts[] = $filters['city'];
if (!empty($filters['uf'])) $labelParts[] = strtoupper((string)$filters['uf']);
$label = $labelParts ? implode(' • ', array_map('e', $labelParts)) : 'Todos os veículos';

$displayCount = $hasFilters ? $filtered_count : $visible_count;

// QS base para paginação (preserva filtros + ordenação + per_page)
$qsBase = [];
foreach ($filters as $k => $v) {
  if ($v === null) continue;
  $sv = (string)$v;
  if ($sv !== '') $qsBase[$k] = $sv;
}
$qsBase['sort'] = (string)($filters['sort'] ?? 'newest'); // sempre manter ordenação
$qsBase['per_page'] = (int)$per_page;

// Range exibido
$from = $displayCount > 0 ? ($offset + 1) : 0;
$to = min($offset + $per_page, $displayCount);

// Função local para construir links mantendo QS
$routePath = request_path();
// Garante paginação consistente tanto em / quanto em /comprar
if (!in_array($routePath, ['/', '/comprar'], true)) $routePath = '/';

$mk = function(array $overrides) use ($qsBase, $routePath) {
  $qs = array_merge($qsBase, $overrides);
  return url($routePath, $qs);
};
?>
<div class="grid">
  <section class="panel">
    <div class="panel-h">
      <h2 class="h2">
        <?= $hasFilters ? ('Resultados: ' . $label) : 'Estoque disponível' ?>
        <span class="kbd">(<?= (int)$displayCount ?>)</span>
      </h2>
      <div class="muted">
        Filtre por marca, cidade, UF, nível e faixa de preço. Use termos como “Jeep”, “XC90”, “III-A” ou “Cayenne”.
      </div>
      <div class="muted" style="margin-top:10px">
        <?php if ($displayCount > 0): ?>
          Mostrando <strong><?= (int)$from ?></strong>–<strong><?= (int)$to ?></strong> de <strong><?= (int)$displayCount ?></strong>
        <?php else: ?>
          Nenhum resultado para exibir.
        <?php endif; ?>
      </div>
    </div>

    <div class="panel-b">
      <?php if (!$items): ?>
        <div class="muted">Nenhum resultado encontrado.</div>
        <div class="muted" style="margin-top:6px">
          Dica: se você estiver logado como vendedor, seus anúncios podem estar <strong>pendentes</strong> (aparecem para você) e não aparecem para visitantes.
        </div>
      <?php else: ?>
        <div class="cards">
          <?php foreach ($items as $it): ?>
            <a class="card" href="<?= url('/anuncio/' . (int)$it['id']) ?>">
              <div class="img">
                <?php $cover = (string)($it['cover'] ?? ''); ?>
                <?php if ($cover !== ''): ?>
                  <img src="<?= asset($cover) ?>" alt="Foto do veículo">
                <?php else: ?>
                  <img src="<?= asset('/assets/placeholder.svg') ?>" alt="Sem foto">
                <?php endif; ?>
              </div>
              <div class="b">
                <div class="t">
                  <div>
                    <h3><?= e((string)$it['brand']) ?> <?= e((string)$it['model']) ?> • <?= (int)$it['year'] ?></h3>
                    <div class="meta">
                      <?= e((string)$it['city']) ?> / <?= e((string)$it['uf']) ?>
                      <?php if (!empty($it['km'])): ?> • <?= number_format((int)$it['km'], 0, ',', '.') ?> km<?php endif; ?>
                    </div>
                  </div>
                  <div class="price"><?= money_br((float)$it['price']) ?></div>
                </div>

                <div class="pills">
                  <?php if (!empty($it['armor_level'])): ?>
                    <span class="tag gold">Blindagem <?= e((string)$it['armor_level']) ?></span>
                  <?php endif; ?>
                  <?php if (!empty($it['armor_year'])): ?>
                    <span class="tag">Ano <?= (int)$it['armor_year'] ?></span>
                  <?php endif; ?>
                  <?php if (!empty($it['fuel'])): ?>
                    <span class="tag"><?= e((string)$it['fuel']) ?></span>
                  <?php endif; ?>
                  <?php if (!empty($it['transmission'])): ?>
                    <span class="tag"><?= e((string)$it['transmission']) ?></span>
                  <?php endif; ?>
                  <?php
                    $st = (string)($it['status'] ?? '');
                    $st_label = match($st){
                      'approved' => 'Verificado',
                      'pending' => 'Em análise',
                      'rejected' => 'Reprovado',
                      default => 'Status'
                    };
                  ?>
                  <span class="tag <?= $st === 'approved' ? 'ok' : ($st === 'pending' ? 'gold' : '') ?>"><?= e($st_label) ?></span>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>

        <?php if ($total_pages > 1): ?>
          <div class="pager-wrap">
            <div class="pager">
              <?php
                // Modelo "Google": janela ao redor da página atual
                $cur = (int)$page;
                $last = (int)$total_pages;

                $makeBtn = function(int $p, string $label = '') use ($mk, $cur) {
                  $label = $label !== '' ? $label : (string)$p;
                  if ($p === $cur) {
                    return '<span class="pg cur" aria-current="page">' . e($label) . '</span>';
                  }
                  $href = $mk(['page' => $p]);
                  return '<a class="pg" href="' . e($href) . '">' . e($label) . '</a>';
                };

                $makeEllipsis = fn() => '<span class="pg ell">…</span>';

                // Prev
                if ($cur > 1) {
                  echo '<a class="pg" href="' . e($mk(['page' => $cur - 1])) . '">‹</a>';
                } else {
                  echo '<span class="pg disabled">‹</span>';
                }

                if ($last <= 9) {
                  for ($p = 1; $p <= $last; $p++) echo $makeBtn($p);
                } else {
                  // sempre mostra 1
                  echo $makeBtn(1);

                  $start = max(2, $cur - 2);
                  $end = min($last - 1, $cur + 2);

                  if ($start > 2) echo $makeEllipsis();

                  for ($p = $start; $p <= $end; $p++) echo $makeBtn($p);

                  if ($end < $last - 1) echo $makeEllipsis();

                  // sempre mostra última
                  echo $makeBtn($last);
                }

                // Next
                if ($cur < $last) {
                  echo '<a class="pg" href="' . e($mk(['page' => $cur + 1])) . '">›</a>';
                } else {
                  echo '<span class="pg disabled">›</span>';
                }
              ?>
            </div>
          </div>
        <?php endif; ?>

      <?php endif; ?>
    </div>
  </section>

  <aside class="panel">
    <div class="panel-h">
      <h2 class="h2">Buscar</h2>
      <div class="muted">Refine o estoque com filtros rápidos. “Limpar” volta ao estoque completo.</div>
    </div>

    <div class="panel-b">
      <form method="GET" action="<?= is_pretty_urls_enabled() ? url('/') : asset('/index.php') ?>">
        <?php if (!is_pretty_urls_enabled()): ?>
          <input type="hidden" name="r" value="/"/>
        <?php endif; ?>

        <!-- sempre reseta página ao buscar/alterar filtros -->
        <input type="hidden" name="page" value="1">

        <input name="q" value="<?= e((string)($filters['q'] ?? '')) ?>" placeholder="Marca, modelo, versão (ex.: Jeep, XC90, Cayenne)">

        <div class="form-row">
          <input name="city" value="<?= e((string)($filters['city'] ?? '')) ?>" placeholder="Cidade (opcional)">
          <input name="uf" value="<?= e((string)($filters['uf'] ?? '')) ?>" placeholder="UF (ex.: SP)">
        </div>

        <div class="form-row">
          <select name="brand">
            <option value="">Marca (todas)</option>
            <?php foreach ($brands as $b): ?>
              <option value="<?= e((string)$b) ?>" <?= ((string)$b === (string)($filters['brand'] ?? '')) ? 'selected' : '' ?>><?= e((string)$b) ?></option>
            <?php endforeach; ?>
          </select>

          <select name="armor">
            <option value="">Blindagem (todas)</option>
            <?php foreach ($armors as $a): ?>
              <option value="<?= e((string)$a) ?>" <?= ((string)$a === (string)($filters['armor'] ?? '')) ? 'selected' : '' ?>><?= e((string)$a) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-row">
          <input name="min" value="<?= e((string)($filters['min'] ?? '')) ?>" placeholder="Preço mínimo (R$)">
          <input name="max" value="<?= e((string)($filters['max'] ?? '')) ?>" placeholder="Preço máximo (R$)">
        </div>

        <div class="form-row">
          <select name="sort">
            <?php $s = (string)($filters['sort'] ?? 'newest'); ?>
            <option value="newest" <?= $s==='newest'?'selected':'' ?>>Ordenar: mais recentes</option>
            <option value="price_asc" <?= $s==='price_asc'?'selected':'' ?>>Menor preço</option>
            <option value="year_desc" <?= $s==='year_desc'?'selected':'' ?>>Mais novo (ano)</option>
            <option value="km_asc" <?= $s==='km_asc'?'selected':'' ?>>Menor quilometragem</option>
          </select>
        </div>

        <div class="form-row">
          <select name="per_page" onchange="this.form.submit()">
            <?php foreach (($per_page_options ?? [20,25,50,100]) as $opt): ?>
              <option value="<?= (int)$opt ?>" <?= ((int)$opt === (int)$per_page) ? 'selected' : '' ?>>
                <?php if ((int)$opt === 0): ?>
                  Exibir todos
                <?php else: ?>
                  Exibir <?= (int)$opt ?> por página
                <?php endif; ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px">
          <button class="btn" type="submit">Buscar</button>
          <a class="btn secondary" href="<?= url('/') ?>">Limpar</a>
        </div>

        <hr class="sep">

        <div class="badge">
          <span>Status:</span>
          <strong>
            <?php if (!$user): ?>
              Visitante
            <?php else: ?>
              <?= e(role_label((string)($user['role'] ?? ''))) ?>
            <?php endif; ?>
          </strong>
          <span style="margin-left:auto" class="kbd"><?= (int)$visible_count ?> visíveis</span>
        </div>
      </form>
    </div>
  </aside>
</div>
