<?php
/** Logs e relatórios: um submenu por módulo do site/painel (resumo, relatório específico e registro de atividades). */
require_once __DIR__ . '/_base.php'; require_once __DIR__ . '/../processos/descadastro.php'; desc_garantir();
require_once __DIR__ . '/_aniv.php';
require_once __DIR__ . '/../processos/cliente.php';
log_garantir_tabela(); cliente_garantir_schema(); // cria sozinho o que faltar (logs_sistema, origem_cadastro, ...)
$mods = log_modulos();
$m = isset($_GET['m']) && isset($mods[$_GET['m']]) ? $_GET['m'] : 'geral';
$aba = (isset($_GET['v']) && $_GET['v'] === 'logs') ? 'logs' : 'rel';
$icons = array('geral' => 'fa-tachometer', 'clientes' => 'fa-users', 'emails' => 'fa-envelope', 'acessos' => 'fa-sign-in', 'usuarios' => 'fa-lock', 'eventos' => 'fa-calendar', 'aniversarios' => 'fa-birthday-cake',
    'banners' => 'fa-picture-o', 'servicos' => 'fa-star', 'galeria' => 'fa-camera', 'recados' => 'fa-comments', 'google' => 'fa-google', 'indicacoes' => 'fa-bullhorn', 'logos' => 'fa-handshake-o', 'site' => 'fa-globe', 'erros' => 'fa-exclamation-triangle');
// ---- período e filtros
$hoje = date('Y-m-d');
$de = isset($_GET['de']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['de']) ? $_GET['de'] : date('Y-m-d', strtotime('-29 days'));
$ate = isset($_GET['ate']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['ate']) ? $_GET['ate'] : $hoje;
if ($de > $ate) { $t = $de; $de = $ate; $ate = $t; }
$ini = $de . ' 00:00:00'; $fim = date('Y-m-d', strtotime($ate . ' +1 day')) . ' 00:00:00';
$nivel = isset($_GET['nivel']) && in_array($_GET['nivel'], array('sucesso', 'info', 'aviso', 'erro'), true) ? $_GET['nivel'] : '';
$q = isset($_GET['q']) ? mb_substr(trim((string) $_GET['q']), 0, 60) : '';
$per = 20; $pg = page_num();
$qs = array('m' => $m, 'v' => $aba, 'de' => $de, 'ate' => $ate, 'nivel' => $nivel, 'q' => $q);
$extra = http_build_query(array_filter($qs, function ($x) { return $x !== ''; }));

