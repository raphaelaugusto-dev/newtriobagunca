<?php require_once __DIR__ . '/_base.php'; require_once __DIR__ . '/_aniv.php';
$meses = aniv_meses(); $mesAtual = (int) date('n');
$mes = isset($_GET['mes']) ? (int) $_GET['mes'] : $mesAtual; if ($mes < 1 || $mes > 12) { $mes = $mesAtual; }
$opts = array('apartir' => 'A partir de hoje', 'todos' => 'Todos do mês', 'hoje' => 'Aniversariantes do dia', 'passaram' => 'Já passaram', 'futuros' => 'Próximos (ainda vão fazer)');
$st = isset($_GET['st']) && isset($opts[$_GET['st']]) ? $_GET['st'] : 'todos';
$lista = array_values(array_filter(aniv_do_mes($mes), function ($a) use ($st) {
    switch ($st) { case 'apartir': return $a['status'] !== 'passou'; case 'hoje': return $a['status'] === 'hoje'; case 'passaram': return $a['status'] === 'passou'; case 'futuros': return $a['status'] === 'futuro'; default: return true; }
}));
panel_head('Aniversariantes', 'fa-birthday-cake');
$sel = function ($nome, $itens, $atual) { $h = '<select class="sel" name="' . $nome . '" onchange="' . ($nome === 'mes' ? 'var s=this.form.st;if(+this.value!==' . (int) date('n') . '){s.value=\'todos\'}' : '') . 'this.form.submit()">'; foreach ($itens as $k => $v) { $h .= '<option value="' . sec_h($k) . '"' . ((string) $k === (string) $atual ? ' selected' : '') . '>' . sec_h($v) . '</option>'; } return $h . '</select>'; };
?>
<form method="get" class="aniv-filtro card">
	<label><span class="lb2">Mês</span><?php echo $sel('mes', $meses, $mes); ?></label>
	<label><span class="lb2">Mostrar</span><?php echo $sel('st', $opts, $st); ?></label>
	<div class="aniv-res"><b><?php echo count($lista); ?></b> aniversariante(s) em <?php echo sec_h($meses[$mes]); ?><?php echo $mes === $mesAtual ? ' <small>(hoje é dia ' . date('d/m') . ')</small>' : ''; ?></div>
</form>
<?php if (!$lista) { echo '<div class="card vazio"><i class="fa fa-birthday-cake"></i><p>Nenhum aniversariante para este filtro.</p></div>'; }
else { ?>
<div class="card tabela-wrap"><table class="tb aniv-tb"><thead><tr><th>Dia</th><th>Aniversariante</th><th>Idade</th><th>E-mail</th><th>Celular</th><th class="acoes">Ação</th></tr></thead><tbody>
<?php foreach ($lista as $a) {
    $hoje = $a['status'] === 'hoje';
    echo '<tr class="' . ($hoje ? 'aniv-hoje' : ($a['status'] === 'passou' ? 'aniv-passou' : '')) . '"><td><span class="aniv-dia">' . sprintf('%02d', $a['dia']) . '</span></td>'
        . '<td><b>' . sec_h($a['nome']) . '</b>' . ($a['tipo'] === 'filho' ? ' <span class="tag">👶 filho(a) de ' . sec_h($a['resp']) . '</span>' : '') . ($hoje ? ' <span class="tag amar aniv-tag">🎂 Hoje!</span>' : ($a['status'] === 'passou' ? ' <span class="tag cinza">já passou</span>' : '')) . '</td>'
        . '<td>' . ($hoje ? 'Faz <b>' . (int) $a['idade'] . '</b> anos' : (int) $a['idade'] . ' anos') . '</td><td>' . sec_h($a['email']) . '</td><td>' . sec_h($a['cel']) . '</td><td class="acoes">';
    if ($hoje && aniv_enviado($a)) { echo '<span class="btn desab" aria-disabled="true"><i class="fa fa-check-circle"></i> E-mail de aniversário já enviado</span>'; }
    elseif ($hoje) { echo $a['email_ok'] ? '<a class="btn verde" href="emails.php?' . ($a['tipo'] === 'filho' ? 'anivf' : 'aniv') . '=' . (int) $a['id'] . '"><i class="fa fa-envelope"></i> Enviar e-mail de aniversário</a>' : '<small class="mut">Sem e-mail válido</small>'; }
    echo '</td></tr>';
} ?>
</tbody></table></div>
<?php } panel_foot();
