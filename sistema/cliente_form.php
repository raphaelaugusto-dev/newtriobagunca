<?php require_once __DIR__ . '/_base.php'; require_once __DIR__ . '/../processos/cliente.php'; require_once __DIR__ . '/../processos/descadastro.php'; desc_garantir();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$reg = $id ? DBRead('clientes', 'WHERE id_cli = ?', '*', array($id)) : false;
if ($id && !$reg) { ui_go('Cliente não encontrado.', 'clientes.php', 'erro'); }
$reg = $reg ? $reg[0] : null;
$v = cliente_valores($reg); $erros = array();
// Reenvio do e-mail com o link para o cliente criar usuário e senha (acesso pendente)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'reenviar' && $reg && (string) $reg['login_cli'] === '') {
    csrf_check();
    $lk = cliente_link_acesso($reg['id_cli']);
    if (!$lk) { ui_go('Não foi possível gerar o link de acesso agora. Tente novamente ou avise o suporte.', 'cliente_form.php?id=' . $id, 'erro'); }
    email_boas_vindas($reg['email_cli'], $reg['nome_cli'], $lk);
    ui_go('E-mail com o link de acesso reenviado para ' . $reg['email_cli'] . '.', 'cliente_form.php?id=' . $id, 'ok');
}
// Preferência de e-mail (o cliente também pode sair sozinho pelo link do rodapé dos e-mails)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'email_pref' && $reg) {
    csrf_check(); $sair = !empty($_POST['nao_receber']);
    $txt = !empty($reg['nao_receber_motivo']) ? (string) $reg['nao_receber_motivo'] : 'Pediu para não receber e-mails (informado ao Trio Bagunça) [registrado por ' . (empty($_SESSION['master']) && !empty($_SESSION['nome']) ? $_SESSION['nome'] : 'administrador') . ']';
    DBExecute('UPDATE clientes SET nao_receber_email = ?, nao_receber_motivo = ?, nao_receber_data = ? WHERE id_cli = ?', array($sair ? 1 : 0, $sair ? mb_substr($txt, 0, 255) : null, $sair ? date('Y-m-d H:i:s') : null, $id));
    log_evento('clientes', $sair ? 'descadastrou_email' : 'voltou_receber_email', ($sair ? 'Marcou que o cliente NÃO quer receber e-mails: ' : 'Voltou a permitir e-mails para o cliente: ') . $reg['nome_cli'] . ($sair ? '. Motivo: ' . $txt : '.'), $sair ? 'aviso' : 'sucesso', array('id_cli' => $id));
    ui_go($sair ? 'Cliente marcado como "não receber e-mails".' : 'Cliente volta a receber e-mails.', 'cliente_form.php?id=' . $id, 'ok');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = cliente_post(); if ($reg) { $v['cpf'] = (string) $reg['cpf_cli']; /* CPF não é alterável */ } $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';
    // cadastro novo: o cliente cria o próprio usuário/senha pelo link do e-mail; na edição, só é opcional enquanto o acesso estiver pendente
    $semAcesso = !$reg || ((string) $reg['login_cli'] === '' && $v['login'] === '' && $senha === '');
    $erros = cliente_erros($v, $senha, $id, !$reg, $semAcesso);
    if (!$erros) {
        $d = cliente_dados($v); $d['nasc_cli'] = data_iso($v['nascimento']);
        if ($reg) { $d['alter_datetime'] = date('Y-m-d H:i:s'); if ($semAcesso) { unset($d['login_cli']); } if ($senha !== '') { $d['pass_cli'] = cliente_senha_hash($senha); } $ok = DBUpDate('clientes', $d, 'id_cli = ?', array($id)); if ($ok) { cliente_filhos_gravar($id, $v['filhos']); } }
        else { $d['login_cli'] = ''; $d['pass_cli'] = ''; $d['create_datetime'] = date('Y-m-d H:i:s'); $d['origem_cadastro'] = 'P'; $d['cadastrado_por'] = (int) $_SESSION['id_user']; $ok = DBCreate('clientes', $d); if ($ok) { $novo = DBInsertId(); if ($novo) { log_evento('clientes', 'cadastro', 'Cliente cadastrado pelo painel: ' . $v['nome'] . ' (' . $v['email'] . ').', 'sucesso', array('id_cli' => (int) $novo, 'origem' => 'painel', 'filhos' => count($v['filhos']))); cliente_filhos_gravar($novo, $v['filhos']); $lk = cliente_link_acesso($novo); email_boas_vindas($v['email'], $v['nome'], $lk); if (!$lk) { ui_go('Cliente cadastrado, mas não foi possível gerar o link de acesso. Abra o cliente e use "Reenviar e-mail de acesso".', 'clientes.php', 'aviso'); } } } }
        ui_go($ok ? ($reg ? 'Cliente alterado com sucesso!' : 'Cliente cadastrado com sucesso! Enviamos um e-mail de boas-vindas para ' . $v['email'] . ' com o link para ele criar o usuário e a senha.') : 'Erro ao salvar, tente novamente.', $ok ? 'clientes.php' : null, $ok ? 'ok' : 'erro');
    }
}
panel_head(($reg ? 'Alterar' : 'Cadastrar') . ' cliente', 'fa-user-plus', '<a class="btn sec" href="clientes.php"><i class="fa fa-arrow-left"></i> Voltar</a>');
if ($reg && (string) $reg['login_cli'] === '') {
    echo '<form method="post" class="card aviso-acesso" style="margin:0 0 14px;display:flex;gap:14px;align-items:center;flex-wrap:wrap">' . csrf_field() . '<input type="hidden" name="acao" value="reenviar"><span><b>Acesso pendente:</b> o cliente ainda não criou usuário e senha. Você pode definir os dados no formulário abaixo ou reenviar o link por e-mail.</span><button class="btn sec" type="submit"><i class="fa fa-envelope"></i> Reenviar e-mail de acesso</button></form>';
}
if ($reg && (int) $reg['nao_receber_email'] === 1) {
    echo '<form method="post" class="card" style="margin:0 0 14px;padding:14px 18px;border-left:4px solid #c0392b;background:#fdf4f2">' . csrf_field() . '<input type="hidden" name="acao" value="email_pref">';
    echo '<b><i class="fa fa-ban"></i> Preferência de e-mails: <span style="color:#c0392b">NÃO quer receber e-mails</span></b>';
    echo '<br><small>Desde ' . sec_h(!empty($reg['nao_receber_data']) ? date('d/m/Y H:i', strtotime($reg['nao_receber_data'])) : '—') . '</small>';
    echo '<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:10px"><label><input type="checkbox" name="nao_receber" value="1" checked> Não enviar mais e-mails para este cliente</label><button class="btn sec" type="submit"><i class="fa fa-save"></i> Salvar preferência</button></div>';
    echo '<small style="display:block;margin-top:6px;color:#777">Para voltar a enviar e-mails, desmarque a caixa e salve.</small></form>';
}
echo '<form class="card form-card cadastro" method="post" autocomplete="off">' . csrf_field() . cliente_form_html($v, $erros, $reg ? 'Salvar' : 'Cadastrar', (bool) $reg, !$reg) . '</form>';
panel_foot();
