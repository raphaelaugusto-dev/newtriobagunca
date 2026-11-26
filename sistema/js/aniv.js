/* Alertas de aniversário na página inicial do painel (não fecham sozinhos). */
(function () {
  var A = window.ANIV, box = document.getElementById('anivStack'); if (!A || !box) { return; }
  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function fecha(el, id) {
    /* o x só esconde o alerta agora; ele volta a cada abertura da página até o e-mail ser enviado */
    el.classList.add('saindo'); setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 280);
  }
  A.itens.forEach(function (c, i) {
    var el = document.createElement('div'); el.className = 'aniv-alert'; el.style.animationDelay = (i * 0.12) + 's'; el.setAttribute('role', 'status');
    el.innerHTML = '<div class="aniv-ico" aria-hidden="true">🎂</div><div class="aniv-txt"><small>Aniversário hoje! 🎉</small>'
      + (c.tipo === 'filho' ? '<p>O(a) pequeno(a) <b>' + esc(c.nome) + '</b>, filho(a) de <b>' + esc(c.resp) + '</b>, está aniversariando hoje' : '<p>O cliente <b>' + esc(c.nome) + '</b> está aniversariando hoje') + (c.idade > 0 && c.idade < 120 ? ' (' + c.idade + ' anos)' : '') + '. Que tal mandar um e-mail de parabéns?</p>'
      + (c.email_ok ? '<a class="aniv-go" href="emails.php?' + (c.tipo === 'filho' ? 'anivf' : 'aniv') + '=' + c.id + '">🎈 Enviar e-mail de aniversário</a>' : '<span class="aniv-sem">Sem e-mail válido cadastrado</span>') + '</div>'
      + '<button type="button" class="aniv-x" aria-label="Fechar" title="Fechar">&times;</button>';
    el.querySelector('.aniv-x').addEventListener('click', function () { fecha(el, c.id); });
    box.appendChild(el);
  });
})();
