<?php
require_once __DIR__ . '/processos/config.php';
require_once __DIR__ . '/processos/connection.php';
require_once __DIR__ . '/processos/database.php';
sec_session_start();

/* SEO por página */
$__seo = array(
  'index' => array('Trio Bagunça | Animação Infantil e Personagens Vivos em Brasília', 'Animação infantil, personagens vivos, camarim fashion, pintura de rosto e oficina de slime para festas em Brasília e Águas Claras - DF.', 'animação infantil brasília, personagens vivos, festa infantil df, recreação infantil, águas claras'),
  'quem_somos' => array('Quem Somos | Trio Bagunça', 'Conheça a história do Trio Bagunça: desde 2015 animando festas e eventos infantis em Brasília.', 'trio bagunça, empresa de festas infantis, animadores brasília'),
  'animacao_infantil' => array('Animação Infantil em Brasília | Trio Bagunça', 'Recreação e animação infantil com pacotes padrão, premium e temáticos para festas em Brasília e DF.', 'animação infantil, recreação infantil, animadores de festa, brasília'),
  'animacao_oline' => array('Animação Online para Festas | Trio Bagunça', 'Festa online com animadores e personagens, para comemorar com a criançada à distância.', 'animação online, festa online, aniversário virtual'),
  'camarim_fashion' => array('Camarim Fashion Infantil | Trio Bagunça', 'Camarim fashion: maquiagem, penteados e glamour para meninas na sua festa em Brasília.', 'camarim fashion, spa infantil, maquiagem infantil, festa de menina'),
  'oficina_de_slime' => array('Oficina de Slime para Festas | Trio Bagunça', 'Oficina de slime para festas e eventos infantis em Brasília e Águas Claras.', 'oficina de slime, slime festa, atividade infantil'),
  'personagens_vivos' => array('Personagens Vivos para Festas | Trio Bagunça', 'Personagens vivos de vários temas para festas infantis em Brasília: Elsa, Anna, Olaf e muito mais.', 'personagens vivos, personagem para festa, elsa festa infantil'),
  'pintura_de_corporal' => array('Pintura de Rosto e Corporal | Trio Bagunça', 'Pintura artística de rosto e corpo para crianças em festas e eventos em Brasília.', 'pintura facial, pintura de rosto infantil, pintura corporal'),
  'galeria' => array('Galeria de Fotos | Trio Bagunça', 'Veja fotos de festas e eventos realizados pelo Trio Bagunça em Brasília.', 'fotos festa infantil, galeria trio bagunça'),
  'contatos' => array('Contatos e Orçamento | Trio Bagunça', 'Peça seu orçamento pelo WhatsApp ou pelo formulário.', 'orçamento festa infantil, contato trio bagunça, whatsapp'),
  'eventos' => array('Próximos Eventos | Trio Bagunça', 'Agenda de eventos e atrações do Trio Bagunça e do Espaço Bagunça.', 'agenda eventos infantis brasília, espaço bagunça'),
  'conheca_espaco_bagunca' => array('Espaço Bagunça | Trio Bagunça', 'Conheça o Espaço Bagunça, no Metrópole Shopping, Águas Claras - DF.', 'espaço bagunça, metrópole shopping, espaço kids águas claras'),
  'agenda_espaco_bagunca' => array('Agenda do Espaço Bagunça | Trio Bagunça', 'Agenda do Espaço Bagunça: reserve a vaga do seu filho.', 'agenda espaço bagunça, reserva evento infantil'),
);
$__pg = basename($_SERVER['SCRIPT_NAME'], '.php');
$__m = isset($__seo[$__pg]) ? $__seo[$__pg] : array('Trio Bagunça - Animando sua festa', 'Trio Bagunça: animação infantil, personagens vivos e eventos em Brasília - DF.', 'trio bagunça, festa infantil, brasília');
$__noindex = in_array($__pg, array('login', 'LoginCliente', 'cadastrar-me', 'esqueci_minha_senha', 'recuperar_senha'), true);
$__canon = rtrim(SITE_URL, '/') . ($__pg === 'index' ? '/' : '/' . $__pg);
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo sec_h($__m[0]); ?></title>
<meta name="description" content="<?php echo sec_h($__m[1]); ?>">
<meta name="keywords" content="<?php echo sec_h($__m[2]); ?>">
<?php if ($__noindex) { echo '<meta name="robots" content="noindex,nofollow">' . "\n"; } else { echo '<link rel="canonical" href="' . sec_h($__canon) . '">' . "\n"; } ?>
<meta property="og:type" content="website">
<meta property="og:title" content="<?php echo sec_h($__m[0]); ?>">
<meta property="og:description" content="<?php echo sec_h($__m[1]); ?>">
<meta property="og:url" content="<?php echo sec_h($__canon); ?>">
<?php if ($__pg === 'index') { ?>
<?php $__sa = array_values(array_filter(array(cfg('instagram'), cfg('facebook'), cfg('youtube'), cfg('tiktok')))); $__ld = array('@context' => 'https://schema.org', '@type' => 'EntertainmentBusiness', 'name' => cfg('nome_empresa'), 'description' => cfg('descricao_site'), 'url' => SITE_URL, 'telephone' => cfg('telefone_fixo'), 'email' => cfg('email_principal'), 'logo' => rtrim(SITE_URL, '/') . '/' . cfg_logo_rel(), 'address' => array('@type' => 'PostalAddress', 'streetAddress' => cfg('logradouro'), 'addressLocality' => cfg('bairro') !== '' ? cfg('bairro') : cfg('cidade'), 'addressRegion' => cfg('uf'), 'postalCode' => cfg('cep'), 'addressCountry' => 'BR'), 'sameAs' => $__sa); if (cfg('cnpj') !== '') { $__ld['taxID'] = cfg('cnpj'); } ?>
<script type="application/ld+json"><?php echo str_replace('</', '<\/', json_encode($__ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?></script>
<?php } ?>
<link href="css/style.css" type="text/css" rel="stylesheet">
<link href="css/responsive.css" type="text/css" rel="stylesheet">
<link href="css/destaque.css" type="text/css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
<link href="css/tema.css" type="text/css" rel="stylesheet">
<link href="css/ui.css?v=2" type="text/css" rel="stylesheet">
<link href="css/mobile.css?v=1" type="text/css" rel="stylesheet">
<link href="css/festa.css?v=9" type="text/css" rel="stylesheet">
<link href="css/temas.css?v=3" type="text/css" rel="stylesheet">
<script src="js/jquery-1.9.0.min.js"></script>
<script src="js/jquery.cycle.all.min.js"></script>
<script src="js/jquery.destaques.js"></script>
<script src="js/jquery.mask.min.js"></script>
<script src="js/mask.js" charset="utf-8"></script>
<script src="js/cep.js" charset="utf-8"></script>
<script src="js/ui.js?v=2" charset="utf-8"></script>
<script src="js/festa.js?v=2" charset="utf-8" defer></script>
<script>
function SomenteNumero(e){var t=(window.event)?event.keyCode:e.which;return (t>47&&t<58)||t==8||t==0;}
</script>
</head>

<body class="pg-<?php echo sec_h($__pg); ?><?php echo in_array($__pg, array('animacao_infantil','animacao_oline','camarim_fashion','oficina_de_slime','personagens_vivos','pintura_de_corporal','video_chamada_magica','video_personalizado_magico','contacao_de_historias'), true) ? ' serv' : ''; ?>">
<div id="topo"><!--INICIO TOPO-->
	<div id="cabecalho"><!--INICIO CABEÇALHO-->
		<a href="index"><img src="<?php echo sec_h(cfg_logo()); ?>" class="logotrio" alt="<?php echo cfg_h('nome_empresa'); ?>"></a>
		<ul class="espaco_cliente">
			<li><a href="LoginCliente"><b><i class="fa fa-user"></i> Espaço do cliente</b></a></li>
		</ul>
	</div><!--FIM CABEÇALHO-->
	<div id="menu"><!--INICIO MENU-->
			<ul class="espaco_cliente_phone">
				<li><a href="LoginCliente"><b><i class="fa fa-user"></i> Espaço do cliente</b></a></li>
			</ul>
			<input type="checkbox" id="bt_menu">
				<label for="bt_menu">&#9776; <span style="font-size: 20px;">Menu</span></label>
			<nav class="menu">
				<ul class="ul_menu">
					<li><a href="index">Página Inicial</a></li>
					<li><a href="quem_somos">Quem Somos</a></li>
					<li><a href="#">Serviços</a>
						<ul>
							<li><a href="animacao_infantil">Animação Infantil</a></li>
							<li><a href="animacao_oline">Animação Online</a></li>
							<li><a href="camarim_fashion">Camarim Fashion</a></li>
							<li><a href="oficina_de_slime">Oficina de Slime</a></li>
							<li><a href="personagens_vivos">Personagens Vivos</a></li>
							<li><a href="pintura_de_corporal">Pintura de Corporal</a></li>
							<li><a href="galeria">Galeria de Fotos</a></li>
							<li><a href="video_chamada_magica">Vídeo Chamada Mágica</a></li>
							<li><a href="video_personalizado_magico">Vídeo Personalizado Mágico</a></li>
						</ul>
					</li>
					<li><a href="#">Espaço Bagunça</a>
						<ul>
							<li><a href="conheca_espaco_bagunca">Conheça o Espaço Bagunça</a></li>
							<li><a href="agenda_espaco_bagunca">Agenda Espaço Bagunça</a></li>
						</ul>
					</li>
					<li><a href="#">Agenda</a>
						<ul>
							<li><a href="eventos">Próximos Eventos</a></li>
							<li><a href="eventos_anteriores">Eventos Anteriores</a></li>
						</ul>
					</li>
					<li><a href="contatos">Contatos</a></li>
				</ul>
			</nav>
	<script>(function(){var cur=location.pathname.split('/').pop().replace(/\.php$/,'')||'index';var as=document.querySelectorAll('.menu .ul_menu>li>a');[].forEach.call(as,function(a){var h=(a.getAttribute('href')||'').replace(/\.php$/,'');var li=a.parentNode;var hit=h===cur||[].some.call(li.querySelectorAll('ul a'),function(x){return (x.getAttribute('href')||'').replace(/\.php$/,'')===cur});if(hit&&h!=='#'||hit){a.classList.add('ativo');}});})();</script>
	</div><!--FIM MENU-->
</div><!--FIM TOPO-->
