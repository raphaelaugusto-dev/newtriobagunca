<?php
require_once __DIR__ . '/_base.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ok = 0; $erro = '';
    if (!empty($_FILES['fotos']['name'][0])) {
        $n = count($_FILES['fotos']['name']);
        for ($i = 0; $i < $n && $i < 30; $i++) {
            $f = array('name' => $_FILES['fotos']['name'][$i], 'type' => $_FILES['fotos']['type'][$i], 'tmp_name' => $_FILES['fotos']['tmp_name'][$i], 'error' => $_FILES['fotos']['error'][$i], 'size' => $_FILES['fotos']['size'][$i]);
            $up = safe_image_upload($f, dirname(__DIR__) . '/img/galeria', 'galeria');
            if ($up[0] && DBCreate('galeria', array('imagem_galeria' => $up[1]))) { $ok++; } else { $erro = $up[2]; }
        }
    }
    if ($ok) { ui_go($ok . ' foto(s) cadastrada(s) com sucesso!' . ($erro ? ' Algumas não foram enviadas: ' . $erro : ''), 'galeria.php', 'ok'); }
    ui_go($erro ?: 'Selecione ao menos uma foto.', null, 'erro');
}
panel_head('Cadastrar fotos', 'fa-camera', '<a class="btn sec" href="galeria.php"><i class="fa fa-arrow-left"></i> Voltar</a>');
?>
<form class="card form-card" method="post" enctype="multipart/form-data"><?php echo csrf_field(); ?>
	<div class="fgrid"><div class="fld"><label class="lb2">Fotos *</label>
		<div class="upl"><label class="btn sec" for="f_fotos"><i class="fa fa-camera"></i> Selecionar imagens</label><input type="file" name="fotos[]" id="f_fotos" accept="image/*" multiple required><span class="nome">Nenhum arquivo</span></div>
		<small>Você pode escolher várias imagens de uma vez (até 30). JPG, PNG, GIF ou WEBP até 8 MB cada.</small></div></div>
	<div class="fbar"><a class="btn sec" href="galeria.php">Cancelar</a><button class="btn verde" type="submit"><i class="fa fa-check"></i> Enviar</button></div>
</form>
<?php panel_foot();
