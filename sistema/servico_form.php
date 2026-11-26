<?php
require_once __DIR__ . '/_base.php'; require_once __DIR__ . '/_tipos.php';
$tipos = array_keys(servico_tipos());
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$reg = $id ? DBRead('servicos', 'WHERE id_servico = ?', '*', array($id)) : false;
if ($id && !$reg) { ui_go('Registro não encontrado.', 'servicos.php', 'erro'); }
$reg = $reg ? $reg[0] : null;
$tipoAtual = $reg ? $reg['tipo_servico'] : (isset($_GET['tipo']) ? $_GET['tipo'] : '');
if ($tipoAtual === 'Pintura de Rosto') { $tipoAtual = 'Pintura de Corporal'; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $tipo = post_str('tipo_servico', 50); $nome = post_str('nome_imagem', 50);
    if (!in_array($tipo, $tipos, true)) { ui_go('Selecione o tipo de serviço.', null, 'erro'); }
    $d = array('tipo_servico' => $tipo, 'nome_servico' => $nome);
    $f = isset($_FILES['imagem']) ? $_FILES['imagem'] : array('error' => UPLOAD_ERR_NO_FILE);
    $novo = $f['error'] !== UPLOAD_ERR_NO_FILE;
    if (!$reg && !$novo) { ui_go('Selecione a imagem.', null, 'erro'); }
    if ($novo) { $up = safe_image_upload($f, dirname(__DIR__) . '/img/servicos', 'servico'); if (!$up[0]) { ui_go($up[2], null, 'erro'); } $d['imagem_servico'] = $up[1]; }
    $ok = $reg ? DBUpDate('servicos', $d, 'id_servico = ?', array($id)) : DBCreate('servicos', $d);
    if ($ok && $reg && $novo) { safe_unlink(dirname(__DIR__) . '/img/servicos', $reg['imagem_servico']); }
    ui_go($ok ? 'Salvo com sucesso!' : 'Erro ao salvar, tente novamente.', $ok ? 'servicos.php?tipo=' . urlencode($tipo) : null, $ok ? 'ok' : 'erro');
}
panel_head($reg ? 'Alterar foto de serviço' : 'Cadastrar serviço', 'fa-star', '<a class="btn sec" href="servicos.php' . ($tipoAtual ? '?tipo=' . urlencode($tipoAtual) : '') . '"><i class="fa fa-arrow-left"></i> Voltar</a>');
echo '<form class="card form-card" method="post" enctype="multipart/form-data">' . csrf_field() . '<div class="fgrid">';
echo '<div class="fld m6"><label class="lb2">Tipo de serviço *</label><select class="sel" name="tipo_servico" required><option value="" disabled' . ($tipoAtual === '' ? ' selected' : '') . '>Selecione…</option>';
foreach ($tipos as $t) { echo '<option' . ($t === $tipoAtual ? ' selected' : '') . '>' . sec_h($t) . '</option>'; }
echo '</select></div><div class="fld m6"><label class="lb2">Nome</label><input class="inp" type="text" name="nome_imagem" maxlength="50" value="' . sec_h($reg ? $reg['nome_servico'] : '') . '"><small>Em Personagens Vivos, o nome define a letra do filtro.</small></div>';
echo panel_upload_field('imagem', 'Foto', !$reg, $reg ? $reg['imagem_servico'] : '', 'img/servicos');
echo '</div><div class="fbar"><a class="btn sec" href="servicos.php">Cancelar</a><button class="btn verde" type="submit"><i class="fa fa-check"></i> Salvar</button></div></form>';
panel_foot();
