<?php
require_once __DIR__ . '/processos/config.php';
require_once __DIR__ . '/processos/connection.php';
require_once __DIR__ . '/processos/database.php';
require_once __DIR__ . '/processos/cliente.php';
sec_session_start();
$v = cliente_valores(); $erros = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $key = 'cadastro_' . sec_ip();
    if (throttle_blocked($key, 10, 3600)) { ui_go('Muitas tentativas. Tente novamente mais tarde.', null, 'aviso'); }
    $v = cliente_post(); $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';
    $erros = cliente_erros($v, $senha);
    if (!$erros) {
        $d = cliente_dados($v); $d['pass_cli'] = cliente_senha_hash($senha); $d['create_datetime'] = date('Y-m-d H:i:s'); $d['origem_cadastro'] = 'S';
        throttle_hit($key);
        if (DBCreate('clientes', $d)) {
            $novoId = DBInsertId();
            if ($novoId && !cliente_senha_gravada($novoId, $senha)) { DBExcluir('clientes', 'id_cli = ?', array($novoId)); ui_go('Não foi possível gravar a senha. Avise o administrador do site (coluna pass_cli do banco).', null, 'erro'); }
            cliente_filhos_gravar($novoId, $v['filhos']);
            log_evento('clientes', 'cadastro', 'Cliente cadastrou-se pelo site: ' . $v['nome'] . ' (' . $v['email'] . ').', 'sucesso', array('id_cli' => (int) $novoId, 'origem' => 'site', 'filhos' => count($v['filhos'])));
            email_boas_vindas($v['email'], $v['nome']);
            notificar_usuarios('Novo cliente cadastrado no site', 'Um novo cliente se cadastrou no site', array('Nome' => $v['nome'], 'E-mail' => $v['email'], 'Celular' => $v['celular'], 'Quando' => date('d/m/Y H:i')), 'Ver clientes');
            ui_go('Parabéns, ' . cliente_primeiro_nome($v['nome']) . '! 🎉 Você agora faz parte da família Trio Bagunça! Logo, logo você vai receber as nossas informações sobre os eventos e as novidades. Fique ligado(a)! Enviamos também um e-mail de boas-vindas para você.', 'LoginCliente', 'ok'); }
        $erros['login'] = 'Erro ao cadastrar, tente novamente mais tarde.';
    }
}
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
	<div class="texto">
		<div id="titulos">MEU CADASTRO</div>
		<div class="cadastro-voltar"><div class="voltar-topo"><a href="LoginCliente" class="btn-voltar"><i class="fa fa-arrow-left"></i> Voltar</a></div></div>
		<center>
			<form action="cadastrar-me" method="post" class="form-cad form-largo" data-loading="Cadastrando…" style="max-width:720px;text-align:left">
				<?php echo csrf_field(); echo cliente_form_html($v, $erros, 'Cadastrar'); ?>
			</form>
					</center>
	</div><!--FIM TEXTO-->
</div><!--FIM CORPO-->
<?php include "footer.php"; ?>
