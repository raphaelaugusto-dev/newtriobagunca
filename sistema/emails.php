<?php require_once __DIR__ . '/_base.php'; require_once __DIR__ . '/_email.php'; require_once __DIR__ . '/_aniv.php';
$pre = null;
if (isset($_GET['aniv'])) {
    $a = aniv_por_id((int) $_GET['aniv']);
    if ($a && $a['email_ok']) {
        $__o = desc_optout_por_email($a['email']);
        $pre = array('optout' => (bool) $__o, 'motivo' => $__o ? $__o['motivo'] : '', 'id' => $a['id'], 'email' => $a['email'], 'nome' => $a['nome'], 'assunto' => aniv_assunto($a['nome']), 'html' => aniv_corpo());
    }
}
if (isset($_GET['anivf'])) {
    $a = aniv_por_id((int) $_GET['anivf'], 'filho');
    if ($a && $a['email_ok']) {
        $__o = desc_optout_por_email($a['email']);
        $pre = array('optout' => (bool) $__o, 'motivo' => $__o ? $__o['motivo'] : '', 'id' => $a['id'], 'tipo' => 'filho', 'email' => $a['email'], 'nome' => $a['resp'], 'filho' => $a['nome'], 'assunto' => aniv_assunto_filho($a['nome']), 'html' => aniv_corpo_filho($a['nome']));
    }
}
$__cl = clientes_com_email(); $totalClientes = 0; $totalOptout = 0; foreach ($__cl as $__c) { if ($__c['optout']) { $totalOptout++; } else { $totalClientes++; } }
panel_head('Enviar e-mail', 'fa-envelope', '', '<link rel="stylesheet" href="css/emails.css">');
?>
<div class="em">
<?php if ($pre) { echo '<div class="em-aniv"><span>🎂</span><div><b>Mensagem de aniversário ' . (!empty($pre['filho']) ? 'de ' . sec_h($pre['filho']) . ' pronta para o responsável ' : 'pronta para ') . sec_h($pre['nome']) . '!</b><br>O destinatário, o assunto e o texto já estão preenchidos. Revise, se quiser, e clique em <b>Enviar e-mail</b>.</div></div>'; } ?>
	<section class="card em-card">
		<h2><span class="n">1</span> Para quem enviar?</h2>
		<label class="em-todos" id="lblTodos">
			<input type="checkbox" id="chkTodos">
			<span class="sw"></span>
			<span><b>Enviar para todos os clientes cadastrados</b><small><?php echo (int) $totalClientes; ?> cliente(s) com e-mail válido<?php echo $totalOptout ? ' · ' . (int) $totalOptout . ' não receberão (pediram para sair da lista)' : ''; ?></small></span>
		</label>
		<div id="boxBusca" class="em-busca">
			<div class="em-in"><i class="fa fa-search"></i><input type="text" id="busca" class="inp" placeholder="Digite o nome ou o e-mail do cliente para buscar..." autocomplete="off"></div>
			<div id="resultados" class="em-res" hidden></div>
			<div class="em-dica">Clique no cliente para adicionar. Para um e-mail que não está no cadastro, digite-o completo e pressione <b>Enter</b>.</div>
			<div id="chips" class="em-chips"></div>
			<div class="em-cont"><span id="contador">Nenhum destinatário escolhido</span> <button type="button" id="limpar" class="link" hidden>Limpar todos</button></div>
		</div>
		<div id="avisoTodos" class="em-aviso-todos" hidden><i class="fa fa-users"></i> A mensagem será enviada para <b><?php echo (int) $totalClientes; ?></b> cliente(s).<?php echo $totalOptout ? ' <b>' . (int) $totalOptout . '</b> cliente(s) que pediram para não receber e-mails serão ignorados.' : ''; ?></div>
	</section>

	<section class="card em-card">
		<h2><span class="n">2</span> Escreva a mensagem</h2>
		<label class="lb2" for="assunto">Assunto</label>
		<input type="text" id="assunto" class="inp full" maxlength="150" placeholder="Ex.: Novidades do Trio Bagunça para a sua festa!">
		<label class="lb2" style="margin-top:14px">Mensagem</label>
		<div class="ed-bar" id="edBar">
			<button type="button" data-c="bold" title="Negrito"><i class="fa fa-bold"></i></button>
			<button type="button" data-c="italic" title="Itálico"><i class="fa fa-italic"></i></button>
			<button type="button" data-c="underline" title="Sublinhado"><i class="fa fa-underline"></i></button>
			<span class="sp"></span>
			<button type="button" data-c="insertUnorderedList" title="Lista"><i class="fa fa-list-ul"></i></button>
			<button type="button" data-c="insertOrderedList" title="Lista numerada"><i class="fa fa-list-ol"></i></button>
			<span class="sp"></span>
			<button type="button" data-c="justifyLeft" title="Alinhar à esquerda"><i class="fa fa-align-left"></i></button>
			<button type="button" data-c="justifyCenter" title="Centralizar"><i class="fa fa-align-center"></i></button>
			<span class="sp"></span>
			<label class="cor" title="Cor do texto"><i class="fa fa-font"></i><input type="color" id="corTxt" value="#065580"></label>
			<button type="button" id="btnLink" title="Inserir link"><i class="fa fa-link"></i></button>
			<button type="button" id="btnImg" title="Inserir imagem no corpo do e-mail"><i class="fa fa-picture-o"></i> Imagem</button>
			<button type="button" id="btnNome" title="Inserir o nome do cliente"><i class="fa fa-user"></i> Nome do cliente</button>
			<button type="button" data-c="removeFormat" title="Limpar formatação"><i class="fa fa-eraser"></i></button>
			<input type="file" id="fileImg" accept="image/*" hidden>
		</div>
		<div id="editor" class="ed" contenteditable="true" data-ph="Escreva aqui a sua mensagem..."></div>
		<div class="em-dica">Dica: o botão <b>Nome do cliente</b> coloca o nome de cada pessoa na mensagem (ex.: "Olá, Maria!").</div>
	</section>

	<section class="card em-card">
		<h2><span class="n">3</span> Anexos <small>(opcional)</small></h2>
		<label class="drop" id="drop" for="fileAnexo"><i class="fa fa-paperclip"></i><b>Clique para escolher</b> ou arraste os arquivos até aqui<small>PDF, Word, Excel, PowerPoint, imagens, TXT ou ZIP · até 8 MB cada · 15 MB no total</small></label>
		<input type="file" id="fileAnexo" multiple hidden>
		<ul id="listaAnexos" class="anexos"></ul>
	</section>

	<div class="em-bar">
		<button type="button" class="btn sec" id="btnPrev"><i class="fa fa-eye"></i> Pré-visualizar</button>
		<button type="button" class="btn verde" id="btnEnviar"><i class="fa fa-paper-plane"></i> Enviar e-mail</button>
	</div>
