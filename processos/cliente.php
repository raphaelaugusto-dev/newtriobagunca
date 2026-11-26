<?php
/** Cadastro de cliente: formulário, validação e gravação — usado pelo site e pelo painel. */
require_once __DIR__ . '/helpers.php';

function cpf_valido($cpf) {
    $c = preg_replace('/\D/', '', (string) $cpf);
    if (strlen($c) !== 11 || preg_match('/^(\d)\1{10}$/', $c)) { return false; }
    for ($t = 9; $t < 11; $t++) {
        $s = 0; for ($i = 0; $i < $t; $i++) { $s += $c[$i] * (($t + 1) - $i); }
        $d = ((10 * $s) % 11) % 10; if ($c[$t] != $d) { return false; }
    }
    return true;
}
/** Garante que pass_cli comporte o hash bcrypt (60 caracteres). Se a coluna ainda for VARCHAR(50), corrige sozinho. */
function cliente_garantir_coluna_senha() {
    static $feito = false; if ($feito) { return; } $feito = true;
    try {
        $r = DBExecute("SELECT CHARACTER_MAXIMUM_LENGTH AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientes' AND COLUMN_NAME = 'pass_cli'");
        if (is_object($r) && method_exists($r, 'fetch_assoc')) {
            $row = $r->fetch_assoc();
            if ($row && (int) $row['n'] > 0 && (int) $row['n'] < 100) { DBExecute('ALTER TABLE clientes MODIFY pass_cli VARCHAR(255) NOT NULL'); }
        }
    } catch (Exception $e) { trio_error_log('pass_cli: ' . $e->getMessage()); }
}
function cliente_senha_hash($senha) { cliente_garantir_coluna_senha(); return password_make($senha); }
/** Confere se a senha gravada realmente confere (detecta coluna pequena demais). */
function cliente_senha_gravada($id, $senha) {
    $r = DBRead('clientes', 'WHERE id_cli = ?', 'pass_cli', array((int) $id));
    if (!$r) { return false; } $c = password_check($senha, $r[0]['pass_cli']); return (bool) $c[0];
}
/** Cria sozinho (se faltar) o que o migracao_7/8.sql criam: aceita_whatsapp, outro familiar, filhos e controle de e-mails de aniversário. */
function cliente_garantir_schema() {
    static $feito = false; if ($feito) { return; } $feito = true;
    try { // origem do cadastro (S = site, P = painel) e quem cadastrou — relatórios
        $r0 = DBExecute("SHOW COLUMNS FROM clientes LIKE 'origem_cadastro'");
        if (($r0 instanceof mysqli_result) && !mysqli_fetch_assoc($r0)) { DBExecute("ALTER TABLE clientes ADD COLUMN origem_cadastro CHAR(1) NOT NULL DEFAULT '', ADD COLUMN cadastrado_por INT NULL"); }
    } catch (Throwable $e) { trio_error_log('schema origem: ' . $e->getMessage()); }
    try {
        $r = DBExecute("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientes' AND COLUMN_NAME IN ('aceita_whatsapp','fam_nome')");
        $row = (is_object($r) && method_exists($r, 'fetch_assoc')) ? $r->fetch_assoc() : null;
        if ($row === null || (int) $row['n'] >= 2) { return; }
        $tem = DBExecute("SELECT COLUMN_NAME AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientes' AND COLUMN_NAME IN ('aceita_whatsapp','fam_nome')");
        $achou = array(); if (is_object($tem) && method_exists($tem, 'fetch_assoc')) { while ($x = $tem->fetch_assoc()) { $achou[] = $x['c']; } }
        if (!in_array('aceita_whatsapp', $achou, true)) { DBExecute("ALTER TABLE clientes ADD COLUMN aceita_whatsapp CHAR(1) NOT NULL DEFAULT 'N'"); }
        if (!in_array('fam_nome', $achou, true)) { DBExecute("ALTER TABLE clientes ADD COLUMN fam_nome VARCHAR(50) NOT NULL DEFAULT '', ADD COLUMN fam_nasc DATE NULL, ADD COLUMN fam_email VARCHAR(50) NOT NULL DEFAULT '', ADD COLUMN fam_parentesco CHAR(1) NOT NULL DEFAULT '', ADD COLUMN fam_cel VARCHAR(20) NOT NULL DEFAULT ''"); }
        DBExecute("CREATE TABLE IF NOT EXISTS clientes_filhos (id_filho INT NOT NULL AUTO_INCREMENT, id_cli INT NOT NULL, nome_filho VARCHAR(60) NOT NULL, nasc_filho DATE NULL, sexo_filho CHAR(1) NOT NULL DEFAULT '', tea CHAR(1) NOT NULL DEFAULT 'N', restricao_alimentar CHAR(1) NOT NULL DEFAULT 'N', tipo_restricao VARCHAR(100) NOT NULL DEFAULT '', personagem VARCHAR(60) NOT NULL DEFAULT '', create_datetime DATETIME NULL, PRIMARY KEY (id_filho), KEY idx_filhos_cli (id_cli)) ENGINE=InnoDB DEFAULT CHARSET=latin1");
        DBExecute("CREATE TABLE IF NOT EXISTS aniversario_emails_filhos (id_filho INT NOT NULL, dia DATE NOT NULL, id_usuario INT NOT NULL, enviado_em DATETIME NOT NULL, PRIMARY KEY (id_filho, dia)) ENGINE=InnoDB DEFAULT CHARSET=latin1");
    } catch (Exception $e) { trio_error_log('schema clientes: ' . $e->getMessage()); }
}
define('CLIENTE_MAX_FILHOS', 20);
function filho_vazio() { return array('nome' => '', 'nasc' => '', 'sexo' => '', 'tea' => '', 'restr' => '', 'tipo' => '', 'pers' => ''); }
/** Filhos do cliente no formato do formulário. */
function cliente_filhos_carregar($idCli) {
    $o = array(); $r = DBRead('clientes_filhos', 'WHERE id_cli = ? ORDER BY id_filho', '*', array((int) $idCli));
    if ($r) { foreach ($r as $f) { $o[] = array('nome' => (string) $f['nome_filho'], 'nasc' => data_br($f['nasc_filho']), 'sexo' => (string) $f['sexo_filho'], 'tea' => $f['tea'] === 'S' ? '1' : '', 'restr' => $f['restricao_alimentar'] === 'S' ? '1' : '', 'tipo' => (string) $f['tipo_restricao'], 'pers' => (string) $f['personagem']); } }
    return $o;
}
/** Lê $_POST['filhos'] (blocos totalmente vazios são ignorados). */
function cliente_filhos_post() {
    $o = array(); $in = isset($_POST['filhos']) && is_array($_POST['filhos']) ? array_slice($_POST['filhos'], 0, CLIENTE_MAX_FILHOS) : array();
    foreach ($in as $f) {
        if (!is_array($f)) { continue; }
        $n = filho_vazio();
        foreach (array('nome', 'nasc', 'sexo', 'tipo', 'pers') as $k) { $n[$k] = trim(isset($f[$k]) && is_string($f[$k]) ? $f[$k] : ''); }
        $n['tea'] = !empty($f['tea']) ? '1' : ''; $n['restr'] = !empty($f['restr']) ? '1' : '';
        if ($n['nome'] === '' && $n['nasc'] === '' && $n['sexo'] === '' && $n['pers'] === '' && $n['tipo'] === '' && !$n['tea'] && !$n['restr']) { continue; }
        $o[] = $n;
    }
    return $o;
}
function cliente_filhos_erros(array $filhos) {
    $e = array();
    foreach ($filhos as $i => $f) {
        if ($f['nome'] === '' || mb_strlen($f['nome']) > 60) { $e['filho_' . $i . '_nome'] = 'Informe o nome do filho.'; }
        if (data_iso($f['nasc']) === '' || data_iso($f['nasc']) > date('Y-m-d')) { $e['filho_' . $i . '_nasc'] = 'Data de nascimento inválida.'; }
        if (!in_array($f['sexo'], array('M', 'F'), true)) { $e['filho_' . $i . '_sexo'] = 'Selecione o sexo.'; }
        if (mb_strlen($f['pers']) > 60 || mb_strlen($f['tipo']) > 100) { $e['filho_' . $i . '_pers'] = 'Texto muito longo.'; }
    }
    return $e;
}
/** Substitui os filhos do cliente pelos informados no formulário. */
function cliente_filhos_gravar($idCli, array $filhos) {
    cliente_garantir_schema();
    DBExcluir('clientes_filhos', 'id_cli = ?', array((int) $idCli));
    foreach ($filhos as $f) {
        DBCreate('clientes_filhos', array('id_cli' => (int) $idCli, 'nome_filho' => $f['nome'], 'nasc_filho' => data_iso($f['nasc']), 'sexo_filho' => $f['sexo'], 'tea' => $f['tea'] ? 'S' : 'N',
            'restricao_alimentar' => $f['restr'] ? 'S' : 'N', 'tipo_restricao' => $f['restr'] ? $f['tipo'] : '', 'personagem' => $f['pers'], 'create_datetime' => date('Y-m-d H:i:s')));
    }
}
function cliente_primeiro_nome($nome) { $p = preg_split('/\s+/', trim((string) $nome)); return $p && $p[0] !== '' ? mb_convert_case(mb_strtolower($p[0], 'UTF-8'), MB_CASE_TITLE, 'UTF-8') : 'cliente'; }
function cliente_campos() { return array('cpf', 'nascimento', 'nome', 'parentesco', 'fixo', 'celular', 'email', 'cep', 'rua', 'numero', 'cidade', 'bairro', 'estado', 'complemento', 'login', 'fam_nome', 'fam_nasc', 'fam_email', 'fam_parentesco', 'fam_cel'); }

