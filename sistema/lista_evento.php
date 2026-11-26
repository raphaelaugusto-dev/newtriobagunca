<?php require_once __DIR__ . '/_base.php';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$ev = DBRead('agenda', 'WHERE id_agenda = ?', '*', array($id));
if (!$ev) { ui_go('Evento não encontrado.', 'eventos.php', 'erro'); }
$ev = $ev[0];
panel_head('Lista: ' . $ev['evento'], 'fa-list-ul', '<a class="btn sec" href="eventos.php"><i class="fa fa-arrow-left"></i> Voltar</a><button class="btn" type="button" onclick="window.print()"><i class="fa fa-print"></i> Imprimir</button>');
echo '<div class="contagem">' . data_br($ev['data_inicio']) . ' &middot; ' . sec_h($ev['hora_inicio']) . ' às ' . sec_h($ev['hora_termino']) . ' &middot; ' . (int) $ev['inscritos'] . '/' . (int) $ev['qtd'] . ' vagas</div>';
$lista = DBRead('crianca_evento', 'WHERE id_evento = ? ORDER BY nome_crianca ASC', '*', array($id));
if (!$lista) { echo panel_vazio('Nenhuma criança cadastrada para este evento.', 'fa-child'); panel_foot(); exit; }
$outros = DBRead('agenda', "WHERE local = 'Espaço Bagunça' AND id_agenda <> ? ORDER BY data_inicio DESC LIMIT 60", '*', array($id));
echo '<div class="tabela-wrap"><table class="tb"><thead><tr><th>#</th><th>Criança</th><th>Responsável</th><th>Idade</th><th>Observações</th><th>Remanejar</th><th class="acoes">Excluir</th></tr></thead><tbody>';
$n = 1; $back = 'lista_evento.php?id=' . $id;
foreach ($lista as $li) {
    $cli = DBRead('clientes', 'WHERE id_cli = ?', 'nome_cli', array($li['id_cliente']));
    $idade = ($li['nascimento'] && $li['nascimento'] !== '0000-00-00') ? (int) date_diff(date_create($li['nascimento']), date_create('today'))->y : '';
    $obs = array(); if ($li['tea'] === 'S') { $obs[] = 'TEA (Espectro Autista)'; } if ($li['restricao_alimentar'] === 'S') { $obs[] = 'Restrição alimentar: ' . $li['tipo_restricao']; }
    $sel = '';
    if ($outros) {
        $sel = '<form method="post" action="../processos/remaneja_crianca_evento.php" style="margin:0;display:flex;gap:4px">' . csrf_field() . '<input type="hidden" name="id_crianca" value="' . (int) $li['id_crianca'] . '"><input type="hidden" name="id_origem" value="' . $id . '"><select class="sel" name="remanejamento" style="max-width:190px">';
        foreach ($outros as $o) { $sel .= '<option value="' . (int) $o['id_agenda'] . '">' . data_br($o['data_inicio']) . ' ' . sec_h($o['hora_inicio']) . ' - ' . sec_h($o['evento']) . '</option>'; }
        $sel .= '</select><button class="btn sec peq" type="submit">OK</button></form>';
    }
    echo '<tr><td>' . $n++ . '</td><td><b>' . sec_h($li['nome_crianca']) . '</b></td><td>' . sec_h($cli ? $cli[0]['nome_cli'] : '—') . '</td><td>' . $idade . '</td><td style="color:#8b0000;font-size:12px">' . sec_h(implode(' | ', $obs)) . '</td><td>' . $sel . '</td><td class="acoes">' . panel_del('crianca', $li['id_crianca'], $back, 'Excluir esta criança do evento?') . '</td></tr>';
}
echo '</tbody></table></div>';
panel_foot();
