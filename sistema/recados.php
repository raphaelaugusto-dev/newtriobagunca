<?php require_once __DIR__ . '/_base.php';
$s = (isset($_GET['s']) && $_GET['s'] === 'Sim') ? 'Sim' : 'Não';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
    DBUpDate('recados', array('aprovacao' => 'Sim'), 'id_recado = ?', array($id));
    ui_go('Recado aprovado e publicado!', 'recados.php?s=Não', 'ok');
}
$per = 10; $pg = page_num();
$total = DBCount('recados', 'WHERE aprovacao = ?', array($s));
$rows = DBRead('recados', 'WHERE aprovacao = ? ORDER BY id_recado DESC LIMIT ' . (int) (($pg - 1) * $per) . ', ' . $per, '*', array($s));
$sel = '<form method="get" style="margin:0"><select class="sel" name="s" onchange="this.form.submit()" aria-label="Situação"><option value="Não"' . ($s === 'Não' ? ' selected' : '') . '>Aguardando aprovação</option><option value="Sim"' . ($s === 'Sim' ? ' selected' : '') . '>Publicados</option></select></form>';
panel_head('Recados', 'fa-comments', $sel);
echo '<div class="contagem">' . $total . ($s === 'Sim' ? ' recado(s) publicado(s)' : ' recado(s) aguardando aprovação') . '</div>';
if (!$rows) { echo panel_vazio($s === 'Sim' ? 'Nenhum recado publicado.' : 'Nenhum recado aguardando aprovação.', 'fa-comments'); }
else {
    $back = 'recados.php?' . http_build_query(array('s' => $s, 'pg' => $pg));
    foreach ($rows as $r) {
        $img = $r['fotos'] ? '../img/clientes/' . rawurlencode($r['fotos']) : '../img/sombra.jpg';
        echo '<div class="rec"><img src="' . sec_h($img) . '" alt=""><div class="corpo"><b>' . sec_h($r['nome_recado']) . '</b>' . (!empty($r['estrelas']) ? ' <span style="color:#e8a800;letter-spacing:1px" title="' . (int) $r['estrelas'] . ' estrelas">' . str_repeat('★', (int) $r['estrelas']) . str_repeat('<span style="color:#ccc">★</span>', 5 - (int) $r['estrelas']) . '</span>' : '') . '<span class="meta">' . sec_h($r['data_hora']) . '</span><p>' . nl2br(sec_h($r['recado'])) . '</p><div class="acoes">';
        if ($s === 'Não') { echo '<form method="post" style="margin:0">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $r['id_recado'] . '"><button class="btn verde peq" type="submit"><i class="fa fa-check"></i> Aprovar</button></form>'; }
        echo panel_del('recado', $r['id_recado'], $back, $s === 'Não' ? 'Descartar este recado?' : 'Excluir este recado?') . '</div></div></div>';
    }
    panel_pager($total, $per, 's=' . urlencode($s));
}
panel_foot();
