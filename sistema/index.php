<?php
require_once __DIR__ . '/../processos/config.php';
require_once __DIR__ . '/../processos/connection.php';
require_once __DIR__ . '/../processos/database.php';
require_admin('../login');
require_once __DIR__ . '/../processos/permissoes.php';
require_once __DIR__ . '/../processos/versao.php';
$h = (int) date('H'); $cump = $h < 12 ? 'Bom dia' : ($h < 18 ? 'Boa tarde' : 'Boa noite');
$u = DBRead('usuario', 'WHERE id_usuario = ?', 'cpf_usuario', array($_SESSION['id_user']));
$incompleto = $u && $u[0]['cpf_usuario'] === '000.000.000-00';
$menu = array(
    array('boas_vindas.php', 'fa-home', 'Início'),
    array('#site', 'fa-globe', 'Site'),
    array('clientes.php', 'fa-users', 'Clientes'),
    array('aniversariantes.php', 'fa-birthday-cake', 'Aniversariantes'),
    array('emails.php', 'fa-envelope', 'Enviar e-mail'),
    array('usuarios.php', 'fa-lock', 'Usuários do Sistema'),
);
// Tudo que mexe no conteúdo do site fica agrupado no submenu "Site"
$siteItens = array(
    array('banners.php', 'fa-picture-o', 'Banners'),
    array('servicos.php', 'fa-star', 'Nossos Serviços'),
    array('eventos.php', 'fa-calendar', 'Eventos Trio Bagunça'),
    array('logos.php', 'fa-handshake-o', 'Logos de clientes'),
    array('parceiros.php', 'fa-bullhorn', 'Indicações'),
    array('galeria.php', 'fa-camera', 'Galeria de Fotos'),
    array('recados.php', 'fa-comments', 'Recados'),
    array('google.php', 'fa-google', 'Avaliações do Google'),
);
if (perm_admin()) { $siteItens[] = array('config_site.php', 'fa-cogs', 'Configurações do site'); }
$permMenu = array('banners.php' => 'banners', 'servicos.php' => 'servicos', 'eventos.php' => 'eventos', 'clientes.php' => 'clientes', 'aniversariantes.php' => 'aniversariantes', 'emails.php' => 'emails', 'logos.php' => 'logos', 'parceiros.php' => 'parceiros', 'galeria.php' => 'galeria', 'recados.php' => 'recados', 'google.php' => 'google', 'usuarios.php' => 'usuarios');
$filtra = function ($m) use ($permMenu) { return !isset($permMenu[$m[0]]) || perm_can($permMenu[$m[0]], 'v'); };
$siteItens = array_values(array_filter($siteItens, $filtra));
$menu = array_values(array_filter($menu, function ($m) use ($filtra, $siteItens) { return $m[0] === '#site' ? count($siteItens) > 0 : $filtra($m); }));
$verRel = perm_can('relatorios', 'v');
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Painel | Trio Bagunça</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<link rel="stylesheet" href="../css/ui.css?v=2">
<link rel="stylesheet" href="css/shell.css">
<script src="../js/ui.js?v=2"></script>
</head>
<body>
<header class="top">
	<button class="burger" type="button" aria-label="Menu" onclick="document.body.classList.toggle('open')"><i class="fa fa-bars"></i></button>
	<img src="<?php echo sec_h(cfg_logo('../')); ?>" alt="<?php echo cfg_h('nome_empresa'); ?>" class="logo">
	<?php if ($_SERVER['HTTP_HOST'] === 'dev.triobagunca.com.br') { echo '<span class="amb">AMBIENTE DE TESTE</span>'; } ?>
	<div class="user">
		<div class="sino" id="sino">
			<button type="button" class="uic bell" id="btnSino" aria-label="Avisos" title="Avisos"><i class="fa fa-bell"></i><span class="bolha" id="bolha" hidden>0</span></button>
			<div class="sino-box" id="sinoBox" hidden>
				<div class="sino-h">Avisos</div>
				<div id="sinoLista"></div>
			</div>
		</div>
		<span class="hi"><?php echo $cump . ', ' . sec_h($_SESSION['nome']); ?></span>
		<a href="perfil_usuario.php" target="frame" title="Meus dados" class="uic"><i class="fa fa-user-o"></i><span> Meus dados</span></a>
		<a href="../processos/logout.php" class="uic" title="Sair"><i class="fa fa-sign-out"></i><span> Sair</span></a>
	</div>
