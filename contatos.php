<?php include "head.php"; require_once 'processos/captcha.php'; ?>
<div id="corpo"><!--INICIO CORPO-->
	<div class="texto">
		<div id="titulos">CONTATOS</div>
		<center>
			<form action="enviar_email.php" method="post" autocomplete="on" class="form-cad form-contato" style="max-width:720px">
				<?php echo csrf_field(); ?>
				<input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
				<div class="campo"><input type="text" name="nome" class="contato" required maxlength="80" placeholder="Nome completo" autocomplete="name"></div>
				<div class="campo"><input type="text" name="fone" class="contato cel" required maxlength="15" placeholder="Telefone: (xx) xxxxx-xxxx" inputmode="tel" autocomplete="tel"></div>
				<div class="campo"><input type="email" name="email" class="contato" required maxlength="80" placeholder="E-mail" autocomplete="email"></div>
				<div class="campo">
					<select name="contato_por" class="contato select">
						<option value="" selected>Deseja que entremos em contato por:</option>
						<option>E-mail</option><option>Telefone</option><option>SMS</option><option>Whatsapp</option>
					</select>
				</div>
				<div class="campo">
					<select name="assunto" class="contato select">
						<option value="" selected>Assunto:</option>
						<option>Orçamento</option><option>Trabalhe Conosco</option><option>Elogios</option><option>Reclamações</option><option>Sugestões</option><option>Outros...</option>
					</select>
				</div>
				<div class="campo"><textarea name="msg" class="msg" required maxlength="3000" placeholder="Mensagem"></textarea></div>
				<div class="campo">
					<select name="indicacao" class="contato select">
						<option value="" selected>Por onde conheceu o Trio Bagunça?</option>
						<option>Facebook</option><option>Instagram</option><option>Indicação</option><option>Google</option><option>Panfletos</option><option>Site</option><option>Outros...</option>
					</select>
				</div>
				<label class="aceito" style="display:flex;gap:8px;align-items:flex-start;font-size:14px;text-align:left;margin:8px 0">
					<input type="checkbox" name="aceito" value="1" style="margin-top:4px">
					<span>Gostaria de receber informações sobre serviços e promoções do Trio Bagunça por e-mail, SMS, Facebook e WhatsApp.</span>
				</label>
				<?php echo captcha_widget(); ?>
				<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-top:6px">
					<span style="font-size:13px;color:#b00020;text-align:left">*Nome, telefone, e-mail e mensagem são obrigatórios.</span>
					<input type="submit" name="button" class="button" value="Enviar">
				</div>
			</form>

			<div class="texto_rodape" style="margin-top:30px">
				<b>Telefones:</b><br>
				<?php echo cfg_h('telefone_fixo'); ?> /
				<a href="<?php echo sec_h(cfg_wa_url()); ?>" target="_blank" rel="noopener" class="link-whatsapp"><span><?php echo sec_h(cfg_whatsapp_curto()); ?></span> <i class="fa fa-whatsapp"></i></a>
				<div class="aviso-whatsapp">Clique no número de telefone para abrir o whatsapp!</div>
				<div style="margin-top:6px">Orçamento pelo whatsapp</div>
				<p class="titulo" style="margin-top:24px;font-size:22px;font-weight:bold">Atendimento por e-mail</p>
				<p><?php echo cfg_h('email_principal'); ?></p>
			</div>
		</center>
	</div><!--FIM TEXTO-->
</div><!--FIM CORPO-->
<?php include "footer.php"; ?>