function rel_tag($n) { $c = array('sucesso' => 'ok', 'info' => 'info', 'aviso' => 'av', 'erro' => 'er'); $r = array('sucesso' => 'Sucesso', 'info' => 'Info', 'aviso' => 'Aviso', 'erro' => 'Erro'); return '<span class="lv ' . (isset($c[$n]) ? $c[$n] : 'info') . '">' . sec_h(isset($r[$n]) ? $r[$n] : $n) . '</span>'; }
function rel_usr($u) { return preg_match('/^Master( \(master\))?$/i', trim((string) $u)) ? '' : $u; }
function rel_dt($d) { $t = strtotime($d); return $t ? date('d/m/Y H:i', $t) : ''; }
function rel_card($icon, $valor, $rotulo, $cls = '') { return '<div class="rc ' . $cls . '"><i class="fa ' . $icon . '"></i><div><b>' . $valor . '</b><span>' . sec_h($rotulo) . '</span></div></div>'; }
function rel_cards(array $c) { return '<div class="rcs">' . implode('', $c) . '</div>'; }
function rel_conta_niveis($where, array $b) {
    $o = array('sucesso' => 0, 'info' => 0, 'aviso' => 0, 'erro' => 0, 'total' => 0);
    $r = DBRead('logs_sistema', $where . ' GROUP BY nivel', 'nivel, COUNT(*) AS n', $b);
    if ($r) { foreach ($r as $x) { if (isset($o[$x['nivel']])) { $o[$x['nivel']] = (int) $x['n']; } $o['total'] += (int) $x['n']; } }
    return $o;
}
function rel_acao($mod, $acao, $ini, $fim, $nivel = '') {
    return DBCount('logs_sistema', 'WHERE modulo = ? AND acao = ? AND criado >= ? AND criado < ?' . ($nivel !== '' ? ' AND nivel = ?' : ''), $nivel !== '' ? array($mod, $acao, $ini, $fim, $nivel) : array($mod, $acao, $ini, $fim));
}
function rel_usuarios_nomes() { $o = array(); $r = DBRead('usuario', '', 'id_usuario, nome_usuario'); if ($r) { foreach ($r as $x) { $o[(int) $x['id_usuario']] = $x['nome_usuario']; } } return $o; }
/** Gráfico de barras por dia (CSS puro). $series: array(rótulo => array('Y-m-d' => n)), cores por posição. */
function rel_grafico($titulo, $de, $ate, array $series) {
    $dias = array(); for ($t = strtotime($de); $t <= strtotime($ate) && count($dias) < 92; $t += 86400) { $dias[] = date('Y-m-d', $t); }
    $max = 1; foreach ($series as $s) { foreach ($dias as $d) { $max = max($max, isset($s[$d]) ? $s[$d] : 0); } }
    $cores = array('#1fa0e4', '#d62d3a', '#7fb21a');
    $h = '<div class="card rg"><h3>' . sec_h($titulo) . '</h3><div class="rg-leg">'; $i = 0;
    foreach ($series as $nome => $s) { $h .= '<span><i style="background:' . $cores[$i++ % 3] . '"></i>' . sec_h($nome) . '</span>'; }
    $h .= '</div><div class="rg-box">';
    foreach ($dias as $d) {
        $h .= '<div class="rg-col" title="' . sec_h(date('d/m/Y', strtotime($d))) . '">'; $i = 0; $tip = array();
        foreach ($series as $nome => $s) { $v = isset($s[$d]) ? $s[$d] : 0; $h .= '<u style="height:' . ($v ? max(3, round($v / $max * 100)) : 0) . '%;background:' . $cores[$i++ % 3] . '"></u>'; $tip[] = $nome . ': ' . $v; }
        $h .= '<small>' . date('d', strtotime($d)) . '</small><em>' . sec_h(date('d/m', strtotime($d)) . ' — ' . implode(' · ', $tip)) . '</em></div>';
    }
    return $h . '</div></div>';
}
/** Relatório de avaliações (estrelas) dos recados do site */
function rel_avaliacoes($de, $ate, $extra, $per) {
    recados_garantir_coluna();
    $todos = DBRead('recados', 'WHERE estrelas > 0 ORDER BY id_recado DESC', 'id_recado, nome_recado, recado, data_hora, aprovacao, estrelas');
    $todos = $todos ? $todos : array(); $semNota = DBCount('recados', 'WHERE estrelas = 0');
    $rows = array(); $dist = array(1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0); $soma = 0; $porDia = array(); $pub = 0; $porMes = array();
    foreach ($todos as $r) {
        $t = DateTime::createFromFormat('d/m/Y H:i:s', $r['data_hora']); if (!$t) { $t = DateTime::createFromFormat('d/m/Y H:i', $r['data_hora']); }
        $dia = $t ? $t->format('Y-m-d') : ''; $r['_dia'] = $dia;
        if ($dia === '' || $dia < $de || $dia > $ate) { continue; }
        $rows[] = $r; $n = (int) $r['estrelas']; $dist[$n]++; $soma += $n; $porDia[$dia] = (isset($porDia[$dia]) ? $porDia[$dia] : 0) + 1;
        if ($r['aprovacao'] === 'Sim') { $pub++; }
    }
    $tot = count($rows); $media = $tot ? $soma / $tot : 0;
    $geralSoma = 0; foreach ($todos as $r) { $geralSoma += (int) $r['estrelas']; } $geralMedia = $todos ? $geralSoma / count($todos) : 0;
    echo '<h3 class="rel-h">Avaliações por estrelas</h3>';
    echo rel_cards(array(
        rel_card('fa-star', $tot ? number_format($media, 2, ',', '') : '—', 'Média no período', 'av'),
        rel_card('fa-star-half-o', $todos ? number_format($geralMedia, 2, ',', '') : '—', 'Média geral (todos os tempos)'),
        rel_card('fa-comments', $tot, 'Avaliações no período'),
        rel_card('fa-thumbs-up', $tot ? round(($dist[4] + $dist[5]) / $tot * 100) . '%' : '—', 'Notas 4 e 5 (satisfeitos)', 'ok'),
        rel_card('fa-thumbs-down', $tot ? round(($dist[1] + $dist[2]) / $tot * 100) . '%' : '—', 'Notas 1 e 2 (atenção)', 'er'),
        rel_card('fa-eye', $pub, 'Avaliações publicadas no site'),
        rel_card('fa-question-circle', $semNota, 'Recados antigos sem nota'),
    ));
    $max = max(1, max($dist));
    echo '<div class="card rg"><h3>Distribuição das notas</h3>';
    for ($i = 5; $i >= 1; $i--) {
        $pc = $tot ? round($dist[$i] / $tot * 100) : 0;
        echo '<div style="display:flex;align-items:center;gap:10px;margin:7px 0"><span style="width:62px;color:#e8a800;white-space:nowrap">' . $i . ' ★</span><div style="flex:1;background:#eaf2f7;border-radius:999px;height:18px;overflow:hidden"><div style="width:' . round($dist[$i] / $max * 100) . '%;height:100%;background:' . ($i >= 4 ? '#7fb21a' : ($i == 3 ? '#e8a800' : '#d62d3a')) . ';border-radius:999px"></div></div><b style="width:90px;text-align:right">' . $dist[$i] . ' <small style="font-weight:400;color:#5a7488">(' . $pc . '%)</small></b></div>';
    }
    echo '</div>';
    echo rel_grafico('Avaliações recebidas por dia', $de, $ate, array('Avaliações' => $porDia));
    echo '<h3 class="rel-h">Todas as avaliações do período</h3>';
    if (!$rows) { echo panel_vazio('Nenhuma avaliação neste período.', 'fa-star-o'); return; }
    global $pg; $pg = page_num(); $slice = array_slice($rows, ($pg - 1) * $per, $per);
    echo '<div class="card tabela-wrap"><table class="tb"><thead><tr><th>Data</th><th>Nome</th><th>Nota</th><th>Situação</th><th>Comentário</th></tr></thead><tbody>';
    foreach ($slice as $r) {
        echo '<tr><td>' . sec_h($r['data_hora']) . '</td><td>' . sec_h($r['nome_recado']) . '</td><td style="color:#e8a800;white-space:nowrap">' . str_repeat('★', (int) $r['estrelas']) . '<span style="color:#ccd8e0">' . str_repeat('★', 5 - (int) $r['estrelas']) . '</span></td><td>' . ($r['aprovacao'] === 'Sim' ? '<span class="lv ok">Publicado</span>' : '<span class="lv av">Aguardando</span>') . '</td><td>' . sec_h(mb_strimwidth($r['recado'], 0, 120, '…')) . '</td></tr>';
    }
    echo '</tbody></table></div>';
    panel_pager(count($rows), $per, $extra);
}
function rel_por_dia(array $linhas, $campo) { $o = array(); foreach ($linhas as $l) { $d = substr($l[$campo], 0, 10); $o[$d] = (isset($o[$d]) ? $o[$d] : 0) + 1; } return $o; }
function rel_detalhes($j) {
    if (!$j) { return ''; } $a = json_decode($j, true); if (!is_array($a)) { return ''; }
    $p = array(); foreach ($a as $k => $v) { if (is_scalar($v) && $v !== '') { $p[] = sec_h($k) . ': ' . sec_h($v); } }
    return $p ? '<small class="det">' . implode(' · ', $p) . '</small>' : '';
}
function rel_logs_where(array $mod, $ini, $fim, $nivel, $q) {
    $w = 'WHERE criado >= ? AND criado < ?'; $b = array($ini, $fim);
    if ($mod) { $w .= ' AND modulo IN (' . implode(',', array_fill(0, count($mod), '?')) . ')'; $b = array_merge($b, $mod); }
    if ($nivel !== '') { $w .= ' AND nivel = ?'; $b[] = $nivel; }
    if ($q !== '') { $w .= ' AND (descricao LIKE ? OR usuario LIKE ? OR acao LIKE ? OR ip LIKE ?)'; $l = '%' . $q . '%'; $b = array_merge($b, array($l, $l, $l, $l)); }
    return array($w, $b);
}
function rel_tabela_logs($w, array $b, $pg, $per, $extra, $comModulo = false) {
    $mods = log_modulos();
    $total = DBCount('logs_sistema', $w, $b);
    $rows = DBRead('logs_sistema', $w . ' ORDER BY id_log DESC LIMIT ' . (int) (($pg - 1) * $per) . ', ' . (int) $per, '*', $b);
    if (!$rows) { echo panel_vazio('Nenhum registro neste período e filtro.', 'fa-list-alt'); return; }
    echo '<div class="card tabela-wrap"><table class="tb rel-tb"><thead><tr><th>Data/hora</th><th>Nível</th>' . ($comModulo ? '<th>Módulo</th>' : '') . '<th>Ação</th><th>Descrição</th><th>Quem</th><th>IP</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr class="nv-' . sec_h($r['nivel']) . '"><td class="nw">' . sec_h(rel_dt($r['criado'])) . '</td><td>' . rel_tag($r['nivel']) . '</td>'
           . ($comModulo ? '<td>' . sec_h(isset($mods[$r['modulo']]) ? $mods[$r['modulo']] : $r['modulo']) . '</td>' : '')
           . '<td class="nw"><code>' . sec_h($r['acao']) . '</code></td><td>' . sec_h($r['descricao']) . rel_detalhes($r['detalhes']) . '</td><td>' . sec_h(rel_usr($r['usuario'])) . '</td><td class="nw">' . sec_h($r['ip']) . '</td></tr>';
    }
    echo '</tbody></table></div>';
    panel_pager($total, $per, $extra);
}
// ---- módulos que cada submenu agrega no registro
$logMods = array($m);
if ($m === 'geral') { $logMods = array(); }
if ($m === 'erros') { $logMods = array(); }
if ($m === 'eventos') { $logMods = array('eventos'); }
$nivelLogs = $m === 'erros' ? 'erro' : $nivel;
list($w, $b) = rel_logs_where($logMods, $ini, $fim, $nivelLogs, $q);

