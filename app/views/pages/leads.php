<?php /** @var array $leads */ ?>
<section class="panel">
  <div class="panel-h">
    <h2 class="h2">Contatos</h2>
    <div class="muted">Contatos recebidos por anúncio.</div>
  </div>
  <div class="panel-b">
    <?php if (!$leads): ?>
      <div class="muted">Nenhum contato ainda.</div>
    <?php else: ?>
      <table class="table">
        <tr>
          <th>Data</th><th>Anúncio</th><th>Nome</th><th>E-mail</th><th>Telefone</th><th>Mensagem</th>
        </tr>
        <?php foreach ($leads as $l): ?>
          <tr>
            <td style="white-space:nowrap"><?= e(date('d/m/Y H:i', strtotime((string)$l['created_at']))) ?></td>
            <td><a href="<?= url('/anuncio/'.$l['vehicle_id']) ?>"><?= e($l['brand'].' '.$l['model'].' '.$l['year']) ?></a></td>
            <td><?= e($l['name']) ?></td>
            <td><?= e($l['email']) ?></td>
            <td><?= e($l['phone'] ?: '—') ?></td>
            <td><?= e($l['message'] ?: '—') ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>

    <div style="margin-top:14px">
      <a class="btn secondary" href="<?= url('/painel') ?>">Voltar ao painel</a>
    </div>
  </div>
</section>
