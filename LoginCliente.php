<?php
require_once __DIR__ . '/processos/config.php';
require_once __DIR__ . '/processos/connection.php';
require_once __DIR__ . '/processos/database.php';
require_once __DIR__ . '/processos/cliente.php';
sec_session_start();
// evento escolhido no site (LoginCliente?event=ID) — vale também depois do envio do formulário
$ev = isset($_GET['event']) ? (int) $_GET['event'] : (isset($_SESSION['evento']) ? (int) $_SESSION['evento'] : 0);
$destino = $ev ? 'EspacoCliente/reservar.php?id=' . $ev : 'EspacoCliente/';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && client_logged_in()) { header('Location: ' . $destino); exit; } // já está conectado
$msgError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = trim(isset($_POST['login']) ? (string) $_POST['login'] : '');
    $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';
    $key = 'cli_' . sec_ip() . '_' . strtolower($login);
    $keyIp = 'cli_ip_' . sec_ip();
    if (throttle_blocked($key, 6, 900) || throttle_blocked($keyIp, 30, 900)) {
        $msgError = 'Muitas tentativas. Aguarde alguns minutos e tente novamente.'; log_evento('acessos', 'bloqueio', 'Login de cliente bloqueado por excesso de tentativas.', 'aviso', array('login' => mb_substr($login, 0, 60)));
    } else {
        $u = $login !== '' ? DBRead('clientes', 'WHERE login_cli = ? OR email_cli = ? LIMIT 1', '*', array($login, $login)) : false;
        $ok = false;
        if ($u && (string) $u[0]['pass_cli'] !== '') {
            $r = password_check($senha, $u[0]['pass_cli']);
            if ($r[0]) { $ok = true; if ($r[1]) { DBUpDate('clientes', array('pass_cli' => cliente_senha_hash($senha)), 'id_cli = ?', array($u[0]['id_cli'])); } }
        } else { password_fake_check($senha); }
        if ($ok) {
            throttle_clear($key);
            login_client($u[0]); log_evento('acessos', 'login_cliente', 'Login no Espaço do Cliente.', 'sucesso'); if (!empty($_POST['lembrar'])) { client_remember_issue($u[0]['id_cli']); } unset($_SESSION['evento']); header('Location: ' . $destino); exit;
        }
        throttle_hit($key); throttle_hit($keyIp);
        log_evento('acessos', 'login_falhou', 'Falha de login no Espaço do Cliente (' . (($u && (string) $u[0]['pass_cli'] !== '') ? 'senha incorreta' : ($u ? 'acesso ainda não criado' : 'usuário não encontrado')) . ').', 'aviso', array('login' => mb_substr($login, 0, 60), 'usuario' => 'visitante'));
        $msgError = 'Falha na autenticação, login ou senha incorretos!';
    }
}
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
<div class="texto">
<center>
<form action="LoginCliente<?php echo $ev ? '?event=' . $ev : ''; ?>" method="POST" class="form-cad" style="max-width:340px">
	<?php echo csrf_field(); ?>
	<div style="text-align:center"><img src="<?php echo sec_h(cfg_logo()); ?>" style="width:55%" alt="<?php echo cfg_h('nome_empresa'); ?>"><p><b>ESPAÇO DO CLIENTE</b></p>
	<?php if ($msgError) { echo '<p class="aviso-erro">' . sec_h($msgError) . '</p>'; } ?></div>
	<div class="campo"><input type="text" name="login" class="contato" placeholder="Login ou e-mail" required autocomplete="username" value="<?php echo isset($login) ? sec_h($login) : ''; ?>"></div>
	<div class="campo"><input type="password" name="senha" class="contato" placeholder="Senha" required autocomplete="current-password"></div>
	<label class="lembrar"><input type="checkbox" name="lembrar" value="1" checked> Manter-me conectado neste aparelho</label>
	<div style="text-align:center;margin-top:12px"><input type="submit" name="button" value="Entrar" class="button">
	<div class="login-links"><span class="ou">ou</span>
		<a href="esqueci_minha_senha" class="ll ll-sec"><i class="fa fa-key" aria-hidden="true"></i> Esqueci minha senha</a>
		<a href="cadastrar-me" class="ll ll-pri"><i class="fa fa-user-plus" aria-hidden="true"></i> Criar minha conta</a>
	</div></div>
</form>
</center>
</div><!--FIM TEXTO-->
</div><!--FIM CORPO-->
<?php include "footer.php"; ?>
