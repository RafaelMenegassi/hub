<?php
/** @var array $vehicles */
/** @var array $kpis */
?>
<section class="panel">
  <div class="panel-h">
    <h2 class="h2">Painel</h2>
    <div class="muted">Gerencie anúncios, acompanhe status e contatos.</div>
  </div>
  <div class="panel-b">
    <div class="kpis">
      <span class="kpi"><b>Aprovados</b> <?= e((string)($kpis['approved'] ?? 0)) ?></span>
      <span class="kpi"><b>Pendentes</b> <?= e((string)($kpis['pending'] ?? 0)) ?></span>
      <span class="kpi"><b>Reprovados</b> <?= e((string)($kpis['rejected'] ?? 0)) ?></span>
      <span class="kpi"><b>Perfil</b> <?= e(role_label((string)($_SESSION['user']['role'] ?? ''))) ?></span>
    </div>

    <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap">
      <a class="btn" href="<?= url('/anunciar') ?>">Novo anúncio</a>
      <a class="btn secondary" href="<?= url('/painel/leads') ?>">Ver contatos</a>
      <?php if (is_admin()): ?>
        <a class="btn secondary" href="<?= url('/moderacao') ?>">Moderação</a>
      <?php endif; ?>
    </div>

    <hr class="sep">

    <table class="table">
      <tr>
        <th>ID</th><th>Veículo</th><th>Cidade</th><th>Preço</th><th>Status</th><th>Ações</th>
      </tr>
      <?php foreach ($vehicles as $v): ?>
        <tr>
          <td><?= e((string)$v['id']) ?></td>
          <td>
            <a href="<?= url('/anuncio/'.$v['id']) ?>"><?= e($v['brand'].' '.$v['model'].' '.$v['year']) ?></a>
            <div class="muted" style="font-size:12px"><?= e($v['armor_level'] ?: '') ?></div>
          </td>
          <td><?= e(($v['city'] ?: '—').'/'.($v['uf'] ?: '—')) ?></td>
          <td><b><?= e(money_br((float)$v['price'])) ?></b></td>
          <td><span class="pill <?= e(status_pill((string)$v['status'])) ?>"><?= e(status_label((string)$v['status'])) ?></span></td>
          <td style="white-space:nowrap">
            <a class="btn secondary small" href="<?= url('/painel/editar/'.$v['id']) ?>">Editar</a>
            <form method="post" action="<?= url('/painel/excluir/'.$v['id']) ?>" style="display:inline" onsubmit="return confirm('Excluir anúncio?')">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <button class="btn danger small" type="submit">Excluir</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</section>
