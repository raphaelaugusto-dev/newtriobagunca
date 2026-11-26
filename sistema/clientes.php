<?php require_once __DIR__ . '/_base.php'; require_once __DIR__ . '/_avisos.php'; avisos_marcar_clientes($_SESSION['id_user']);
$per = 15; $pg = page_num();
$q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$w = ''; $b = array();
if ($q !== '') {
    $like = '%' . $q . '%';
    $w = 'WHERE nome_cli LIKE ? OR email_cli LIKE ? OR cpf_cli LIKE ? OR cel_cli LIKE ?'; $b = array($like, $like, $like, $like);
    // CPF/celular: aceita só os números (12345678909) ou com pontuação (123.456.789-09)
    $dig = preg_replace('/\D/', '', $q);
    if ($dig !== '' && preg_match('/^[\d.\-\/\s()]+$/', $q)) {
        $w .= " OR REPLACE(REPLACE(cpf_cli, '.', ''), '-', '') LIKE ? OR REPLACE(REPLACE(REPLACE(REPLACE(cel_cli, '(', ''), ')', ''), ' ', ''), '-', '') LIKE ?";
        $b[] = '%' . $dig . '%'; $b[] = '%' . $dig . '%';
    }
}
$cols = array('nome' => 'nome_cli', 'cpf' => 'cpf_cli', 'email' => 'email_cli', 'cel' => 'cel_cli', 'cidade' => 'cidade_cli', 'cad' => 'id_cli');
$o = (isset($_GET['o']) && is_string($_GET['o']) && isset($cols[$_GET['o']])) ? $_GET['o'] : ''; $dir = (isset($_GET['d']) && $_GET['d'] === 'desc') ? 'desc' : 'asc';
$ordem = $o !== '' ? $cols[$o] . ' ' . strtoupper($dir) . ', id_cli DESC' : 'id_cli DESC';
$total = DBCount('clientes', $w, $b);
$rows = DBRead('clientes', $w . ' ORDER BY ' . $ordem . ' LIMIT ' . (int) (($pg - 1) * $per) . ', ' . $per, '*', $b);
$th = function ($k, $rot) use ($o, $dir, $q) {
    $on = $o === $k; $novo = ($on && $dir === 'asc') ? 'desc' : 'asc';
    $url = 'clientes.php?' . http_build_query(array_filter(array('q' => $q, 'o' => $k, 'd' => $novo)));
    return '<th><a class="srt' . ($on ? ' on ' . $dir : '') . '" href="' . sec_h($url) . '" title="Ordenar por ' . sec_h($rot) . '">' . sec_h($rot) . '<i></i></a></th>';
};
$busca = '<form method="get" style="margin:0;display:flex;gap:6px"><input class="inp" type="search" name="q" value="' . sec_h($q) . '" placeholder="Buscar por nome, CPF ou e-mail..." style="flex:1 1 220px;min-width:0;max-width:100%" aria-label="Buscar"><button class="btn sec" type="submit"><i class="fa fa-search"></i></button></form>';
panel_head('Clientes', 'fa-users', $busca . panel_btn_novo('cliente_form.php', 'Cadastrar cliente'));
echo '<div class="contagem">' . $total . ' cliente(s) cadastrado(s)' . ($q !== '' ? ' para "' . sec_h($q) . '"' : '') . '</div>';
if (!$rows) { echo panel_vazio($q !== '' ? 'Nenhum cliente encontrado.' : 'Nenhum cliente cadastrado ainda.', 'fa-users'); }
else {
    echo '<div class="tabela-wrap"><table class="tb"><thead><tr>' . $th('nome', 'Nome') . $th('cpf', 'CPF') . $th('email', 'E-mail') . $th('cel', 'Celular') . $th('cidade', 'Cidade/UF') . $th('cad', 'Cadastro') . '<th class="acoes">Ações</th></tr></thead><tbody>';
    $back = 'clientes.php?' . http_build_query(array_filter(array('q' => $q, 'o' => $o, 'd' => $o !== '' ? $dir : '', 'pg' => $pg > 1 ? $pg : '')));
    foreach ($rows as $r) {
        echo '<tr><td><b>' . sec_h($r['nome_cli']) . '</b>' . ((string) $r['login_cli'] === '' ? ' <span class="tag amar" title="O cliente ainda não criou usuário e senha">acesso pendente</span>' : '') . '</td><td>' . sec_h($r['cpf_cli']) . '</td><td>' . sec_h($r['email_cli']) . '</td><td>' . sec_h($r['cel_cli']) . '</td><td>' . sec_h(trim($r['cidade_cli'] . ($r['estado_cli'] ? '/' . $r['estado_cli'] : ''), '/')) . '</td><td>' . data_br(substr((string) $r['create_datetime'], 0, 10)) . '</td>'
           . '<td class="acoes">' . panel_edit('cliente_form.php?id=' . (int) $r['id_cli']) . panel_del('cliente', $r['id_cli'], $back, 'Deseja realmente excluir este cliente?') . '</td></tr>';
    }
    echo '</tbody></table></div>';
    panel_pager($total, $per, http_build_query(array_filter(array('q' => $q, 'o' => $o, 'd' => $o !== '' ? $dir : ''))));
}
panel_foot();
