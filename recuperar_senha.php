<?php
require_once __DIR__ . '/processos/config.php';
require_once __DIR__ . '/processos/connection.php';
require_once __DIR__ . '/processos/database.php';
require_once __DIR__ . '/processos/cliente.php';
sec_session_start();
$tok = isset($_REQUEST['token']) ? preg_replace('/\s+/', '', strtolower((string) $_REQUEST['token'])) : '';
$cli = (preg_match('/^[a-f0-9]{64}$/', $tok)) ? DBRead('clientes', 'WHERE reset_token = ? AND reset_expira > ?', 'id_cli, nome_cli', array(hash('sha256', $tok), date('Y-m-d H:i:s'))) : false;
$msg = '';
if ($cli && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $p1 = isset($_POST['pass1']) ? (string) $_POST['pass1'] : ''; $p2 = isset($_POST['pass2']) ? (string) $_POST['pass2'] : '';
    if (mb_strlen($p1) < 8) { $msg = 'A senha precisa ter no mínimo 8 caracteres.'; }
    elseif (strlen($p1) > 72) { $msg = 'Senha muito longa (máximo de 72 caracteres).'; }
    elseif ($p1 !== $p2) { $msg = 'As senhas não são iguais, tente novamente!'; }
    else {
        try { DBExcluir('cliente_sessoes', 'id_cli = ?', array($cli[0]['id_cli'])); } catch (Exception $e) {}
        DBUpDate('clientes', array('pass_cli' => cliente_senha_hash($p1), 'reset_token' => null, 'reset_expira' => null), 'id_cli = ?', array($cli[0]['id_cli']));
        log_evento('acessos', 'senha_alterada', 'Cliente redefiniu a senha pelo link do e-mail.', 'sucesso', array('id_cli' => (int) $cli[0]['id_cli'], 'usuario' => $cli[0]['nome_cli']));
        ui_go('Senha alterada com sucesso!', 'LoginCliente', 'ok');
    }
}
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
<div class="texto">
<div class="voltar-pagina"><a href="LoginCliente" class="btn-voltar"><i class="fa fa-arrow-left"></i> Voltar</a></div>
<center>
<?php if (!$cli) { ?>
	<div style="max-width:340px"><div class="voltar-topo"><a href="LoginCliente" class="btn-voltar"><i class="fa fa-arrow-left"></i> Voltar</a></div></div><p style="padding:30px">Este link é inválido ou expirou. <a href="esqueci_minha_senha">Solicite um novo</a>.</p>
	
<?php } else { ?>
<form action="recuperar_senha" method="POST" class="form-cad" style="max-width:340px">
	<?php echo csrf_field(); ?><input type="hidden" name="token" value="<?php echo sec_h($tok); ?>">
	<div style="text-align:center"><img src="<?php echo sec_h(cfg_logo()); ?>" style="width:55%" alt="<?php echo cfg_h('nome_empresa'); ?>"><p><b>ALTERAR SENHA</b></p>
	<p>Olá <?php echo sec_h($cli[0]['nome_cli']); ?>, crie sua nova senha.</p>
	<?php if ($msg) { echo '<p class="aviso-erro">' . sec_h($msg) . '</p>'; } ?></div>
	<div class="campo"><input type="password" name="pass1" class="contato" minlength="8" placeholder="Nova senha" required autocomplete="new-password"><span class="dica-campo"><i class="fa fa-info-circle"></i> Mínimo de <b>8 caracteres</b>.</span></div>
	<div class="campo"><input type="password" name="pass2" class="contato" data-igual="pass1" minlength="8" placeholder="Repita a nova senha" required autocomplete="new-password"></div>
	<div style="text-align:center;margin-top:12px"><input type="submit" value="Alterar" class="button"></div>
</form>
<?php } ?>
</center>
</div>
</div>
<?php include "footer.php"; ?>
