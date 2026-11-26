<?php
/* Paginação: usa $pg, $numreg e $countTotal (ou $quant). Opcional: $pg_ancora, $pg_extra (query extra). */
$__total = isset($countTotal) ? (int) $countTotal : (isset($quant) ? (int) $quant : 0);
$__per = max(1, (int) $numreg);
$__pages = max(1, (int) ceil($__total / $__per));
$__cur = min(max(1, (int) $pg), $__pages);
$__anc = isset($pg_ancora) && $pg_ancora ? '#' . $pg_ancora : '';
$__ex = isset($pg_extra) && $pg_extra ? '&' . $pg_extra : '';
$__url = function ($p) use ($__ex, $__anc) { return sec_h(basename($_SERVER['PHP_SELF']) . '?pg=' . $p . $__ex . $__anc); };
$__ini = $__total ? ($__cur - 1) * $__per + 1 : 0;
$__fim = min($__total, $__cur * $__per);
?>
<nav class="pager" aria-label="Paginação">
	<div class="pager-info">Mostrando <b><?php echo $__ini; ?>–<?php echo $__fim; ?></b> de <b><?php echo $__total; ?></b> registro<?php echo $__total == 1 ? '' : 's'; ?> · Página <b><?php echo $__cur; ?></b> de <b><?php echo $__pages; ?></b></div>
	<?php if ($__pages > 1) { ?>
	<div class="pager-btns">
		<?php if ($__cur > 1) { ?>
			<a class="pg-b" href="<?php echo $__url(1); ?>" title="Primeira página"><i class="fa fa-angle-double-left"></i><span> Primeira</span></a>
			<a class="pg-b" href="<?php echo $__url($__cur - 1); ?>" title="Anterior"><i class="fa fa-angle-left"></i><span> Anterior</span></a>
		<?php } else { ?>
			<span class="pg-b off"><i class="fa fa-angle-double-left"></i><span> Primeira</span></span>
			<span class="pg-b off"><i class="fa fa-angle-left"></i><span> Anterior</span></span>
		<?php }
		$__a = max(1, $__cur - 2); $__z = min($__pages, $__cur + 2);
		for ($__i = $__a; $__i <= $__z; $__i++) {
			echo $__i == $__cur ? '<span class="pg-b on" aria-current="page">' . $__i . '</span>' : '<a class="pg-b num" href="' . $__url($__i) . '">' . $__i . '</a>';
		}
		if ($__cur < $__pages) { ?>
			<a class="pg-b" href="<?php echo $__url($__cur + 1); ?>" title="Próxima"><span>Próxima </span><i class="fa fa-angle-right"></i></a>
			<a class="pg-b" href="<?php echo $__url($__pages); ?>" title="Última página"><span>Última </span><i class="fa fa-angle-double-right"></i></a>
		<?php } else { ?>
			<span class="pg-b off"><span>Próxima </span><i class="fa fa-angle-right"></i></span>
			<span class="pg-b off"><span>Última </span><i class="fa fa-angle-double-right"></i></span>
		<?php } ?>
	</div>
	<?php } ?>
</nav>
