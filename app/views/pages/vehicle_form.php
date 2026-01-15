<?php
/** @var string $mode */
/** @var array|null $v */
/** @var array $media */
$isEdit = ($mode ?? '') === 'edit';
$action = $isEdit ? url('/painel/editar/'.$v['id']) : url('/anunciar');
?>
<section class="panel">
  <div class="panel-h">
    <h2 class="h2"><?= $isEdit ? 'Editar anúncio' : 'Anunciar veículo' ?></h2>
    <div class="muted">Uploads opcionais. Se não enviar fotos, usa placeholder.</div>
  </div>
  <div class="panel-b">
    <form class="form" method="post" action="<?= $action ?>" enctype="multipart/form-data">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

      <div class="row">
        <div>
          <label>Marca *</label>
          <input name="brand" required value="<?= e($v['brand'] ?? '') ?>" placeholder="Ex.: Toyota">
        </div>
        <div>
          <label>Modelo *</label>
          <input name="model" required value="<?= e($v['model'] ?? '') ?>" placeholder="Ex.: Corolla">
        </div>
      </div>

      <div class="row">
        <div>
          <label>Ano *</label>
          <input name="year" type="number" required value="<?= e((string)($v['year'] ?? '')) ?>" placeholder="2020">
        </div>
        <div>
          <label>Preço *</label>
          <input name="price" type="number" step="0.01" required value="<?= e((string)($v['price'] ?? '')) ?>" placeholder="189900">
        </div>
      </div>

      <label>Versão</label>
      <input name="version" value="<?= e($v['version'] ?? '') ?>" placeholder="Ex.: 2.0 TFSI">

      <div class="row">
        <div>
          <label>KM</label>
          <input name="km" type="number" value="<?= e((string)($v['km'] ?? '')) ?>" placeholder="45000">
        </div>
        <div>
          <label>Cor</label>
          <input name="color" value="<?= e($v['color'] ?? '') ?>" placeholder="Preto">
        </div>
      </div>

      <div class="row">
        <div>
          <label>Combustível</label>
          <input name="fuel" value="<?= e($v['fuel'] ?? '') ?>" placeholder="Flex / Gasolina / Diesel">
        </div>
        <div>
          <label>Câmbio</label>
          <input name="transmission" value="<?= e($v['transmission'] ?? '') ?>" placeholder="Automático">
        </div>
      </div>

      <div class="row">
        <div>
          <label>Cidade</label>
          <input name="city" value="<?= e($v['city'] ?? '') ?>" placeholder="São Paulo">
        </div>
        <div>
          <label>UF</label>
          <input name="uf" value="<?= e($v['uf'] ?? '') ?>" placeholder="SP">
        </div>
      </div>

      <hr class="sep">
      <h3 style="margin:0 0 6px 0">Blindagem</h3>

      <div class="row">
        <div>
          <label>Nível</label>
          <input name="armor_level" value="<?= e($v['armor_level'] ?? '') ?>" placeholder="III-A">
        </div>
        <div>
          <label>Ano da blindagem</label>
          <input name="armor_year" type="number" value="<?= e((string)($v['armor_year'] ?? '')) ?>" placeholder="2021">
        </div>
      </div>

      <div class="row">
        <div>
          <label>Blindadora</label>
          <input name="armorer_company" value="<?= e($v['armorer_company'] ?? '') ?>" placeholder="Inbra / Carbon / Target...">
        </div>
        <div>
          <label>Vidros</label>
          <input name="glass_condition" value="<?= e($v['glass_condition'] ?? '') ?>" placeholder="Ok / sem delaminação">
        </div>
      </div>

      <label>Última revisão</label>
      <input name="last_review" value="<?= e($v['last_review'] ?? '') ?>" placeholder="2025-01-05">

      <label>Observações</label>
      <textarea name="notes" placeholder="Laudos, notas, histórico..."><?= e($v['notes'] ?? '') ?></textarea>

      <label>Fotos (opcional)</label>
      <input type="file" name="photos[]" multiple>

      <div style="margin-top:12px;display:flex;gap:10px;flex-wrap:wrap">
        <button class="btn" type="submit"><?= $isEdit ? 'Salvar alterações' : 'Criar anúncio' ?></button>
        <a class="btn secondary" href="<?= url('/painel') ?>">Voltar</a>
      </div>

      <?php if (!$isEdit): ?>
        <div class="muted" style="margin-top:10px">
          Vendedores criam anúncios como <b>pendentes</b> (admin aprova). Admin cria como aprovado.
        </div>
      <?php endif; ?>
    </form>

    <?php if ($isEdit && $media): ?>
      <hr class="sep">
      <div class="muted" style="margin-bottom:10px">Imagens atuais (ordem por sort):</div>
      <div class="cards gallery">
        <?php foreach ($media as $m): ?>
          <div class="card" data-replace-card>
            <form data-replace-form method="post" action="<?= url('/painel/midia/'.(int)$m['id'].'/trocar') ?>" enctype="multipart/form-data" class="replace-form">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="file" name="photo" accept="image/*" data-replace-input class="replace-input">
              <button type="submit" class="btn secondary replace-submit" style="width:100%;margin-top:8px">Salvar troca</button>
            </form>

            <div class="img">
              <img src="<?= asset($m['path']) ?>" alt="Foto" title="Clique para trocar esta foto">
              <button type="button" class="img-action" data-replace-trigger>Trocar</button>
            </div>

            <div class="c-b">
              <div class="muted">sort: <?= e((string)$m['sort']) ?></div>

              <form method="post" action="<?= url('/painel/midia/'.(int)$m['id'].'/remover') ?>" style="margin-top:10px" onsubmit="return confirm('Remover esta foto?')">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <button type="submit" class="btn danger" style="width:100%">Remover</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