/** Valores iniciais do formulário (a partir de uma linha da tabela clientes). */
function cliente_valores(array $r = null) {
    $v = array_fill_keys(cliente_campos(), ''); $v['whatsapp'] = ''; $v['filhos'] = array();
    if ($r) {
        $map = array('cpf' => 'cpf_cli', 'nome' => 'nome_cli', 'parentesco' => 'parentesco_cli', 'fixo' => 'fixo_cli', 'celular' => 'cel_cli', 'email' => 'email_cli', 'cep' => 'cep_cli', 'rua' => 'rua_cli', 'numero' => 'num_cli', 'cidade' => 'cidade_cli', 'bairro' => 'bairro_cli', 'estado' => 'estado_cli', 'complemento' => 'comp_cli', 'login' => 'login_cli');
        $map += array('fam_nome' => 'fam_nome', 'fam_email' => 'fam_email', 'fam_parentesco' => 'fam_parentesco', 'fam_cel' => 'fam_cel');
        foreach ($map as $k => $c) { $v[$k] = isset($r[$c]) ? (string) $r[$c] : ''; }
        $v['fam_nasc'] = isset($r['fam_nasc']) ? data_br($r['fam_nasc']) : '';
        $v['nascimento'] = data_br($r['nasc_cli']);
        $v['whatsapp'] = (isset($r['aceita_whatsapp']) && $r['aceita_whatsapp'] === 'S') ? '1' : '';
        $v['filhos'] = cliente_filhos_carregar($r['id_cli']);
    }
    return $v;
}
function cliente_post() { $v = array(); foreach (cliente_campos() as $c) { $v[$c] = trim(isset($_POST[$c]) ? (string) $_POST[$c] : ''); } $v['whatsapp'] = !empty($_POST['whatsapp']) ? '1' : ''; $v['filhos'] = cliente_filhos_post(); return $v; }