// ---- exportação CSV do registro
if (isset($_GET['csv'])) {
    $rows = DBRead('logs_sistema', $w . ' ORDER BY id_log DESC LIMIT 5000', '*', $b);
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="logs-' . $m . '-' . $de . '_a_' . $ate . '.csv"');
    echo "\xEF\xBB\xBF"; $o = fopen('php://output', 'w'); fputcsv($o, array('Data/hora', 'Nível', 'Módulo', 'Ação', 'Descrição', 'Quem', 'IP', 'Detalhes'), ';');
    if ($rows) { foreach ($rows as $r) { fputcsv($o, array($r['criado'], $r['nivel'], $r['modulo'], $r['acao'], $r['descricao'], rel_usr($r['usuario']), $r['ip'], $r['detalhes']), ';'); } }
    fclose($o); exit;
}

$filtro = '<form method="get" class="rel-f"><input type="hidden" name="m" value="' . sec_h($m) . '"><input type="hidden" name="v" value="' . sec_h($aba) . '">'
    . '<label>De <input class="inp" type="date" name="de" value="' . sec_h($de) . '" max="' . $hoje . '"></label><label>Até <input class="inp" type="date" name="ate" value="' . sec_h($ate) . '" max="' . $hoje . '"></label>'
    . ($aba === 'logs' ? '<label>Nível <select class="sel" name="nivel"><option value="">Todos</option>' . implode('', array_map(function ($k, $v) use ($nivel) { return '<option value="' . $k . '"' . ($nivel === $k ? ' selected' : '') . '>' . $v . '</option>'; }, array('sucesso', 'info', 'aviso', 'erro'), array('Sucesso', 'Info', 'Aviso', 'Erro'))) . '</select></label>'
      . '<label>Buscar <input class="inp" type="search" name="q" value="' . sec_h($q) . '" placeholder="ação, texto, quem, IP"></label>' : '')
    . '<button class="btn" type="submit"><i class="fa fa-filter"></i> Filtrar</button></form>';
panel_head($mods[$m], $icons[$m], '', '');
echo '<div class="rel-top">' . $filtro . '</div>';
$tabs = '<div class="rel-tabs"><a href="?' . sec_h(http_build_query(array('m' => $m, 'de' => $de, 'ate' => $ate))) . '" class="' . ($aba === 'rel' ? 'on' : '') . '"><i class="fa fa-bar-chart"></i> Relatório</a>'
    . '<a href="?' . sec_h(http_build_query(array('m' => $m, 'v' => 'logs', 'de' => $de, 'ate' => $ate))) . '" class="' . ($aba === 'logs' ? 'on' : '') . '"><i class="fa fa-list-alt"></i> Registro de atividades</a>'
    . ($aba === 'logs' ? '<a class="csv" href="?' . sec_h($extra . '&csv=1') . '"><i class="fa fa-download"></i> Exportar CSV</a>' : '') . '</div>';
echo $tabs;
echo '<p class="rel-per">Período: <b>' . date('d/m/Y', strtotime($de)) . '</b> a <b>' . date('d/m/Y', strtotime($ate)) . '</b></p>';

if ($aba === 'logs') {
    rel_tabela_logs($w, $b, $pg, $per, $extra, in_array($m, array('geral', 'erros'), true));
    panel_foot(); exit;
}

// =================== RELATÓRIOS ESPECÍFICOS ===================
$niv = rel_conta_niveis($w, $b);
$cardsNivel = array(rel_card('fa-list-alt', $niv['total'], 'Registros no período'), rel_card('fa-check-circle', $niv['sucesso'], 'Sucessos', 'ok'), rel_card('fa-exclamation-circle', $niv['aviso'], 'Avisos', 'av'), rel_card('fa-times-circle', $niv['erro'], 'Erros', 'er'));
$unomes = rel_usuarios_nomes();