</header>
<div class="layout">
	<nav class="side" id="side">
		<ul>
		<?php foreach ($menu as $i => $m) {
			if ($m[0] === '#site') {
				echo '<li class="grp" id="grpSite"><div class="grp-h"><a href="#" class="grp-a" data-grp="grpSite"><i class="fa ' . $m[1] . '"></i><span>' . sec_h($m[2]) . '</span><b class="nb nb-g" hidden>0</b></a><button type="button" class="grp-t" data-grp="grpSite" aria-label="Mostrar submenus"><i class="fa fa-chevron-down"></i></button></div><ul class="sub">';
				foreach ($siteItens as $si) { echo '<li><a href="' . $si[0] . '" target="frame"><i class="fa ' . $si[1] . '"></i><span>' . sec_h($si[2]) . '</span>' . ($si[0] === 'recados.php' ? '<b class="nb" data-nb="recados.php" hidden>0</b>' : '') . '</a></li>'; }
				echo '</ul></li>'; continue;
			}
			echo '<li><a href="' . $m[0] . '" target="frame"' . ($i === 0 ? ' class="on"' : '') . '><i class="fa ' . $m[1] . '"></i><span>' . sec_h($m[2]) . '</span>' . ($m[0] === 'clientes.php' ? '<b class="nb" data-nb="clientes.php" hidden>0</b>' : '') . '</a></li>'; } ?>
		<?php
		if ($verRel) {
		$subIcons = array('geral' => 'fa-tachometer', 'clientes' => 'fa-users', 'emails' => 'fa-envelope', 'acessos' => 'fa-sign-in', 'usuarios' => 'fa-lock', 'eventos' => 'fa-calendar', 'aniversarios' => 'fa-birthday-cake', 'banners' => 'fa-picture-o', 'servicos' => 'fa-star', 'galeria' => 'fa-camera', 'recados' => 'fa-comments', 'google' => 'fa-google', 'indicacoes' => 'fa-bullhorn', 'logos' => 'fa-handshake-o', 'site' => 'fa-globe', 'erros' => 'fa-exclamation-triangle');
		echo '<li class="grp" id="grpLogs"><div class="grp-h"><a href="relatorios.php?m=geral" target="frame"><i class="fa fa-bar-chart"></i><span>Logs e relatórios</span></a><button type="button" class="grp-t" id="grpTog" aria-label="Mostrar submenus"><i class="fa fa-chevron-down"></i></button></div><ul class="sub">';
		foreach (log_modulos() as $k => $nome) { if ($k === 'geral') { continue; } echo '<li><a href="relatorios.php?m=' . $k . '" target="frame"><i class="fa ' . (isset($subIcons[$k]) ? $subIcons[$k] : 'fa-circle-o') . '"></i><span>' . sec_h($nome) . '</span></a></li>'; }
		echo '</ul></li>';
		}
		?>
		</ul>
		<div class="side-rod">&copy; 2016-<?php echo date('Y'); ?> Trio Bagunça<br><a href="versoes.php" target="frame" class="ver" title="Ver o que mudou em cada versão">Versão <?php echo sec_h(APP_VERSAO); ?></a></div>
	</nav>
	<main class="main"><iframe id="principal" name="frame" src="boas_vindas.php" title="Conteúdo"></iframe></main>
