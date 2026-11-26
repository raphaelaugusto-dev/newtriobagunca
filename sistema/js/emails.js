/* Módulo Enviar e-mail: destinatários, editor, anexos e envio em lotes. */
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var sel = {}, anexos = [], todos = false, timer = null;
  var MAXF = 8 * 1048576, MAXT = 15 * 1048576, EXT = ['pdf','doc','docx','xls','xlsx','ppt','pptx','txt','jpg','jpeg','png','gif','webp','zip'];
  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function api(fd) { fd.append('csrf', window.EM.csrf); return fetch('emails_api.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) {
    return r.text().then(function (t) {
      var j; try { j = JSON.parse(t); } catch (x) {
        var e = new Error('Não foi possível concluir o envio. O servidor não respondeu como esperado (pode ser tempo esgotado, limite de tamanho dos anexos ou instabilidade). Tente novamente; se continuar, avise o suporte.');
        e.detalhe = 'HTTP ' + r.status + ' ' + r.statusText + '\n' + t.replace(/<style[\s\S]*?<\/style>/gi, '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 500);
        throw e;
      }
      if (j && j.ok === false && j.detalhe) { j._detalhe = j.detalhe; }
      return j;
    });
  }, function () { var e = new Error('Sem conexão com o servidor. Verifique a internet e tente novamente.'); e.detalhe = 'Falha de rede (fetch).'; throw e; }); }
  function post(o) { var fd = new FormData(); for (var k in o) { fd.append(k, o[k]); } return api(fd); }
  var emailOk = function (e) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e); };

  /* ---- destinatários ---- */
  function desenhaChips() {
    var ks = Object.keys(sel), box = $('chips');
    box.innerHTML = ks.map(function (k) { return '<span class="chip" title="' + esc(k) + '">' + esc(sel[k] || k) + (sel[k] ? ' <small>' + esc(k) + '</small>' : '') + '<button type="button" data-rm="' + esc(k) + '" aria-label="Remover">&times;</button></span>'; }).join('');
    $('contador').textContent = ks.length ? ks.length + ' destinatário(s) escolhido(s)' : 'Nenhum destinatário escolhido';
    $('limpar').hidden = !ks.length;
  }
  $('chips').addEventListener('click', function (e) { var b = e.target.closest('[data-rm]'); if (b) { delete sel[b.getAttribute('data-rm')]; desenhaChips(); marcaResultados(); } });
  $('limpar').addEventListener('click', function () { sel = {}; desenhaChips(); marcaResultados(); });
  var lista = [];
  function motivoTxt(m) { return m ? ' Motivo informado: “' + m + '”.' : ''; }
  function avisoOptout(nome, motivo) {
    UI.alert((nome || 'Este cliente') + ' pediu para não receber mais e-mails do Trio Bagunça.' + motivoTxt(motivo) + ' Por isso ele não foi adicionado à lista de destinatários.', { type: 'aviso', title: 'Cliente não quer receber e-mails' });
    $('busca').value = ''; $('resultados').hidden = true;
  }
  function marcaResultados() { [].forEach.call($('resultados').querySelectorAll('[data-e]'), function (li) { li.classList.toggle('on', sel.hasOwnProperty(li.getAttribute('data-e').toLowerCase())); }); }
  function mostra(itens) {
    lista = itens; var r = $('resultados'); r.hidden = false;
    if (!itens.length) { r.innerHTML = '<div class="vazio">Nenhum cliente encontrado.</div>'; return; }
    r.innerHTML = '<div class="todos-res"><button type="button" data-addall>+ Adicionar todos os ' + itens.filter(function (i) { return !i.optout; }).length + ' resultados</button></div>' + itens.map(function (i) { return '<div class="it' + (i.optout ? ' optout' : '') + '" data-e="' + esc(i.email) + '" data-n="' + esc(i.nome) + '"' + (i.optout ? ' data-o="1" data-m="' + esc(i.motivo || '') + '"' : '') + '><i class="fa ' + (i.optout ? 'fa-ban' : 'fa-check-circle') + '"></i><span><b>' + esc(i.nome) + '</b><small>' + esc(i.email) + (i.optout ? ' · não quer receber e-mails' : '') + '</small></span></div>'; }).join('');
    marcaResultados();
  }
  function buscar() { post({ acao: 'buscar', q: $('busca').value.trim() }).then(function (j) { if (j.ok) { mostra(j.itens); } }); }
  $('busca').addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(buscar, 250); });
  $('busca').addEventListener('focus', buscar);
  $('busca').addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') { return; } e.preventDefault();
    var v = this.value.trim(); if (emailOk(v)) { var campo = this; post({ acao: 'checar', email: v }).then(function (j) { if (j.ok && j.optout) { avisoOptout(j.nome, j.motivo); return; } sel[v.toLowerCase()] = ''; campo.value = ''; desenhaChips(); $('resultados').hidden = true; }); } else { UI.alert('Digite um e-mail válido e completo, ou escolha um cliente da lista.', { type: 'aviso' }); }
  });
  $('resultados').addEventListener('click', function (e) {
    if (e.target.closest('[data-addall]')) { var bloq = lista.filter(function (i) { return i.optout; }); lista.forEach(function (i) { if (!i.optout) { sel[i.email.toLowerCase()] = i.nome; } }); desenhaChips(); marcaResultados(); if (bloq.length) { UI.alert(bloq.length + ' cliente(s) da busca pediram para não receber mais e-mails e não foram adicionados: ' + bloq.map(function (b) { return b.nome; }).join(', ') + '.', { type: 'aviso', title: 'Clientes que não querem e-mails' }); } return; }
    var it = e.target.closest('.it'); if (!it) { return; }
    if (it.getAttribute('data-o')) { avisoOptout(it.getAttribute('data-n'), it.getAttribute('data-m')); return; }
    var k = it.getAttribute('data-e').toLowerCase(); if (sel.hasOwnProperty(k)) { delete sel[k]; } else { sel[k] = it.getAttribute('data-n'); }
    desenhaChips(); marcaResultados();
  });
  document.addEventListener('click', function (e) { if (!e.target.closest('#boxBusca')) { $('resultados').hidden = true; } });
  $('chkTodos').addEventListener('change', function () {
    todos = this.checked; $('boxBusca').classList.toggle('off', todos); $('busca').disabled = todos; $('avisoTodos').hidden = !todos; if (todos) { $('resultados').hidden = true; }
  });

  /* ---- editor ---- */
  var ed = $('editor');
  function cmd(c, v) { ed.focus(); document.execCommand(c, false, v || null); }
  $('edBar').addEventListener('mousedown', function (e) { if (e.target.closest('button')) { e.preventDefault(); } });
  $('edBar').addEventListener('click', function (e) { var b = e.target.closest('[data-c]'); if (b) { cmd(b.getAttribute('data-c')); } });
  $('corTxt').addEventListener('input', function () { cmd('foreColor', this.value); });
  $('btnLink').addEventListener('click', function () {
    var u = prompt('Endereço do link (ex.: https://www.triobagunca.com.br):', 'https://'); if (u && /^(https?:\/\/|mailto:)/i.test(u)) { cmd('createLink', u); } else if (u) { UI.alert('O link deve começar com http:// ou https://', { type: 'aviso' }); }
  });
  $('btnNome').addEventListener('click', function () { cmd('insertText', '{nome}'); });
  $('btnImg').addEventListener('click', function () { ed.focus(); $('fileImg').click(); });
  $('fileImg').addEventListener('change', function () {
    var f = this.files[0]; this.value = ''; if (!f) { return; }
    var fd = new FormData(); fd.append('acao', 'img'); fd.append('img', f);
    var b = $('btnImg'); b.disabled = true; b.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Enviando...';
    api(fd).then(function (j) { if (j.ok) { cmd('insertImage', j.url); } else { UI.alert(j.erro || 'Não foi possível enviar a imagem.', { type: 'erro' }); } })
      .catch(function () { UI.alert('Não foi possível enviar a imagem. Use JPG, PNG, GIF ou WEBP de até 8 MB.', { type: 'erro' }); })
      .then(function () { b.disabled = false; b.innerHTML = '<i class="fa fa-picture-o"></i> Imagem'; });
  });
  ed.addEventListener('paste', function (e) { e.preventDefault(); var t = (e.clipboardData || window.clipboardData).getData('text/plain'); document.execCommand('insertText', false, t); });

  /* ---- anexos ---- */
  function tam(n) { return n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }
  function desenhaAnexos() {
    $('listaAnexos').innerHTML = anexos.map(function (f, i) { return '<li><i class="fa fa-file-o"></i><span>' + esc(f.name) + '</span><small>' + tam(f.size) + '</small><button type="button" data-i="' + i + '" aria-label="Remover">&times;</button></li>'; }).join('');
  }
  function addArq(files) {
    [].forEach.call(files, function (f) {
      var ext = f.name.split('.').pop().toLowerCase(), soma = anexos.reduce(function (a, b) { return a + b.size; }, 0) + f.size;
      if (EXT.indexOf(ext) < 0) { UI.alert('Tipo de arquivo não permitido: ' + f.name, { type: 'aviso' }); }
      else if (f.size > MAXF) { UI.alert('"' + f.name + '" passa de 8 MB.', { type: 'aviso' }); }
      else if (soma > MAXT) { UI.alert('Os anexos juntos passam de 15 MB.', { type: 'aviso' }); }
      else if (anexos.length >= 10) { UI.alert('No máximo 10 anexos.', { type: 'aviso' }); }
      else { anexos.push(f); }
    });
    desenhaAnexos();
  }
  $('fileAnexo').addEventListener('change', function () { addArq(this.files); this.value = ''; });
  $('listaAnexos').addEventListener('click', function (e) { var b = e.target.closest('[data-i]'); if (b) { anexos.splice(+b.getAttribute('data-i'), 1); desenhaAnexos(); } });
  var dr = $('drop');
  ['dragenter', 'dragover'].forEach(function (n) { dr.addEventListener(n, function (e) { e.preventDefault(); dr.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (n) { dr.addEventListener(n, function (e) { e.preventDefault(); dr.classList.remove('over'); }); });
  dr.addEventListener('drop', function (e) { addArq(e.dataTransfer.files); });

  /* ---- pré-visualização e envio ---- */
  function abre(id) { $(id).hidden = false; } function fecha(id) { $(id).hidden = true; }
  document.addEventListener('click', function (e) { if (e.target.closest('[data-fechar]')) { [].forEach.call(document.querySelectorAll('.em-modal'), function (m) { if (m.id !== 'mdProg' || !$('progFim').hidden) { m.hidden = true; } }); } });
  $('btnPrev').addEventListener('click', function () {
    var ks = Object.keys(sel), nomeP;
    if (!todos && ks.length === 1) { var n1 = String(sel[ks[0]] || '').trim().split(/\s+/)[0]; nomeP = n1 ? n1.charAt(0).toUpperCase() + n1.slice(1).toLowerCase() : 'cliente'; }
    else if (!todos && ks.length === 0) { nomeP = '“Nome do cliente”'; }
    else { nomeP = '“Nome de cada cliente”'; }
    var h = ed.innerHTML.replace(/\{nome\}/gi, '<b>' + esc(nomeP) + '</b>');
    $('ifPrev').srcdoc = '<body style="margin:0;background:#eaf3f9;font-family:Arial,sans-serif;color:#1c3347"><div style="max-width:600px;margin:20px auto;background:#fff;border-radius:14px;overflow:hidden"><div style="background:#065681;padding:18px;text-align:center"><img src="../img/logo-trio.png" width="150" alt=""></div><div style="padding:28px 30px;font-size:16px;line-height:1.6">' + h + '</div><div style="background:#043d5f;color:#cfe6f3;padding:18px;font-size:13px;text-align:center">Trio Bagunça — Personagens, Eventos e Festas Infantis<br>(61) 3797-8080 · (61) 99181-5767</div></div></body>';
    abre('mdPrev');
  });
  function progresso(p, txt, tit) { $('barraFill').style.width = p + '%'; $('progTxt').innerHTML = txt; if (tit) { $('progTit').textContent = tit; } }
  $('btnEnviar').addEventListener('click', function () {
    var assunto = $('assunto').value.trim(), qtd = todos ? window.EM.total : Object.keys(sel).length;
    if (!qtd) { UI.alert('Escolha pelo menos um destinatário.', { type: 'aviso' }); return; }
    if (!assunto) { UI.alert('Informe o assunto do e-mail.', { type: 'aviso' }); $('assunto').focus(); return; }
    if (!ed.textContent.trim() && !ed.querySelector('img')) { UI.alert('Escreva a mensagem do e-mail.', { type: 'aviso' }); ed.focus(); return; }
    UI.confirm('Enviar este e-mail para ' + qtd + ' destinatário(s)?', { type: 'aviso', ok: 'Enviar agora' }).then(function (y) { if (y) { enviar(assunto); } });
  });
  function b64(s) { return btoa(unescape(encodeURIComponent(s))); }
  function enviar(assunto) {
    var fd = new FormData(); fd.append('acao', 'preparar'); fd.append('assunto64', b64(assunto)); fd.append('corpo64', b64(ed.innerHTML)); // base64: firewalls (ModSecurity) bloqueiam HTML cru em formulários (erro 406)
    if (window.EM.pre && !todos && sel[window.EM.pre.email.toLowerCase()] !== undefined) { fd.append(window.EM.pre.tipo === 'filho' ? 'anivf' : 'aniv', window.EM.pre.id); }
    if (todos) { fd.append('todos', '1'); } else { Object.keys(sel).forEach(function (k) { fd.append('para[]', k); }); }
    anexos.forEach(function (f) { fd.append('anexos[]', f, f.name); });
    $('progFim').hidden = true; progresso(3, 'Preparando o envio...', 'Enviando...'); abre('mdProg');
    api(fd).then(function (j) {
      if (!j.ok) { var e0 = new Error(j.erro || 'Não foi possível preparar o envio.'); e0.detalhe = j.detalhe; throw e0; }
      var ok = 0, falhas = [], ign = j.ignorados || 0;
      (function lote(ini) {
        post({ acao: 'enviar', id: j.id, inicio: ini }).then(function (r) {
          if (!r.ok) { var e1 = new Error(r.erro || 'Falha no envio.'); e1.detalhe = r.detalhe; throw e1; }
          ok += r.enviados; falhas = falhas.concat(r.falhas);
          progresso(Math.round(r.proximo / r.total * 100), 'Enviados ' + r.proximo + ' de ' + r.total + '...');
          if (!r.fim) { lote(r.proximo); } else { termina(ok, falhas, ign); }
        }).catch(function (e) { erro(e.message, e.detalhe, ok); });
      })(0);
    }).catch(function (e) { erro(e.message, e.detalhe, 0); });
  }
  function erro(m, det, ok) {
    var t = '<span class="erro"><i class="fa fa-times-circle"></i> ' + esc(m) + '</span>';
    if (ok) { t += '<br><small>Antes do problema, ' + ok + ' e-mail(s) já tinham sido enviados. Confira o histórico antes de reenviar para não duplicar.</small>'; }
    if (det) { t += '<br><a href="#" class="det-link" id="detLink">Ver detalhes técnicos</a><pre class="det-box" id="detBox" hidden>' + esc(det) + '</pre>'; }
    progresso(100, t, 'Não foi possível enviar'); $('barraFill').classList.add('erro'); $('progFim').hidden = false;
    var l = $('detLink'); if (l) { l.addEventListener('click', function (ev) { ev.preventDefault(); var b = $('detBox'); b.hidden = !b.hidden; l.textContent = b.hidden ? 'Ver detalhes técnicos' : 'Ocultar detalhes técnicos'; }); }
  }
  function termina(ok, falhas, ign) {
    $('barraFill').classList.remove('erro');
    var t = '<span class="okk"><i class="fa fa-check-circle"></i> ' + ok + ' e-mail(s) enviado(s) com sucesso.</span>';
    if (ign) { t += '<br><span class="erro"><i class="fa fa-ban"></i> ' + ign + ' cliente(s) <b>não receberam</b> porque pediram para sair da lista (veja em Logs e relatórios &gt; E-mails).</span>'; }
    if (falhas.length) { t += '<br><span class="erro">' + falhas.length + ' não puderam ser enviados:</span><div class="em-lista">' + falhas.map(esc).join('<br>') + '</div>'; }
    progresso(100, t, falhas.length ? 'Envio concluído com avisos' : 'Envio concluído!'); $('progFim').hidden = false;
    if (!falhas.length) { sel = {}; anexos = []; desenhaChips(); desenhaAnexos(); ed.innerHTML = ''; $('assunto').value = ''; $('chkTodos').checked = false; $('chkTodos').dispatchEvent(new Event('change')); }
  }
  if (window.EM.pre) { var pre = window.EM.pre; $('assunto').value = pre.assunto; ed.innerHTML = pre.html; if (pre.optout) { setTimeout(function () { avisoOptout(pre.nome, pre.motivo); }, 300); } else { sel[pre.email.toLowerCase()] = pre.nome; } }
  desenhaChips();
})();
