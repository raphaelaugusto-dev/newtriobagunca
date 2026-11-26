<?php
require_once __DIR__ . '/processos/config.php';
require_once __DIR__ . '/processos/connection.php';
require_once __DIR__ . '/processos/database.php';
require_once __DIR__ . '/processos/descadastro.php';
sec_session_start();
header('X-Robots-Tag: noindex, nofollow');
$email = desc_email_do_link(isset($_REQUEST['e']) ? $_REQUEST['e'] : '', isset($_REQUEST['t']) ? (string) $_REQUEST['t'] : '');
$cli = $email !== '' ? desc_clientes($email) : array();
$nome = $cli ? trim(strtok((string) $cli[0]['nome_cli'], ' ')) : '';
$nome = $nome !== '' ? mb_convert_case($nome, MB_CASE_TITLE, 'UTF-8') : '';
$motivos = desc_motivos(); $estado = 'form'; $erro = '';
if ($email === '' || !$cli) { $estado = 'invalido'; }
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acao = isset($_POST['acao']) ? (string) $_POST['acao'] : '';
    if ($acao === 'voltar') {
        desc_definir($email, false);
        log_evento('clientes', 'voltou_receber_email', 'O cliente voltou a aceitar e-mails do Trio Bagunça (' . $cli[0]['nome_cli'] . ').', 'sucesso', array('id_cli' => (int) $cli[0]['id_cli'], 'usuario' => $cli[0]['nome_cli']));
        $estado = 'voltou';
    } else {
        $m = isset($_POST['motivo']) ? (string) $_POST['motivo'] : ''; $det = trim(mb_substr(isset($_POST['detalhe']) ? (string) $_POST['detalhe'] : '', 0, 150));
        if (empty($_POST['confirmo'])) { $erro = 'Para sair da lista, marque a caixinha de confirmação.'; }
        elseif (!isset($motivos[$m])) { $erro = 'Escolha o motivo na lista, por favor. Ele nos ajuda a melhorar!'; }
        else {
            $texto = $motivos[$m] . ($det !== '' ? ' — ' . $det : '');
            desc_definir($email, true, $texto);
            log_evento('clientes', 'descadastrou_email', 'O cliente pediu para NÃO receber mais e-mails (' . $cli[0]['nome_cli'] . '). Motivo: ' . $texto, 'aviso', array('id_cli' => (int) $cli[0]['id_cli'], 'usuario' => $cli[0]['nome_cli']));
            $estado = 'saiu';
        }
    }
}
if ($estado === 'form' && (int) $cli[0]['nao_receber_email'] === 1) { $estado = 'ja'; }
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
<div class="texto">
<center>
<style>
.desc-wrap{width:100%;max-width:700px;margin:0 auto;padding:10px 24px 30px;box-sizing:border-box;text-align:center}
.desc-wrap h2{font-size:30px;line-height:1.25;margin:22px 0 18px}
.desc-wrap p{font-size:18px;line-height:1.65;margin:0 0 16px}
.desc-wrap small{font-size:14px;line-height:1.5}
.desc-wrap form{max-width:560px;margin:0 auto}
.desc-wrap .campo{margin:0 0 14px}
.desc-wrap .contato{width:100%;box-sizing:border-box;padding:14px 16px;font-size:17px}
.desc-wrap select.contato,.desc-wrap input.contato{height:54px;line-height:1.2}
.desc-wrap label{font-size:17px;line-height:1.5}
.desc-wrap .button{font-size:17px;padding:15px 34px !important;min-width:260px;white-space:normal}
@media(max-width:600px){.desc-wrap{padding:6px 14px 24px}.desc-wrap h2{font-size:24px}.desc-wrap p{font-size:16px}.desc-wrap .button{min-width:0;width:100%}}
</style>
<div class="form-cad desc-wrap">
	<img src="<?php echo sec_h(cfg_logo()); ?>" style="width:45%;max-width:200px" alt="<?php echo cfg_h('nome_empresa'); ?>">
