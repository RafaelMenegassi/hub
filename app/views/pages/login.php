<?php
  // Página "Entrar" exibe login + cadastro lado a lado (experiência premium).
  $tab = $_GET['tab'] ?? '';
?>

<section class="section">
  <div class="container">
    <div class="auth-page-title">
      <h1>Entrar</h1>
      <p class="muted">Acesse sua conta para favoritar veículos, falar com vendedores e acessar seu painel.</p>
    </div>

    <div class="auth-grid" id="auth">
      <div class="card auth-card">
        <div class="auth-head">
          <h2>Acesse sua conta</h2>
          <p class="muted">Já é cadastrado? Entre com seu e-mail e senha.</p>
        </div>

        <form method="post" action="<?=h(url('/login'))?>" class="form">
          <?=csrf_field()?>
          <input type="hidden" name="return" value="<?=h($_GET['return'] ?? '/')?>">

          <label class="label">E-mail</label>
          <input class="input" type="email" name="email" autocomplete="email" required placeholder="seuemail@exemplo.com">

          <label class="label">Senha</label>
          <input class="input" type="password" name="password" autocomplete="current-password" required placeholder="••••••••">

          <div class="form-row">
            <button class="btn btn-primary" type="submit">Entrar</button>
            <a class="btn btn-ghost" href="<?=h(url('/comprar'))?>">Ver estoque</a>
          </div>
        </form>

        <div class="auth-foot">
          <span class="muted">Não tem conta?</span>
          <a class="link" href="<?=h(url('/login', ['tab'=>'cadastro']))?>#cadastro">Criar conta</a>
        </div>
      </div>

      <div class="card auth-card" id="cadastro">
        <div class="auth-head">
          <h2>Criar conta</h2>
          <p class="muted">Crie sua conta para favoritar veículos e acessar seu painel.</p>
        </div>

        <form method="post" action="<?=h(url('/cadastro'))?>" class="form">
          <?=csrf_field()?>
          <input type="hidden" name="return" value="<?=h($_GET['return'] ?? '/')?>">

          <label class="label">Nome completo</label>
          <input class="input" type="text" name="name" autocomplete="name" required placeholder="Seu nome completo">

          <label class="label">E-mail</label>
          <input class="input" type="email" name="email" autocomplete="email" required placeholder="seuemail@exemplo.com">

          <div class="grid-2">
            <div>
              <label class="label">Senha</label>
              <div class="pw-input" data-pw-wrap>
                <input class="input" id="reg_password" type="password" name="password" data-pw="main" autocomplete="new-password" required placeholder="Crie uma senha">
                <button class="pw-toggle" type="button" data-pw-toggle="#reg_password" aria-label="Mostrar senha" title="Mostrar senha" aria-pressed="false">
                  <span class="pw-eye" aria-hidden="true"></span>
                </button>
              </div>
            </div>
            <div>
              <label class="label">Confirmar senha</label>
              <div class="pw-input" data-pw-wrap>
                <input class="input" id="reg_password2" type="password" name="password2" data-pw="confirm" autocomplete="new-password" required placeholder="Repita a senha">
                <button class="pw-toggle" type="button" data-pw-toggle="#reg_password2" aria-label="Mostrar senha" title="Mostrar senha" aria-pressed="false">
                  <span class="pw-eye" aria-hidden="true"></span>
                </button>
              </div>
            </div>
          </div>

          
          <div class="pw-box" data-pw-box>
            <div class="pw-meter" aria-hidden="true"><span class="pw-meter-bar" data-pw-bar></span></div>
            <ul class="pw-rules" data-pw-rules>
              <li data-rule="len">Entre 8 e 15 caracteres</li>
              <li data-rule="case">Pelo menos uma letra maiúscula e uma minúscula</li>
              <li data-rule="digit">Pelo menos um numeral (0–9)</li>
              <li data-rule="nospace">Sem espaços</li>
              <li data-rule="match">Confirmação igual à senha</li>
            </ul>
            <div class="pw-note muted">
              Você pode usar letras (com acentos), números e símbolos. Evite espaços.
            </div>
          </div>
<label class="check">
            <input type="checkbox" name="lgpd" value="1" required>
            <span>Concordo com o uso dos meus dados para contato e operação do marketplace (LGPD).</span>
          </label>

          <button class="btn btn-primary w-100" type="submit" data-pw-submit disabled>Criar conta</button>
        </form>

        <div class="auth-foot">
          <span class="muted">Ao criar a conta e marcar a opção LGPD, você concorda em usar seus dados apenas para operação e contato sobre anúncios (LGPD).</span>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
  // Se veio com tab=cadastro, dá foco/scroll suave para o bloco.
  (function(){
    var tab = <?= json_encode($tab) ?>;
    if(tab === 'cadastro'){
      var el = document.getElementById('cadastro');
      if(el){
        setTimeout(function(){
          try { el.scrollIntoView({behavior:'smooth', block:'start'}); } catch(e) {}
        }, 100);
      }
    }
  })();
</script>
