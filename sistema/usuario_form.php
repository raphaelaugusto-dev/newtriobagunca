<?php require_once __DIR__ . '/_base.php';
$perfil = basename($_SERVER['SCRIPT_NAME']) === 'perfil_usuario.php';
if ($perfil && !empty($_SESSION['master'])) { ui_go('O usuário master não possui cadastro para editar.', 'boas_vindas.php', 'aviso'); }
$id = $perfil ? (int) $_SESSION['id_user'] : (isset($_GET['id']) ? (int) $_GET['id'] : 0);
$reg = $id ? DBRead('usuario', 'WHERE id_usuario = ?', '*', array($id)) : false;
if ($id && !$reg) { ui_go('Usuário não encontrado.', 'usuarios.php', 'erro'); }
$reg = $reg ? $reg[0] : null;
perm_garantir_colunas();
$perfis = perm_perfis(); $mods = perm_modulos();
$perfAtual = $reg && isset($perfis[$reg['perfil']]) ? $reg['perfil'] : ($reg ? 'personalizado' : 'padrao');
$permAtual = $reg ? perm_parse($reg['permissoes']) : $perfis['padrao']['perm'];
if ($reg && $perfAtual === 'administrador') { $permAtual = $perfis['administrador']['perm']; }
$volta = $perfil ? 'boas_vindas.php' : 'usuarios.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';
    $nasc = data_iso(post_str('nascimento', 10));
    $cpfTrava = $reg && trim($reg['cpf_usuario']) !== '' && $reg['cpf_usuario'] !== '000.000.000-00';
    $d = array('nome_usuario' => post_str('nome', 50), 'sobrenome_usuario' => post_str('sobrenome', 50), 'sexo_usuario' => post_str('sexo', 9) === 'Feminino' ? 'Feminino' : 'Masculino',
        'email_usuario' => post_str('email', 50), 'cpf_usuario' => $cpfTrava ? $reg['cpf_usuario'] : post_str('cpf', 14), 'nascimento_usuario' => $nasc !== '' ? $nasc : '0000-00-00', 'login_usuario' => post_str('usuario', 20));
    if ($d['nome_usuario'] === '' || $d['login_usuario'] === '') { ui_go('Informe nome e usuário.', null, 'erro'); }
    if (!filter_var($d['email_usuario'], FILTER_VALIDATE_EMAIL)) { ui_go('E-mail inválido.', null, 'erro'); }
    if ((!$reg || $senha !== '') && mb_strlen($senha) < 8) { ui_go('A senha precisa ter no mínimo 8 caracteres.', null, 'erro'); }
    if (strlen($senha) > 72) { ui_go('Senha muito longa (máximo de 72 caracteres).', null, 'erro'); }
    if (master_ativo() && strtolower($d['login_usuario']) === strtolower(MASTER_LOGIN)) { ui_go('Este nome de usuário é reservado. Escolha outro.', null, 'erro'); }
    $dup = DBCount('usuario', 'WHERE (login_usuario = ? OR email_usuario = ?) AND id_usuario <> ?', array($d['login_usuario'], $d['email_usuario'], $id));
    if ($dup) { ui_go('Usuário ou e-mail já cadastrado.', null, 'erro'); }
    if (!$perfil) {
        $pf = post_str('perfil', 20); if (!isset($perfis[$pf])) { $pf = 'padrao'; }
        $pm = $pf === 'administrador' ? array() : ($pf === 'personalizado' ? perm_do_post() : $perfis[$pf]['perm']);
        if ($pf === 'personalizado' && !$pm) { ui_go('Marque pelo menos um menu para o perfil personalizado.', null, 'erro'); }
        if ($reg && $reg['perfil'] === 'administrador' && $pf !== 'administrador' && DBCount('usuario', "WHERE perfil = 'administrador' AND id_usuario <> ?", array($id)) < 1) { ui_go('Precisa existir pelo menos um usuário administrador.', null, 'erro'); }
        $d['perfil'] = $pf; $d['permissoes'] = perm_serializa($pm);
    }
    if ($senha !== '') { $d['senha_usuario'] = password_make($senha); }
    $ok = $reg ? DBUpDate('usuario', $d, 'id_usuario = ?', array($id)) : DBCreate('usuario', $d);
    if ($ok && $perfil) { $_SESSION['nome'] = $d['nome_usuario']; }
    ui_go($ok ? 'Salvo com sucesso!' : 'Erro ao salvar, tente novamente.', $ok ? $volta : null, $ok ? 'ok' : 'erro');
}
$cpfTravaUi = $reg && trim($reg['cpf_usuario']) !== '' && $reg['cpf_usuario'] !== '000.000.000-00';
$g = function ($k) use ($reg) { return $reg ? sec_h($reg[$k]) : ''; };
panel_head($perfil ? 'Meus dados' : (($reg ? 'Alterar' : 'Cadastrar') . ' usuário'), 'fa-user', $perfil ? '' : '<a class="btn sec" href="usuarios.php"><i class="fa fa-arrow-left"></i> Voltar</a>');
?>
<form class="card form-card" method="post" autocomplete="off"><?php echo csrf_field(); ?><div class="fgrid">
<div class="fld m6"><label class="lb2">Nome *</label><input class="inp" type="text" name="nome" maxlength="50" required value="<?php echo $g('nome_usuario'); ?>"></div>
<div class="fld m6"><label class="lb2">Sobrenome</label><input class="inp" type="text" name="sobrenome" maxlength="50" value="<?php echo $g('sobrenome_usuario'); ?>"></div>
<div class="fld m6"><label class="lb2">CPF</label><input class="inp cpf" type="text" name="cpf" maxlength="14" value="<?php echo $g('cpf_usuario'); ?>"<?php echo $cpfTravaUi ? ' disabled title="O CPF não pode ser alterado"' : ''; ?>></div>
<div class="fld m6"><label class="lb2">Data de nascimento</label><input class="inp data" type="text" name="nascimento" maxlength="10" value="<?php echo $reg ? data_br($reg['nascimento_usuario']) : ''; ?>"></div>
<div class="fld m6"><label class="lb2">E-mail *</label><input class="inp" type="email" name="email" maxlength="50" required value="<?php echo $g('email_usuario'); ?>"></div>
<div class="fld m6"><label class="lb2">Sexo</label><select class="sel" name="sexo"><option<?php echo ($reg && $reg['sexo_usuario'] === 'Feminino') ? '' : ' selected'; ?>>Masculino</option><option<?php echo ($reg && $reg['sexo_usuario'] === 'Feminino') ? ' selected' : ''; ?>>Feminino</option></select></div>
<div class="fld m6"><label class="lb2">Usuário (login) *</label><input class="inp" type="text" name="usuario" maxlength="20" required value="<?php echo $g('login_usuario'); ?>" autocomplete="username"></div>
<div class="fld m6"><label class="lb2">Senha<?php echo $reg ? '' : ' *'; ?></label><input class="inp" type="password" name="senha" minlength="8" maxlength="72"<?php echo $reg ? '' : ' required'; ?> autocomplete="new-password"><small><?php echo $reg ? 'Deixe em branco para manter a atual. ' : ''; ?>Mínimo de 8 caracteres.</small></div>
<?php if (!$perfil) { ?>
<div class="fld m12"><label class="lb2">Perfil de acesso *</label>
<select class="sel" name="perfil" id="perfil">
<?php foreach ($perfis as $k => $pf) { echo '<option value="' . $k . '"' . ($perfAtual === $k ? ' selected' : '') . ' data-desc="' . sec_h($pf['desc']) . '" data-perm="' . sec_h(perm_serializa($pf['perm'])) . '">' . sec_h($pf['nome']) . '</option>'; } ?>
</select>
<small id="perfilDesc"></small></div>
<div class="fld m12"><label class="lb2">Permissões por menu</label>
<div class="tabela-wrap"><table class="tb" id="gradePerm"><thead><tr><th>Menu</th><?php foreach (perm_acoes() as $a => $nome) { echo '<th style="text-align:center">' . sec_h($nome) . '</th>'; } ?></tr></thead><tbody>
<?php foreach ($mods as $k => $m) { echo '<tr><td><i class="fa ' . $m[1] . '"></i> ' . sec_h($m[0]) . '</td>'; foreach (perm_acoes() as $a => $nome) { echo '<td style="text-align:center"><input type="checkbox" name="perm[' . $k . '][' . $a . ']" value="1" data-m="' . $k . '" data-a="' . $a . '"' . ((isset($permAtual[$k]) && strpos($permAtual[$k], $a) !== false) ? ' checked' : '') . '></td>'; } echo '</tr>'; } ?>
</tbody></table></div>
<small>Ao escolher um perfil, as permissões são preenchidas sozinhas. Se você mudar uma caixa, o perfil vira "Personalizado". Gerenciar usuários é exclusivo do perfil Administrador. O que o usuário não puder ver some do menu dele.</small></div>
<script>
(function(){
  var sel=document.getElementById('perfil'),caixas=[].slice.call(document.querySelectorAll('#gradePerm input[type=checkbox]')),desc=document.getElementById('perfilDesc'),auto=false;
  function texto(){desc.textContent=sel.options[sel.selectedIndex].getAttribute('data-desc')||'';}
  function aplica(){
    var o=sel.options[sel.selectedIndex],adm=sel.value==='administrador',mapa={};
    (o.getAttribute('data-perm')||'').split(';').forEach(function(p){var q=p.split(':');if(q[1]){mapa[q[0]]=q[1];}});
    auto=true;
    caixas.forEach(function(c){ if(sel.value!=='personalizado'){c.checked=adm||(mapa[c.getAttribute('data-m')]||'').indexOf(c.getAttribute('data-a'))>-1;} c.disabled=adm; });
    auto=false; texto();
  }
  caixas.forEach(function(c){c.addEventListener('change',function(){
    if(auto){return;}
    var m=c.getAttribute('data-m'),a=c.getAttribute('data-a');
    if(c.checked&&a!=='v'){document.querySelector('#gradePerm input[data-m="'+m+'"][data-a="v"]').checked=true;}
    if(!c.checked&&a==='v'){caixas.forEach(function(x){if(x.getAttribute('data-m')===m){x.checked=false;}});}
    if(sel.value!=='personalizado'){sel.value='personalizado';texto();}
  });});
  sel.addEventListener('change',aplica);
  aplica();
  sel.form.addEventListener('submit',function(){caixas.forEach(function(c){c.disabled=false;});});
})();
</script>
<?php } ?>
</div><div class="fbar"><a class="btn sec" href="<?php echo $volta; ?>">Cancelar</a><button class="btn verde" type="submit"><i class="fa fa-check"></i> Salvar</button></div></form>
<?php panel_foot();
