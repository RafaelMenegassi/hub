(function(){
  document.documentElement.classList.add("js");
  // Responsive navbar (premium)
  const btn = document.querySelector('.nav-toggle');
  const nav = document.getElementById('site-nav');
  const overlay = document.getElementById('navOverlay');
  const closeNav = () => {
    if (!nav || !btn) return;
    nav.classList.remove('open');
    btn.classList.remove('is-open');
    btn.setAttribute('aria-expanded', 'false');
    if (overlay) overlay.classList.remove('show');
    document.documentElement.classList.remove('nav-open');
  };
  if (btn && nav) {
    btn.addEventListener('click', function(ev){
      ev.preventDefault();
      const open = nav.classList.toggle('open');
      btn.classList.toggle('is-open', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (overlay) overlay.classList.toggle('show', open);
      document.documentElement.classList.toggle('nav-open', open);
    });

    // Fecha ao clicar fora
    if (overlay) overlay.addEventListener('click', closeNav);

    // Botão X no drawer
    const closeBtn = nav.querySelector('.nav-close');
    if (closeBtn) closeBtn.addEventListener('click', function(ev){
      ev.preventDefault();
      closeNav();
    });

    // Fecha ao clicar em links
    nav.querySelectorAll('a').forEach(a => a.addEventListener('click', closeNav));

    // Fecha com ESC
    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape') closeNav();
    });
  }

  // ===== User dropdown (header) =====
  const userMenu = document.querySelector('[data-user-menu]');
  if (userMenu) {
    const b = userMenu.querySelector('.user-btn');
    const close = () => {
      userMenu.classList.remove('open');
      if (b) b.setAttribute('aria-expanded', 'false');
    };
    const open = () => {
      userMenu.classList.add('open');
      if (b) b.setAttribute('aria-expanded', 'true');
    };
    if (b) {
      b.addEventListener('click', function(ev){
        ev.preventDefault();
        ev.stopPropagation();
        const isOpen = userMenu.classList.contains('open');
        if (isOpen) close(); else open();
      });
    }

    // Fecha ao clicar fora
    document.addEventListener('click', function(ev){
      if (!userMenu.classList.contains('open')) return;
      const t = ev.target;
      if (t && (userMenu === t || userMenu.contains(t))) return;
      close();
    });

    // Fecha com ESC
    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape') close();
    });

    // Fecha ao clicar em um item do dropdown (mas não ao clicar no botão principal)
    userMenu.querySelectorAll('.user-dropdown a, .user-dropdown button').forEach((el) => {
      el.addEventListener('click', function(){
        // dá tempo do submit navegar
        close();
      });
    });
  }

  // Trocar foto no editar: clique na imagem para substituir
  document.querySelectorAll('[data-replace-card]').forEach((card) => {
    const form = card.querySelector('form[data-replace-form]');
    const input = card.querySelector('input[type="file"][data-replace-input]');
    const trigger = card.querySelector('[data-replace-trigger]');
    const img = card.querySelector('img');
    if (!form || !input) return;

    const openPicker = (ev) => {
      if (ev) ev.preventDefault();
      input.click();
    };

    if (trigger) trigger.addEventListener('click', openPicker);
    if (img) img.addEventListener('click', openPicker);

    const setBusy = (busy) => {
      card.classList.toggle('busy', !!busy);
      if (trigger) trigger.disabled = !!busy;
      if (img) img.style.opacity = busy ? '0.6' : '';
    };

    const uploadAjax = async () => {
      if (!input.files || input.files.length === 0) return;
      setBusy(true);
      try {
        const fd = new FormData(form);
        // garante o arquivo atual
        fd.set('photo', input.files[0]);
        const res = await fetch(form.getAttribute('action') || form.action, {
          method: 'POST',
          body: fd,
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          },
          credentials: 'same-origin'
        });

        const data = await res.json().catch(() => null);
        if (!res.ok || !data || !data.ok) {
          throw new Error((data && data.error) ? data.error : 'Falha ao substituir a foto');
        }

        // Atualiza a imagem (cache-bust)
        if (img && data.path) {
          const bust = (data.path.indexOf('?') >= 0) ? '&' : '?';
          img.setAttribute('src', data.path + bust + 'v=' + Date.now());
        }
      } catch (e) {
        // fallback: se algo bloquear o AJAX (host/csp), cai no submit tradicional
        try { form.submit(); } catch(_) {}
      } finally {
        setBusy(false);
        // limpa input para permitir selecionar o mesmo arquivo novamente
        input.value = '';
      }
    };

    input.addEventListener('change', uploadAjax);
  });

  // Hero background slider
  const hero = document.getElementById('hero');
  if (hero) {
    let bgs = [];
    let ads = [];
    try { bgs = JSON.parse(hero.getAttribute('data-hero-bgs') || '[]') || []; } catch(e) { bgs = []; }
    try { ads = JSON.parse(hero.getAttribute('data-hero-ads') || '[]') || []; } catch(e) { ads = []; }

    const bgEl = hero.querySelector('.hero-bg');
    const dots = Array.from(document.querySelectorAll('.hero-dot'));
    let i = 0;
    const apply = (idx) => {
      if (!bgs.length) return;
      i = (idx + bgs.length) % bgs.length;
      if (bgEl) {
        // transição suave (fade) entre fundos
        bgEl.classList.add('fading');
        setTimeout(() => {
          bgEl.style.backgroundImage = 'url("' + bgs[i] + '")';
          // força reflow mínimo para o CSS aplicar a transição
          void bgEl.offsetHeight;
          bgEl.classList.remove('fading');
        }, 160);
      }
      dots.forEach((d, di) => d.classList.toggle('active', di === i));

      // Atualiza o anúncio (publicidade) sincronizado
      const ad = (ads && ads[i]) ? ads[i] : null;
      if (ad) {
        const a = document.getElementById('heroAd');
        if (a && ad.href) a.setAttribute('href', ad.href);
        const badge = document.getElementById('heroAdBadge');
        const img = document.getElementById('heroAdImg');
        const t = document.getElementById('heroAdTitle');
        const tx = document.getElementById('heroAdText');
        const cta = document.getElementById('heroAdCta');
        if (badge) badge.textContent = ad.label || 'Publicidade';
        if (img && ad.img) img.setAttribute('src', ad.img);
        if (t) t.textContent = ad.title || '';
        if (tx) tx.textContent = ad.text || '';
        if (cta) cta.textContent = ad.cta || 'Saiba mais';
      }
    };
    // click dots
    dots.forEach(d => d.addEventListener('click', () => apply(parseInt(d.getAttribute('data-hero-dot')||'0',10)||0)));
    // auto rotate (discreto)
    apply(0);
    let timer = setInterval(() => apply(i+1), 6500);
    // pause on hover (desktop)
    hero.addEventListener('mouseenter', () => { clearInterval(timer); });
    hero.addEventListener('mouseleave', () => { timer = setInterval(() => apply(i+1), 6500); });
  }
})();


