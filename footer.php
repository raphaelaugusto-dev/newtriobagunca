<div id="rodape"><!--INICIO RODAPÉ-->
	<div id="rodape2">
		<div class="rod-feeds">
		<div class="fb-page facebook" id="fb-box">
			<iframe id="fb-frame" title="Facebook <?php echo cfg_h('nome_empresa'); ?>" data-src="https://www.facebook.com/plugins/page.php?href=<?php echo rawurlencode(cfg('facebook')); ?>&amp;tabs=timeline&amp;width=340&amp;height=215&amp;small_header=false&amp;adapt_container_width=false&amp;hide_cover=false&amp;show_facepile=true" width="340" height="215" style="border:0;overflow:hidden;max-width:100%;background:#fff" scrolling="no" frameborder="0" allow="encrypted-media"></iframe>
			<noscript><a href="<?php echo cfg_h('facebook'); ?>"><?php echo cfg_h('nome_empresa'); ?>, <?php echo cfg_h('slogan'); ?></a></noscript>
		</div>
		<div class="ig-box" id="ig-box">
			<a class="ig-card" href="<?php echo cfg_h('instagram'); ?>" target="_blank" rel="noopener">
				<span class="ig-avatar"><i class="fa fa-instagram" aria-hidden="true"></i></span>
				<span class="ig-nome"><b><?php echo sec_h(cfg_ig_usuario()); ?></b><small><?php echo cfg_h('nome_empresa'); ?> no Instagram</small></span>
				<span class="ig-seguir">Seguir</span>
			</a>
			<iframe data-src="https://www.instagram.com/<?php echo sec_h(rawurlencode(cfg_ig_usuario())); ?>/embed" title="Instagram <?php echo cfg_h('nome_empresa'); ?>" loading="lazy" scrolling="no" allowtransparency="true"></iframe>
		</div>
	</div>
		<div id="sociais">
			<p class="rod-tit">Siga-nos:</p>
			<div class="redes">
				<?php if (cfg('instagram') !== '') { ?><a href="<?php echo cfg_h('instagram'); ?>" target="_blank" rel="noopener" class="rs-ig" title="Instagram" aria-label="Instagram"><i class="fa fa-instagram" aria-hidden="true"></i></a>
				<?php } if (cfg('facebook') !== '') { ?><a href="<?php echo cfg_h('facebook'); ?>" target="_blank" rel="noopener" class="rs-fb" title="Facebook" aria-label="Facebook"><i class="fa fa-facebook" aria-hidden="true"></i></a>
				<?php } if (cfg('youtube') !== '') { ?><a href="<?php echo cfg_h('youtube'); ?>" target="_blank" rel="noopener" class="rs-yt" title="YouTube" aria-label="YouTube"><i class="fa fa-youtube-play" aria-hidden="true"></i></a>
				<?php } if (cfg('tiktok') !== '') { ?><a href="<?php echo cfg_h('tiktok'); ?>" target="_blank" rel="noopener" class="rs-tt" title="TikTok" aria-label="TikTok"><i class="fa fa-music" aria-hidden="true"></i></a><?php } ?>
			</div>
			<div id="fones">
				<p class="rod-tit">Endereço:</p>
				<p><?php if (cfg('mapa_url') !== '') { echo '<a href="' . cfg_h('mapa_url') . '" target="_blank" rel="noopener" class="link-claro">' . sec_h(cfg_endereco()) . '</a>'; } else { echo sec_h(cfg_endereco()); } ?></p><?php if (cfg('horario') !== '') { echo '<p class="rod-tit">Atendimento:</p><p>' . cfg_h('horario') . '</p>'; } ?>
				<p class="rod-tit">Contatos:</p>
				<p><?php echo cfg_h('telefone_fixo'); ?> /
					<a href="<?php echo sec_h(cfg_wa_url()); ?>" target="_blank" rel="noopener" class="link-whatsapp link-claro"><span><?php echo sec_h(cfg_whatsapp_curto()); ?></span> <i class="fa fa-whatsapp"></i></a>
				</p>
				<div class="aviso-whatsapp">Clique no número de telefone para abrir o whatsapp!</div>
				<span class="orc-whats">Orçamento pelo whatsapp</span>
			</div>
		</div>
	</div>
</div><!--FIM RODAPÉ-->
<div id="restrito"><!--INICIO RODAPÉ RESTRITO-->
	<a class="adm-link" href="login" target="_blank" rel="noopener"><i class="fa fa-lock"></i> Área do administrador</a>
	<span class="copy">Copyright &copy; 2016 - <?php echo date('Y'); ?>. Todos os direitos reservados.</span>
	<span class="dev">Desenvolvido por: <a href="https://wa.me/5561982216572?text=<?php echo rawurlencode('Olá Raphael, vim pelo site do Trio Bagunça e gostaria de mais informações para fazer um site para o meu negócio!'); ?>" target="_blank" rel="noopener">Raphael Augusto</a></span>
</div><!--FIM RODAPÉ RESTRITO-->
<a class="zap-fixo" href="<?php echo sec_h(cfg_wa_url()); ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa fa-whatsapp"></i></a>
<script>
(function(){
  var fr=[document.getElementById('fb-frame'),document.querySelector('#ig-box iframe')];
  function carrega(){fr.forEach(function(x){if(x&&x.getAttribute('data-src')){x.src=x.getAttribute('data-src');x.removeAttribute('data-src');}});}
  var alvo=document.getElementById('rodape');
  if('IntersectionObserver' in window&&alvo){var o=new IntersectionObserver(function(e){if(e[0].isIntersecting){carrega();o.disconnect();}},{rootMargin:'200px'});o.observe(alvo);}else{window.addEventListener('load',carrega);}
})();
</script>
</body>
</html>
