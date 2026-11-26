<?php
require_once __DIR__ . '/../processos/config.php';
require_once __DIR__ . '/../processos/connection.php';
require_once __DIR__ . '/../processos/database.php';
require_once __DIR__ . '/../processos/helpers.php';
require_client('../LoginCliente');
$__f = basename($_SERVER['SCRIPT_NAME']);
$__m = $__f === 'index.php' ? 'reservas' : (in_array($__f, array('agendas.php', 'reservar.php'), true) ? 'agendas' : ($__f === 'dados_cliente.php' ? 'dados' : ''));
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Espaço do Cliente | Trio Bagunça</title>
<link href="../css/style.css" type="text/css" rel="stylesheet">
<link href="../css/responsive.css" type="text/css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
<link href="../css/tema.css" type="text/css" rel="stylesheet">
<link href="../css/ui.css?v=2" type="text/css" rel="stylesheet">
<link href="../css/mobile.css?v=1" type="text/css" rel="stylesheet">
<link href="../css/festa.css?v=9" type="text/css" rel="stylesheet">
<link href="../css/temas.css?v=3" type="text/css" rel="stylesheet">
<script src="../js/jquery-1.9.0.min.js"></script>
<script src="../js/jquery.mask.min.js"></script>
<script src="../js/mask.js"></script>
<script src="../js/cep.js"></script>
<script src="../js/ui.js?v=2"></script>
<script src="../js/festa.js?v=2" defer></script>
<script>function SomenteNumero(e){var t=(window.event)?event.keyCode:e.which;return (t>47&&t<58)||t==8||t==0;}</script>
</head>
<body class="cli pg-cli-<?php echo sec_h($__f === 'reservar.php' ? 'reservar' : ($__m ?: 'x')); ?>">
<div id="topo"><!--INICIO TOPO-->
	<div id="cabecalho"><a href="../index"><img src="<?php echo sec_h(cfg_logo('../')); ?>" class="logotrio" alt="<?php echo cfg_h('nome_empresa'); ?>"></a></div>
	<div id="menu"><!--INICIO MENU-->
		<input type="checkbox" id="bt_menu"><label for="bt_menu">&#9776; <span style="font-size:20px">Menu</span></label>
		<nav class="menu">
			<ul class="ul_menu cli-menu">
				<li><a href="index.php"<?php echo $__m === 'reservas' ? ' class="ativo"' : ''; ?>>Minhas reservas</a></li>
				<li><a href="agendas.php"<?php echo $__m === 'agendas' ? ' class="ativo"' : ''; ?>>Agendas do Espaço Bagunça</a></li>
				<li><a href="dados_cliente.php"<?php echo $__m === 'dados' ? ' class="ativo"' : ''; ?>>Meus Dados</a></li>
				<li class="cli-user"><span class="cli-ola">Olá, <b><?php echo sec_h($_SESSION['nome_cli']); ?></b></span>
					<a href="logout.php" class="cli-sair" title="Sair do Espaço do Cliente"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg><span>Sair</span></a></li>
			</ul>
		</nav>
	</div><!--FIM MENU-->
</div><!--FIM TOPO-->
