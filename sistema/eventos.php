<?php require_once __DIR__ . '/_base.php';
$per = 15; $pg = page_num();
$f = isset($_GET['f']) ? $_GET['f'] : 'prox';
$hoje = date('Y-m-d');
if ($f === 'ant') { $w = 'WHERE COALESCE(NULLIF(data_final, "0000-00-00"), data_inicio) < ?'; $ord = 'data_inicio DESC'; }
elseif ($f === 'todos') { $w = 'WHERE ? = ?'; $ord = 'data_inicio DESC'; }
else { $f = 'prox'; $w = 'WHERE COALESCE(NULLIF(data_final, "0000-00-00"), data_inicio) >= ?'; $ord = 'data_inicio ASC'; }
$b = $f === 'todos' ? array('1', '1') : array($hoje);
$total = DBCount('agenda', $w, $b);
$rows = DBRead('agenda', $w . ' ORDER BY ' . $ord . ' LIMIT ' . (int) (($pg - 1) * $per) . ', ' . $per, '*', $b);
$o = array('prox' => 'Próximos eventos', 'ant' => 'Eventos anteriores', 'todos' => 'Todos os eventos');
$sel = '<form method="get" style="margin:0"><select class="sel" name="f" onchange="this.form.submit()" aria-label="Filtro">';
foreach ($o as $k => $n) { $sel .= '<option value="' . $k . '"' . ($k === $f ? ' selected' : '') . '>' . $n . '</option>'; }
panel_head('Eventos Trio Bagunça', 'fa-calendar', $sel . '</select></form>' . panel_btn_novo('evento_form.php', 'Cadastrar evento'));
echo '<div class="contagem">' . $total . ' evento(s)</div>';
if (!$rows) { echo panel_vazio('Nenhum evento encontrado.', 'fa-calendar'); }
else {
    echo '<div class="tabela-wrap"><table class="tb"><thead><tr><th>Data</th><th>Horário</th><th>Evento</th><th>Local</th><th>Vagas</th><th>Status</th><th class="acoes">Ações</th></tr></thead><tbody>';
    $back = 'eventos.php?' . http_build_query(array('f' => $f, 'pg' => $pg));
    foreach ($rows as $r) {
        $lista = $r['local'] === 'Externo' ? '<span class="ib" style="opacity:.35" title="Evento externo não tem lista"><i class="fa fa-list-ul"></i></span>' : '<a class="ib" href="lista_evento.php?id=' . (int) $r['id_agenda'] . '" title="Lista de participantes"><i class="fa fa-list-ul"></i></a>';
        echo '<tr><td>' . data_br($r['data_inicio']) . '</td><td>' . sec_h($r['hora_inicio']) . ' às ' . sec_h($r['hora_termino']) . '</td><td><b>' . sec_h($r['evento']) . '</b></td><td>' . sec_h($r['local']) . '</td>'
           . '<td>' . (int) $r['inscritos'] . '/' . (int) $r['qtd'] . '</td><td><span class="tag ' . ((int) $r['status'] === 1 ? 'verde' : 'verm') . '">' . ((int) $r['status'] === 1 ? 'Ativo' : 'Desativado') . '</span></td>'
           . '<td class="acoes">' . $lista . panel_edit('evento_form.php?id=' . (int) $r['id_agenda']) . panel_del('evento', $r['id_agenda'], $back, 'Deseja realmente excluir este evento?') . '</td></tr>';
    }
    echo '</tbody></table></div>';
    panel_pager($total, $per, 'f=' . $f);
}
panel_foot();