if ($m === 'geral') {
    $cl = DBRead('clientes', 'WHERE create_datetime >= ? AND create_datetime < ?', 'create_datetime, origem_cadastro', array($ini, $fim)); $cl = $cl ? $cl : array();
    $site = 0; $pn = 0; foreach ($cl as $c) { if ($c['origem_cadastro'] === 'S') { $site++; } elseif ($c['origem_cadastro'] === 'P') { $pn++; } }
    $em = DBRead('emails_enviados', 'WHERE data_envio >= ? AND data_envio < ?', 'enviados, falhas', array($ini, $fim)); $em = $em ? $em : array();
    $env = 0; $fal = 0; foreach ($em as $e) { $env += (int) $e['enviados']; $fal += (int) $e['falhas']; }
    echo rel_cards(array(
        rel_card('fa-users', DBCount('clientes'), 'Clientes no total'), rel_card('fa-user-plus', count($cl), 'Novos clientes no período'),
        rel_card('fa-globe', $site, 'Cadastrados pelo próprio cliente (site)'), rel_card('fa-id-badge', $pn, 'Cadastrados por usuário do sistema'),
        rel_card('fa-envelope', $env, 'E-mails enviados (módulo Enviar e-mail)', 'ok'), rel_card('fa-envelope-o', $fal, 'E-mails que falharam', $fal ? 'er' : ''),
        rel_card('fa-sign-in', rel_acao('acessos', 'login_painel', $ini, $fim) + rel_acao('acessos', 'login_cliente', $ini, $fim), 'Logins realizados', 'ok'),
        rel_card('fa-ban', rel_acao('acessos', 'login_falhou', $ini, $fim) + rel_acao('acessos', 'bloqueio', $ini, $fim), 'Logins com falha/bloqueio', 'av'),
    ));
    echo rel_cards($cardsNivel);
    $lg = DBRead('logs_sistema', 'WHERE criado >= ? AND criado < ? LIMIT 50000', 'criado, nivel', array($ini, $fim)); $lg = $lg ? $lg : array();
    $err = array_filter($lg, function ($x) { return $x['nivel'] === 'erro'; });
    echo rel_grafico('Cadastros de clientes por dia', $de, $ate, array('Cadastros' => rel_por_dia($cl, 'create_datetime')));
    echo rel_grafico('Atividade registrada por dia', $de, $ate, array('Registros' => rel_por_dia($lg, 'criado'), 'Erros' => rel_por_dia($err, 'criado')));
    // por módulo
    $porMod = array(); $r = DBRead('logs_sistema', 'WHERE criado >= ? AND criado < ? GROUP BY modulo, nivel', 'modulo, nivel, COUNT(*) AS n', array($ini, $fim));
    if ($r) { foreach ($r as $x) { $porMod[$x['modulo']][$x['nivel']] = (int) $x['n']; } }
    echo '<h3 class="rel-h">Atividade por módulo</h3>';
    if (!$porMod) { echo panel_vazio('Ainda não há registros neste período.', 'fa-list-alt'); }
    else {
        echo '<div class="card tabela-wrap"><table class="tb"><thead><tr><th>Módulo</th><th>Total</th><th>Sucessos</th><th>Avisos</th><th>Erros</th><th></th></tr></thead><tbody>';
        foreach ($porMod as $k => $v) { $tot = array_sum($v); echo '<tr><td><b>' . sec_h(isset($mods[$k]) ? $mods[$k] : $k) . '</b></td><td>' . $tot . '</td><td>' . (isset($v['sucesso']) ? $v['sucesso'] : 0) . '</td><td>' . (isset($v['aviso']) ? $v['aviso'] : 0) . '</td><td>' . (!empty($v['erro']) ? '<span class="lv er">' . $v['erro'] . '</span>' : 0) . '</td><td class="acoes">' . (isset($mods[$k]) && $k !== 'geral' ? '<a class="btn sec peq" href="relatorios.php?m=' . sec_h($k) . '&v=logs&de=' . $de . '&ate=' . $ate . '">Abrir</a>' : '') . '</td></tr>'; }
        echo '</tbody></table></div>';
    }
    echo '<h3 class="rel-h">Últimos erros</h3>';
    list($we, $be) = rel_logs_where(array(), $ini, $fim, 'erro', ''); rel_tabela_logs($we, $be, 1, 8, '', true);
    panel_foot(); exit;
}

