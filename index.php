<?php
require_once __DIR__ . '/processos/config.php';
require_once __DIR__ . '/processos/connection.php';
require_once __DIR__ . '/processos/database.php';
sec_session_start();
/* ---- Envio de recado (cliente) ---- */
$erroNome = $erroFoto = $erroRecado = $erroEst = '';
$vNome = $vRecado = ''; $vEst = 0; recados_garantir_coluna();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $vNome = trim(isset($_POST['nome']) ? $_POST['nome'] : '');
    $vRecado = trim(isset($_POST['recado']) ? $_POST['recado'] : '');
    $vEst = isset($_POST['estrelas']) ? (int) $_POST['estrelas'] : 0;
    $erroEst = ($vEst < 1 || $vEst > 5) ? 'Escolha de 1 a 5 estrelas.' : '';
    $key = 'recado_' . sec_ip();
    if (throttle_blocked($key, 5, 3600)) { ui_go('Muitos recados enviados em pouco tempo. Tente novamente mais tarde.', 'index', 'aviso'); }
    if ($vNome === '' || mb_strlen($vNome) > 50) { $erroNome = 'Informe seu nome (até 50 caracteres).'; }
    if ($vRecado === '' || mb_strlen($vRecado) > 1000) { $erroRecado = 'Escreva seu recado (até 1000 caracteres).'; }
    $foto = isset($_FILES['imagem']) ? $_FILES['imagem'] : array('error' => UPLOAD_ERR_NO_FILE);
    $semFoto = ($foto['error'] === UPLOAD_ERR_NO_FILE);
    if (!$erroNome && !$erroRecado && !$erroEst) {
        $up = $semFoto ? array(true, '', '') : safe_image_upload($foto, __DIR__ . '/img/clientes', 'clientes');
        if (!$up[0]) { $erroFoto = $up[2]; }
        else {
            $ok = DBCreate('recados', array('nome_recado' => $vNome, 'recado' => $vRecado, 'data_hora' => date('d/m/Y H:i:s'), 'aprovacao' => 'Não', 'fotos' => $up[1], 'estrelas' => $vEst));
            throttle_hit($key);
            if ($ok) { notificar_usuarios('Novo comentário no site', 'Chegou um novo comentário para aprovar', array('Nome' => $vNome, 'Comentário' => mb_strimwidth($vRecado, 0, 200, '…'), 'Quando' => date('d/m/Y H:i')), 'Revisar comentários'); }
            if ($ok) { ui_go('Recado enviado com sucesso! Aguarde a aprovação do administrador do site!', 'index', 'ok'); }
            ui_go('Erro ao enviar o recado, tente novamente mais tarde.', 'index', 'erro');
        }
    }
}
$banners = DBRead('banners', 'ORDER BY ordem_banner ASC, id_banner ASC');
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
    <div id="blocoDestaques"><!--INICIO DESTAQUE-->
        <ul>
            <?php
            if ($banners) {
                foreach ($banners as $bn) {
                    $u = trim((string) $bn['url_banner']);
                    $href = preg_match('#^(https?://|/|[a-z0-9_\-]+(\.php)?(\?.*)?$)#i', $u) && $u !== '#' ? $u : '#';
                    echo '<li><a href="' . sec_h($href) . '"><img src="img/banners/' . sec_h(rawurlencode($bn['img_banner'])) . '" alt="' . sec_h($bn['titulo_banner']) . '"></a></li>';
                }
            }
            ?>
        </ul>
    </div><!--FIM DESTAQUE-->

    <nav class="sv-grid" aria-label="Serviços">
        <a class="sv-card" href="animacao_infantil"><i class="fa fa-smile-o"></i>Animação Infantil</a>
        <a class="sv-card" href="personagens_vivos"><i class="fa fa-star"></i>Personagens Vivos</a>
        <a class="sv-card" href="camarim_fashion"><i class="fa fa-diamond"></i>Camarim Fashion</a>
        <a class="sv-card" href="oficina_de_slime"><i class="fa fa-flask"></i>Oficina de Slime</a>
        <a class="sv-card" href="pintura_de_corporal"><i class="fa fa-paint-brush"></i>Pintura de Corporal</a>
        <a class="sv-card" href="animacao_oline"><i class="fa fa-laptop"></i>Animação Online</a>
        <a class="sv-card" href="video_chamada_magica"><i class="fa fa-video-camera"></i>Vídeo Chamada Mágica</a>
        <a class="sv-card" href="galeria"><i class="fa fa-camera"></i>Galeria de Fotos</a>
    </nav>

<div id="recados">
	<div id="titulos"><center>Já foi cliente Trio Bagunça? Conte-nos o que achou!</center></div>
<form action="index" method="post" enctype="multipart/form-data" class="form-recado" data-loading="Enviando comentário…">
	<?php echo csrf_field(); ?>
	<div class="linha-rec">
		<div class="campo-rec">
			<input type="text" name="nome" class="contato<?php echo $erroNome ? ' campo-erro' : ''; ?>" required maxlength="50" placeholder="Nome" value="<?php echo sec_h($vNome); ?>">
			<?php if ($erroNome) { echo '<span class="msg-obrigatorio"><i>!</i> ' . sec_h($erroNome) . '</span>'; } ?>
		</div>
		<div class="campo-rec foto-rec">
			<label for="uploadBtn" class="uploadBtn"><i class="fa fa-camera"></i> Selecionar Foto</label>
			<input type="file" name="imagem" accept="image/*" class="foto_recado_file" id="uploadBtn">
			<input id="uploadFile" disabled="disabled" class="uploadfile" placeholder="Nenhuma foto escolhida">
			<?php if ($erroFoto) { echo '<span class="msg-obrigatorio"><i>!</i> ' . sec_h($erroFoto) . '</span>'; } ?>
		</div>
	</div>
	<div class="estrelas-campo">
		<span class="est-rotulo">Sua avaliação:</span>
		<div class="est-grupo" role="radiogroup" aria-label="Avaliação de 1 a 5 estrelas">
