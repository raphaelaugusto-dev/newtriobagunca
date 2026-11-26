<?php include "head.php"; ?>
<div id="corpo"><!--INICIO CORPO-->
	<div class="texto">
		<div id="titulos">GALERIA DE FOTOS</div>
<?php
$numreg = 16; // 4 colunas x 4 linhas
$pg = page_num();
$countTotal = DBCount('galeria');
$fotos = DBRead('galeria', 'ORDER BY id_galeria DESC LIMIT ' . (int) (($pg - 1) * $numreg) . ', ' . (int) $numreg, 'id_galeria, imagem_galeria');
?>
		<div id="corpo_galeria">
			<div id="corpo_fotos">
<?php if ($fotos) { foreach ($fotos as $f) { $img = 'img/galeria/' . rawurlencode($f['imagem_galeria']); ?>
				<a href="<?php echo sec_h($img); ?>" data-lightbox="galeria"><div class="hoverzoom"><img src="<?php echo sec_h($img); ?>" alt="Foto da galeria" loading="lazy"></div></a>
<?php } } else { echo '<p style="grid-column:1/-1;text-align:center">Nenhuma foto cadastrada ainda.</p>'; } ?>
				<div id="paginacao"><?php if ($countTotal > $numreg) { include 'paginacao.php'; } ?></div>
			</div>
		</div>
	</div><!--FIM TEXTO-->
</div><!--FIM CORPO-->
<?php include "footer.php"; ?>