// Password policy realtime (Cadastro)
(function(){
  // Importante: a página /login tem 2 campos "password" (login e cadastro).
  // Para não pegar o campo errado (e quebrar o checklist / bloquear o submit),
  // sempre resolve os inputs dentro do FORM do cadastro.
  const box = document.querySelector('#cadastro [data-pw-box]') || document.querySelector('[data-pw-box]');
  if(!box) return;
  const form = box.closest('form') || document;
  const main = form.querySelector('input[data-pw="main"], input[name="password"]');
  const conf = form.querySelector('input[data-pw="confirm"], input[name="password2"]');
  const submit = form.querySelector('[data-pw-submit]') || document.querySelector('[data-pw-submit]');
  const bar = box.querySelector('[data-pw-bar]');
  const rules = box.querySelector('[data-pw-rules]');
  if(!main || !conf || !rules) return;

  // Política "padrão" (mais permissiva):
  // - 8 a 15 caracteres
  // - sem espaços
  // - pelo menos 1 maiúscula e 1 minúscula
  // - pelo menos 1 número
  // - pode conter símbolos, acentos e outros caracteres comuns
  const RE_UPPER = /[\p{Lu}]/u;
  const RE_LOWER = /[\p{Ll}]/u;
  const RE_DIGIT = /[0-9]/;
  const RE_SPACE = /\s/;
  const RE_CONTROL = /[\p{Cc}]/u;

  function setRule(key, ok){
    const li = rules.querySelector('li[data-rule="'+key+'"]');
    if(!li) return;
    li.classList.toggle('ok', !!ok);
    li.classList.toggle('bad', !ok);
  }

  function compute(){
    const pw = main.value || '';
    const c  = conf.value || '';

    // Conta por codepoints (não quebra com caracteres acentuados)
    const len = Array.from(pw).length;
    const lenOk = len >= 8 && len <= 15;
    const noSpace = pw !== '' ? !RE_SPACE.test(pw) : false;
    const noControl = pw !== '' ? !RE_CONTROL.test(pw) : false;
    const hasDigit = pw !== '' ? RE_DIGIT.test(pw) : false;
    const hasUpper = pw !== '' ? RE_UPPER.test(pw) : false;
    const hasLower = pw !== '' ? RE_LOWER.test(pw) : false;
    const match = pw !== '' && c !== '' && pw === c;

    setRule('len', lenOk);
    setRule('nospace', noSpace);
    setRule('digit', hasDigit);
    setRule('case', hasUpper && hasLower);
    setRule('match', match);

    const checks = [lenOk, (hasUpper && hasLower), hasDigit, noSpace, noControl, match];
    const okCount = checks.filter(Boolean).length;
    const pct = Math.round((okCount / checks.length) * 100);
    if(bar) bar.style.width = pct + '%';

    // HTML5 validation message
    let msg = '';
    if(!lenOk) msg = 'A senha deve ter entre 8 e 15 caracteres.';
    else if(!noSpace) msg = 'A senha não pode conter espaços.';
    else if(!(hasUpper && hasLower)) msg = 'Use pelo menos uma letra maiúscula e uma minúscula.';
    else if(!hasDigit) msg = 'Inclua pelo menos um numeral (0-9).';
    else if(!noControl) msg = 'A senha contém caracteres de controle/invisíveis. Remova e tente novamente.';
    else if(!match) msg = 'As senhas não conferem.';
    main.setCustomValidity(msg && (pw !== '') ? msg : '');
    conf.setCustomValidity((pw !== '' && c !== '' && !match) ? 'As senhas não conferem.' : '');

    // Libera submit somente se tudo OK + LGPD marcado
    const lgpd = form.querySelector('input[name="lgpd"]') || document.querySelector('input[name="lgpd"]');
    const lgpdOk = lgpd ? lgpd.checked : true;
    const allOk = checks.every(Boolean) && lgpdOk;
    if(submit) submit.disabled = !allOk;
  }

  main.addEventListener('input', compute);
  conf.addEventListener('input', compute);
  const lgpd = form.querySelector('input[name="lgpd"]');
  if(lgpd) lgpd.addEventListener('change', compute);
  compute();
})();