<?php for ($i = 5; $i >= 1; $i--) { ?>
			<input type="radio" name="estrelas" id="est<?php echo $i; ?>" value="<?php echo $i; ?>"<?php echo $vEst === $i ? ' checked' : ''; ?> required><label for="est<?php echo $i; ?>" title="<?php echo $i; ?> estrela<?php echo $i > 1 ? 's' : ''; ?>"><span>&#9733;</span></label>
<?php } ?>
		</div>
		<span class="est-texto" aria-live="polite"></span>
		<?php if ($erroEst) { echo '<span class="msg-obrigatorio"><i>!</i> ' . sec_h($erroEst) . '</span>'; } ?>
	</div>
	<textarea name="recado" class="contato<?php echo $erroRecado ? ' campo-erro' : ''; ?>" style="height:100px" required maxlength="1000" placeholder="Deixe seu Recado!"><?php echo sec_h($vRecado); ?></textarea>
	<?php if ($erroRecado) { echo '<span class="msg-obrigatorio"><i>!</i> ' . sec_h($erroRecado) . '</span>'; } ?>
	<input type="submit" name="button" class="button" value="Enviar Comentário" style="margin:10px 0 30px;width:100%">
</form>
<?php
$numreg = 5;
$pg = page_num();
$busca = trim(isset($_GET['busca']) ? (string) $_GET['busca'] : ''); $busca = mb_substr($busca, 0, 50);
$where = "WHERE aprovacao = 'Sim'"; $bind = array();
if ($busca !== '') { $where .= " AND nome_recado LIKE ?"; $bind[] = '%' . addcslashes($busca, '%_\\') . '%'; }
$countTotal = DBCount('recados', $where, $bind);
$recados = DBRead('recados', $where . " ORDER BY id_recado DESC LIMIT " . (int) (($pg - 1) * $numreg) . ', ' . (int) $numreg, 'nome_recado, recado, data_hora, fotos, estrelas', $bind);
$media = DBRead('recados', "WHERE aprovacao = 'Sim' AND estrelas > 0", 'COUNT(*) AS n, AVG(estrelas) AS m');
$mediaN = $media ? (int) $media[0]['n'] : 0; $mediaV = $mediaN ? (float) $media[0]['m'] : 0;
?>
<div class="rec-busca-barra" id="busca-recados">
	<?php if ($mediaN) { ?><div class="rec-media"><b><?php echo number_format($mediaV, 1, ',', ''); ?></b><?php echo estrelas_html(round($mediaV)); ?><small><?php echo $mediaN; ?> avaliaç<?php echo $mediaN > 1 ? 'ões' : 'ão'; ?></small></div><?php } ?>
	<form action="index#busca-recados" method="get" class="rec-busca" role="search">
		<i class="fa fa-search" aria-hidden="true"></i>
		<input type="search" name="busca" value="<?php echo sec_h($busca); ?>" maxlength="50" placeholder="Buscar comentário pelo nome…" aria-label="Buscar comentário pelo nome">
		<button type="submit">Buscar</button>
		<?php if ($busca !== '') { ?><a href="index#busca-recados" class="rec-limpar">Limpar</a><?php } ?>
	</form>
</div>
<?php
echo '<div id="primeiro-recado"></div>';
if (!$recados) { echo '<p class="rec-vazio">' . ($busca !== '' ? 'Nenhum comentário encontrado para “' . sec_h($busca) . '”.' : 'Ainda não há comentários. Seja o primeiro!') . '</p>'; }
foreach ((array) $recados as $rd) {
    $foto = empty($rd['fotos']) ? 'img/sombra.jpg' : 'img/clientes/' . rawurlencode($rd['fotos']);
?>
	<article class="recado-card" id="table_recados">
		<?php echo estrelas_html(isset($rd['estrelas']) ? $rd['estrelas'] : 0); ?>
		<img src="<?php echo sec_h($foto); ?>" class="foto_cliente" alt="" loading="lazy">
		<div>
			<div class="rec-topo"><b><?php echo sec_h($rd['nome_recado']); ?></b> <span><?php echo sec_h($rd['data_hora']); ?></span></div>
			<p><?php echo nl2br(sec_h($rd['recado'])); ?></p>
		</div>
	</article>
<?php } ?>
<div id="paginacao">
  <?php $pg_ancora = 'primeiro-recado'; $pg_extra = $busca !== '' ? 'busca=' . urlencode($busca) : ''; if ($countTotal > $numreg) { include 'paginacao.php'; } ?>
</div>
</div><!--FIM RECADOS-->
<?php include __DIR__ . '/_google_avaliacoes.php'; ?>
</div><!--FIM CORPO-->
<script>
document.getElementById("uploadBtn").onchange = function () { document.getElementById("uploadFile").value = this.files && this.files[0] ? this.files[0].name : ''; };
</script>
<?php include "footer.php"; ?>
