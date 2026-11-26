<?php
require_once __DIR__ . '/processos/config.php';
require_once __DIR__ . '/processos/connection.php';
require_once __DIR__ . '/processos/database.php';
sec_session_start();
$tok = isset($_REQUEST['token']) ? preg_replace('/\s+/', '', strtolower((string) $_REQUEST['token'])) : '';
$usr = preg_match('/^[a-f0-9]{64}$/', $tok) ? DBRead('usuario', 'WHERE reset_token = ? AND reset_expira > ?', 'id_usuario, nome_usuario, sobrenome_usuario, login_usuario', array(hash('sha256', $tok), date('Y-m-d H:i:s'))) : false;
$msg = '';
if ($usr && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $p1 = isset($_POST['pass1']) ? (string) $_POST['pass1'] : ''; $p2 = isset($_POST['pass2']) ? (string) $_POST['pass2'] : '';
    if (strlen($p1) > 72) { $msg = 'Senha muito longa (máximo de 72 caracteres).'; }
    elseif (mb_strlen($p1) < 8) { $msg = 'A senha precisa ter no mínimo 8 caracteres.'; }
    elseif ($p1 !== $p2) { $msg = 'As senhas não são iguais, tente novamente!'; }
    else {
        DBUpDate('usuario', array('senha_usuario' => password_make($p1), 'reset_token' => null, 'reset_expira' => null), 'id_usuario = ?', array($usr[0]['id_usuario']));
        log_evento('acessos', 'senha_alterada', 'Usuário do painel redefiniu a senha pelo link do e-mail.', 'sucesso', array('id_usuario' => (int) $usr[0]['id_usuario'], 'usuario' => $usr[0]['nome_usuario']));
        ui_go('Senha alterada com sucesso! Entre com a nova senha.', 'login', 'ok');
    }
}
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
<div class="texto">
<div class="voltar-pagina"><a href="login" class="btn-voltar"><i class="fa fa-arrow-left"></i> Voltar</a></div>
<center>
<?php if (!$usr) { ?>
	<div style="max-width:340px"><div class="voltar-topo"><a href="login" class="btn-voltar"><i class="fa fa-arrow-left"></i> Voltar</a></div></div>
	<p style="padding:30px">Este link é inválido ou expirou (ele vale por 2 horas). <a href="esqueci_senha_colaborador">Solicite um novo</a>.</p>
<?php } else { $nm = trim($usr[0]['nome_usuario'] . ' ' . $usr[0]['sobrenome_usuario']); ?>
<form action="recuperar_senha_colaborador" method="POST" class="form-cad" style="max-width:340px" data-loading="Salvando…">
	<?php echo csrf_field(); ?><input type="hidden" name="token" value="<?php echo sec_h($tok); ?>">
	<div style="text-align:center"><img src="<?php echo sec_h(cfg_logo()); ?>" style="width:55%" alt="<?php echo cfg_h('nome_empresa'); ?>"><p><b>CRIAR NOVA SENHA</b></p>
	<p>Olá, <b><?php echo sec_h($nm); ?></b>!<br><small>Login: <?php echo sec_h($usr[0]['login_usuario']); ?></small></p>
	<?php if ($msg) { echo '<p class="aviso-erro">' . sec_h($msg) . '</p>'; } ?></div>
	<div class="campo"><input type="password" name="pass1" class="contato" minlength="8" placeholder="Nova senha" required autocomplete="new-password"><span class="dica-campo"><i class="fa fa-info-circle"></i> Mínimo de <b>8 caracteres</b>.</span></div>
	<div class="campo"><input type="password" name="pass2" class="contato" data-igual="pass1" minlength="8" placeholder="Confirme a nova senha" required autocomplete="new-password"></div>
	<div style="text-align:center;margin-top:12px"><input type="submit" value="Alterar senha" class="button"></div>
</form>
<?php } ?>
</center>
</div>
</div>
<?php include "footer.php"; ?>
