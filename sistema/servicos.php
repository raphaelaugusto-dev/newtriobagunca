<?php
require_once __DIR__ . '/_base.php'; require_once __DIR__ . '/_tipos.php';
$tipos = servico_tipos();
$sel = isset($_GET['tipo']) && isset($tipos[$_GET['tipo']]) ? $_GET['tipo'] : '';
$per = 16; $pg = page_num();
if ($sel !== '') { $vals = $tipos[$sel]; $w = 'WHERE tipo_servico IN (' . implode(',', array_fill(0, count($vals), '?')) . ')'; $b = $vals; } else { $w = ''; $b = array(); }
$total = DBCount('servicos', $w, $b);
$rows = DBRead('servicos', $w . ' ORDER BY id_servico DESC LIMIT ' . (int) (($pg - 1) * $per) . ', ' . $per, '*', $b);
$opts = '<select class="sel" name="tipo" onchange="this.form.submit()" aria-label="Filtrar por serviço"><option value="">Todos os serviços</option>';
foreach ($tipos as $k => $v) { $opts .= '<option value="' . sec_h($k) . '"' . ($k === $sel ? ' selected' : '') . '>' . sec_h($k) . '</option>'; }
$opts .= '</select>';
panel_head('Nossos Serviços', 'fa-star', '<form method="get" style="margin:0">' . $opts . '</form>' . panel_btn_novo('servico_form.php' . ($sel !== '' ? '?tipo=' . urlencode($sel) : ''), 'Cadastrar serviço'));
echo '<div class="contagem">' . ($sel !== '' ? sec_h($sel) . ': ' : '') . $total . ' foto(s)</div>';
if (!$rows) { echo panel_vazio($sel !== '' ? 'Nenhuma foto cadastrada para este serviço.' : 'Nenhuma foto cadastrada ainda.', 'fa-picture-o'); }
else {
    echo '<div class="fotos">';
    $back = 'servicos.php?' . http_build_query(array_filter(array('tipo' => $sel, 'pg' => $pg > 1 ? $pg : '')));
    foreach ($rows as $r) {
        $img = '../img/servicos/' . rawurlencode($r['imagem_servico']);
        echo '<div class="foto"><a class="th" href="' . sec_h($img) . '" data-lightbox="s" title="' . sec_h($r['nome_servico']) . '"><img src="' . sec_h($img) . '" alt="" loading="lazy"></a>'
           . '<div class="leg"><span title="' . sec_h($r['tipo_servico']) . '">' . sec_h($r['nome_servico'] !== '' ? $r['nome_servico'] : $r['tipo_servico']) . '</span>'
           . panel_edit('servico_form.php?id=' . (int) $r['id_servico']) . panel_del('servico', $r['id_servico'], $back, 'Deseja realmente excluir esta foto?') . '</div></div>';
    }
    echo '</div>';
    panel_pager($total, $per, $sel !== '' ? 'tipo=' . urlencode($sel) : '');
}
panel_foot();
