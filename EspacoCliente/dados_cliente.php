<?php
require_once __DIR__ . '/../processos/config.php';
require_once __DIR__ . '/../processos/connection.php';
require_once __DIR__ . '/../processos/database.php';
require_once __DIR__ . '/../processos/cliente.php';
require_client('../LoginCliente');
$id = (int) $_SESSION['id_cli'];
$row = DBRead('clientes', 'WHERE id_cli = ?', '*', array($id));
if (!$row) { sec_logout(); header('Location: ../LoginCliente'); exit; }
$v = cliente_valores($row[0]); $erros = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = cliente_post(); $v['cpf'] = (string) $row[0]['cpf_cli']; /* CPF não é alterável */ $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';
    $erros = cliente_erros($v, $senha, $id, false);
    if (!$erros) {
        $d = cliente_dados($v); $d['alter_datetime'] = date('Y-m-d H:i:s');
        if ($senha !== '') { $d['pass_cli'] = cliente_senha_hash($senha); }
        if (DBUpDate('clientes', $d, 'id_cli = ?', array($id))) { cliente_filhos_gravar($id, $v['filhos']); $_SESSION['nome_cli'] = $v['nome']; if (function_exists('log_evento')) { log_evento('clientes', 'atualizou_dados', 'O próprio cliente atualizou os dados cadastrais (' . $v['nome'] . ', #' . $id . ').' . ($senha !== '' ? ' Também alterou a senha.' : ''), 'sucesso', array('id_cli' => $id)); } ui_go('Dados alterados com sucesso!', 'dados_cliente.php', 'ok'); }
        $erros['login'] = 'Erro ao alterar, tente novamente mais tarde.';
    }
}
include 'head.php';
?>
<div id="corpo"><!--INICIO CORPO-->
	<div class="texto">
		<div id="titulos">MEUS DADOS</div>
		<center>
			<form action="dados_cliente.php" method="post" class="form-cad form-largo" style="max-width:720px;text-align:left">
				<?php echo csrf_field(); echo cliente_form_html($v, $erros, 'Alterar', true); ?>
			</form>
		</center>
	</div>
</div>
<?php include 'footer.php'; ?>
