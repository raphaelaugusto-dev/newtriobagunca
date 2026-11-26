<?php include "head.php"; require_once 'processos/helpers.php'; ?>
<div id="corpo"><!--INICIO CORPO-->
<?php
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$ag = $id ? DBRead('agenda', "WHERE id_agenda = ? AND status = '1'", '*', array($id)) : false;
if (!$ag) { echo '<div class="texto"><div id="titulos">EVENTO NÃO ENCONTRADO</div><p>Este evento não está disponível. <a href="eventos">Ver próximos eventos</a>.</p></div>'; }
else { $rd = $ag[0]; $_SESSION['evento'] = (int) $rd['id_agenda']; $lotado = ((int) $rd['qtd'] > 0 && (int) $rd['inscritos'] >= (int) $rd['qtd']); ?>
	<div class="texto evento-det">
		<div id="titulos"><?php echo sec_h($rd['evento']); ?></div>
		<?php if (!empty($rd['capa_evento'])) { echo '<img src="img/eventos/' . sec_h(rawurlencode($rd['capa_evento'])) . '" class="foto_evento" alt="' . sec_h($rd['evento']) . '">'; } ?>
		<p><b>Data:</b> <?php echo data_br($rd['data_inicio']) . ' - ' . semana_pt($rd['data_inicio']); if ($rd['data_final'] && $rd['data_final'] !== '0000-00-00') { echo ' até ' . data_br($rd['data_final']) . ' - ' . semana_pt($rd['data_final']); } ?></p>
		<p><b>Horário de Início:</b> <?php echo sec_h($rd['hora_inicio']); ?></p>
		<p><b>Horário de Término:</b> <?php echo sec_h($rd['hora_termino']); ?></p>
		<p><b>Valor:</b> <?php echo ((float) $rd['valor'] == 0) ? 'Grátis!' : moeda_br($rd['valor']); ?></p>
		<p><b>Local:</b> <?php echo sec_h($rd['local'] === 'Externo' ? $rd['endereco'] : $rd['local']); ?></p>
		<?php if ($lotado) { echo '<p><b>Vagas:</b> LOTADO!</p>'; } ?>
		<p><b>Detalhes sobre o evento:</b><br><?php echo nl2br(sec_h($rd['obs'])); ?></p>
		<?php if ($rd['local'] !== 'Externo') { ?>
		<p style="text-align:center;margin-top:18px"><a href="LoginCliente?event=<?php echo (int) $rd['id_agenda']; ?>" class="button button_compra" style="display:inline-block;text-decoration:none;text-align:center;<?php echo $lotado ? 'pointer-events:none;background:#bebebe;color:#696969' : ''; ?>"><b><?php echo ((float) $rd['valor'] == 0) ? 'Cadastre-se' : 'Comprar'; ?></b></a></p>
		<?php } ?>
	</div>
<?php } ?>
</div><!--FIM CORPO-->
<?php include "footer.php"; ?>
