<?php /** @var array $items */ ?>
<?php $total = is_array($items) ? count($items) : 0; ?>
<section class="panel">
  <div class="panel-h">
    <h2 class="h2">Favoritos <span class="kbd"><?= (int)$total ?></span></h2>
    <div class="muted">
      <?php if ($total === 0): ?>
        Seus anúncios salvos.
      <?php elseif ($total === 1): ?>
        Você tem 1 anúncio salvo.
      <?php else: ?>
        Você tem <?= (int)$total ?> anúncios salvos.
      <?php endif; ?>
    </div>
  </div>
  <div class="panel-b">
    <?php if (!$items): ?>
      <div class="muted">Você ainda não favoritou nenhum anúncio.</div>
    <?php else: ?>
      <div class="cards">
        <?php foreach ($items as $v): ?>
          <div class="card">
            <a class="img" href="<?= url('/anuncio/'.$v['id']) ?>">
              <img src="<?= asset($v['cover'] ?: '/assets/placeholder.svg') ?>" alt="Foto do veículo">
            </a>
            <div class="b">
              <div class="t">
                <div>
                  <div class="ttl"><?= e($v['brand'].' '.$v['model'].' '.$v['year']) ?></div>
                  <div class="sub"><?= e($v['city'].'/'.$v['uf']) ?> • <?= e($v['armor_level'] ?: 'Blindagem') ?></div>
                </div>
                <div class="price"><?= e(money_br((float)$v['price'])) ?></div>
              </div>
              <div class="actions">
                <a class="btn secondary small" href="<?= url('/anuncio/'.$v['id']) ?>">Ver</a>
                <form method="post" action="<?= url('/favoritar/'.$v['id']) ?>" style="display:inline">
                  <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                  <button class="btn danger small" type="submit">Remover</button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <div style="margin-top:14px">
      <a class="btn secondary" href="<?= url('/painel') ?>">Voltar ao painel</a>
    </div>
  </div>
</section>
