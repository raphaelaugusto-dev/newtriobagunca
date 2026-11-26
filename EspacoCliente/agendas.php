<?php
require_once __DIR__ . '/../processos/config.php';
require_once __DIR__ . '/../processos/connection.php';
require_once __DIR__ . '/../processos/database.php';
require_once __DIR__ . '/../processos/helpers.php';
require_client('../LoginCliente');
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
	<div class="texto">
		<div id="titulos">AGENDAS DO ESPAÇO BAGUNÇA</div>
		<p class="intro-cli">Escolha um evento para fazer a sua reserva.</p>
		<?php eventos_lista("WHERE local = 'Espaço Bagunça' AND status = '1' AND data_inicio >= CURDATE()", array(), 'data_inicio ASC, hora_inicio ASC', '', 'Infelizmente não temos eventos cadastrados no momento!', '', 'reservar.php?id=', '../img/eventos/'); ?>
	</div>
</div><!--FIM CORPO-->
<?php include 'footer.php'; ?>
