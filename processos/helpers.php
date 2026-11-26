<?php
/** Utilidades de formatação compartilhadas. */
function data_br($d) { if (!$d || $d === '0000-00-00') { return ''; } $t = strtotime($d); return $t ? date('d/m/Y', $t) : ''; }
function semana_pt($d) { $s = array('Domingo', 'Segunda-Feira', 'Terça-Feira', 'Quarta-Feira', 'Quinta-Feira', 'Sexta-Feira', 'Sábado'); $t = strtotime($d); return $t ? $s[(int) date('w', $t)] : ''; }
function data_iso($br) { // dd/mm/aaaa -> aaaa-mm-dd (ou '' se inválida)
    if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', trim((string) $br), $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) { return "$m[3]-$m[2]-$m[1]"; }
    if (preg_match('#^\d{4}-\d{2}-\d{2}$#', trim((string) $br))) { return trim($br); }
    return '';
}
function moeda_num($s) { $s = trim((string) $s); if ($s === '') { return 0; } if (strpos($s, ',') !== false) { $s = str_replace('.', '', $s); $s = str_replace(',', '.', $s); } return (float) preg_replace('/[^0-9.]/', '', $s); }
function moeda_br($n) { return 'R$ ' . number_format((float) $n, 2, ',', '.'); }
function evento_card(array $rd, $url = null, $imgBase = 'img/eventos/') {
    if ($url === null) { $url = 'evento_detalhe?id=' . (int) $rd['id_agenda']; } else { $url .= (int) $rd['id_agenda']; }
    $h = '<a href="' . $url . '" class="event">';
    if (!empty($rd['capa_evento'])) { $h .= '<div class="capa_evento"><img src="' . $imgBase . sec_h(rawurlencode($rd['capa_evento'])) . '" alt="' . sec_h($rd['evento']) . '" loading="lazy"></div>'; }
    else {
        $h .= '<div class="capa_evento sem-capa"><b>' . sec_h($rd['evento']) . '</b><span><i class="fa fa-calendar"></i> ' . data_br($rd['data_inicio']);
        if (!empty($rd['data_final']) && $rd['data_final'] !== '0000-00-00') { $h .= ' até ' . data_br($rd['data_final']); }
        $h .= '</span><span><i class="fa fa-clock-o"></i> ' . sec_h($rd['hora_inicio']) . ' às ' . sec_h($rd['hora_termino']) . '</span></div>';
    }
    return $h . '</a>';
}
function eventos_lista($where, array $bind, $order, $titulo, $vazio, $base = '', $cardUrl = null, $imgBase = 'img/eventos/') {
    global $pg, $numreg, $countTotal;
    $numreg = 12; $pg = page_num();
    $countTotal = DBCount('agenda', $where, $bind);
    $ev = DBRead('agenda', $where . ' ORDER BY ' . $order . ' LIMIT ' . (int) (($pg - 1) * $numreg) . ', ' . (int) $numreg, '*', $bind);
    echo '<div class="eventos-grid">';
    if ($ev) { foreach ($ev as $rd) { echo evento_card($rd, $cardUrl, $imgBase); } } else { echo '<p class="vazio">' . sec_h($vazio) . '</p>'; }
    echo '</div><div id="paginacao">';
    if ($countTotal > $numreg) { include __DIR__ . '/../paginacao.php'; }
    echo '</div>';
}
