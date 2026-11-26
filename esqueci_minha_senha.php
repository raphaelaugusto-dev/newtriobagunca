<?php
require_once __DIR__ . '/processos/config.php';
require_once __DIR__ . '/processos/connection.php';
require_once __DIR__ . '/processos/database.php';
require_once __DIR__ . '/processos/cliente.php';
sec_session_start();
$msg = ''; $msgTipo = 'ok';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $key = 'reset_' . sec_ip();
    $cpf = preg_replace('/\D/', '', isset($_POST['cpf']) ? $_POST['cpf'] : '');
    $email = trim(isset($_POST['email']) ? (string) $_POST['email'] : '');
    if (throttle_blocked($key, 5, 3600)) { $msg = 'Muitas tentativas. Tente novamente mais tarde.'; $msgTipo = 'erro'; }
    else {
        throttle_hit($key);
        $c = ($cpf !== '' && $email !== '') ? DBRead('clientes', 'WHERE email_cli = ?', 'id_cli, nome_cli, cpf_cli, email_cli, login_cli', array($email)) : false;
        $achou = false;
        if ($c) { foreach ($c as $cli) { if (preg_replace('/\D/', '', $cli['cpf_cli']) === $cpf) {
            $achou = true;
            reset_garantir_colunas();
            $tok = bin2hex(random_bytes(32));
            if (!DBUpDate('clientes', array('reset_token' => hash('sha256', $tok), 'reset_expira' => date('Y-m-d H:i:s', time() + 3600)), 'id_cli = ?', array($cli['id_cli']))) { $msg = 'Não foi possível gerar o link agora. Tente novamente em instantes ou fale com o administrador do site.'; $msgTipo = 'erro'; $achou = true; $falhou = true; break; }
            $pend = (string) $cli['login_cli'] === '';
            if ($pend) { DBUpDate('clientes', array('reset_expira' => date('Y-m-d H:i:s', time() + 86400)), 'id_cli = ?', array($cli['id_cli'])); }
            $link = site_url() . ($pend ? '/criar_acesso?token=' : '/recuperar_senha?token=') . $tok;
            email_com_link($cli['email_cli'], $pend ? 'Crie seu acesso - Trio Bagunça' : 'Recuperação de senha - Trio Bagunça', $cli['nome_cli'],
                $pend ? 'Para criar o seu usuário e a sua senha de acesso, use o botão abaixo (válido por <b>24 horas</b>).' : 'Para criar uma nova senha, use o botão abaixo (válido por <b>1 hora</b>).',
                $pend ? 'Criar usuário e senha' : 'Criar nova senha', $link);
            log_evento('acessos', 'solicitou_link', ($pend ? 'Cliente pediu o link para criar acesso.' : 'Cliente pediu o link de recuperação de senha.'), 'info', array('id_cli' => (int) $cli['id_cli'], 'usuario' => $cli['nome_cli']));
            break;
        } } }
        if (!$achou) { log_evento('acessos', 'solicitou_link', 'Pedido de recuperação de senha sem cliente correspondente (CPF/e-mail).', 'aviso', array('usuario' => 'visitante')); }
        if (!empty($falhou)) { /* mensagem de erro já definida */ }
        elseif (!$achou) { $msg = 'CPF ou e-mail não encontrados. Confira os dados e tente novamente.'; $msgTipo = 'erro'; }
        else { $msg = 'Enviamos um e-mail com o link para criar uma nova senha. Verifique também a caixa de spam.'; }
    }
}
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
<div class="texto">
<div class="voltar-pagina"><a href="LoginCliente" class="btn-voltar"><i class="fa fa-arrow-left"></i> Voltar</a></div>
<center>
<form action="esqueci_minha_senha" method="POST" class="form-cad" style="max-width:340px">
	<?php echo csrf_field(); ?>
	<div style="text-align:center"><img src="<?php echo sec_h(cfg_logo()); ?>" style="width:55%" alt="<?php echo cfg_h('nome_empresa'); ?>"><p><b>ESQUECI MINHA SENHA</b></p>
	<?php if ($msg) { echo '<p class="aviso-' . $msgTipo . '">' . sec_h($msg) . '</p>'; } ?></div>
	<div class="campo"><input type="text" name="cpf" class="contato cpf" placeholder="CPF" required inputmode="numeric"></div>
	<div class="campo"><input type="email" name="email" class="contato" placeholder="E-mail" required></div>
	<div style="text-align:center;margin-top:12px"><input type="submit" name="button" value="Recuperar" class="button"></div>
</form>
</center>
</div>
</div>
<?php include "footer.php"; ?>
