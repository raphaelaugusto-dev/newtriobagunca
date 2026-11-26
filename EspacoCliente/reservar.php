<?php
require_once __DIR__ . '/../processos/config.php';
require_once __DIR__ . '/../processos/connection.php';
require_once __DIR__ . '/../processos/database.php';
require_once __DIR__ . '/../processos/helpers.php';
require_client('../LoginCliente');
$idEvent = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$ag = $idEvent ? DBRead('agenda', "WHERE id_agenda = ? AND status = '1' AND local = 'Espaço Bagunça'", '*', array($idEvent)) : false;
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
<?php if (!$ag) { ?>
	<div class="texto"><div id="titulos">EVENTO NÃO ENCONTRADO</div>
	<p>Este evento não está disponível. <a href="agendas.php">Ver as agendas do Espaço Bagunça</a>.</p></div>
<?php } else { $rd = $ag[0]; $jaTem = DBCount('crianca_evento', 'WHERE id_cliente = ? AND id_evento = ?', array((int) $_SESSION['id_cli'], $idEvent)); $vagas = (int) $rd['qtd'] - (int) $rd['inscritos']; $lotado = ((int) $rd['qtd'] > 0 && $vagas <= 0); ?>
	<div class="texto evento-det">
		<div class="voltar-topo"><a href="agendas.php" class="btn-voltar"><i class="fa fa-arrow-left"></i> Voltar às agendas</a></div>
		<div id="titulos"><?php echo sec_h($rd['evento']); ?></div>
		<?php if (!empty($rd['capa_evento'])) { echo '<img src="../img/eventos/' . sec_h(rawurlencode($rd['capa_evento'])) . '" class="foto_evento" alt="">'; } ?>
		<?php if ($jaTem) { echo '<p class="aviso-ok" style="margin:0 0 10px"><i class="fa fa-check-circle"></i> Você já tem ' . $jaTem . ' criança(s) reservada(s) neste evento. Se quiser, pode adicionar mais abaixo.</p>'; } ?>
		<p><b>Data:</b> <?php echo data_br($rd['data_inicio']) . ' - ' . semana_pt($rd['data_inicio']); ?></p>
		<p><b>Horário de Início:</b> <?php echo sec_h($rd['hora_inicio']); ?> <b style="margin-left:20px">Término:</b> <?php echo sec_h($rd['hora_termino']); ?></p>
		<p><b>Valor:</b> <?php echo ((float) $rd['valor'] == 0) ? 'Grátis!' : moeda_br($rd['valor']); ?></p>
		<p><b>Local:</b> <?php echo sec_h($rd['local']); ?></p>
		<p><b>Vagas:</b> <?php echo max(0, $vagas) . ' de ' . (int) $rd['qtd']; ?></p>
		<p><b>Detalhes sobre o evento:</b><br><?php echo nl2br(sec_h($rd['obs'])); ?></p>
		<p>*Você sabia que o Trio Bagunça é a única empresa de Animação Infantil habilitada para trabalhar com crianças do Espectro Autista?</p>
		<form action="cadastro_cliente_evento.php" method="post" class="form-cad">
			<?php echo csrf_field(); ?>
			<input type="hidden" name="idevento" value="<?php echo (int) $rd['id_agenda']; ?>">
			<div id="dynamicDiv">
				<div class="crianca-bloco">
					<div class="linha2">
						<div class="campo" style="flex:3 1 240px"><input type="text" name="crianca[]" class="contato" placeholder="Nome Completo da Criança" maxlength="50" required></div>
						<div class="campo"><input type="text" name="nascimento[]" class="contato data" placeholder="Nascimento (dd/mm/aaaa)" required inputmode="numeric"></div>
					</div>
					<div class="grupo-radio">*A criança tem TEA (Transtorno do Espectro Autista)?
						<label><input type="radio" name="tea[0]" value="S" required> Sim</label> <label><input type="radio" name="tea[0]" value="N"> Não</label></div>
					<div class="grupo-radio">*A criança tem alguma restrição alimentar?
						<label><input type="radio" name="alimentar[0]" value="S" required> Sim</label> <label><input type="radio" name="alimentar[0]" value="N"> Não</label>
						<input type="text" name="tipo[]" class="contato" placeholder="Se sim, qual?" maxlength="50" style="max-width:240px;margin-left:8px"></div>
				</div>
			</div>
			<p><a href="#" id="addInput" class="button" style="display:inline-block;text-decoration:none;padding:8px 18px"><i class="fa fa-plus"></i> Adicionar Criança</a></p>
			<center><input type="submit" value="<?php echo ((float) $rd['valor'] == 0) ? 'Cadastre-se' : 'Reservar'; ?>" class="button button_compra"<?php echo $lotado ? ' disabled style="background:#bebebe;color:#696969"' : ''; ?>></center>
		</form>
	</div>
<script>
(function(){
  var n = 1, box = document.getElementById('dynamicDiv');
  document.getElementById('addInput').addEventListener('click', function(e){
    e.preventDefault();
    var d = document.createElement('div'); d.className = 'crianca-bloco';
    d.innerHTML = '<div class="linha2"><div class="campo" style="flex:3 1 240px"><input type="text" name="crianca[]" class="contato" placeholder="Nome Completo da Criança" maxlength="50" required></div>'
      + '<div class="campo"><input type="text" name="nascimento[]" class="contato data" placeholder="Nascimento (dd/mm/aaaa)" required inputmode="numeric"></div></div>'
      + '<div class="grupo-radio">*A criança tem TEA? <label><input type="radio" name="tea['+n+']" value="S" required> Sim</label> <label><input type="radio" name="tea['+n+']" value="N"> Não</label></div>'
      + '<div class="grupo-radio">*Restrição alimentar? <label><input type="radio" name="alimentar['+n+']" value="S" required> Sim</label> <label><input type="radio" name="alimentar['+n+']" value="N"> Não</label>'
      + '<input type="text" name="tipo[]" class="contato" placeholder="Se sim, qual?" maxlength="50" style="max-width:240px;margin-left:8px"></div>'
      + '<a href="#" class="rem-crianca" style="color:#b00020"><i class="fa fa-times"></i> Remover</a>';
    box.appendChild(d); n++; $(d).find('.data').mask('99/99/9999');
  });
  box.addEventListener('click', function(e){ var a = e.target.closest('.rem-crianca'); if (a) { e.preventDefault(); a.parentNode.parentNode.removeChild(a.parentNode); } });
})();
</script>
<?php } ?>
</div><!--FIM CORPO-->
<?php include 'footer.php'; ?>
