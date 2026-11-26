<?php
/** Lista + formulário genéricos para cadastros "imagem + título + link" (banners, logos, indicações). */
require_once __DIR__ . '/_base.php';


/** Registros na ordem de exibição (ordem ASC, id ASC). */
function img_ordenados(array $c) {
    $r = DBRead($c['tab'], 'ORDER BY ' . $c['ordem'] . ' ASC, ' . $c['id'] . ' ASC');
    return $r ? $r : array();
}
/** Grava a sequência 1..N conforme a lista de ids (só atualiza o que mudou). */
function img_gravar_sequencia(array $c, array $ids) {
    $atual = array();
    foreach (img_ordenados($c) as $r) { $atual[(int) $r[$c['id']]] = (int) $r[$c['ordem']]; }
    $pos = 0;
    foreach ($ids as $id) {
        $pos++;
        if (isset($atual[$id]) && $atual[$id] !== $pos) { DBUpDate($c['tab'], array($c['ordem'] => $pos), $c['id'] . ' = ?', array($id)); }
    }
}
/** Move o registro $id para a posição $pos (1..N); os demais deslizam. */
function img_mover(array $c, $id, $pos) {
    $ids = array();
    foreach (img_ordenados($c) as $r) { if ((int) $r[$c['id']] !== (int) $id) { $ids[] = (int) $r[$c['id']]; } }
    $pos = max(1, min((int) $pos, count($ids) + 1));
    array_splice($ids, $pos - 1, 0, array((int) $id));
    img_gravar_sequencia($c, $ids);
}

function img_lista(array $c) {
    if ($c['ordem']) { $rows = img_ordenados($c); img_gravar_sequencia($c, array_map(function ($r) use ($c) { return (int) $r[$c['id']]; }, $rows)); }
    else { $rows = DBRead($c['tab'], 'ORDER BY ' . $c['id'] . ' DESC'); $rows = $rows ? $rows : array(); }
    panel_head($c['plural'], $c['icon'], panel_btn_novo($c['form'], 'Cadastrar ' . $c['um']));
    if (!$rows) { echo panel_vazio('Nenhum registro cadastrado ainda.', $c['icon']); panel_foot(); return; }
    if ($c['ordem'] && count($rows) > 1) { echo '<div class="dica-ordem"><i class="fa fa-arrows-v"></i> Para mudar a ordem de exibição, <b>arraste</b> o ' . sec_h($c['um']) . ' para cima ou para baixo pelo ícone <i class="fa fa-bars"></i>. <span id="ord-msg"></span></div>'; }
    echo '<div class="contagem">' . count($rows) . ' registro(s)</div><div class="tabela-wrap"><table class="tb' . ($c['ordem'] ? ' ordenavel' : '') . '"' . ($c['ordem'] ? ' data-t="' . sec_h($c['del']) . '"' : '') . '><thead><tr>' . ($c['ordem'] ? '<th class="th-ord">Ordem</th>' : '') . '<th>Imagem</th><th>Título</th><th>Link</th><th class="acoes">Ações</th></tr></thead><tbody>';
    $n = 0;
    foreach ($rows as $r) {
        $n++;
        echo '<tr data-id="' . (int) $r[$c['id']] . '">' . ($c['ordem'] ? '<td class="td-ord"><span class="grip" title="Arraste para reordenar"><i class="fa fa-bars"></i></span><span class="pos">' . $n . '</span></td>' : '') . '<td><a href="../' . $c['dir'] . '/' . sec_h(rawurlencode($r[$c['img']])) . '" data-lightbox="g"><img class="mini" src="../' . $c['dir'] . '/' . sec_h(rawurlencode($r[$c['img']])) . '" alt="" loading="lazy"></a></td>'
           . '<td>' . sec_h($r[$c['titulo']]) . '</td><td>' . (($r[$c['url']] && $r[$c['url']] !== '#') ? '<a href="' . sec_h($r[$c['url']]) . '" target="_blank" rel="noopener">' . sec_h(mb_strimwidth($r[$c['url']], 0, 40, '…')) . '</a>' : '<span class="tag">sem link</span>') . '</td>'
           . '<td class="acoes">' . panel_edit($c['form'] . '?id=' . (int) $r[$c['id']]) . panel_del($c['del'], $r[$c['id']], $c['lista'], 'Deseja realmente excluir este(a) ' . $c['um'] . '?') . '</td></tr>';
    }
    echo '</tbody></table></div>';
    if ($c['ordem']) { echo '<script>window.ORD_CSRF=' . json_encode(csrf_token()) . ';</script><script src="js/ordenar.js"></script>'; }
    panel_foot();
}