/** @return array erros por campo (vazio = ok) */
function cliente_erros(array $v, $senha, $idAtual = 0, $senhaObrigatoria = true, $semAcesso = false) {
    $e = array();
    if (!cpf_valido($v['cpf'])) { $e['cpf'] = 'CPF inválido.'; }
    if (data_iso($v['nascimento']) === '' || data_iso($v['nascimento']) > date('Y-m-d')) { $e['nascimento'] = 'Data de nascimento inválida.'; }
    if ($v['nome'] === '' || mb_strlen($v['nome']) > 50) { $e['nome'] = 'Informe o nome (até 50 caracteres).'; }
    if (!in_array($v['parentesco'], array('M', 'P', 'O'), true)) { $e['parentesco'] = 'Selecione o parentesco.'; }
    if (strlen(preg_replace('/\D/', '', $v['celular'])) < 10) { $e['celular'] = 'Informe o celular com DDD.'; }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($v['email']) > 50) { $e['email'] = 'E-mail inválido.'; }
    if (strlen(preg_replace('/\D/', '', $v['cep'])) !== 8) { $e['cep'] = 'CEP inválido.'; }
    if ($v['estado'] !== '' && !preg_match('/^[A-Za-z]{2}$/', $v['estado'])) { $e['estado'] = 'Use a sigla com 2 letras.'; }
    if (!$semAcesso) {
        if (!preg_match('/^[A-Za-z0-9_.\-]{3,16}$/', $v['login'])) { $e['login'] = 'Login de 3 a 16 caracteres (letras, números, _ . -).'; }
        if (($senhaObrigatoria || $senha !== '') && mb_strlen($senha) < 8) { $e['senha'] = 'A senha precisa ter no mínimo 8 caracteres.'; }
        if (strlen($senha) > 72) { $e['senha'] = 'Senha muito longa (máximo de 72 caracteres).'; }
    }
    // outro familiar (opcional): se qualquer campo for preenchido, todos passam a ser obrigatórios
    if ($v['fam_nome'] . $v['fam_nasc'] . $v['fam_email'] . $v['fam_parentesco'] . $v['fam_cel'] !== '') {
        if ($v['fam_nome'] === '' || mb_strlen($v['fam_nome']) > 50) { $e['fam_nome'] = 'Informe o nome do outro familiar.'; }
        if (data_iso($v['fam_nasc']) === '' || data_iso($v['fam_nasc']) > date('Y-m-d')) { $e['fam_nasc'] = 'Data de nascimento inválida.'; }
        if (!filter_var($v['fam_email'], FILTER_VALIDATE_EMAIL) || mb_strlen($v['fam_email']) > 50) { $e['fam_email'] = 'E-mail inválido.'; }
        if (!in_array($v['fam_parentesco'], array('M', 'P', 'O'), true)) { $e['fam_parentesco'] = 'Selecione o parentesco.'; }
        if (strlen(preg_replace('/\D/', '', $v['fam_cel'])) < 10) { $e['fam_cel'] = 'Informe o celular com DDD.'; }
    }
    $e = array_merge($e, cliente_filhos_erros($v['filhos']));
    if (!$e) {
        $cpfN = preg_replace('/\D/', '', $v['cpf']);
        $dup = DBRead('clientes', 'WHERE (cpf_cli = ? OR cpf_cli = ? OR email_cli = ? OR (login_cli = ? AND login_cli <> ?)) AND id_cli <> ?', 'cpf_cli, email_cli, login_cli', array($v['cpf'], $cpfN, $v['email'], $v['login'], '', (int) $idAtual));
        if ($dup) { foreach ($dup as $d) {
            if (preg_replace('/\D/', '', $d['cpf_cli']) === $cpfN) { $e['cpf'] = 'CPF já cadastrado!'; }
            if (strcasecmp($d['email_cli'], $v['email']) === 0) { $e['email'] = 'E-mail já cadastrado!'; }
            if ($v['login'] !== '' && strcasecmp($d['login_cli'], $v['login']) === 0) { $e['login'] = 'Este login já está sendo utilizado!'; }
        } }
    }
    return $e;
}
function cliente_dados(array $v) {
    cliente_garantir_schema();
    return array('aceita_whatsapp' => $v['whatsapp'] ? 'S' : 'N', 'cpf_cli' => $v['cpf'], 'nome_cli' => $v['nome'], 'parentesco_cli' => $v['parentesco'], 'nasc_cli' => data_iso($v['nascimento']), 'fixo_cli' => $v['fixo'], 'cel_cli' => $v['celular'], 'email_cli' => $v['email'], 'cep_cli' => $v['cep'], 'rua_cli' => $v['rua'], 'num_cli' => $v['numero'], 'cidade_cli' => $v['cidade'], 'bairro_cli' => $v['bairro'], 'estado_cli' => strtoupper($v['estado']), 'comp_cli' => $v['complemento'], 'login_cli' => $v['login'],
        'fam_nome' => $v['fam_nome'], 'fam_nasc' => data_iso($v['fam_nasc']) !== '' ? data_iso($v['fam_nasc']) : null, 'fam_email' => $v['fam_email'], 'fam_parentesco' => $v['fam_parentesco'], 'fam_cel' => $v['fam_cel']);
}

