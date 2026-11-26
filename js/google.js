/* Carrossel das avaliações do Google: mostra N ao mesmo tempo; a cada X segundos a primeira sai e entra a próxima. */
(function () {
  'use strict';
  var sec = document.getElementById('avaliacoes-google'); if (!sec) { return; }
  var trilho = sec.querySelector('.gav-trilho'); if (!trilho) { return; }
  var total = trilho.children.length;
  var seg = Math.max(2, parseInt(sec.getAttribute('data-intervalo'), 10) || 3), qDesk = Math.max(1, parseInt(sec.getAttribute('data-qtd'), 10) || 4);
  var reduz = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var pausado = false, animando = false, q = 1;
  function qtd() { var w = window.innerWidth; return w < 640 ? 1 : (w < 980 ? Math.min(2, qDesk) : qDesk); }
  function layout() { q = Math.min(qtd(), total); sec.style.setProperty('--qtd', q); sec.classList.toggle('gav-parado', total <= q); }
  function passo() {
    if (pausado || animando || document.hidden || total <= q) { return; }
    var primeiro = trilho.firstElementChild, gap = parseFloat(getComputedStyle(trilho).columnGap) || 16, w = primeiro.getBoundingClientRect().width + gap;
    function fim() { trilho.style.transition = 'none'; trilho.appendChild(primeiro); trilho.style.transform = 'none'; primeiro.classList.remove('gav-sai'); animando = false; }
    if (reduz) { fim(); return; }
    animando = true; primeiro.classList.add('gav-sai');
    trilho.style.transition = 'transform .7s cubic-bezier(.4,0,.2,1)'; trilho.style.transform = 'translateX(-' + w + 'px)';
    setTimeout(fim, 740);
  }
  layout(); window.addEventListener('resize', layout);
  var t = setInterval(passo, seg * 1000);
  sec.addEventListener('mouseenter', function () { pausado = true; }); sec.addEventListener('mouseleave', function () { pausado = false; });
  sec.addEventListener('focusin', function () { pausado = true; }); sec.addEventListener('focusout', function () { pausado = false; });
  sec.addEventListener('touchstart', function () { pausado = true; clearTimeout(sec._tp); sec._tp = setTimeout(function () { pausado = false; }, 8000); }, { passive: true });
})();
