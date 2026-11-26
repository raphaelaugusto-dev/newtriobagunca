<?php
/** O cliente cadastrado pelo painel define aqui o próprio usuário e senha (link recebido por e-mail, válido por 7 dias). */
require_once __DIR__ . '/processos/config.php';
require_once __DIR__ . '/processos/connection.php';
require_once __DIR__ . '/processos/database.php';
require_once __DIR__ . '/processos/cliente.php';
sec_session_start();
$tok = isset($_REQUEST['token']) ? preg_replace('/\s+/', '', strtolower((string) $_REQUEST['token'])) : '';
$cli = (preg_match('/^[a-f0-9]{64}$/', $tok)) ? DBRead('clientes', 'WHERE reset_token = ? AND reset_expira > ?', 'id_cli, nome_cli, login_cli', array(hash('sha256', $tok), date('Y-m-d H:i:s'))) : false;
if ($cli && (string) $cli[0]['login_cli'] !== '') { header('Location: recuperar_senha?token=' . $tok); exit; } // já tem usuário: segue como "nova senha"
$msg = ''; $login = '';
if ($cli && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $key = 'acesso_' . sec_ip();
    $login = trim(isset($_POST['login']) ? (string) $_POST['login'] : '');
    $p1 = isset($_POST['pass1']) ? (string) $_POST['pass1'] : ''; $p2 = isset($_POST['pass2']) ? (string) $_POST['pass2'] : '';
    if (throttle_blocked($key, 20, 3600)) { $msg = 'Muitas tentativas. Tente novamente mais tarde.'; }
    elseif (!preg_match('/^[A-Za-z0-9_.\-]{3,16}$/', $login)) { $msg = 'Usuário de 3 a 16 caracteres (letras, números, _ . -).'; }
    elseif (mb_strlen($p1) < 8) { $msg = 'A senha precisa ter no mínimo 8 caracteres.'; }
    elseif (strlen($p1) > 72) { $msg = 'Senha muito longa (máximo de 72 caracteres).'; }
    elseif ($p1 !== $p2) { $msg = 'As senhas não são iguais, tente novamente!'; }
    elseif (DBCount('clientes', 'WHERE login_cli = ? AND id_cli <> ?', array($login, (int) $cli[0]['id_cli']))) { throttle_hit($key); $msg = 'Este usuário já está sendo utilizado. Escolha outro.'; }
    else {
        DBUpDate('clientes', array('login_cli' => $login, 'pass_cli' => cliente_senha_hash($p1), 'reset_token' => null, 'reset_expira' => null, 'alter_datetime' => date('Y-m-d H:i:s')), 'id_cli = ?', array((int) $cli[0]['id_cli']));
        if (!cliente_senha_gravada($cli[0]['id_cli'], $p1)) { ui_go('Não foi possível gravar a senha. Avise o administrador do site.', null, 'erro'); }
        log_evento('acessos', 'acesso_criado', 'Cliente criou o próprio usuário e senha pelo link do e-mail.', 'sucesso', array('id_cli' => (int) $cli[0]['id_cli'], 'usuario' => $cli[0]['nome_cli']));
        ui_go('Pronto! Seu acesso foi criado. Agora é só entrar com o seu usuário e senha.', 'LoginCliente', 'ok');
    }
}
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
<div class="texto">
<center>
<?php if (!$cli) { ?>
	<p style="padding:30px">Este link é inválido ou expirou. <a href="esqueci_minha_senha">Solicite um novo</a> informando o seu CPF e e-mail.</p>
<?php } else { ?>
<form action="criar_acesso" method="POST" class="form-cad" style="max-width:360px" data-loading="Salvando…">
	<?php echo csrf_field(); ?><input type="hidden" name="token" value="<?php echo sec_h($tok); ?>">
	<div style="text-align:center"><img src="<?php echo sec_h(cfg_logo()); ?>" style="width:55%" alt="<?php echo cfg_h('nome_empresa'); ?>"><p><b>CRIAR MEU ACESSO</b></p>
	<p>Olá, <?php echo sec_h(cliente_primeiro_nome($cli[0]['nome_cli'])); ?>! Escolha o seu usuário e a sua senha para entrar no Espaço do Cliente.</p>
	<?php if ($msg) { echo '<p class="aviso-erro">' . sec_h($msg) . '</p>'; } ?></div>
	<div class="campo"><input type="text" name="login" class="contato" maxlength="16" placeholder="Usuário (login)" required value="<?php echo sec_h($login); ?>" autocomplete="username"><span class="dica-campo"><i class="fa fa-info-circle"></i> De 3 a 16 caracteres: letras, números, _ . -</span></div>
	<div class="campo"><input type="password" name="pass1" class="contato" minlength="8" maxlength="72" placeholder="Senha" required autocomplete="new-password"><span class="dica-campo"><i class="fa fa-info-circle"></i> Mínimo de <b>8 caracteres</b>.</span></div>
	<div class="campo"><input type="password" name="pass2" class="contato" data-igual="pass1" minlength="8" maxlength="72" placeholder="Repita a senha" required autocomplete="new-password"></div>
	<div style="text-align:center;margin-top:12px"><input type="submit" value="Criar meu acesso" class="button"></div>
</form>
<?php } ?>
</center>
</div>
</div>
<?php include "footer.php"; ?>
