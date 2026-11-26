<?php require_once __DIR__ . '/_base.php';
perm_garantir_colunas(); $perfis = perm_perfis();
$rows = DBRead('usuario', 'ORDER BY nome_usuario ASC');
panel_head('Usuários do Sistema', 'fa-lock', panel_btn_novo('usuario_form.php', 'Cadastrar usuário'));
echo '<div class="contagem">' . ($rows ? count($rows) : 0) . ' usuário(s)</div>';
if (!$rows) { echo panel_vazio('Nenhum usuário.', 'fa-lock'); panel_foot(); exit; }
echo '<div class="tabela-wrap"><table class="tb"><thead><tr><th>Nome</th><th>Login</th><th>E-mail</th><th>Perfil</th><th class="acoes">Ações</th></tr></thead><tbody>';
foreach ($rows as $r) {
    echo '<tr><td><b>' . sec_h(trim($r['nome_usuario'] . ' ' . $r['sobrenome_usuario'])) . '</b></td><td>' . sec_h($r['login_usuario']) . '</td><td>' . sec_h($r['email_usuario']) . '</td><td><span class="lv ' . ($r['perfil'] === 'administrador' ? 'ok' : 'info') . '">' . sec_h(isset($perfis[$r['perfil']]) ? $perfis[$r['perfil']]['nome'] : 'Personalizado') . '</span></td><td class="acoes">' . panel_edit('usuario_form.php?id=' . (int) $r['id_usuario']) . panel_del('usuario', $r['id_usuario'], 'usuarios.php', 'Deseja realmente excluir este usuário?') . '</td></tr>';
}
echo '</tbody></table></div>';
panel_foot();
