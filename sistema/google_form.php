<?php require_once __DIR__ . '/_base.php'; require_once __DIR__ . '/../processos/google.php';
google_garantir_tabelas();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$reg = $id ? DBRead('google_avaliacoes', 'WHERE id_aval = ?', '*', array($id)) : false;
if ($id && !$reg) { ui_go('Avaliação não encontrada.', 'google.php', 'erro'); }
$reg = $reg ? $reg[0] : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $d = array('autor' => post_str('autor', 120), 'nota' => max(1, min(5, (int) post_str('nota', 1))), 'texto' => post_str('texto', 2000), 'quando' => post_str('quando', 60) ?: null,
        'data_aval' => (preg_match('/^\d{4}-\d{2}-\d{2}$/', post_str('data', 10)) ? post_str('data', 10) : null), 'foto' => post_str('foto', 500) ?: null, 'link' => post_str('link', 500) ?: null, 'ativo' => !empty($_POST['ativo']) ? 1 : 0);
    if ($d['autor'] === '' || $d['texto'] === '') { ui_go('Informe o nome de quem avaliou e o texto da avaliação.', null, 'erro'); }
    foreach (array('foto', 'link') as $k) { if ($d[$k] && !preg_match('#^https?://#i', $d[$k])) { ui_go('O campo "' . ($k === 'foto' ? 'Foto' : 'Link') . '" precisa começar com http:// ou https://', null, 'erro'); } }
    if ($reg) { $ok = DBUpDate('google_avaliacoes', $d, 'id_aval = ?', array($id)); }
    else { $d['origem'] = 'm'; $d['criado'] = date('Y-m-d H:i:s'); $d['hash_aval'] = google_hash($d['autor'], $d['texto']); if (DBCount('google_avaliacoes', 'WHERE hash_aval = ?', array($d['hash_aval']))) { ui_go('Essa avaliação já está cadastrada.', 'google.php', 'aviso'); } $ok = DBCreate('google_avaliacoes', $d); }
    log_evento('google', $reg ? 'alterou' : 'cadastrou', ($reg ? 'Avaliação do Google alterada: ' : 'Avaliação do Google cadastrada: ') . $d['autor'], $ok ? 'sucesso' : 'erro');
    ui_go($ok ? 'Salvo com sucesso!' : 'Erro ao salvar, tente novamente.', $ok ? 'google.php' : null, $ok ? 'ok' : 'erro');
}
$g = function ($k, $p = '') use ($reg) { return $reg ? sec_h((string) $reg[$k]) : $p; };
panel_head(($reg ? 'Alterar' : 'Nova') . ' avaliação', 'fa-google', '<a class="btn sec" href="google.php"><i class="fa fa-arrow-left"></i> Voltar</a>');
?>
<form class="card form-card" method="post" autocomplete="off"><?php echo csrf_field(); ?><div class="fgrid">
<div class="fld m6"><label class="lb2">Nome de quem avaliou *</label><input class="inp" type="text" name="autor" maxlength="120" required value="<?php echo $g('autor'); ?>"></div>
<div class="fld m6"><label class="lb2">Nota *</label><select class="sel" name="nota"><?php for ($i = 5; $i >= 1; $i--) { echo '<option value="' . $i . '"' . (($reg ? (int) $reg['nota'] : 5) === $i ? ' selected' : '') . '>' . str_repeat('★', $i) . ' (' . $i . ')</option>'; } ?></select></div>
<div class="fld m12"><label class="lb2">Texto da avaliação *</label><textarea class="inp" name="texto" rows="5" maxlength="2000" required><?php echo $g('texto'); ?></textarea></div>
<div class="fld m6"><label class="lb2">Quando (como aparece no Google)</label><input class="inp" type="text" name="quando" maxlength="60" placeholder="ex.: há 2 meses" value="<?php echo $g('quando'); ?>"></div>
<div class="fld m6"><label class="lb2">Data da avaliação</label><input class="inp" type="date" name="data" value="<?php echo $reg && $reg['data_aval'] ? sec_h($reg['data_aval']) : ''; ?>"></div>
<div class="fld m6"><label class="lb2">Foto do perfil (endereço da imagem, opcional)</label><input class="inp" type="url" name="foto" maxlength="500" value="<?php echo $g('foto'); ?>"></div>
<div class="fld m6"><label class="lb2">Link da avaliação no Google (opcional)</label><input class="inp" type="url" name="link" maxlength="500" value="<?php echo $g('link'); ?>"></div>
<div class="fld m12"><label class="lb2"><input type="checkbox" name="ativo" value="1"<?php echo (!$reg || $reg['ativo']) ? ' checked' : ''; ?>> Exibir no site</label></div>
</div><div class="fbar"><a class="btn sec" href="google.php">Cancelar</a><button class="btn verde" type="submit"><i class="fa fa-check"></i> Salvar</button></div></form>
<?php panel_foot();