<?php if ($estado === 'invalido') { ?>
	<h2>Link inválido ou expirado</h2>
	<p>Não conseguimos identificar o seu cadastro por este link. Se você quer parar de receber nossos e-mails, responda a mensagem que recebeu ou fale com a gente:</p>
	<p><a href="mailto:<?php echo cfg_h('email_principal'); ?>"><?php echo cfg_h('email_principal'); ?></a></p>
	<p><a href="/" class="btn-voltar"><i class="fa fa-home"></i> Ir para o site</a></p>
<?php } elseif ($estado === 'saiu') { ?>
	<h2>Pronto<?php echo $nome !== '' ? ', ' . sec_h($nome) : ''; ?>. Você saiu da nossa lista. 💙</h2>
	<p>A partir de agora você <b>não receberá mais e-mails de novidades</b> do <?php echo cfg_h('nome_empresa'); ?>. Obrigado por nos contar o motivo: vamos usar o seu recado para melhorar.</p>
	<p><small>Você ainda poderá receber e-mails essenciais da sua conta, como recuperação de senha.</small></p>
	<p>Sentiremos saudade da sua bagunça! 🎈 Mudou de ideia?</p>
	<form method="post" action="descadastrar"><?php echo csrf_field(); ?><input type="hidden" name="e" value="<?php echo sec_h($_REQUEST['e']); ?>"><input type="hidden" name="t" value="<?php echo sec_h($_REQUEST['t']); ?>"><input type="hidden" name="acao" value="voltar"><button type="submit" class="button" style="width:auto;padding:10px 20px">Quero voltar a receber e-mails</button></form>
<?php } elseif ($estado === 'voltou') { ?>
	<h2>Que bom ter você de volta<?php echo $nome !== '' ? ', ' . sec_h($nome) : ''; ?>! 🎉</h2>
	<p>Você voltou a receber as novidades, promoções e lembretes do <?php echo cfg_h('nome_empresa'); ?>. A festa continua!</p>
	<p><a href="/" class="btn-voltar"><i class="fa fa-home"></i> Ir para o site</a></p>
<?php } elseif ($estado === 'ja') { ?>
	<h2><?php echo $nome !== '' ? sec_h($nome) . ', você' : 'Você'; ?> já saiu da nossa lista.</h2>
	<p>Seu e-mail <b><?php echo sec_h($email); ?></b> não recebe mais as novidades do <?php echo cfg_h('nome_empresa'); ?>.</p>
	<p>Sentiu falta da gente? É só voltar quando quiser:</p>
	<form method="post" action="descadastrar"><?php echo csrf_field(); ?><input type="hidden" name="e" value="<?php echo sec_h($_REQUEST['e']); ?>"><input type="hidden" name="t" value="<?php echo sec_h($_REQUEST['t']); ?>"><input type="hidden" name="acao" value="voltar"><button type="submit" class="button" style="width:auto;padding:10px 20px">Quero voltar a receber e-mails</button></form>
<?php } else { ?>
	<h2>Que pena, <?php echo $nome !== '' ? sec_h($nome) : 'por aqui'; ?>… 😢</h2>
	<p>Ficamos tristes em saber que você não quer mais receber as novidades do <?php echo cfg_h('nome_empresa'); ?>. Só mandamos coisa boa: festas, promoções e aquele lembrete carinhoso de aniversário. 🎂</p>
	<p>Se mesmo assim você prefere parar, é só confirmar abaixo. E, se puder, conte o motivo: isso nos ajuda a melhorar!</p>
	<?php if ($erro) { echo '<p class="aviso-erro">' . sec_h($erro) . '</p>'; } ?>
	<form method="post" action="descadastrar" style="text-align:left">
		<?php echo csrf_field(); ?><input type="hidden" name="e" value="<?php echo sec_h($_REQUEST['e']); ?>"><input type="hidden" name="t" value="<?php echo sec_h($_REQUEST['t']); ?>">
		<label style="display:flex;gap:10px;align-items:flex-start;margin:14px 0"><input type="checkbox" name="confirmo" value="1" style="margin-top:4px"><span><b>Não quero mais receber e-mails do <?php echo cfg_h('nome_empresa'); ?></b> (<?php echo sec_h($email); ?>)</span></label>
		<div class="campo"><select name="motivo" class="contato" required><option value="">Qual o motivo?</option><?php foreach ($motivos as $k => $t) { echo '<option value="' . sec_h($k) . '"' . (isset($_POST['motivo']) && $_POST['motivo'] === $k ? ' selected' : '') . '>' . sec_h($t) . '</option>'; } ?></select></div>
		<div class="campo"><input type="text" name="detalhe" class="contato" maxlength="150" placeholder="Quer contar mais? (opcional)"></div>
		<div style="text-align:center;margin-top:14px"><button type="submit" class="button" style="width:auto;padding:12px 24px;background:#c0392b">Não receber mais e-mails</button></div>
	</form>
	<p style="margin-top:16px"><a href="/">Mudei de ideia, quero continuar recebendo 💙</a></p>
	<p><small>Você ainda poderá receber e-mails essenciais da sua conta, como recuperação de senha.</small></p>
<?php } ?>
</div>
</center>
</div>
</div>
<?php include "footer.php"; ?>
