<?php /** @var array $users */ ?>
<section class="panel">
  <div class="panel-h">
    <h2 class="h2">Usuários</h2>
    <div class="muted">Crie contas e redefina senhas.</div>
  </div>
  <div class="panel-b">
    <form class="form" method="post" action="<?= url('/admin/usuarios/criar') ?>">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <div class="row">
        <div>
          <label>Nome</label>
          <input name="name" required placeholder="Nome">
        </div>
        <div>
          <label>E-mail</label>
          <input name="email" type="email" required placeholder="email@dominio.com">
        </div>
      </div>
      <div class="row">
        <div>
          <label>Perfil</label>
          <select name="role">
            <option value="buyer">Comprador</option>
            <option value="seller">Vendedor</option>
            <option value="admin">Administrador</option>
          </select>
        </div>
        <div>
          <label>Senha</label>
          <input name="password" required placeholder="senha123">
        </div>
      </div>
      <div style="margin-top:12px">
        <button class="btn" type="submit">Criar usuário</button>
      </div>
    </form>

    <hr class="sep">

    <table class="table">
      <tr><th>ID</th><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Ações</th></tr>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e((string)$u['id']) ?></td>
          <td><?= e($u['name']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><span class="pill"><?= e(role_label((string)$u['role'])) ?></span></td>
          <td style="white-space:nowrap">
            <form method="post" action="<?= url('/admin/usuarios/'.$u['id'].'/reset') ?>" style="display:inline">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="new_password" value="senha123">
              <button class="btn secondary small" type="submit" onclick="return confirm('Redefinir senha para senha123?')">Reset senha</button>
            </form>
            <form method="post" action="<?= url('/admin/usuarios/'.$u['id'].'/remover') ?>" style="display:inline" onsubmit="return confirm('Excluir usuário?')">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <button class="btn danger small" type="submit">Excluir</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>

    <div class="muted" style="margin-top:10px">
      Reset padrão para <code>senha123</code>. Você pode mudar no formulário de criação também.
    </div>
  </div>
</section>