/** HTML do formulário. $erros: array campo=>mensagem. $edicao: senha opcional. */
function cliente_form_html(array $v, array $erros, $submit, $edicao = false, $semAcesso = false) {
    $e = function ($c) use ($erros) { return isset($erros[$c]) ? '<span class="msg-obrigatorio"><i>!</i> ' . sec_h($erros[$c]) . '</span>' : ''; };
    $cl = function ($c) use ($erros) { return isset($erros[$c]) ? ' campo-erro' : ''; };
    $x = function ($c) use ($v) { return sec_h($v[$c]); };
    ob_start(); ?>
<div class="secao">Dados do Responsável</div>
<div class="linha2">
	<div class="campo"><input type="text" name="cpf" class="contato cpf<?php echo $cl('cpf'); ?>" maxlength="14" placeholder="CPF"<?php echo $edicao ? ' disabled title="O CPF não pode ser alterado"' : ' required'; ?> value="<?php echo $x('cpf'); ?>" inputmode="numeric"><?php echo $edicao ? '<span class="dica-campo"><i class="fa fa-lock"></i> O CPF não pode ser alterado.</span>' : ''; ?><?php echo $e('cpf'); ?></div>
	<div class="campo"><input type="text" name="nascimento" class="contato data<?php echo $cl('nascimento'); ?>" placeholder="Data de Nascimento (dd/mm/aaaa)" required value="<?php echo $x('nascimento'); ?>" inputmode="numeric"><?php echo $e('nascimento'); ?></div>
</div>
<div class="linha2">
	<div class="campo" style="flex:2 1 260px"><input type="text" name="nome" class="contato<?php echo $cl('nome'); ?>" maxlength="50" placeholder="Nome Completo do Responsável" required value="<?php echo $x('nome'); ?>"><?php echo $e('nome'); ?></div>
	<div class="campo">
		<select name="parentesco" class="contato select<?php echo $cl('parentesco'); ?>" required>
			<option value="" disabled<?php echo $v['parentesco'] === '' ? ' selected' : ''; ?>>Tipo de parentesco com a criança</option>
			<?php foreach (array('M' => 'Mãe', 'P' => 'Pai', 'O' => 'Outro Familiar') as $k => $n) { echo '<option value="' . $k . '"' . ($v['parentesco'] === $k ? ' selected' : '') . '>' . $n . '</option>'; } ?>
		</select><?php echo $e('parentesco'); ?>
	</div>
</div>
<div class="linha2">
	<div class="campo"><input type="text" name="fixo" class="contato fixo" placeholder="Telefone Fixo" value="<?php echo $x('fixo'); ?>" inputmode="tel"></div>
	<div class="campo"><input type="text" name="celular" class="contato cel<?php echo $cl('celular'); ?>" placeholder="Celular" required value="<?php echo $x('celular'); ?>" inputmode="tel"><?php echo $e('celular'); ?></div>
</div>
<div class="campo"><input type="email" name="email" class="contato<?php echo $cl('email'); ?>" maxlength="50" placeholder="E-mail" required value="<?php echo $x('email'); ?>"><?php echo $e('email'); ?></div>
<label class="chk-linha"><input type="checkbox" name="whatsapp" value="1"<?php echo $v['whatsapp'] ? ' checked' : ''; ?>> <span>Aceito receber informações, novidades e convites do Trio Bagunça pelo <b>WhatsApp</b>.</span></label>

<div class="secao">Endereço</div>
<div class="campo" style="max-width:320px">
	<input type="text" name="cep" id="cep" class="contato cep<?php echo $cl('cep'); ?>" placeholder="CEP" required value="<?php echo $x('cep'); ?>" inputmode="numeric" autocomplete="postal-code">
	<span id="cep-status" class="dica-campo">Ao sair do campo, o endereço é preenchido automaticamente.</span><?php echo $e('cep'); ?>
</div>
<div class="linha2">
	<div class="campo" style="flex:3 1 240px"><input type="text" name="rua" id="endereco" class="contato" maxlength="50" placeholder="Rua" value="<?php echo $x('rua'); ?>"></div>
	<div class="campo curto"><input type="text" name="numero" id="num" class="contato" maxlength="5" placeholder="Nº" value="<?php echo $x('numero'); ?>" onkeypress="return SomenteNumero(event)" inputmode="numeric"></div>
</div>
<div class="linha2">
	<div class="campo"><input type="text" name="bairro" id="bairro" class="contato" maxlength="50" placeholder="Bairro" value="<?php echo $x('bairro'); ?>"></div>
	<div class="campo"><input type="text" name="cidade" id="cidade" class="contato" maxlength="50" placeholder="Cidade" value="<?php echo $x('cidade'); ?>"></div>
	<div class="campo curto"><input type="text" name="estado" id="estado" class="contato<?php echo $cl('estado'); ?>" maxlength="2" placeholder="UF" value="<?php echo $x('estado'); ?>" style="text-transform:uppercase"><?php echo $e('estado'); ?></div>
</div>
<div class="campo"><input type="text" name="complemento" class="contato" maxlength="50" placeholder="Complemento" value="<?php echo $x('complemento'); ?>"></div>

<div class="secao">Dados de outro familiar <small style="font-weight:400;color:#5d7f95">(opcional — ex.: o pai, se o cadastro principal for da mãe)</small></div>
<p class="dica-campo" style="margin:0 0 6px"><i class="fa fa-info-circle"></i> Se você preencher o nome, os demais campos desta parte passam a ser obrigatórios.</p>
<div class="linha2">
	<div class="campo" style="flex:2 1 260px"><input type="text" name="fam_nome" data-fam class="contato<?php echo $cl('fam_nome'); ?>" maxlength="50" placeholder="Nome completo do outro familiar" value="<?php echo $x('fam_nome'); ?>"><?php echo $e('fam_nome'); ?></div>
	<div class="campo"><input type="text" name="fam_nasc" data-fam class="contato data<?php echo $cl('fam_nasc'); ?>" placeholder="Data de Nascimento (dd/mm/aaaa)" value="<?php echo $x('fam_nasc'); ?>" inputmode="numeric"><?php echo $e('fam_nasc'); ?></div>
</div>
<div class="linha2">
	<div class="campo">
		<select name="fam_parentesco" data-fam class="contato select<?php echo $cl('fam_parentesco'); ?>">
			<option value=""<?php echo $v['fam_parentesco'] === '' ? ' selected' : ''; ?>>Parentesco com a criança</option>
			<?php foreach (array('M' => 'Mãe', 'P' => 'Pai', 'O' => 'Outro Familiar') as $k => $n) { echo '<option value="' . $k . '"' . ($v['fam_parentesco'] === $k ? ' selected' : '') . '>' . $n . '</option>'; } ?>
		</select><?php echo $e('fam_parentesco'); ?>
	</div>
	<div class="campo"><input type="text" name="fam_cel" data-fam class="contato cel<?php echo $cl('fam_cel'); ?>" placeholder="Celular" value="<?php echo $x('fam_cel'); ?>" inputmode="tel"><?php echo $e('fam_cel'); ?></div>
</div>
<div class="campo"><input type="email" name="fam_email" data-fam class="contato<?php echo $cl('fam_email'); ?>" maxlength="50" placeholder="E-mail" value="<?php echo $x('fam_email'); ?>"><?php echo $e('fam_email'); ?></div>

<div class="secao">Dados dos filhos <small style="font-weight:400;color:#5d7f95">(opcional)</small></div>
<div id="filhos" data-prox="<?php echo max(1, count($v['filhos'])); ?>" data-max="<?php echo CLIENTE_MAX_FILHOS; ?>">
<?php $lista = $v['filhos'] ? $v['filhos'] : array(filho_vazio()); foreach ($lista as $i => $f) { echo cliente_filho_html($i, $f, $erros); } ?>
</div>
<button type="button" id="addFilho" class="btn-add-filho"><i class="fa fa-plus-circle"></i> Adicionar outro filho</button>
<template id="tplFilho"><?php echo cliente_filho_html('__i__', filho_vazio(), array()); ?></template>

<?php if ($semAcesso) { ?>
<div class="secao">Acesso do cliente</div>
<p class="dica-campo" style="margin:0 0 6px"><i class="fa fa-envelope"></i> O cliente receberá um e-mail de boas-vindas com um link para criar o próprio <b>usuário e senha</b>.</p>
<?php } else { ?>
<div class="secao">Login</div>
<div class="linha2">
	<div class="campo"><input type="text" name="login" class="contato<?php echo $cl('login'); ?>" maxlength="16" placeholder="Login" required value="<?php echo $x('login'); ?>" autocomplete="username"><?php echo $e('login'); ?></div>
	<div class="campo">
		<input type="password" name="senha" class="contato<?php echo $cl('senha'); ?>" minlength="8" maxlength="72" placeholder="<?php echo $edicao ? 'Nova senha (deixe em branco para manter)' : 'Senha'; ?>"<?php echo $edicao ? '' : ' required'; ?> autocomplete="new-password">
		<span class="dica-campo"><i class="fa fa-info-circle"></i> A senha precisa ter no mínimo <b>8 caracteres</b>.</span><?php echo $e('senha'); ?>
	</div>
</div>
<?php } ?>
<div style="text-align:center;margin:16px 0 4px"><input type="submit" name="button" class="button button_compra" value="<?php echo sec_h($submit); ?>"></div>
<?php return ob_get_clean();
}

