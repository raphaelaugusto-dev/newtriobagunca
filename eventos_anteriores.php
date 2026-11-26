<?php include "head.php"; require_once 'processos/helpers.php'; ?>
<div id="corpo"><!--INICIO CORPO-->
	<div class="texto">
		<div id="titulos">EVENTOS ANTERIORES</div>
		<?php eventos_lista("WHERE local = 'Externo' AND status = '1' AND data_inicio < CURDATE() AND (data_final = '0000-00-00' OR data_final < CURDATE())", array(), 'data_inicio DESC', '', 'Nenhum evento anterior cadastrado.'); ?>
	</div><!--FIM TEXTO-->
</div><!--FIM CORPO-->
<?php include "footer.php"; ?>
