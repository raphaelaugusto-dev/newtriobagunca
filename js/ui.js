/* UI Trio Bagunça: pop-ups modernos, validação de formulários e lightbox. Sem dependências. */
(function (w, d) {
  'use strict';
  var ICONS = {
    ok:   '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="11" fill="currentColor" opacity=".15"/><path d="M7 12.5l3.2 3.2L17 9" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    erro: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="11" fill="currentColor" opacity=".15"/><path d="M8 8l8 8M16 8l-8 8" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>',
    aviso:'<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="11" fill="currentColor" opacity=".15"/><path d="M12 7v6.5M12 16.8v.2" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg>',
    pergunta:'<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="11" fill="currentColor" opacity=".15"/><path d="M9.3 9.4a2.8 2.8 0 1 1 4 2.5c-.9.5-1.3 1-1.3 2M12 16.8v.2" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>'
  };
  var TITLES = { ok: 'Tudo certo!', erro: 'Ops!', aviso: 'Atenção', pergunta: 'Confirmar' };

  function guess(msg) {
    var m = (msg || '').toLowerCase();
    if (/(erro|problema|falha|inv[aá]lid|n[aã]o foi|negado|incorret|j[aá] cadastrad|j[aá] est[aá]|esqueceu|digite|insira|obrigat)/.test(m)) { return 'erro'; }
    if (/(sucesso|cadastrad|enviad|exclu[ií]d|alterad|atualizad|salv|pronto|inserid|aprovad|obrigado)/.test(m)) { return 'ok'; }
    return 'aviso';
  }
  function esc(s) { var p = d.createElement('div'); p.textContent = s; return p.innerHTML.replace(/\n/g, '<br>'); }

  var stack = [];
  function open(opts) {
    return new Promise(function (resolve) {
      var type = opts.type || 'aviso';
      var ov = d.createElement('div'); ov.className = 'ui-ov';
      ov.innerHTML = '<div class="ui-box ui-' + type + '" role="alertdialog" aria-modal="true">' +
        '<div class="ui-ic">' + (ICONS[type] || ICONS.aviso) + '</div>' +
        '<h3>' + esc(opts.title || TITLES[type] || '') + '</h3>' +
        '<p>' + esc(opts.msg) + '</p>' +
        '<div class="ui-btns">' + (opts.cancel ? '<button type="button" class="ui-b ui-b-sec" data-r="0">' + esc(opts.cancel) + '</button>' : '') +
        '<button type="button" class="ui-b ui-b-pri" data-r="1">' + esc(opts.ok || 'OK') + '</button></div></div>';
      var prevFocus = d.activeElement;
      function done(v) { d.removeEventListener('keydown', key, true); ov.classList.add('ui-out'); setTimeout(function () { if (ov.parentNode) { ov.parentNode.removeChild(ov); } if (!d.querySelector('.ui-ov')) { d.documentElement.classList.remove('ui-lock'); } if (prevFocus && prevFocus.focus) { try { prevFocus.focus(); } catch (e) {} } resolve(v); }, 160); }
      function key(e) { if (e.key === 'Escape') { e.preventDefault(); done(false); } else if (e.key === 'Enter' && d.activeElement && d.activeElement.tagName !== 'BUTTON') { e.preventDefault(); done(true); } }
      ov.addEventListener('click', function (e) { var b = e.target.closest ? e.target.closest('[data-r]') : null; if (b) { done(b.getAttribute('data-r') === '1'); } else if (e.target === ov && !opts.cancel) { done(true); } });
      d.addEventListener('keydown', key, true);
      (d.body || d.documentElement).appendChild(ov);
      d.documentElement.classList.add('ui-lock');
      var f = ov.querySelector('.ui-b-pri'); if (f) { f.focus(); }
    });
  }
  var UI = {
    alert: function (msg, o) { o = o || {}; return open({ msg: msg, type: o.type || guess(msg), title: o.title, ok: o.ok }); },
    confirm: function (msg, o) { o = o || {}; return open({ msg: msg, type: o.type || 'pergunta', title: o.title, ok: o.ok || 'Sim', cancel: o.cancel || 'Cancelar' }); }
  };
  var busyEl = null;
  UI.busy = function (msg) {
    if (busyEl) { return; }
    busyEl = d.createElement('div'); busyEl.className = 'ui-ov ui-busy'; busyEl.setAttribute('role', 'alert'); busyEl.setAttribute('aria-live', 'assertive');
    busyEl.innerHTML = '<div class="ui-busy-box"><div class="ui-spin"></div><b></b><small>Não feche nem atualize esta página.</small></div>';
    busyEl.querySelector('b').textContent = msg || 'Processando…'; d.body.appendChild(busyEl);
    setTimeout(function () { UI.unbusy(); }, 180000);
  };
  UI.unbusy = function () { if (busyEl && busyEl.parentNode) { busyEl.parentNode.removeChild(busyEl); } busyEl = null; };
  w.addEventListener('pageshow', function () { UI.unbusy(); });
  w.UI = UI;

  /* alert() nativo -> pop-up moderno. Como o código legado faz alert() e logo redireciona,
     a mensagem é guardada e exibida na página seguinte (ou aqui mesmo se a página não mudar). */
  var FLASH = 'ui_flash';
  function flashSet(msg) { try { sessionStorage.setItem(FLASH, JSON.stringify({ msg: String(msg), t: Date.now() })); } catch (e) {} }
  function flashShow() {
    var raw; try { raw = sessionStorage.getItem(FLASH); sessionStorage.removeItem(FLASH); } catch (e) { return; }
    if (!raw) { return; }
    try { var o = JSON.parse(raw); if (o && Date.now() - o.t < 8000) { UI.alert(o.msg); } } catch (e) {}
  }
  w.alert = function (msg) {
    flashSet(msg);
    setTimeout(function () { var raw = null; try { raw = sessionStorage.getItem(FLASH); } catch (e) {} if (raw) { try { sessionStorage.removeItem(FLASH); } catch (e) {} UI.alert(msg); } }, 350);
  };

  /* data-confirm="Mensagem" em <a> ou <form> */
  d.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[data-confirm]') : null;
    if (!a) { return; }
    e.preventDefault();
    UI.confirm(a.getAttribute('data-confirm'), { type: 'aviso', ok: a.getAttribute('data-ok') || 'Excluir' }).then(function (y) { if (y) { if (a.getAttribute('data-busy')) { UI.busy(a.getAttribute('data-busy')); } w.location.href = a.href; } });
  });
  d.addEventListener('submit', function (e) {
    var f = e.target; if (!f.getAttribute || !f.getAttribute('data-confirm') || f.__ok) { return; }
    e.preventDefault();
    UI.confirm(f.getAttribute('data-confirm'), { type: 'aviso', ok: f.getAttribute('data-ok') || 'Confirmar' }).then(function (y) { if (y) { f.__ok = true; if (f.getAttribute('data-busy')) { UI.busy(f.getAttribute('data-busy')); } f.submit(); } });
  }, true);
  d.addEventListener('click', function (e) { var a = e.target.closest ? e.target.closest('a[data-busy]:not([data-confirm])') : null; if (a && !e.defaultPrevented && !e.ctrlKey && !e.metaKey && a.target !== '_blank') { UI.busy(a.getAttribute('data-busy')); } });
  d.addEventListener('submit', function (e) { var f = e.target; if (f.getAttribute && f.getAttribute('data-busy') && !f.getAttribute('data-confirm') && !e.defaultPrevented) { UI.busy(f.getAttribute('data-busy')); } });

  /* ---------- Validação de campos obrigatórios ---------- */
  var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  function clearErr(el) {
    el.classList.remove('campo-erro'); el.removeAttribute('aria-invalid');
    var m = el.__msg; if (m && m.parentNode) { m.parentNode.removeChild(m); } el.__msg = null;
    var w2 = el.closest ? el.closest('.campo-erro-wrap') : null; if (w2) { w2.classList.remove('campo-erro-wrap'); }
  }
  function showErr(el, text) {
    clearErr(el);
    el.classList.add('campo-erro'); el.setAttribute('aria-invalid', 'true');
    var m = d.createElement('span'); m.className = 'msg-obrigatorio'; m.setAttribute('role', 'alert');
    m.innerHTML = '<i aria-hidden="true">!</i> ' + esc(text);
    var anchor = el;
    if (el.type === 'radio') { var g = el.closest('.grupo-radio') || el.parentNode; anchor = g.lastElementChild || el; }
    if (el.type === 'file') { anchor = el.parentNode.lastElementChild || el; }
    anchor.parentNode.insertBefore(m, anchor.nextSibling);
    el.__msg = m;
    var clear = function () { clearErr(el); el.removeEventListener('input', clear); el.removeEventListener('change', clear); };
    el.addEventListener('input', clear); el.addEventListener('change', clear);
  }
  function check(el) {
    if (el.disabled || /^(hidden|submit|button|reset|image)$/.test(el.type)) { return null; }
    var v = (el.value || '').trim(), req = el.hasAttribute('required');
    if (el.type === 'checkbox') { return (req && !el.checked) ? 'Marque esta opção para continuar' : null; }
    if (el.type === 'radio') {
      if (!req) { return null; }
      var grp = el.form ? el.form.querySelectorAll('input[type=radio][name="' + el.name + '"]') : [el];
      for (var i = 0; i < grp.length; i++) { if (grp[i].checked) { return null; } }
      return el === grp[0] ? 'Escolha uma opção' : null;
    }
    if (el.type === 'file') { return (req && !(el.files && el.files.length)) ? 'Selecione um arquivo' : null; }
    if (el.tagName === 'SELECT') { var o = el.options[el.selectedIndex]; return (req && (!o || o.disabled || v === '')) ? 'Selecione uma opção' : null; }
    if (req && v === '') { return 'Campo obrigatório'; }
    if (v === '') { return null; }
    var min = parseInt(el.getAttribute('minlength'), 10);
    if (min && v.length < min) { return 'Mínimo de ' + min + ' caracteres (faltam ' + (min - v.length) + ')'; }
    if (el.type === 'email' && !EMAIL.test(v)) { return 'Digite um e-mail válido'; }
    var ig = el.getAttribute('data-igual');
    if (ig && el.form) { var o = el.form.querySelector('[name="' + ig + '"]'); if (o && o.value !== el.value) { return el.getAttribute('data-igual-msg') || 'As senhas não são iguais'; } }
    var pat = el.getAttribute('pattern'); if (pat) { try { if (!new RegExp('^(?:' + pat + ')$').test(v)) { return el.getAttribute('title') || 'Formato inválido'; } } catch (e) {} }
    return null;
  }
  d.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f || f.tagName !== 'FORM' || f.hasAttribute('data-novalidate') || (e.submitter && e.submitter.hasAttribute('formnovalidate'))) { return; }
    var first = null, els = f.querySelectorAll('input,select,textarea');
    for (var i = 0; i < els.length; i++) {
      var msg = check(els[i]);
      if (msg) { showErr(els[i], msg); if (!first) { first = els[i]; } }
    }
    if (first) {
      e.preventDefault(); e.stopImmediatePropagation();
      try { first.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (x) {}
      setTimeout(function () { try { first.focus({ preventScroll: true }); } catch (x) {} }, 250);
    }
  }, true);
  /* Confirmação (data-igual): valida ao sair do campo, como os obrigatórios; se a senha original mudar depois, revalida. */
  d.addEventListener('focusout', function (e) {
    var el = e.target; if (!el || !el.getAttribute || !el.getAttribute('data-igual') || el.value === '') { return; }
    var msg = check(el); if (msg) { showErr(el, msg); } else { clearErr(el); }
  }, true);
  d.addEventListener('input', function (e) {
    var el = e.target; if (!el || !el.name || !el.form) { return; }
    var dep = el.form.querySelectorAll('[data-igual="' + el.name + '"]');
    for (var i = 0; i < dep.length; i++) { if (dep[i].value !== '' && dep[i].__msg) { var m = check(dep[i]); if (!m) { clearErr(dep[i]); } } }
  }, true);
  /* ---------- Menu do site no celular: submenus abrem ao tocar (sanfona) ---------- */
  (function () {
    var mq = window.matchMedia ? window.matchMedia('(max-width:1070px)') : { matches: false };
    function marca() { [].forEach.call(d.querySelectorAll('.menu>ul>li'), function (li) { var s = li.querySelector(':scope > ul'); if (s) { li.classList.add('tem-sub'); } }); }
    if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', marca); } else { marca(); }
    d.addEventListener('click', function (e) {
      if (!mq.matches) { return; }
      var a = e.target.closest ? e.target.closest('.menu>ul>li>a') : null; if (!a) { return; }
      var li = a.parentNode; if (!li.querySelector(':scope > ul')) { return; }
      e.preventDefault();
      var abre = !li.classList.contains('aberto');
      [].forEach.call(d.querySelectorAll('.menu>ul>li.aberto'), function (x) { x.classList.remove('aberto'); });
      if (abre) { li.classList.add('aberto'); }
    });
  })();
  function noNative() { var fs = d.forms; for (var i = 0; i < fs.length; i++) { fs[i].noValidate = true; } }

  /* ---------- Lightbox próprio: respeita a proporção e a tela ---------- */
  var lb = null, items = [], idx = 0;
  function lbBuild() {
    lb = d.createElement('div'); lb.className = 'lb'; lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true');
    lb.innerHTML = '<button class="lb-x" type="button" aria-label="Fechar">&times;</button>' +
      '<button class="lb-p" type="button" aria-label="Anterior">&#10094;</button>' +
      '<figure class="lb-f"><div class="lb-st"><img class="lb-i" alt=""><span class="lb-ld"></span></div><figcaption class="lb-c"></figcaption></figure>' +
      '<button class="lb-n" type="button" aria-label="Próxima">&#10095;</button>';
    d.body.appendChild(lb);
    lb.addEventListener('click', function (e) {
      var c = e.target.className || '';
      if (/lb-x/.test(c) || e.target === lb || /lb-st|lb-f$/.test(c)) { lbClose(); }
      else if (/lb-p/.test(c)) { lbGo(-1); } else if (/lb-n/.test(c)) { lbGo(1); }
    });
    var sx = null;
    lb.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) { if (sx === null) { return; } var dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 50) { lbGo(dx < 0 ? 1 : -1); } sx = null; });
  }
  function lbShow() {
    var it = items[idx], img = lb.querySelector('.lb-i'), ld = lb.querySelector('.lb-ld');
    lb.classList.add('lb-loading'); img.style.opacity = 0;
    var t = new Image();
    t.onload = function () { if (items[idx] !== it) { return; } img.src = t.src; img.alt = it.title; img.style.opacity = 1; lb.classList.remove('lb-loading'); };
    t.onerror = function () { lb.classList.remove('lb-loading'); };
    t.src = it.href;
    lb.querySelector('.lb-c').textContent = (it.title ? it.title + ' — ' : '') + (idx + 1) + ' / ' + items.length;
    lb.classList.toggle('lb-single', items.length < 2);
    var nx = items[(idx + 1) % items.length]; if (nx) { (new Image()).src = nx.href; }
  }
  function lbGo(s) { idx = (idx + s + items.length) % items.length; lbShow(); }
  function lbClose() { if (!lb) { return; } lb.classList.remove('lb-on'); d.documentElement.classList.remove('ui-lock'); d.removeEventListener('keydown', lbKey, true); }
  function lbKey(e) { if (e.key === 'Escape') { lbClose(); } else if (e.key === 'ArrowLeft') { lbGo(-1); } else if (e.key === 'ArrowRight') { lbGo(1); } }
  d.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[data-lightbox]') : null;
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey) { return; }
    e.preventDefault();
    var g = a.getAttribute('data-lightbox'), all = d.querySelectorAll('a[data-lightbox="' + g + '"]');
    items = []; for (var i = 0; i < all.length; i++) { items.push({ href: all[i].href, title: all[i].getAttribute('title') || '' }); if (all[i] === a) { idx = i; } }
    if (!lb) { lbBuild(); }
    lb.classList.add('lb-on'); d.documentElement.classList.add('ui-lock'); d.addEventListener('keydown', lbKey, true);
    lbShow();
  });

  if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', function () { noNative(); flashShow(); }); } else { noNative(); flashShow(); }

  /* ---- Indicador "enviando…" em todo formulário válido (site e painel) ---- */
  d.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f || f.tagName !== 'FORM') { return; }
    setTimeout(function () {
      if (e.defaultPrevented || f.__enviando) { return; }
      var b = e.submitter || f.querySelector('[type=submit]'); if (!b) { return; }
      var t = f.getAttribute('data-loading') || b.getAttribute('data-loading'), rot = (b.value || b.textContent || '').trim();
      if (!t) { t = /cadastr/i.test(rot) ? 'Cadastrando…' : /entrar/i.test(rot) ? 'Entrando…' : /salvar|alterar|atualizar/i.test(rot) ? 'Salvando…' : /enviar|recuperar/i.test(rot) ? 'Enviando…' : 'Aguarde…'; }
      f.__enviando = true;
      [].forEach.call(f.querySelectorAll('[type=submit]'), function (x) {
        x.setAttribute('data-orig', x.tagName === 'INPUT' ? x.value : x.innerHTML);
        if (x.tagName === 'INPUT') { x.value = t; } else { x.textContent = t; }
        x.classList.add('is-loading'); x.setAttribute('aria-busy', 'true');
        x.style.setProperty('background', 'var(--ui-spin) no-repeat 16px center / 20px 20px, #cfe69a', 'important'); x.style.setProperty('border-bottom-color', '#a9c76a', 'important');
        setTimeout(function () { x.disabled = true; }, 0);
      });
    }, 0);
  });
  window.addEventListener('pageshow', function (ev) {
    if (!ev.persisted) { return; }
    [].forEach.call(d.querySelectorAll('.is-loading'), function (x) {
      var o = x.getAttribute('data-orig'); if (x.tagName === 'INPUT') { x.value = o; } else { x.innerHTML = o; }
      x.classList.remove('is-loading'); x.disabled = false; x.style.removeProperty('background'); x.style.removeProperty('border-bottom-color'); x.removeAttribute('aria-busy'); if (x.form) { x.form.__enviando = false; }
    });
  });

  /* ---- Olhinho nas senhas + máscara de CPF (site e painel) ---- */
  var EYE = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  var EYE_OFF = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.9 10.9 0 0 1 12 19C5 19 1 12 1 12a19.8 19.8 0 0 1 5.06-5.94M9.9 4.24A10.4 10.4 0 0 1 12 4c7 0 11 8 11 8a19.9 19.9 0 0 1-3.17 4.19M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="M1 1l22 22"/></svg>';
  function eyeBtn(input, wrap, rotMostrar, rotOcultar, onToggle) {
    var b = d.createElement('button'); b.type = 'button'; b.className = 'pw-eye'; b.innerHTML = EYE; b.title = rotMostrar; b.setAttribute('aria-label', rotMostrar); b.setAttribute('aria-pressed', 'false');
    b.addEventListener('click', function (e) {
      e.preventDefault(); var on = b.getAttribute('aria-pressed') !== 'true';
      b.setAttribute('aria-pressed', on ? 'true' : 'false'); b.innerHTML = on ? EYE_OFF : EYE; b.title = on ? rotOcultar : rotMostrar; b.setAttribute('aria-label', b.title);
      onToggle(on);
    });
    wrap.appendChild(b);
    var h = input.offsetHeight; if (h) { b.style.height = h + 'px'; }
    return b;
  }
  function wrapInput(input) { var w = d.createElement('span'); w.className = 'pw-wrap'; input.parentNode.insertBefore(w, input); w.appendChild(input); input.classList.add('tem-olho'); return w; }
  function enhancePassword(input) {
    if (input.__olho) { return; } input.__olho = true;
    var w = wrapInput(input);
    eyeBtn(input, w, 'Mostrar senha', 'Ocultar senha', function (on) { input.type = on ? 'text' : 'password'; });
  }
  /* CPF: o campo visível mostra 023.***.***-52; o valor real vai num campo oculto com o mesmo name. */
  function cpfDigits(v) { return String(v || '').replace(/\D/g, '').slice(0, 11); }
  function cpfFmt(n) { var r = n; if (n.length > 9) { r = n.slice(0, 3) + '.' + n.slice(3, 6) + '.' + n.slice(6, 9) + '-' + n.slice(9); } else if (n.length > 6) { r = n.slice(0, 3) + '.' + n.slice(3, 6) + '.' + n.slice(6); } else if (n.length > 3) { r = n.slice(0, 3) + '.' + n.slice(3); } return r; }
  function cpfMask(n) { return n.length === 11 ? n.slice(0, 3) + '.***.***-' + n.slice(9) : cpfFmt(n); }
  function enhanceCpf(input) {
    if (input.__cpf || input.type === 'hidden') { return; } input.__cpf = true;
    var real = cpfDigits(input.value), mostrar = false, editavel = !(input.disabled || input.readOnly);
    var hid = d.createElement('input'); hid.type = 'hidden'; hid.name = input.name; hid.value = cpfFmt(real);
    input.removeAttribute('name'); input.setAttribute('data-cpf', '1'); input.maxLength = 14; input.autocomplete = 'off';
    function render() { input.value = (mostrar || (editavel && d.activeElement === input)) ? cpfFmt(real) : cpfMask(real); }
    var w = wrapInput(input); w.appendChild(hid);
    eyeBtn(input, w, 'Mostrar CPF', 'Ocultar CPF', function (on) { mostrar = on; render(); });
    if (editavel) {
      input.addEventListener('input', function () { real = cpfDigits(input.value); hid.value = cpfFmt(real); input.value = cpfFmt(real); });
      input.addEventListener('focus', render); input.addEventListener('blur', render);
    }
    render();
  }
  function enhanceAll(root) {
    [].forEach.call((root || d).querySelectorAll('input[type=password]'), enhancePassword);
    [].forEach.call((root || d).querySelectorAll('input.cpf'), enhanceCpf);
  }
  w.UI = w.UI || {}; UI.enhance = enhanceAll;
  if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', function () { enhanceAll(); }); } else { enhanceAll(); }

  /* ---- Cadastro: vários filhos (botão "Adicionar outro filho") ---- */
  function initFilhos() {
    var box = d.getElementById('filhos'), add = d.getElementById('addFilho'), tpl = d.getElementById('tplFilho'); if (!box || !add || !tpl) { return; }
    function blocos() { return box.querySelectorAll('.filho'); }
    function renum() { [].forEach.call(blocos(), function (b, i) { b.querySelector('.filho-tit span').textContent = 'Filho ' + (i + 1); }); add.disabled = blocos().length >= (+box.getAttribute('data-max') || 20); }
    function mascara(b) { if (w.jQuery && jQuery.fn.mask) { jQuery(b).find('.data').mask('99/99/9999'); } }
    function vazio(b) { return ![].some.call(b.querySelectorAll('input,select'), function (el) { return el.type === 'checkbox' ? el.checked : el.value.trim() !== ''; }); }
    function limpa(b) { [].forEach.call(b.querySelectorAll('input,select'), function (el) { if (el.type === 'checkbox') { el.checked = false; } else { el.value = ''; } }); var t = b.querySelector('.restr-tipo'); if (t) { t.hidden = true; } [].forEach.call(b.querySelectorAll('.msg-obrigatorio'), function (m) { m.parentNode.removeChild(m); }); [].forEach.call(b.querySelectorAll('.campo-erro'), function (m) { m.classList.remove('campo-erro'); }); }
    add.addEventListener('click', function () {
      var i = +box.getAttribute('data-prox') || blocos().length; box.setAttribute('data-prox', i + 1);
      var tmp = d.createElement('div'); tmp.innerHTML = tpl.innerHTML.replace(/__i__/g, i); var b = tmp.firstElementChild;
      box.appendChild(b); mascara(b); renum(); var f = b.querySelector('input'); if (f) { f.focus(); }
    });
    box.addEventListener('click', function (e) {
      var rm = e.target.closest('.filho-rm'); if (!rm) { return; }
      var b = rm.closest('.filho');
      function tira() { if (blocos().length === 1) { limpa(b); } else { box.removeChild(b); renum(); } }
      if (vazio(b)) { tira(); } else { UI.confirm('Remover os dados deste filho?', { type: 'aviso', ok: 'Remover' }).then(function (y) { if (y) { tira(); } }); }
    });
    box.addEventListener('change', function (e) {
      if (e.target.classList.contains('chk-restr')) { var t = e.target.closest('.filho').querySelector('.restr-tipo'); t.hidden = !e.target.checked; if (e.target.checked) { t.querySelector('input').focus(); } }
    });
    renum();
  }
  if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', initFilhos); } else { initFilhos(); }

  /* ---- Outro familiar: se o nome (ou qualquer campo) for preenchido, os demais ficam obrigatórios ---- */
  function initFam() {
    var cs = [].slice.call(d.querySelectorAll('[data-fam]')); if (!cs.length) { return; }
    function sync() { var any = cs.some(function (c) { return c.value.trim() !== ''; }); cs.forEach(function (c) { if (any) { c.setAttribute('required', 'required'); } else { c.removeAttribute('required'); } }); }
    cs.forEach(function (c) { c.addEventListener('input', sync); c.addEventListener('change', sync); }); sync();
  }
  if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', initFam); } else { initFam(); }
})(window, document);