if ($m === 'clientes') {
    $tot = DBCount('clientes'); $f = isset($_GET['o']) && in_array($_GET['o'], array('S', 'P', 'X'), true) ? $_GET['o'] : '';
    $cS = DBCount('clientes', "WHERE origem_cadastro = 'S'"); $cP = DBCount('clientes', "WHERE origem_cadastro = 'P'");
    echo rel_cards(array(
        rel_card('fa-users', $tot, 'Clientes cadastrados'), rel_card('fa-globe', $cS, 'Cadastrados pelo próprio cliente (site)'), rel_card('fa-id-badge', $cP, 'Cadastrados por usuário do sistema'),
        rel_card('fa-question-circle', $tot - $cS - $cP, 'Origem não registrada (anteriores ao relatório)'), rel_card('fa-hourglass-half', DBCount('clientes', "WHERE login_cli = ''"), 'Acesso pendente (ainda sem usuário/senha)', 'av'),
        rel_card('fa-whatsapp', DBCount('clientes', "WHERE aceita_whatsapp = 'S'"), 'Aceitam receber WhatsApp'), rel_card('fa-child', DBCount('clientes_filhos'), 'Filhos cadastrados'), rel_card('fa-user-plus', DBCount('clientes', "WHERE fam_nome <> ''"), 'Com outro familiar cadastrado'),
        rel_card('fa-pencil-square-o', rel_acao('clientes', 'atualizou_dados', $ini, $fim), 'Clientes que atualizaram os próprios dados (período)', 'ok'),
        rel_card('fa-ban', DBCount('clientes', 'WHERE nao_receber_email = 1'), 'Clientes que NÃO querem receber e-mails', DBCount('clientes', 'WHERE nao_receber_email = 1') ? 'er' : 'ok'),
    ));
    $wc = 'WHERE create_datetime >= ? AND create_datetime < ?'; $bc = array($ini, $fim);
    if ($f === 'S' || $f === 'P') { $wc .= ' AND origem_cadastro = ?'; $bc[] = $f; } elseif ($f === 'X') { $wc .= " AND origem_cadastro = ''"; }
    echo '<form method="get" class="rel-f" style="margin:6px 0 12px"><input type="hidden" name="m" value="clientes"><input type="hidden" name="de" value="' . $de . '"><input type="hidden" name="ate" value="' . $ate . '"><label>Origem <select class="sel" name="o" onchange="this.form.submit()"><option value="">Todas</option><option value="S"' . ($f === 'S' ? ' selected' : '') . '>Pelo site (o próprio cliente)</option><option value="P"' . ($f === 'P' ? ' selected' : '') . '>Pelo painel (usuário do sistema)</option><option value="X"' . ($f === 'X' ? ' selected' : '') . '>Não registrada</option></select></label></form>';
    $totC = DBCount('clientes', $wc, $bc);
    $rows = DBRead('clientes', $wc . ' ORDER BY id_cli DESC LIMIT ' . (int) (($pg - 1) * $per) . ', ' . $per, 'id_cli, nome_cli, email_cli, cel_cli, login_cli, create_datetime, origem_cadastro, cadastrado_por, alter_datetime', $bc);
    $fi = array(); $fr = DBRead('clientes_filhos', '', 'id_cli'); if ($fr) { foreach ($fr as $x) { $fi[(int) $x['id_cli']] = (isset($fi[(int) $x['id_cli']]) ? $fi[(int) $x['id_cli']] : 0) + 1; } }
    echo '<h3 class="rel-h">Cadastros no período (' . $totC . ')</h3>';
    if (!$rows) { echo panel_vazio('Nenhum cliente cadastrado neste período.', 'fa-users'); }
    else {
        echo '<div class="card tabela-wrap"><table class="tb rel-tb"><thead><tr><th>Cadastro</th><th>Cliente</th><th>E-mail</th><th>Celular</th><th>Origem</th><th>Cadastrado por</th><th>Acesso</th><th>Filhos</th><th>Última atualização</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $o = $r['origem_cadastro'] === 'S' ? '<span class="lv info">Site</span>' : ($r['origem_cadastro'] === 'P' ? '<span class="lv ok">Painel</span>' : '<span class="lv mut">não registrada</span>');
            $por = $r['origem_cadastro'] === 'S' ? 'O próprio cliente' : ($r['origem_cadastro'] === 'P' ? (isset($unomes[(int) $r['cadastrado_por']]) ? $unomes[(int) $r['cadastrado_por']] : ((int) $r['cadastrado_por'] === 0 ? '' : 'usuário removido')) : '—');
            echo '<tr><td class="nw">' . sec_h(rel_dt($r['create_datetime'])) . '</td><td><b>' . sec_h($r['nome_cli']) . '</b></td><td>' . sec_h($r['email_cli']) . '</td><td class="nw">' . sec_h($r['cel_cli']) . '</td><td>' . $o . '</td><td>' . sec_h($por) . '</td><td>' . ((string) $r['login_cli'] === '' ? '<span class="lv av">pendente</span>' : '<span class="lv ok">criado</span>') . '</td><td>' . (isset($fi[(int) $r['id_cli']]) ? $fi[(int) $r['id_cli']] : 0) . '</td><td class="nw">' . (!empty($r['alter_datetime']) && $r['alter_datetime'] !== '0000-00-00 00:00:00' ? sec_h(rel_dt($r['alter_datetime'])) : '—') . '</td></tr>';
        }
        echo '</tbody></table></div>'; panel_pager($totC, $per, http_build_query(array('m' => 'clientes', 'de' => $de, 'ate' => $ate, 'o' => $f)));
    }
    $at = DBRead('logs_sistema', "WHERE modulo = 'clientes' AND acao = 'atualizou_dados' AND criado >= ? AND criado < ? ORDER BY id_log DESC LIMIT 50", '*', array($ini, $fim));
    echo '<h3 class="rel-h">Clientes que atualizaram os próprios dados no período (' . rel_acao('clientes', 'atualizou_dados', $ini, $fim) . ')</h3>';
    if (!$at) { echo panel_vazio('Nenhum cliente atualizou os dados neste período.', 'fa-pencil-square-o'); }
    else { echo '<div class="card tabela-wrap"><table class="tb rel-tb"><thead><tr><th>Quando</th><th>Cliente</th><th>O que aconteceu</th><th>IP</th></tr></thead><tbody>'; foreach ($at as $x) { echo '<tr><td class="nw">' . sec_h(rel_dt($x['criado'])) . '</td><td><b>' . sec_h($x['usuario']) . '</b></td><td>' . sec_h($x['descricao']) . '</td><td class="nw">' . sec_h($x['ip']) . '</td></tr>'; } echo '</tbody></table></div><p class="rel-n">Mostrando os 50 mais recentes.</p>'; }
    $oo = DBRead('clientes', 'WHERE nao_receber_email = 1 ORDER BY nao_receber_data DESC LIMIT 200', 'id_cli, nome_cli, email_cli, nao_receber_motivo, nao_receber_data');
    echo '<h3 class="rel-h">Clientes que optaram por não receber e-mails (' . DBCount('clientes', 'WHERE nao_receber_email = 1') . ')</h3>';
    if (!$oo) { echo panel_vazio('Nenhum cliente pediu para sair da lista de e-mails.', 'fa-envelope-o'); }
    else { echo '<div class="card tabela-wrap"><table class="tb rel-tb"><thead><tr><th>Desde</th><th>Cliente</th><th>E-mail</th><th>Motivo</th></tr></thead><tbody>'; foreach ($oo as $x) { echo '<tr><td class="nw">' . sec_h(!empty($x['nao_receber_data']) ? rel_dt($x['nao_receber_data']) : '—') . '</td><td><a href="cliente_form.php?id=' . (int) $x['id_cli'] . '"><b>' . sec_h($x['nome_cli']) . '</b></a></td><td>' . sec_h($x['email_cli']) . '</td><td>' . sec_h((string) $x['nao_receber_motivo']) . '</td></tr>'; } echo '</tbody></table></div>'; }
    panel_foot(); exit;
}

