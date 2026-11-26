/* Trio Bagunça — efeitos de festa (balões, confetes, revelar ao rolar). Sem dependências. */
(function () {
  'use strict';
  var d = document, reduz = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  function pronto(f) { if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', f); } else { f(); } }
  pronto(function () {
    /* Balões flutuando ao fundo */
    if (!reduz) {
      var fx = d.createElement('div'); fx.id = 'festa-fx'; fx.setAttribute('aria-hidden', 'true');
      var cores = ['#ffcc00', '#99cc33', '#1fa0e4', '#ffffff', '#36aae7', '#ffd633'];
      var n = window.innerWidth < 700 ? 6 : 12;
      for (var i = 0; i < n; i++) {
        var b = d.createElement('i'); b.className = 'bal';
        b.style.left = (Math.random() * 96) + '%';
        b.style.setProperty('--c', cores[i % cores.length]);
        b.style.setProperty('--s', (30 + Math.random() * 38) + 'px');
        b.style.setProperty('--d', (18 + Math.random() * 16) + 's');
        b.style.setProperty('--w', (-Math.random() * 30) + 's');
        fx.appendChild(b);
      }
      d.body.insertBefore(fx, d.body.firstChild);
    }
    /* Revelar ao rolar */
    var alvos = d.querySelectorAll('#titulos,.texto,.sv-card,.recado-card,.capa_evento,.qs-card,.qs-hero,#corpo_fotos>a,#blocoDestaques,.form-recado,.form-cad,.table_cont');
    if ('IntersectionObserver' in window && !reduz) {
      var io = new IntersectionObserver(function (es) {
        es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('vi'); io.unobserve(e.target); } });
      }, { rootMargin: '0px 0px -8% 0px', threshold: .08 });
      [].forEach.call(alvos, function (el, i) { el.classList.add('revela'); el.style.transitionDelay = ((i % 4) * 70) + 'ms'; io.observe(el); });
      setTimeout(function () { [].forEach.call(d.querySelectorAll('.revela:not(.vi)'), function (el) { var r = el.getBoundingClientRect(); if (r.top < innerHeight) { el.classList.add('vi'); } }); }, 1200);
    }
    /* Confete ao clicar em botões */
    if (!reduz) {
      d.addEventListener('click', function (e) {
        var t = e.target.closest ? e.target.closest('.button,input[type=submit],.sv-card,.pg-b,.zap-fixo,ul.espaco_cliente a') : null; if (!t) { return; }
        var cores = ['#ffcc00', '#99cc33', '#1fa0e4', '#ffffff', '#ff6fa5'];
        for (var i = 0; i < 16; i++) {
          var c = d.createElement('span'); c.className = 'confete';
          var a = Math.random() * Math.PI * 2, v = 50 + Math.random() * 90;
          c.style.left = e.clientX + 'px'; c.style.top = e.clientY + 'px'; c.style.background = cores[i % cores.length];
          c.style.setProperty('--x', Math.cos(a) * v + 'px'); c.style.setProperty('--y', (Math.sin(a) * v - 30) + 'px'); c.style.setProperty('--r', (Math.random() * 720 - 360) + 'deg');
          d.body.appendChild(c); (function (x) { setTimeout(function () { x.remove(); }, 950); })(c);
        }
      }, true);
    }
  });
})();

/* texto ao escolher estrelas */
(function(){var g=document.querySelector('.est-grupo');if(!g)return;var t=document.querySelector('.est-texto');var n=['','Ruim','Pode melhorar','Bom','Muito bom','Excelente!'];
function up(){var c=g.querySelector('input:checked');t.textContent=c?n[c.value]:'';}
g.addEventListener('change',up);up();})();