</div>
<script>
[].forEach.call(document.querySelectorAll('[data-grp]'), function (el) { el.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); document.getElementById(el.getAttribute('data-grp')).classList.toggle('open'); }); });
var grpLogsTog = document.getElementById('grpTog'); if (grpLogsTog) { grpLogsTog.addEventListener('click', function (e) { e.stopPropagation(); document.getElementById('grpLogs').classList.toggle('open'); }); }
document.getElementById('side').addEventListener('click', function (e) {
  var a = e.target.closest('a'); if (!a || a.hasAttribute('data-grp')) { return; }
  var g = a.closest('.grp'); if (g) { g.classList.add('open'); }
  [].forEach.call(this.querySelectorAll('a'), function (x) { x.classList.remove('on'); }); a.classList.add('on'); document.body.classList.remove('open');
});
var ultimo = null, expirou = false, IDLE = window.__idleMs || <?php echo (int) ADMIN_IDLE * 1000; ?>, ultAtiv = Date.now(), ultPing = Date.now();
function toast(html, href) {
  var t = document.createElement('div'); t.className = 'toast-av';
  t.innerHTML = html + (href ? '<a href="' + href + '" target="frame" class="toast-go">Ver agora</a>' : '') + '<button type="button" aria-label="Fechar">&times;</button>';
  t.querySelector('button').onclick = function () { t.remove(); }; t.querySelector('.toast-go') && (t.querySelector('.toast-go').onclick = function () { t.remove(); });
  document.body.appendChild(t); setTimeout(function () { t.classList.add('on'); }, 20); setTimeout(function () { t.classList.remove('on'); setTimeout(function () { t.remove(); }, 400); }, 9000);
}
function sessaoExpirada() {
  if (expirou) { return; } expirou = true;
  var m = document.createElement('div'); m.className = 'sess-ov';
  m.innerHTML = '<div class="sess-box"><div class="sess-ic">&#9203;</div><h3>Sua sessão expirou</h3><p>Por segurança, você foi desconectado após 10 minutos sem atividade no sistema.</p><a href="../login" class="sess-btn">Entrar novamente</a></div>';
  document.body.appendChild(m);
}
function avisos() {
  if (expirou) { return; }
  fetch('avisos.php', { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { if (r.status === 401) { sessaoExpirada(); return null; } return r.ok ? r.json() : null; }).then(function (j) {
    if (!j || !j.ok) { return; }
    var b = document.getElementById('bolha'); b.textContent = j.total > 99 ? '99+' : j.total; b.hidden = !j.total;
    if (ultimo !== null) {
      if (j.total > ultimo.total) { b.classList.remove('pula'); void b.offsetWidth; b.classList.add('pula'); }
      if (j.recados > ultimo.recados) { toast('<i class="fa fa-comments"></i><span><b>Novo comentário</b> aguardando aprovação</span>', 'recados.php?s=N%C3%A3o'); }
      if (j.clientes > ultimo.clientes) { toast('<i class="fa fa-user-plus"></i><span><b>Novo cliente</b> cadastrado no site</span>', 'clientes.php'); }
    }
    if (ultimo !== null && (j.recados !== ultimo.recados || j.clientes !== ultimo.clientes)) { try { var lp = document.getElementById('principal').contentWindow.location.pathname; if (/boas_vindas\.php$/.test(lp)) { document.getElementById('principal').contentWindow.location.reload(); } } catch (e) {} }
    ultimo = j; document.title = (j.total ? '(' + j.total + ') ' : '') + 'Painel | Trio Bagunça';
    [].forEach.call(document.querySelectorAll('.nb'), function (n) { var v = n.getAttribute('data-nb') === 'recados.php' ? j.recados : j.clientes; if (n.classList.contains('nb-g')) { v = j.recados; } n.textContent = v; n.hidden = !v; });
    var l = '';
    if (j.recados) { l += '<a href="recados.php?s=N%C3%A3o" target="frame" class="sino-it"><i class="fa fa-comments"></i><span><b>' + j.recados + (j.recados === 1 ? ' comentário' : ' comentários') + '</b> aguardando aprovação</span></a>'; }
    if (j.clientes) { l += '<a href="clientes.php" target="frame" class="sino-it"><i class="fa fa-user-plus"></i><span><b>' + j.clientes + (j.clientes === 1 ? ' novo cliente' : ' novos clientes') + '</b> cadastrado(s) no site</span></a>'; }
    document.getElementById('sinoLista').innerHTML = l || '<div class="sino-vazio"><i class="fa fa-check-circle"></i> Tudo em dia!</div>';
  }).catch(function () {});
}
/* Atividade do usuário (no painel e dentro do iframe) zera a contagem. Parado por 10 min = sessão expirada.
   Faltando 1 min aparece um aviso com a contagem; qualquer movimento esconde o aviso e recomeça os 10 min. */
var WARN = Math.min(60000, IDLE * 0.4), avisoEl = null;
function mostraAviso(seg) {
  if (!avisoEl) { avisoEl = document.createElement('div'); avisoEl.className = 'sess-aviso'; avisoEl.innerHTML = '<span class="sess-ic2">&#9203;</span><span>Sua sessão vai expirar em <b id="sessSeg"></b>s por inatividade. Mexa no sistema para continuar conectado.</span>'; document.body.appendChild(avisoEl); }
  document.getElementById('sessSeg').textContent = seg; avisoEl.classList.add('on');
}
function escondeAviso() { if (avisoEl) { avisoEl.classList.remove('on'); } }
function atividade() {
  ultAtiv = Date.now(); escondeAviso();
  if (!expirou && Date.now() - ultPing > 20000) { ultPing = Date.now(); fetch('ping.php', { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { if (r.status === 401) { sessaoExpirada(); } }).catch(function () {}); }
}
function ouve(doc) { ['mousemove', 'mousedown', 'click', 'keydown', 'input', 'scroll', 'touchstart', 'touchmove', 'wheel'].forEach(function (ev) { doc.addEventListener(ev, atividade, { passive: true, capture: true }); }); }
ouve(document);
var fr = document.getElementById('principal');
fr.addEventListener('load', function () { try { ouve(fr.contentDocument); } catch (e) {} atividade(); setTimeout(avisos, 400); });
try { if (fr.contentDocument && fr.contentDocument.readyState === 'complete') { ouve(fr.contentDocument); } } catch (e) {}
setInterval(function () {
  if (expirou) { return; }
  var ocioso = Date.now() - ultAtiv;
  if (ocioso > IDLE) { escondeAviso(); sessaoExpirada(); }
  else if (ocioso > IDLE - WARN) { mostraAviso(Math.max(1, Math.ceil((IDLE - ocioso) / 1000))); }
  else { escondeAviso(); }
}, 1000);
avisos(); setInterval(avisos, 15000);
document.addEventListener('visibilitychange', function () { if (!document.hidden) { avisos(); } });
document.getElementById('btnSino').addEventListener('click', function (e) { e.stopPropagation(); document.getElementById('sinoBox').hidden = !document.getElementById('sinoBox').hidden; });
document.getElementById('sinoLista').addEventListener('click', function () { document.getElementById('sinoBox').hidden = true; });
document.addEventListener('click', function (e) { if (!e.target.closest('#sino')) { document.getElementById('sinoBox').hidden = true; } });
<?php if ($incompleto) { echo "setTimeout(function(){UI.alert('Seus dados estão incompletos. Verifique e atualize o seu perfil.',{type:'aviso'});},400);"; } ?>
</script>
</body>
</html>