if ($m === 'emails') {
    $em = DBRead('emails_enviados', 'WHERE data_envio >= ? AND data_envio < ?', '*', array($ini, $fim)); $em = $em ? $em : array();
    $dest = 0; $env = 0; $fal = 0; foreach ($em as $e) { $dest += (int) $e['total_dest']; $env += (int) $e['enviados']; $fal += (int) $e['falhas']; }
    echo rel_cards(array(rel_card('fa-paper-plane', count($em), 'Envios (campanhas) no período'), rel_card('fa-users', $dest, 'Destinatários'), rel_card('fa-check-circle', $env, 'E-mails entregues ao servidor', 'ok'), rel_card('fa-times-circle', $fal, 'Falhas de envio', $fal ? 'er' : ''),
        rel_card('fa-ban', DBCount('emails_ignorados', 'WHERE criado >= ? AND criado < ?', array($ini, $fim)), 'Não enviados (cliente pediu para sair da lista)', 'er'),
        rel_card('fa-cogs', rel_acao('emails', 'email_sistema', $ini, $fim, 'sucesso'), 'E-mails automáticos enviados (senha, boas-vindas, avisos)', 'ok'), rel_card('fa-exclamation-triangle', rel_acao('emails', 'email_sistema', $ini, $fim, 'erro') + rel_acao('emails', 'email_falhou', $ini, $fim), 'Falhas em e-mails', 'er')));
    echo rel_grafico('Envios por dia', $de, $ate, array('Envios' => rel_por_dia($em, 'data_envio')));
    $totE = DBCount('emails_enviados', 'WHERE data_envio >= ? AND data_envio < ?', array($ini, $fim));
    $rows = DBRead('emails_enviados', 'WHERE data_envio >= ? AND data_envio < ? ORDER BY id_email DESC LIMIT ' . (int) (($pg - 1) * $per) . ', ' . $per, '*', array($ini, $fim));
    echo '<h3 class="rel-h">Envios do módulo "Enviar e-mail"</h3>';
    if (!$rows) { echo panel_vazio('Nenhum envio neste período.', 'fa-envelope'); }
    else {
        echo '<div class="card tabela-wrap"><table class="tb rel-tb"><thead><tr><th>Data</th><th>Enviado por</th><th>Assunto</th><th>Destinatários</th><th>Entregues</th><th>Falhas</th><th>Anexos</th><th>Situação</th></tr></thead><tbody>';
        foreach ($rows as $r) { echo '<tr><td class="nw">' . sec_h(rel_dt($r['data_envio'])) . '</td><td>' . sec_h(isset($unomes[(int) $r['id_usuario']]) ? $unomes[(int) $r['id_usuario']] : ((int) $r['id_usuario'] === 0 ? '' : 'usuário removido')) . '</td><td>' . sec_h($r['assunto']) . '</td><td>' . ($r['todos_clientes'] ? 'Todos os clientes (' . (int) $r['total_dest'] . ')' : (int) $r['total_dest']) . '</td><td>' . (int) $r['enviados'] . '</td><td>' . ((int) $r['falhas'] ? '<span class="lv er">' . (int) $r['falhas'] . '</span>' : 0) . '</td><td>' . (int) $r['qtd_anexos'] . '</td><td>' . ($r['concluido'] ? '<span class="lv ok">concluído</span>' : '<span class="lv av">interrompido/em andamento</span>') . '</td></tr>'; }
        echo '</tbody></table></div>'; panel_pager($totE, $per, http_build_query(array('m' => 'emails', 'de' => $de, 'ate' => $ate)));
    }
    $ig = DBRead('emails_ignorados', 'WHERE criado >= ? AND criado < ? ORDER BY id_ign DESC LIMIT 200', '*', array($ini, $fim));
    echo '<h3 class="rel-h">Clientes que NÃO receberam e-mails (pediram para sair da lista)</h3>';
    if (!$ig) { echo panel_vazio('Nenhum cliente foi ignorado nos envios deste período.', 'fa-ban'); }
    else { echo '<div class="card tabela-wrap"><table class="tb rel-tb"><thead><tr><th>Data</th><th>Cliente</th><th>E-mail</th><th>Envio (assunto)</th><th>Motivo de não ter recebido</th></tr></thead><tbody>'; foreach ($ig as $x) { echo '<tr><td class="nw">' . sec_h(rel_dt($x['criado'])) . '</td><td><b>' . sec_h($x['nome']) . '</b></td><td>' . sec_h($x['email']) . '</td><td>' . sec_h($x['assunto']) . '</td><td>' . sec_h((string) $x['motivo']) . '</td></tr>'; } echo '</tbody></table></div><p class="rel-n">Mostrando até 200 registros do período.</p>'; }
    echo '<p class="rel-nota">Os e-mails automáticos (recuperação de senha, boas-vindas, avisos) e cada falha aparecem em <a href="relatorios.php?m=emails&v=logs">Registro de atividades</a>.</p>';
    panel_foot(); exit;
}

