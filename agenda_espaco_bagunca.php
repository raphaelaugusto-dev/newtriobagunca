<?php include "head.php"; require_once 'processos/helpers.php'; ?>
<div id="corpo"><!--INICIO CORPO-->
	<div class="texto">
		<div id="titulos">AGENDA ESPAÇO BAGUNÇA</div>
		<?php eventos_lista("WHERE local = 'Espaço Bagunça' AND status = '1' AND data_inicio >= CURDATE()", array(), 'data_inicio ASC, hora_inicio ASC', '', 'Infelizmente não temos eventos cadastrados no momento!'); ?>
	</div><!--FIM TEXTO-->
</div><!--FIM CORPO-->
<?php include "footer.php"; ?>