function img_form(array $c) {
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    $reg = $id ? DBRead($c['tab'], 'WHERE ' . $c['id'] . ' = ?', '*', array($id)) : false;
    if ($id && !$reg) { ui_go('Registro não encontrado.', $c['lista'], 'erro'); }
    $reg = $reg ? $reg[0] : null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $titulo = post_str('titulo', 100); $url = post_str('url', 255);
        if ($url === '') { $url = '#'; }
        elseif (!preg_match('#^(https?://|/|[A-Za-z0-9_\-]+(\.php)?(\?.*)?$)#', $url)) { ui_go('Link inválido. Use http:// ou https://.', null, 'erro'); }
        $d = array($c['titulo'] => $titulo, $c['url'] => $url);
        $posicao = $c['ordem'] ? max(1, (int) post_str('ordem', 5)) : 0;
        if ($c['ordem']) { $d[$c['ordem']] = $reg ? (int) $reg[$c['ordem']] : 99999; }
        $f = isset($_FILES['img']) ? $_FILES['img'] : array('error' => UPLOAD_ERR_NO_FILE);
        $novo = $f['error'] !== UPLOAD_ERR_NO_FILE;
        if (!$reg && !$novo) { ui_go('Selecione uma imagem.', null, 'erro'); }
        if ($novo) {
            $up = safe_image_upload($f, dirname(__DIR__) . '/' . $c['dir'], $c['prefixo']);
            if (!$up[0]) { ui_go($up[2], null, 'erro'); }
            $d[$c['img']] = $up[1];
        }
        if ($reg) { $ok = DBUpDate($c['tab'], $d, $c['id'] . ' = ?', array($id)); if ($ok && $novo) { safe_unlink(dirname(__DIR__) . '/' . $c['dir'], $reg[$c['img']]); } }
        else { $ok = DBCreate($c['tab'], $d); if ($ok) { $id = (int) DBInsertId(); } }
        if ($ok && $c['ordem'] && $id) { img_mover($c, $id, $posicao); }
        ui_go($ok ? ($reg ? 'Alterado com sucesso!' : 'Cadastrado com sucesso!') : 'Erro ao salvar, tente novamente.', $ok ? $c['lista'] : null, $ok ? 'ok' : 'erro');
    }
    panel_head(($reg ? 'Alterar ' : 'Cadastrar ') . $c['um'], $c['icon'], '<a class="btn sec" href="' . $c['lista'] . '"><i class="fa fa-arrow-left"></i> Voltar</a>');
    echo '<form class="card form-card" method="post" enctype="multipart/form-data">' . csrf_field() . '<div class="fgrid">';
    echo '<div class="fld"><label class="lb2">' . sec_h($c['rotulo_titulo']) . ($reg ? '' : ' *') . '</label><input class="inp" type="text" name="titulo" maxlength="100"' . ($reg ? '' : ' required') . ' value="' . sec_h($reg ? $reg[$c['titulo']] : '') . '"></div>';
    echo panel_upload_field('img', 'Imagem', !$reg, $reg ? $reg[$c['img']] : '', $c['dir'], $c['hint']);
    echo '<div class="fld ' . ($c['ordem'] ? 'm8' : '') . '"><label class="lb2">Link (opcional)</label><input class="inp" type="text" name="url" maxlength="255" placeholder="https://..." value="' . sec_h($reg && $reg[$c['url']] !== '#' ? $reg[$c['url']] : '') . '"></div>';
    if ($c['ordem']) {
        $todos = img_ordenados($c); $total = count($todos) + ($reg ? 0 : 1);
        $atual = $total;
        if ($reg) { foreach ($todos as $i => $r) { if ((int) $r[$c['id']] === $id) { $atual = $i + 1; } } }
        echo '<div class="fld m4"><label class="lb2">Posição de exibição</label><select class="sel" name="ordem">';
        for ($i = 1; $i <= $total; $i++) { echo '<option value="' . $i . '"' . ($i === $atual ? ' selected' : '') . '>' . $i . 'º' . ($i === 1 ? ' (primeiro)' : ($i === $total ? ' (último)' : '')) . '</option>'; }
        echo '</select><small>Os demais se reorganizam automaticamente.</small></div>';
    }
    echo '</div><div class="fbar"><a class="btn sec" href="' . $c['lista'] . '">Cancelar</a><button class="btn verde" type="submit"><i class="fa fa-check"></i> Salvar</button></div></form>';
    panel_foot();
}