if ($m === 'acessos') {
    echo rel_cards(array(rel_card('fa-lock', rel_acao('acessos', 'login_painel', $ini, $fim), 'Logins no painel', 'ok'), rel_card('fa-user', rel_acao('acessos', 'login_cliente', $ini, $fim), 'Logins de clientes', 'ok'),
        rel_card('fa-ban', rel_acao('acessos', 'login_falhou', $ini, $fim), 'Tentativas de login com falha', 'av'), rel_card('fa-shield', rel_acao('acessos', 'bloqueio', $ini, $fim), 'Bloqueios por excesso de tentativas', 'er'),
        rel_card('fa-key', rel_acao('acessos', 'solicitou_link', $ini, $fim), 'Pedidos de link de senha/acesso'), rel_card('fa-user-plus', rel_acao('acessos', 'acesso_criado', $ini, $fim), 'Acessos criados pelo cliente', 'ok'), rel_card('fa-refresh', rel_acao('acessos', 'senha_alterada', $ini, $fim), 'Senhas redefinidas', 'ok'), rel_card('fa-sign-out', rel_acao('acessos', 'logout', $ini, $fim), 'Saídas do painel')));
    $lg = DBRead('logs_sistema', "WHERE modulo = 'acessos' AND criado >= ? AND criado < ? LIMIT 50000", 'criado, acao', array($ini, $fim)); $lg = $lg ? $lg : array();
    $ok = array_filter($lg, function ($x) { return in_array($x['acao'], array('login_painel', 'login_cliente'), true); }); $ruim = array_filter($lg, function ($x) { return in_array($x['acao'], array('login_falhou', 'bloqueio'), true); });
    echo rel_grafico('Logins por dia', $de, $ate, array('Com sucesso' => rel_por_dia($ok, 'criado'), 'Falhas/bloqueios' => rel_por_dia($ruim, 'criado')));
    $ips = DBRead('logs_sistema', "WHERE modulo = 'acessos' AND acao IN ('login_falhou','bloqueio') AND criado >= ? AND criado < ? GROUP BY ip", 'ip, COUNT(*) AS n', array($ini, $fim));
    echo '<h3 class="rel-h">IPs com mais falhas de login</h3>';
    if (!$ips) { echo panel_vazio('Nenhuma falha de login no período. 👍', 'fa-shield'); }
    else { usort($ips, function ($a, $b) { return $b['n'] - $a['n']; }); echo '<div class="card tabela-wrap"><table class="tb"><thead><tr><th>IP</th><th>Falhas</th></tr></thead><tbody>'; foreach (array_slice($ips, 0, 10) as $x) { echo '<tr><td>' . sec_h($x['ip']) . '</td><td>' . (int) $x['n'] . '</td></tr>'; } echo '</tbody></table></div>'; }
    echo '<h3 class="rel-h">Últimos logins com sucesso</h3>';
    $r = DBRead('logs_sistema', "WHERE modulo = 'acessos' AND acao IN ('login_painel','login_cliente') AND criado >= ? AND criado < ? ORDER BY id_log DESC LIMIT 10", '*', array($ini, $fim));
    if (!$r) { echo panel_vazio('Sem logins no período.', 'fa-sign-in'); } else { echo '<div class="card tabela-wrap"><table class="tb"><thead><tr><th>Quando</th><th>Quem</th><th>Tipo</th><th>IP</th></tr></thead><tbody>'; foreach ($r as $x) { echo '<tr><td>' . sec_h(rel_dt($x['criado'])) . '</td><td>' . sec_h(rel_usr($x['usuario'])) . '</td><td>' . ($x['acao'] === 'login_painel' ? 'Painel' : 'Cliente') . '</td><td>' . sec_h($x['ip']) . '</td></tr>'; } echo '</tbody></table></div>'; }
    panel_foot(); exit;
}

if ($m === 'usuarios') {
    $us = DBRead('usuario', 'ORDER BY nome_usuario', 'id_usuario, nome_usuario, login_usuario, email_usuario'); $us = $us ? $us : array();
    echo rel_cards(array(rel_card('fa-lock', count($us), 'Usuários do sistema'), rel_card('fa-sign-in', rel_acao('acessos', 'login_painel', $ini, $fim), 'Logins no painel no período', 'ok')) + $cardsNivel);
    $ult = array(); $r = DBRead('logs_sistema', "WHERE acao = 'login_painel' GROUP BY id_usuario", 'id_usuario, MAX(criado) AS ult', array());
    $act = array(); $r2 = DBRead('logs_sistema', 'WHERE id_usuario IS NOT NULL AND criado >= ? AND criado < ? GROUP BY id_usuario', 'id_usuario, COUNT(*) AS n', array($ini, $fim));
    echo '<h3 class="rel-h">Usuários e atividade</h3>';
    echo '<div class="card tabela-wrap"><table class="tb"><thead><tr><th>Usuário</th><th>Login</th><th>E-mail</th><th>Último login</th><th>Ações no período</th></tr></thead><tbody>';
    $ultMap = array(); if ($r) { foreach ($r as $x) { $ultMap[(int) $x['id_usuario']] = $x['ult']; } } $actMap = array(); if ($r2) { foreach ($r2 as $x) { $actMap[(int) $x['id_usuario']] = (int) $x['n']; } }
    foreach ($us as $u) { $i = (int) $u['id_usuario']; echo '<tr><td><b>' . sec_h($u['nome_usuario']) . '</b></td><td>' . sec_h($u['login_usuario']) . '</td><td>' . sec_h($u['email_usuario']) . '</td><td>' . (isset($ultMap[$i]) ? sec_h(rel_dt($ultMap[$i])) : '<span class="lv mut">sem registro</span>') . '</td><td>' . (isset($actMap[$i]) ? $actMap[$i] : 0) . '</td></tr>'; }
    echo '</tbody></table></div>';
    panel_foot(); exit;
}

if ($m === 'eventos') {
    $hojeD = date('Y-m-d'); $fut = 'WHERE COALESCE(NULLIF(data_final, "0000-00-00"), data_inicio) >= ?';
    echo rel_cards(array(rel_card('fa-calendar', DBCount('agenda'), 'Eventos cadastrados'), rel_card('fa-calendar-check-o', DBCount('agenda', $fut, array($hojeD)), 'Eventos futuros / em andamento', 'ok'), rel_card('fa-child', DBCount('crianca_evento'), 'Crianças inscritas (total)'),
        rel_card('fa-ticket', DBCount('crianca_evento', 'WHERE id_evento IN (SELECT id_agenda FROM agenda ' . $fut . ')', array($hojeD)), 'Inscrições em eventos futuros')) + $cardsNivel);
    $ev = DBRead('agenda', $fut . ' ORDER BY data_inicio ASC LIMIT 15', 'id_agenda, evento, data_inicio, qtd, inscritos, local', array($hojeD));
    echo '<h3 class="rel-h">Próximos eventos e ocupação</h3>';
    if (!$ev) { echo panel_vazio('Nenhum evento futuro.', 'fa-calendar'); } else {
        echo '<div class="card tabela-wrap"><table class="tb"><thead><tr><th>Data</th><th>Evento</th><th>Local</th><th>Vagas</th><th>Inscritos</th></tr></thead><tbody>';
        foreach ($ev as $x) { echo '<tr><td class="nw">' . sec_h(data_br($x['data_inicio'])) . '</td><td><b>' . sec_h($x['evento']) . '</b></td><td>' . sec_h($x['local']) . '</td><td>' . (int) $x['qtd'] . '</td><td>' . (int) $x['inscritos'] . '</td></tr>'; }
        echo '</tbody></table></div>';
    }
    panel_foot(); exit;
}

