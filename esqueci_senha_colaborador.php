<?php
require_once __DIR__ . '/processos/config.php';
require_once __DIR__ . '/processos/connection.php';
require_once __DIR__ . '/processos/database.php';
sec_session_start();
$msg = ''; $msgTipo = 'ok'; $enviado = false;
function mascara_email($e) { $p = explode('@', $e); return substr($p[0], 0, 2) . str_repeat('*', max(1, strlen($p[0]) - 2)) . '@' . (isset($p[1]) ? $p[1] : ''); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = trim(isset($_POST['login']) ? (string) $_POST['login'] : '');
    $keyIp = 'rstadm_ip_' . sec_ip(); $keyId = 'rstadm_' . strtolower($id);
    if (throttle_blocked($keyIp, 6, 3600) || throttle_blocked($keyId, 3, 3600)) { $msg = 'Muitas tentativas. Tente novamente mais tarde.'; $msgTipo = 'erro'; }
    elseif ($id === '') { $msg = 'Informe o seu login ou e-mail.'; $msgTipo = 'erro'; }
    else {
        throttle_hit($keyIp); throttle_hit($keyId);
        $u = DBRead('usuario', 'WHERE login_usuario = ? OR email_usuario = ? LIMIT 1', 'id_usuario, nome_usuario, email_usuario', array($id, $id));
        if (!$u) {
            $msg = 'Usuário ou e-mail não encontrado. Confira os dados digitados ou fale com o administrador do site.'; $msgTipo = 'erro';
        } elseif (!filter_var($u[0]['email_usuario'], FILTER_VALIDATE_EMAIL)) {
            $msg = 'Encontramos o seu usuário, mas ele não tem um e-mail válido cadastrado. Fale com o administrador do site para atualizar o cadastro.'; $msgTipo = 'erro';
        } else {
            reset_garantir_colunas();
            $tok = bin2hex(random_bytes(32));
            if (!DBUpDate('usuario', array('reset_token' => hash('sha256', $tok), 'reset_expira' => date('Y-m-d H:i:s', time() + 7200)), 'id_usuario = ?', array($u[0]['id_usuario']))) { $msg = 'Não foi possível gerar o link agora. Tente novamente em instantes ou fale com o administrador do site.'; $msgTipo = 'erro'; }
            else {
            $link = site_url() . '/recuperar_senha_colaborador?token=' . $tok;
            email_com_link($u[0]['email_usuario'], 'Redefinir senha do painel - Trio Bagunça', $u[0]['nome_usuario'], 'Recebemos um pedido para redefinir a senha do seu acesso ao painel. O link abaixo é válido por <b>2 horas</b>.', 'Criar nova senha', $link);
            log_evento('acessos', 'solicitou_link', 'Usuário do painel pediu o link de redefinição de senha.', 'info', array('id_usuario' => (int) $u[0]['id_usuario'], 'usuario' => $u[0]['nome_usuario']));
            $enviado = true; $msg = 'Enviamos um e-mail para <b>' . sec_h(mascara_email($u[0]['email_usuario'])) . '</b> com o link para criar uma nova senha (válido por 2 horas). Verifique também a caixa de spam.';
            }
        }
    }
}
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
<div class="texto">
<div class="voltar-pagina"><a href="login" class="btn-voltar"><i class="fa fa-arrow-left"></i> Voltar</a></div>
<center>
<form action="esqueci_senha_colaborador" method="POST" class="form-cad" style="max-width:340px" data-loading="Enviando e-mail…">
	<?php echo csrf_field(); ?>
	<div style="text-align:center"><img src="<?php echo sec_h(cfg_logo()); ?>" style="width:55%" alt="<?php echo cfg_h('nome_empresa'); ?>"><p><b>ESQUECI MINHA SENHA</b><br><small>Área do colaborador</small></p>
	<?php if ($msg) { echo '<p class="aviso-' . $msgTipo . '">' . ($msgTipo === 'ok' ? $msg : sec_h($msg)) . '</p>'; } ?></div>
	<?php if (!$enviado) { ?>
	<div class="campo"><input type="text" name="login" class="contato" placeholder="Login ou e-mail" required autocomplete="username"></div>
	<div style="text-align:center;margin-top:12px"><input type="submit" name="button" value="Enviar link" class="button"></div>
	<?php } ?>
</form>
</center>
</div>
</div>
<?php include "footer.php"; ?>