// Mostrar/ocultar senha (Cadastro)
(function(){
  const toggles = document.querySelectorAll('#cadastro [data-pw-toggle]');
  if (!toggles || toggles.length === 0) return;

  // Observação: o botão agora é um "olhinho" (ícone). Não podemos usar textContent,
  // senão removemos o <span class="pw-eye"> do DOM.
  toggles.forEach((btn) => {
    const sel = (btn.getAttribute('data-pw-toggle') || '').trim();
    let input = null;

    // 1) Preferência: selector informado no atributo
    if (sel) {
      try {
        input = document.querySelector(sel);
      } catch(e) {
        input = null;
      }
    }
    // 2) Fallback: encontra o input dentro do mesmo wrapper
    if (!input) {
      const wrap = btn.closest('.pw-input') || btn.parentElement;
      if (wrap) input = wrap.querySelector('input');
    }
    if (!input) return;

    const setState = () => {
      const isText = (input.type === 'text');
      btn.classList.toggle('is-on', isText);
      btn.setAttribute('aria-pressed', isText ? 'true' : 'false');
      btn.setAttribute('aria-label', isText ? 'Ocultar senha' : 'Mostrar senha');
      btn.setAttribute('title', isText ? 'Ocultar senha' : 'Mostrar senha');
    };

    btn.addEventListener('click', (ev) => {
      ev.preventDefault();
      try {
        input.type = (input.type === 'text') ? 'password' : 'text';
      } catch(e) {
        // fallback mais conservador
        input.setAttribute('type', (input.getAttribute('type') === 'text') ? 'password' : 'text');
      }
      setState();
      try { input.focus(); } catch(e) {}
    });

    setState();
  });
})();
