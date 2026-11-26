<?php require_once __DIR__ . '/_base.php';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$reg = $id ? DBRead('agenda', 'WHERE id_agenda = ?', '*', array($id)) : false;
if ($id && !$reg) { ui_go('Evento não encontrado.', 'eventos.php', 'erro'); }
$reg = $reg ? $reg[0] : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ini = data_iso(post_str('data_inicio', 10)); $fim = data_iso(post_str('data_final', 10));
    $hi = post_str('inicio', 5); $ht = post_str('termino', 5);
    if ($ini === '') { ui_go('Data de início inválida.', null, 'erro'); }
    if (!$reg && $ini <= date('Y-m-d')) { ui_go('A data de início precisa ser posterior a hoje.', null, 'erro'); }
    if ($fim === '') { $fim = '0000-00-00'; } elseif ($fim <= $ini) { ui_go('A data final precisa ser posterior à data de início.', null, 'erro'); }
    if (!preg_match('/^\d{2}:\d{2}$/', $hi) || !preg_match('/^\d{2}:\d{2}$/', $ht)) { ui_go('Informe os horários no formato 00:00.', null, 'erro'); }
    $local = post_str('local', 30) === 'Externo' ? 'Externo' : 'Espaço Bagunça';
    $d = array('evento' => post_str('titulo', 50), 'data_inicio' => $ini, 'data_final' => $fim, 'hora_inicio' => $hi, 'hora_termino' => $ht,
        'qtd' => max(0, (int) post_str('qtd', 5)), 'local' => $local, 'endereco' => post_str('endereco', 500), 'valor' => number_format(moeda_num(post_str('valor', 15)), 2, '.', ''),
        'status' => post_str('status', 1) === '2' ? 2 : 1, 'obs' => post_str('detalhe', 5000));
    if ($d['evento'] === '') { ui_go('Informe o título do evento.', null, 'erro'); }
    $f = isset($_FILES['capa']) ? $_FILES['capa'] : array('error' => UPLOAD_ERR_NO_FILE);
    $novo = $f['error'] !== UPLOAD_ERR_NO_FILE;
    if ($novo) { $up = safe_image_upload($f, dirname(__DIR__) . '/img/eventos', 'capa_evento'); if (!$up[0]) { ui_go($up[2], null, 'erro'); } $d['capa_evento'] = $up[1]; }
    if ($reg) { $d['alter_user'] = $_SESSION['id_user']; $d['alter_date'] = date('Y-m-d H:i:s'); $ok = DBUpDate('agenda', $d, 'id_agenda = ?', array($id)); if ($ok && $novo) { safe_unlink(dirname(__DIR__) . '/img/eventos', $reg['capa_evento']); } }
    else { $d['capa_evento'] = $novo ? $d['capa_evento'] : ''; $d['inscritos'] = 0; $d['create_user'] = $_SESSION['id_user']; $d['create_date'] = date('Y-m-d H:i:s'); $ok = DBCreate('agenda', $d); }
    ui_go($ok ? ($reg ? 'Evento alterado com sucesso!' : 'Evento cadastrado com sucesso!') : 'Erro ao salvar, tente novamente.', $ok ? 'eventos.php' : null, $ok ? 'ok' : 'erro');
}
$g = function ($k, $def = '') use ($reg) { return $reg ? sec_h($reg[$k]) : $def; };
$fimv = $reg && $reg['data_final'] !== '0000-00-00' ? data_br($reg['data_final']) : '';
panel_head(($reg ? 'Alterar' : 'Cadastrar') . ' evento', 'fa-calendar', '<a class="btn sec" href="eventos.php"><i class="fa fa-arrow-left"></i> Voltar</a>');
?>
<form class="card form-card" method="post" enctype="multipart/form-data"><?php echo csrf_field(); ?><div class="fgrid">
<div class="fld"><label class="lb2">Título *</label><input class="inp" type="text" name="titulo" maxlength="50" required value="<?php echo $g('evento'); ?>"></div>
<div class="fld m3"><label class="lb2">Data de início *</label><input class="inp data" type="text" name="data_inicio" maxlength="10" placeholder="dd/mm/aaaa" required value="<?php echo $reg ? data_br($reg['data_inicio']) : ''; ?>"></div>
<div class="fld m3"><label class="lb2">Data final</label><input class="inp data" type="text" name="data_final" maxlength="10" placeholder="dd/mm/aaaa" value="<?php echo sec_h($fimv); ?>"><small>Deixe em branco se for no mesmo dia.</small></div>
<div class="fld m3"><label class="lb2">Hora de início *</label><input class="inp hora" type="text" name="inicio" maxlength="5" placeholder="00:00" required value="<?php echo $g('hora_inicio'); ?>"></div>
<div class="fld m3"><label class="lb2">Hora de término *</label><input class="inp hora" type="text" name="termino" maxlength="5" placeholder="00:00" required value="<?php echo $g('hora_termino'); ?>"></div>
<div class="fld m4"><label class="lb2">Qtd. de crianças *</label><input class="inp" type="number" min="0" name="qtd" required value="<?php echo $g('qtd'); ?>"></div>
<div class="fld m4"><label class="lb2">Valor *</label><input class="inp moeda" type="text" name="valor" placeholder="0,00" required value="<?php echo $reg ? number_format((float) $reg['valor'], 2, ',', '.') : ''; ?>"></div>
<div class="fld m4"><label class="lb2">Status</label><select class="sel" name="status"><option value="1"<?php echo ($reg && (int) $reg['status'] === 2) ? '' : ' selected'; ?>>Ativado</option><option value="2"<?php echo ($reg && (int) $reg['status'] === 2) ? ' selected' : ''; ?>>Desativado</option></select></div>
<div class="fld m6"><label class="lb2">Local</label><select class="sel" name="local"><option value="Espaço Bagunça"<?php echo ($reg && $reg['local'] === 'Externo') ? '' : ' selected'; ?>>Espaço Bagunça</option><option value="Externo"<?php echo ($reg && $reg['local'] === 'Externo') ? ' selected' : ''; ?>>Externo</option></select></div>
<div class="fld m6"><label class="lb2">Endereço</label><input class="inp" type="text" name="endereco" maxlength="500" placeholder="Só se o evento for externo" value="<?php echo $g('endereco'); ?>"></div>
<?php echo panel_upload_field('capa', 'Capa do evento', false, $reg ? $reg['capa_evento'] : '', 'img/eventos', 'JPG, PNG, GIF ou WEBP até 8 MB.'); ?>
<div class="fld"><label class="lb2">Detalhes do evento</label><textarea class="ta" name="detalhe" rows="6" maxlength="5000"><?php echo $g('obs'); ?></textarea></div>
</div><div class="fbar"><a class="btn sec" href="eventos.php">Cancelar</a><button class="btn verde" type="submit"><i class="fa fa-check"></i> Salvar</button></div></form>
<?php panel_foot();