</div>

<div class="em-modal" id="mdPrev" hidden><div class="em-box big"><div class="em-box-h"><b>Pré-visualização</b><button type="button" class="x" data-fechar>&times;</button></div><iframe id="ifPrev" title="Pré-visualização"></iframe></div></div>
<div class="em-modal" id="mdProg" hidden><div class="em-box"><div class="em-box-h"><b id="progTit">Enviando...</b></div><div class="em-box-b"><div class="barra"><div id="barraFill"></div></div><p id="progTxt">Preparando...</p><div id="progFim" hidden><button type="button" class="btn verde" data-fechar>Fechar</button></div></div></div></div>
<?php $hist = DBRead('emails_enviados', 'ORDER BY id_email DESC LIMIT 8'); ?>
<?php if ($hist) { echo '<section class="card em-card" style="margin:16px 0 90px;max-width:900px"><h2><span class="n"><i class="fa fa-history"></i></span> Últimos envios</h2><div class="tabela-wrap"><table class="tb"><thead><tr><th>Data</th><th>Assunto</th><th>Destinatários</th><th>Resultado</th></tr></thead><tbody>';
    foreach ($hist as $h) { echo '<tr><td>' . sec_h(date('d/m/Y H:i', strtotime($h['data_envio']))) . '</td><td>' . sec_h($h['assunto']) . '</td><td>' . ($h['todos_clientes'] ? 'Todos os clientes' : (int) $h['total_dest']) . '</td><td>' . ((int) $h['concluido'] ? '<span class="tag verde">' . (int) $h['enviados'] . ' enviado(s)</span>' . ($h['falhas'] ? ' <span class="tag verm">' . (int) $h['falhas'] . ' falha(s)</span>' : '') : '<span class="tag amar">Interrompido</span>') . '</td></tr>'; }
    echo '</tbody></table></div></section>'; } ?>
<script>window.EM = {csrf: <?php echo json_encode(csrf_token()); ?>, total: <?php echo (int) $totalClientes; ?>, pre: <?php echo json_encode($pre, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>};</script>
<script src="js/emails.js"></script>
<?php panel_foot();
