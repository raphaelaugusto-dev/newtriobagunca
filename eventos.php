<?php include "head.php"; require_once 'processos/helpers.php'; ?>
<div id="corpo"><!--INICIO CORPO-->
	<div class="texto">
		<div id="titulos">PRÓXIMOS EVENTOS</div>
		<?php eventos_lista("WHERE local = 'Externo' AND status = '1' AND (data_inicio >= CURDATE() OR (data_final <> '0000-00-00' AND data_final >= CURDATE()))", array(), 'data_inicio ASC', '', 'Infelizmente não temos eventos cadastrados no momento!'); ?>
	</div><!--FIM TEXTO-->
</div><!--FIM CORPO-->
<?php include "footer.php"; ?>
