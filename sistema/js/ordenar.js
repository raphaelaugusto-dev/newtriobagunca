/* Arrastar para reordenar linhas da tabela (mouse e toque). */
(function () {
  var tb = document.querySelector('table.ordenavel tbody'); if (!tb) { return; }
  var t = tb.parentNode.getAttribute('data-t'), msg = document.getElementById('ord-msg'), drag = null, antes = '';
  function ids() { return [].map.call(tb.querySelectorAll('tr'), function (r) { return r.getAttribute('data-id'); }); }
  function numerar() { [].forEach.call(tb.querySelectorAll('tr'), function (r, i) { r.querySelector('.pos').textContent = i + 1; }); }
  function aviso(txt, ok) { if (!msg) { return; } msg.textContent = txt; msg.className = ok ? 'ok' : 'erro'; clearTimeout(aviso.t); aviso.t = setTimeout(function () { msg.textContent = ''; }, 3000); }
  function salvar() {
    var f = new FormData(); f.append('csrf', window.ORD_CSRF); f.append('t', t); f.append('ids', ids().join(','));
    fetch('ordenar.php', { method: 'POST', body: f, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j.ok) { aviso('✔ Ordem salva', true); } else { aviso('Não foi possível salvar. Recarregue a página.', false); } })
      .catch(function () { aviso('Erro de conexão ao salvar a ordem.', false); });
  }
  tb.addEventListener('pointerdown', function (e) {
    var g = e.target.closest('.grip'); if (!g) { return; }
    drag = g.closest('tr'); antes = ids().join(','); drag.classList.add('arrastando');
    try { g.setPointerCapture(e.pointerId); } catch (x) {}
    e.preventDefault();
  });
  tb.addEventListener('pointermove', function (e) {
    if (!drag) { return; }
    var alvo = document.elementFromPoint(e.clientX, e.clientY); alvo = alvo && alvo.closest ? alvo.closest('tr') : null;
    if (!alvo || alvo === drag || alvo.parentNode !== tb) { return; }
    var r = alvo.getBoundingClientRect();
    if (e.clientY < r.top + r.height / 2) { tb.insertBefore(drag, alvo); } else { tb.insertBefore(drag, alvo.nextSibling); }
    numerar();
  });
  function fim() { if (!drag) { return; } drag.classList.remove('arrastando'); drag = null; if (ids().join(',') !== antes) { salvar(); } }
  tb.addEventListener('pointerup', fim); tb.addEventListener('pointercancel', fim);
})();
