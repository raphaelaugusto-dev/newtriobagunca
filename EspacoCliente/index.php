<?php
require_once __DIR__ . '/../processos/config.php';
require_once __DIR__ . '/../processos/connection.php';
require_once __DIR__ . '/../processos/database.php';
require_once __DIR__ . '/../processos/helpers.php';
require_client('../LoginCliente');
$id = (int) $_SESSION['id_cli'];
// crianças inscritas por este cliente, agrupadas por evento
$cri = DBRead('crianca_evento', 'WHERE id_cliente = ? ORDER BY id_crianca', '*', array($id));
$porEvento = array(); if ($cri) { foreach ($cri as $c) { $porEvento[(int) $c['id_evento']][] = $c; } }
$eventos = array();
if ($porEvento) {
    $ids = array_keys($porEvento);
    $r = DBRead('agenda', 'WHERE id_agenda IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', '*', $ids);
    if ($r) { foreach ($r as $e) { $eventos[(int) $e['id_agenda']] = $e; } }
}
$hoje = date('Y-m-d'); $prox = array(); $pass = array();
foreach ($eventos as $e) {
    $fim = (!empty($e['data_final']) && $e['data_final'] !== '0000-00-00') ? $e['data_final'] : $e['data_inicio'];
    if ($fim >= $hoje) { $prox[] = $e; } else { $pass[] = $e; }
}
usort($prox, function ($a, $b) { return strcmp($a['data_inicio'] . $a['hora_inicio'], $b['data_inicio'] . $b['hora_inicio']); });
usort($pass, function ($a, $b) { return strcmp($b['data_inicio'] . $b['hora_inicio'], $a['data_inicio'] . $a['hora_inicio']); });
$card = function ($e, $futuro) use ($porEvento) {
    $h = '<div class="reserva' . ($futuro ? '' : ' passada') . '"><div class="reserva-topo"><h3>' . sec_h($e['evento']) . '</h3><span class="reserva-tag ' . ($futuro ? 'ok' : 'fim') . '">' . ($futuro ? 'Reserva confirmada' : 'Evento realizado') . '</span></div>'
       . '<div class="reserva-info"><span><i class="fa fa-calendar"></i> ' . data_br($e['data_inicio']) . ' - ' . semana_pt($e['data_inicio']) . '</span>'
       . '<span><i class="fa fa-clock-o"></i> ' . sec_h($e['hora_inicio']) . ' às ' . sec_h($e['hora_termino']) . '</span>'
       . '<span><i class="fa fa-map-marker"></i> ' . sec_h($e['local'] === 'Externo' ? $e['endereco'] : $e['local']) . '</span>'
       . '<span><i class="fa fa-ticket"></i> ' . (((float) $e['valor'] == 0) ? 'Grátis' : moeda_br($e['valor'])) . '</span></div>'
       . '<div class="reserva-cri"><b>Crianças inscritas:</b> ';
    foreach ($porEvento[(int) $e['id_agenda']] as $c) {
        $h .= '<span class="chip-cri">' . sec_h($c['nome_crianca']) . ($c['tea'] === 'S' ? ' <small>TEA</small>' : '') . ($c['restricao_alimentar'] === 'S' ? ' <small>restrição alimentar' . ($c['tipo_restricao'] !== '' ? ': ' . sec_h($c['tipo_restricao']) : '') . '</small>' : '') . '</span>';
    }
    $h .= '</div>';
    if ($futuro && $e['local'] === 'Espaço Bagunça' && (int) $e['status'] === 1) { $h .= '<div class="reserva-acoes"><a href="reservar.php?id=' . (int) $e['id_agenda'] . '" class="btn-mini"><i class="fa fa-plus"></i> Adicionar criança</a></div>'; }
    return $h . '</div>';
};
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
	<div class="texto">
		<div id="titulos">MINHAS RESERVAS</div>
<?php if (!$eventos) { ?>
		<div class="reservas-vazio"><i class="fa fa-calendar-o"></i><p>Você ainda não tem nenhuma reserva.</p><a href="agendas.php" class="button" style="display:inline-block;text-decoration:none;padding:10px 22px">Ver agendas do Espaço Bagunça</a></div>
<?php } else {
    if ($prox) { echo '<h2 class="reservas-sub">Próximos eventos</h2>'; foreach ($prox as $e) { echo $card($e, true); } }
    if ($pass) { echo '<h2 class="reservas-sub">Eventos anteriores</h2>'; foreach ($pass as $e) { echo $card($e, false); } }
    echo '<p style="text-align:center;margin-top:14px"><a href="agendas.php" class="btn-mini"><i class="fa fa-calendar"></i> Ver agendas do Espaço Bagunça</a></p>';
} ?>
	</div>
</div><!--FIM CORPO-->
<?php include 'footer.php'; ?>
