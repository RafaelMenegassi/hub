<?php
/** @var array $v */
/** @var array $media */
/** @var bool $isFav */
$imgs = $media ?: [['path'=>'/assets/placeholder.svg']];
$lbUrls = [];
foreach ($imgs as $img) {
  $p = $img['path'] ?: '/assets/placeholder.svg';
  $lbUrls[] = asset($p);
}
?>
<div class="grid">
  <section class="panel">
    <div class="panel-h">
      <h2 class="h2"><?= e($v['brand'].' '.$v['model'].' '.$v['year']) ?></h2>
      <div class="muted"><?= e($v['city'].'/'.$v['uf']) ?> • Vendedor: <?= e($v['seller_name']) ?></div>
    </div>
    <div class="panel-b">
      <div class="cards gallery">
        <?php foreach ($imgs as $i => $img): ?>
          <div class="card">
            <div class="img">
              <img class="lb-thumb" data-lb-index="<?= (int)$i ?>" src="<?= asset($img['path'] ?: '/assets/placeholder.svg') ?>" alt="Foto do veículo">
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Lightbox (abre foto maior + navegação por setas) -->
      <div class="lightbox" id="lightbox" aria-hidden="true">
        <button class="lb-close" type="button" aria-label="Fechar">×</button>
        <button class="lb-nav lb-prev" type="button" aria-label="Anterior">‹</button>
        <img class="lb-img" src="" alt="Foto ampliada">
        <button class="lb-nav lb-next" type="button" aria-label="Próxima">›</button>
        <div class="lb-counter" id="lbCounter">1 / 1</div>
      </div>

      <hr class="sep">

      <table class="table">
        <tr><th>Preço</th><td><b><?= e(money_br((float)$v['price'])) ?></b></td></tr>
        <tr><th>Blindagem</th><td><?= e($v['armor_level'] ?: '—') ?> • <?= e($v['armorer_company'] ?: '—') ?> • Ano <?= e((string)($v['armor_year'] ?? '—')) ?></td></tr>
        <tr><th>Vidros</th><td><?= e($v['glass_condition'] ?: '—') ?></td></tr>
        <tr><th>Combustível</th><td><?= e($v['fuel'] ?: '—') ?></td></tr>
        <tr><th>Câmbio</th><td><?= e($v['transmission'] ?: '—') ?></td></tr>
        <tr><th>Cor</th><td><?= e($v['color'] ?: '—') ?></td></tr>
        <tr><th>Quilometragem</th><td><?= e($v['km'] ? number_format((int)$v['km'],0,',','.') . ' km' : '—') ?></td></tr>
        <tr><th>Última revisão</th><td><?= e($v['last_review'] ?: '—') ?></td></tr>
        <tr><th>Observações</th><td><?= nl2br(e($v['notes'] ?: '—')) ?></td></tr>
      </table>

      <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap">
        <a class="btn secondary" href="<?= url('/') ?>">Voltar</a>
        <?php if (!empty($_SESSION['user'])): ?>
          <form method="post" action="<?= url('/anuncio/'.$v['id'].'/fav') ?>" style="display:inline">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <button class="btn <?= $isFav ? 'danger' : 'secondary' ?>" type="submit"><?= $isFav ? 'Remover dos favoritos' : 'Salvar nos favoritos' ?></button>
          </form>
        <?php else: ?>
          <a class="btn secondary" href="<?= url('/login') ?>">Entrar para favoritar</a>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <aside class="panel">
    <div class="panel-h">
      <h2 class="h2">Falar com o vendedor</h2>
      <div class="muted">Envie seus dados e mensagem. O vendedor recebe no painel.</div>
    </div>
    <div class="panel-b">
      <form class="form" method="post" action="<?= url('/anuncio/'.$v['id'].'/lead') ?>">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

        <label>Seu nome</label>
        <input name="name" required placeholder="Seu nome">

        <label>E-mail</label>
        <input name="email" type="email" required placeholder="seuemail@exemplo.com">

        <label>Telefone (opcional)</label>
        <input name="phone" placeholder="(11) 99999-9999">

        <label>Mensagem</label>
        <textarea name="message" placeholder="Quero laudo, mais fotos, condições, etc."></textarea>

        <label style="display:flex;gap:10px;align-items:flex-start;margin-top:12px">
          <input type="checkbox" name="lgpd" value="1" required style="width:auto;margin-top:3px">
          <span class="muted">Concordo que meus dados sejam usados somente para contato sobre este anúncio (LGPD).</span>
        </label>

        <div style="margin-top:12px">
          <button class="btn" type="submit">Enviar contato</button>
        </div>
      </form>

      <hr class="sep">
      <div class="badge"><span>Status do anúncio:</span>
        <strong><?= e(status_label((string)$v['status'])) ?></strong>
      </div>
    </div>
  </aside>
</div>

<script>
(function(){
  const urls = <?= json_encode($lbUrls, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
  const thumbs = Array.from(document.querySelectorAll('.lb-thumb'));
  const lb = document.getElementById('lightbox');
  if (!lb || !thumbs.length || !urls.length) return;

  const imgEl = lb.querySelector('.lb-img');
  const closeBtn = lb.querySelector('.lb-close');
  const prevBtn = lb.querySelector('.lb-prev');
  const nextBtn = lb.querySelector('.lb-next');
  const counter = document.getElementById('lbCounter');
  let idx = 0;

  const render = () => {
    idx = (idx + urls.length) % urls.length;
    imgEl.src = urls[idx];
    if (counter) counter.textContent = (idx+1) + ' / ' + urls.length;
  };

  const open = (i) => {
    idx = i || 0;
    render();
    lb.classList.add('open');
    lb.setAttribute('aria-hidden','false');
    document.body.classList.add('no-scroll');
  };
  const close = () => {
    lb.classList.remove('open');
    lb.setAttribute('aria-hidden','true');
    document.body.classList.remove('no-scroll');
  };

  thumbs.forEach(t => t.addEventListener('click', () => open(parseInt(t.getAttribute('data-lb-index')||'0',10) || 0)));
  closeBtn && closeBtn.addEventListener('click', close);
  prevBtn && prevBtn.addEventListener('click', () => { idx -= 1; render(); });
  nextBtn && nextBtn.addEventListener('click', () => { idx += 1; render(); });
  lb.addEventListener('click', (e) => { if (e.target === lb) close(); });

  window.addEventListener('keydown', (e) => {
    if (!lb.classList.contains('open')) return;
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowLeft') { idx -= 1; render(); }
    if (e.key === 'ArrowRight') { idx += 1; render(); }
  });
})();
</script>
