<?php
/** Bloco "Avaliações do Google" da página inicial (dados vêm do banco: google_avaliacoes / config_site). */
require_once __DIR__ . '/processos/google.php';
$__gav = array(); $__gOn = '1';
try { $__gOn = cfg_get('google_ativo', '1'); if ($__gOn !== '0') { $__gav = google_avaliacoes_site(); } } catch (Throwable $e) { $__gav = array(); }
if ($__gav) {
    $__gNota = cfg_get('google_nota_media'); $__gTot = (int) cfg_get('google_total'); $__gVer = cfg_get('google_link_ver'); $__gAv = cfg_get('google_link_avaliar');
    $__gInt = max(2, min(30, (int) cfg_get('google_intervalo', '3'))); $__gQtd = max(1, min(6, (int) cfg_get('google_qtd', '4')));
    $__ok = function ($u) { return preg_match('#^https?://#i', (string) $u) ? $u : ''; };
?>
<section class="gav" id="avaliacoes-google" data-intervalo="<?php echo $__gInt; ?>" data-qtd="<?php echo $__gQtd; ?>" aria-label="Avaliações no Google">
	<div class="gav-topo">
		<div class="gav-tit"><span class="gav-logo" aria-hidden="true"><b>G</b><b>o</b><b>o</b><b>g</b><b>l</b><b>e</b></span> Avaliações</div>
		<?php if ($__gNota !== '') { ?><div class="gav-nota"><b><?php echo sec_h(str_replace('.', ',', $__gNota)); ?></b> <span class="gav-est">★★★★★</span><?php if ($__gTot) { ?> <small>(<?php echo $__gTot; ?>)</small><?php } ?></div><?php } ?>
	</div>
	<div class="gav-janela"><div class="gav-trilho">
	<?php foreach ($__gav as $__a) {
	    $ini = mb_strtoupper(mb_substr(trim($__a['autor']), 0, 1)); $foto = $__ok($__a['foto']); $n = max(1, min(5, (int) $__a['nota']));
	    $quando = $__a['quando'] ?: ($__a['data_aval'] ? date('d/m/Y', strtotime($__a['data_aval'])) : ''); ?>
		<article class="gav-card">
			<header>
				<span class="gav-av"><?php if ($foto) { ?><img src="<?php echo sec_h($foto); ?>" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()"><?php } ?><i><?php echo sec_h($ini); ?></i></span>
				<div><b><?php echo sec_h($__a['autor']); ?></b><small><?php echo sec_h($quando); ?></small></div>
			</header>
			<div class="gav-est" aria-label="Nota <?php echo $n; ?> de 5"><?php echo str_repeat('★', $n) . '<s>' . str_repeat('★', 5 - $n) . '</s>'; ?></div>
			<p title="<?php echo sec_h($__a['texto']); ?>"><?php echo nl2br(sec_h($__a['texto'])); ?></p>
		</article>
	<?php } ?>
	</div></div>
	<div class="gav-rodape">
		<?php if ($__ok($__gVer)) { ?><a class="gav-bt" href="<?php echo sec_h($__gVer); ?>" target="_blank" rel="noopener">Ver todas no Google</a><?php } ?>
		<?php if ($__ok($__gAv)) { ?><a class="gav-bt gav-bt2" href="<?php echo sec_h($__gAv); ?>" target="_blank" rel="noopener"><i class="fa fa-star"></i> Avaliar no Google</a><?php } ?>
	</div>
</section>
<script src="js/google.js" defer></script>
<?php } ?>