if ($m === 'aniversarios') {
    echo rel_cards(array(rel_card('fa-birthday-cake', count(aniv_hoje()), 'Aniversariantes hoje (clientes e filhos)'), rel_card('fa-calendar', count(aniv_do_mes((int) date('n'))), 'Aniversariantes no mês'),
        rel_card('fa-envelope', rel_acao('aniversarios', 'email_aniversario', $ini, $fim) + rel_acao('aniversarios', 'email_aniversario_filho', $ini, $fim), 'E-mails de aniversário enviados no período', 'ok'), rel_card('fa-bell', count(aniv_alertas()), 'Alertas pendentes agora (e-mail ainda não enviado)', 'av')));
    $lg = DBRead('logs_sistema', "WHERE modulo = 'aniversarios' AND criado >= ? AND criado < ? LIMIT 50000", 'criado', array($ini, $fim)); echo rel_grafico('E-mails de aniversário por dia', $de, $ate, array('Enviados' => rel_por_dia($lg ? $lg : array(), 'criado')));
    panel_foot(); exit;
}

if ($m === 'erros') {
    echo rel_cards(array(rel_card('fa-times-circle', $niv['erro'], 'Erros no período', $niv['erro'] ? 'er' : 'ok'), rel_card('fa-database', rel_acao('sistema', 'erro_banco', $ini, $fim), 'Erros de banco de dados', 'er'), rel_card('fa-bug', rel_acao('sistema', 'erro_fatal', $ini, $fim), 'Erros fatais do PHP (tela branca)', 'er'), rel_card('fa-envelope-o', rel_acao('emails', 'email_falhou', $ini, $fim) + rel_acao('emails', 'email_sistema', $ini, $fim, 'erro'), 'Falhas de e-mail', 'er')));
    $r = DBRead('logs_sistema', "WHERE nivel = 'erro' AND criado >= ? AND criado < ? GROUP BY modulo", 'modulo, COUNT(*) AS n', array($ini, $fim));
    echo '<h3 class="rel-h">Erros por módulo</h3>';
    if (!$r) { echo panel_vazio('Nenhum erro registrado neste período. 🎉', 'fa-check-circle'); } else { echo '<div class="card tabela-wrap"><table class="tb"><thead><tr><th>Módulo</th><th>Erros</th></tr></thead><tbody>'; foreach ($r as $x) { echo '<tr><td>' . sec_h(isset($mods[$x['modulo']]) ? $mods[$x['modulo']] : ($x['modulo'] === 'sistema' ? 'Sistema (banco/PHP)' : $x['modulo'])) . '</td><td><span class="lv er">' . (int) $x['n'] . '</span></td></tr>'; } echo '</tbody></table></div>'; }
    echo '<h3 class="rel-h">Últimos erros</h3>'; rel_tabela_logs($w, $b, 1, 10, '', true);
    echo '<h3 class="rel-h">Erros técnicos do PHP (últimos 60)</h3>';
    $php = DBRead('logs_sistema', "WHERE acao IN ('erro_php', 'erro_fatal') ORDER BY id_log DESC LIMIT 60", 'criado, acao, descricao');
    if ($php) { $lin = array(); foreach ($php as $p) { $lin[] = date('d/m/Y H:i:s', strtotime($p['criado'])) . '  ' . $p['descricao']; } echo '<pre class="php-log">' . sec_h(implode("\n", $lin)) . '</pre>'; }
    else { echo panel_vazio('Nenhum erro técnico do PHP registrado.', 'fa-check-circle'); }
    panel_foot(); exit;
}

// demais módulos (banners, serviços, galeria, recados, indicações, logos, site)
$tabs2 = array('google' => array('google_avaliacoes', 'Avaliações do Google cadastradas'), 'banners' => array('banners', 'Banners cadastrados'), 'servicos' => array('servicos', 'Fotos de serviços'), 'galeria' => array('galeria', 'Fotos na galeria'), 'recados' => array('recados', 'Recados no total'), 'indicacoes' => array('parceiros', 'Indicações cadastradas'), 'logos' => array('clientes_vips', 'Logos cadastradas'));
$c = array();
if (isset($tabs2[$m])) { $c[] = rel_card($icons[$m], DBCount($tabs2[$m][0]), $tabs2[$m][1]); }
if ($m === 'recados') { $c[] = rel_card('fa-hourglass-half', DBCount('recados', "WHERE aprovacao = 'Não'"), 'Aguardando aprovação', 'av'); }
if ($m === 'site') { $c[] = rel_card('fa-envelope', rel_acao('site', 'contato', $ini, $fim, 'sucesso'), 'Mensagens de contato enviadas', 'ok'); $c[] = rel_card('fa-user-plus', DBCount('clientes', "WHERE origem_cadastro = 'S' AND create_datetime >= ? AND create_datetime < ?", array($ini, $fim)), 'Cadastros de clientes pelo site no período'); }
echo rel_cards(array_merge($c, $cardsNivel));
if ($m === 'recados') { rel_avaliacoes($de, $ate, $extra, $per); }
$lg = DBRead('logs_sistema', $w . ' LIMIT 50000', 'criado, nivel', $b); $lg = $lg ? $lg : array();
echo rel_grafico('Atividade por dia', $de, $ate, array('Registros' => rel_por_dia($lg, 'criado'), 'Erros' => rel_por_dia(array_filter($lg, function ($x) { return $x['nivel'] === 'erro'; }), 'criado')));
echo '<h3 class="rel-h">Últimas ocorrências</h3>'; rel_tabela_logs($w, $b, 1, 10, '', false);
echo '<p class="rel-nota"><a href="relatorios.php?m=' . sec_h($m) . '&v=logs&de=' . $de . '&ate=' . $ate . '">Ver o registro completo deste menu →</a></p>';
panel_foot();
