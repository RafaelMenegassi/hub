<?php /** @var array $items */ ?>
<section class="panel">
  <div class="panel-h">
    <h2 class="h2">Moderação</h2>
    <div class="muted">Aprove ou reprove anúncios pendentes.</div>
  </div>
  <div class="panel-b">
    <?php if (!$items): ?>
      <div class="muted">Nenhum anúncio pendente.</div>
    <?php else: ?>
      <table class="table">
        <tr><th>ID</th><th>Veículo</th><th>Vendedor</th><th>Preço</th><th>Ações</th></tr>
        <?php foreach ($items as $v): ?>
          <tr>
            <td><?= e((string)$v['id']) ?></td>
            <td>
              <a href="<?= url('/anuncio/'.$v['id']) ?>"><?= e($v['brand'].' '.$v['model'].' '.$v['year']) ?></a>
              <div class="muted" style="font-size:12px"><?= e($v['city'].'/'.$v['uf']) ?> • <?= e($v['armor_level'] ?: '') ?></div>
            </td>
            <td><?= e($v['seller_name']) ?></td>
            <td><b><?= e(money_br((float)$v['price'])) ?></b></td>
            <td style="white-space:nowrap">
              <form method="post" action="<?= url('/moderacao/'.$v['id'].'/aprovar') ?>" style="display:inline">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="notes" value="Aprovado.">
                <button class="btn small" type="submit">Aprovar</button>
              </form>
              <form method="post" action="<?= url('/moderacao/'.$v['id'].'/reprovar') ?>" style="display:inline" onsubmit="return confirm('Reprovar anúncio?')">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="notes" value="Reprovado. Solicitar ajustes.">
                <button class="btn danger small" type="submit">Reprovar</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
    <div style="margin-top:14px">
      <a class="btn secondary" href="<?= url('/painel') ?>">Voltar ao painel</a>
    </div>
  </div>
</section>
