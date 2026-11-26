/* Preenche endereço pelo CEP (ViaCEP). Campos não retornados ficam em branco para o cliente. */
(function () {
  function $(id) { return document.getElementById(id); }
  var last = '';
  function fill(id, v) { var e = $(id); if (e) { e.value = v || ''; if (e.classList) { e.classList.remove('campo-erro'); } } }
  function aviso(txt, erro) {
    var st = $('cep-status'), c = $('cep'); if (!st) { return; }
    if (erro) {
      st.className = 'msg-obrigatorio'; st.innerHTML = ''; var i = document.createElement('i'); i.textContent = '!'; st.appendChild(i);
      st.appendChild(document.createTextNode(txt)); if (c) { c.classList.add('campo-erro'); }
    } else { st.className = 'dica-campo'; st.textContent = txt; if (c) { c.classList.remove('campo-erro'); } }
  }
  function lookup() {
    var cepEl = $('cep'); if (!cepEl) { return; }
    var cep = cepEl.value.replace(/\D/g, '');
    if (cep.length !== 8 || cep === last) { return; }
    last = cep;
    aviso('Buscando endereço…', false);
    var ctl = ('AbortController' in window) ? new AbortController() : null;
    var timer = setTimeout(function () { if (ctl) { ctl.abort(); } }, 8000);
    fetch('https://viacep.com.br/ws/' + cep + '/json/', ctl ? { signal: ctl.signal } : {})
      .then(function (r) { return r.json(); })
      .then(function (j) {
        clearTimeout(timer);
        if (j.erro) { fill('endereco', ''); fill('bairro', ''); fill('cidade', ''); fill('estado', ''); aviso('Não encontramos este CEP. Sem problema: preencha o endereço manualmente. 😉', true); var r = $('endereco'); if (r) { r.focus(); } return; }
        fill('endereco', j.logradouro); fill('bairro', j.bairro); fill('cidade', j.localidade); fill('estado', j.uf);
        aviso('Endereço preenchido. Confira e informe o número.', false);
        var n = $('num'); if (n) { n.focus(); }
      })
      .catch(function () { clearTimeout(timer); last = ''; aviso('Não foi possível buscar o CEP agora. Preencha o endereço manualmente.', true); });
  }
  document.addEventListener('DOMContentLoaded', function () {
    var c = $('cep'); if (!c) { return; }
    c.addEventListener('input', function () { if (c.classList.contains('campo-erro')) { c.classList.remove('campo-erro'); var st = $('cep-status'); if (st) { st.className = 'dica-campo'; st.textContent = 'Ao sair do campo, o endereço é preenchido automaticamente.'; } last = ''; } });
    c.addEventListener('blur', lookup); c.addEventListener('change', lookup);
  });
})();
