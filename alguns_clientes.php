<?php include "head.php"; ?>
<div id="corpo"><!--INICIO CORPO-->
	<div class="texto">
		<div id="titulos">NOSSOS CLIENTES</div>
<?php
$numreg = 16;
$pg = page_num();
$countTotal = DBCount('clientes_vips');
$itens = DBRead('clientes_vips', 'ORDER BY id_cliente_vip DESC LIMIT ' . (int) (($pg - 1) * $numreg) . ', ' . (int) $numreg, '*');
?>
		<div id="corpo_galeria">
			<div id="corpo_fotos">
<?php if ($itens) { foreach ($itens as $it) {
	$img = 'img/clientes_vips/' . rawurlencode($it['img_cliente_vip']);
	$url = trim((string) $it['url_cliente_vip']);
	$ok = preg_match('#^https?://#i', $url);
	$tit = isset($it['titulo_cliente_vip']) ? $it['titulo_cliente_vip'] : ''; ?>
				<a href="<?php echo $ok ? sec_h($url) : '#'; ?>"<?php echo $ok ? ' target="_blank" rel="noopener"' : ''; ?> title="<?php echo sec_h($tit); ?>"><div class="hoverzoom"><img src="<?php echo sec_h($img); ?>" alt="<?php echo sec_h($tit); ?>" loading="lazy"></div></a>
<?php } } else { echo '<p style="grid-column:1/-1;text-align:center">Em breve.</p>'; } ?>
				<div id="paginacao"><?php if ($countTotal > $numreg) { include 'paginacao.php'; } ?></div>
			</div>
		</div>
	</div><!--FIM TEXTO-->
</div><!--FIM CORPO-->
<?php include "footer.php"; ?>
