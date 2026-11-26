<?php
/* Grade de fotos de um serviço. Entrada: $tipo (tipo_servico) e, opcional, $letra (inicial do nome). */
$numreg = 16; // 4 colunas x 4 linhas
$pg = page_num();
$__tipos = (array) $tipo;
$__w = 'WHERE tipo_servico IN (' . implode(',', array_fill(0, count($__tipos), '?')) . ')'; $__b = $__tipos;
if (!empty($letra)) { $__w .= ' AND nome_servico LIKE ?'; $__b[] = $letra . '%'; }
$countTotal = DBCount('servicos', $__w, $__b);
$__rows = DBRead('servicos', $__w . ' ORDER BY id_servico DESC LIMIT ' . (int) (($pg - 1) * $numreg) . ', ' . (int) $numreg, 'id_servico, nome_servico, imagem_servico', $__b);
$pg_extra = !empty($letra) ? 'letra=' . urlencode($letra) : '';
?>
<div id="corpo_galeria">
	<div id="corpo_fotos">
<?php if ($__rows) { foreach ($__rows as $__r) { $__img = 'img/servicos/' . rawurlencode($__r['imagem_servico']); ?>
		<a href="<?php echo sec_h($__img); ?>" data-lightbox="galeria" title="<?php echo sec_h($__r['nome_servico']); ?>"><div class="hoverzoom"><img src="<?php echo sec_h($__img); ?>" alt="<?php echo sec_h($__r['nome_servico']); ?>" loading="lazy"></div></a>
<?php } } else { echo '<p style="grid-column:1/-1;text-align:center;color:#0b3a5c">Ainda não temos fotos nesta categoria.</p>'; } ?>
		<div id="paginacao"><?php if ($countTotal > $numreg) { include 'paginacao.php'; } ?></div>
	</div>
</div>
