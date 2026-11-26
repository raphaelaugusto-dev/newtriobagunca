<?php
require_once __DIR__ . '/processos/config.php';
require_once __DIR__ . '/processos/connection.php';
require_once __DIR__ . '/processos/database.php';
require_once __DIR__ . '/processos/versao.php';
sec_session_start();
$msgError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = trim(isset($_POST['login']) ? (string) $_POST['login'] : '');
    $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';
    $key = 'adm_' . sec_ip() . '_' . strtolower($login);
    $keyIp = 'adm_ip_' . sec_ip();
    if (throttle_blocked($key, 6, 900) || throttle_blocked($keyIp, 30, 900)) {
        $msgError = 'Muitas tentativas. Aguarde alguns minutos e tente novamente.'; log_evento('acessos', 'bloqueio', 'Login no painel bloqueado por excesso de tentativas.', 'aviso', array('login' => mb_substr($login, 0, 60)));
    } else {
        if (master_ativo() && strtolower($login) === strtolower(MASTER_LOGIN)) {
            if (master_login_confere($login, $senha)) { throttle_clear($key); login_master(); log_evento('acessos', 'login_painel', 'Login no painel (master).', 'sucesso'); header('Location: sistema/'); exit; }
            throttle_hit($key); throttle_hit($keyIp); log_evento('acessos', 'login_falhou', 'Falha de login no painel (usuário master).', 'aviso', array('login' => $login)); $msgError = 'Falha na autenticação, login ou senha incorretos!';
        } else {
        $u = $login !== '' ? DBRead('usuario', 'WHERE login_usuario = ? OR email_usuario = ? LIMIT 1', '*', array($login, $login)) : false;
        $ok = false;
        if ($u) {
            $r = password_check($senha, $u[0]['senha_usuario']);
            if ($r[0]) { $ok = true; if ($r[1]) { DBUpDate('usuario', array('senha_usuario' => password_make($senha)), 'id_usuario = ?', array($u[0]['id_usuario'])); } }
        } else { password_fake_check($senha); }
        if ($ok) {
            throttle_clear($key);
            login_admin($u[0]); log_evento('acessos', 'login_painel', 'Login no painel.', 'sucesso'); header('Location: sistema/'); exit;
        }
        throttle_hit($key); throttle_hit($keyIp);
        log_evento('acessos', 'login_falhou', 'Falha de login no painel (' . ($u ? 'senha incorreta' : 'usuário não encontrado') . ').', 'aviso', array('login' => mb_substr($login, 0, 60), 'usuario' => 'visitante'));
        $msgError = 'Falha na autenticação, login ou senha incorretos!';
        }
    }
}
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
<div class="texto">
<center>
<form action="login" method="POST" class="form-cad" style="max-width:340px">
	<?php echo csrf_field(); ?>
	<div style="text-align:center"><img src="<?php echo sec_h(cfg_logo()); ?>" style="width:55%" alt="<?php echo cfg_h('nome_empresa'); ?>"><p><b>ÁREA DO COLABORADOR</b></p>
	<?php if ($msgError) { echo '<p class="aviso-erro">' . sec_h($msgError) . '</p>'; } ?></div>
	<div class="campo"><input type="text" name="login" class="contato" placeholder="Login ou e-mail" required autocomplete="username" value="<?php echo isset($login) ? sec_h($login) : ''; ?>"></div>
	<div class="campo"><input type="password" name="senha" class="contato" placeholder="Senha" required autocomplete="current-password"></div>
	<div style="text-align:center;margin-top:12px"><input type="submit" name="button" value="Entrar" class="button"></div>
	<div class="login-links"><span class="ou">ou</span><a href="esqueci_senha_colaborador" class="ll ll-sec"><i class="fa fa-key" aria-hidden="true"></i> Esqueci minha senha</a></div>
	<p class="ver-login">Versão <?php echo sec_h(APP_VERSAO); ?></p>
</form>
</center>
</div><!--FIM TEXTO-->
</div><!--FIM CORPO-->
<?php include "footer.php"; ?>