/** Um bloco de filho. $i = índice (ou __i__ no modelo usado pelo botão "Adicionar outro filho"). */
function cliente_filho_html($i, array $f, array $erros) {
    $e = function ($c) use ($i, $erros) { $k = 'filho_' . $i . '_' . $c; return isset($erros[$k]) ? '<span class="msg-obrigatorio"><i>!</i> ' . sec_h($erros[$k]) . '</span>' : ''; };
    $cl = function ($c) use ($i, $erros) { return isset($erros['filho_' . $i . '_' . $c]) ? ' campo-erro' : ''; };
    $n = 'filhos[' . $i . ']';
    ob_start(); ?>
<div class="filho" data-i="<?php echo sec_h($i); ?>">
	<div class="filho-topo"><b class="filho-tit"><i class="fa fa-child"></i> <span>Filho</span></b>
		<button type="button" class="filho-rm" title="Remover este filho" aria-label="Remover este filho"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg></button></div>
	<div class="linha2">
		<div class="campo" style="flex:2 1 240px"><input type="text" name="<?php echo $n; ?>[nome]" class="contato<?php echo $cl('nome'); ?>" maxlength="60" placeholder="Nome do filho(a)" value="<?php echo sec_h($f['nome']); ?>"><?php echo $e('nome'); ?></div>
		<div class="campo"><input type="text" name="<?php echo $n; ?>[nasc]" class="contato data<?php echo $cl('nasc'); ?>" placeholder="Nascimento (dd/mm/aaaa)" value="<?php echo sec_h($f['nasc']); ?>" inputmode="numeric"><?php echo $e('nasc'); ?></div>
		<div class="campo"><select name="<?php echo $n; ?>[sexo]" class="contato select<?php echo $cl('sexo'); ?>">
			<option value=""<?php echo $f['sexo'] === '' ? ' selected' : ''; ?>>Sexo</option>
			<option value="M"<?php echo $f['sexo'] === 'M' ? ' selected' : ''; ?>>Masculino</option>
			<option value="F"<?php echo $f['sexo'] === 'F' ? ' selected' : ''; ?>>Feminino</option></select><?php echo $e('sexo'); ?></div>
	</div>
	<div class="campo"><input type="text" name="<?php echo $n; ?>[pers]" class="contato<?php echo $cl('pers'); ?>" maxlength="60" placeholder="Personagem ou tema favorito (ajuda na hora de montar a festa)" value="<?php echo sec_h($f['pers']); ?>"><?php echo $e('pers'); ?></div>
	<label class="chk-linha"><input type="checkbox" name="<?php echo $n; ?>[tea]" value="1"<?php echo $f['tea'] ? ' checked' : ''; ?>> <span>Criança com TEA (Transtorno do Espectro Autista)</span></label>
	<label class="chk-linha"><input type="checkbox" name="<?php echo $n; ?>[restr]" value="1" class="chk-restr"<?php echo $f['restr'] ? ' checked' : ''; ?>> <span>Tem restrição alimentar ou alergia</span></label>
	<div class="campo restr-tipo"<?php echo $f['restr'] ? '' : ' hidden'; ?>><input type="text" name="<?php echo $n; ?>[tipo]" class="contato" maxlength="100" placeholder="Qual restrição ou alergia? (ex.: lactose, amendoim)" value="<?php echo sec_h($f['tipo']); ?>"></div>
</div>
<?php return ob_get_clean();
}
