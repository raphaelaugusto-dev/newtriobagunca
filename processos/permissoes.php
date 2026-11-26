<?php
/**
 * Perfis e permissões dos usuários do painel.
 * Cada módulo tem 3 ações: v = ver, e = cadastrar/alterar, x = excluir.
 * O usuário master e o perfil "administrador" podem tudo. A gestão de usuários é exclusiva deles.
 * Gravado em usuario.perfil (VARCHAR) e usuario.permissoes (TEXT, ex.: "banners:vex;servicos:v").
 */
function perm_modulos() {
    return array(
        'banners' => array('Banners', 'fa-picture-o'), 'servicos' => array('Nossos Serviços', 'fa-star'), 'eventos' => array('Eventos Trio Bagunça', 'fa-calendar'),
        'clientes' => array('Clientes', 'fa-users'), 'aniversariantes' => array('Aniversariantes', 'fa-birthday-cake'), 'emails' => array('Enviar e-mail', 'fa-envelope'),
        'logos' => array('Logos de clientes', 'fa-handshake-o'), 'parceiros' => array('Indicações', 'fa-bullhorn'), 'galeria' => array('Galeria de Fotos', 'fa-camera'),
        'recados' => array('Recados', 'fa-comments'), 'google' => array('Avaliações do Google', 'fa-google'), 'relatorios' => array('Logs e relatórios', 'fa-bar-chart'),
    );
}
function perm_perfis() {
    $todos = array_keys(perm_modulos());
    $set = function (array $mods, $letras) { $o = array(); foreach ($mods as $m) { $o[$m] = $letras; } return $o; };
    return array(
        'administrador' => array('nome' => 'Administrador', 'desc' => 'Acessa e faz tudo no sistema, inclusive gerenciar usuários.', 'perm' => $set($todos, 'vex')),
        'gerente' => array('nome' => 'Gerente', 'desc' => 'Faz tudo nos menus do site, mas não gerencia usuários.', 'perm' => $set($todos, 'vex')),
        'padrao' => array('nome' => 'Padrão', 'desc' => 'Vê, cadastra e altera nos menus do dia a dia. Não exclui e não envia e-mails.', 'perm' => $set(array('banners', 'servicos', 'eventos', 'clientes', 'aniversariantes', 'logos', 'parceiros', 'galeria', 'recados'), 've')),
        'conteudo' => array('nome' => 'Editor de conteúdo', 'desc' => 'Cuida do site: banners, serviços, galeria, logos, indicações, recados e avaliações.', 'perm' => $set(array('banners', 'servicos', 'logos', 'parceiros', 'galeria', 'recados', 'google'), 'vex')),
        'atendimento' => array('nome' => 'Atendimento', 'desc' => 'Clientes, eventos, aniversariantes, e-mails e recados. Não exclui.', 'perm' => $set(array('eventos', 'clientes', 'aniversariantes', 'emails', 'recados'), 've')),
        'visualizacao' => array('nome' => 'Somente visualização', 'desc' => 'Só consulta. Não cadastra, não altera e não exclui nada.', 'perm' => $set($todos, 'v')),
        'personalizado' => array('nome' => 'Personalizado', 'desc' => 'Você escolhe, menu por menu, o que o usuário pode fazer.', 'perm' => array()),
    );
}
function perm_acoes() { return array('v' => 'Ver', 'e' => 'Cadastrar e alterar', 'x' => 'Excluir'); }
function perm_parse($txt) {
    $o = array(); $mods = perm_modulos();
    foreach (explode(';', (string) $txt) as $p) {
        $q = explode(':', $p, 2); if (count($q) !== 2 || !isset($mods[$q[0]])) { continue; }
        $l = ''; foreach (array('v', 'e', 'x') as $a) { if (strpos($q[1], $a) !== false) { $l .= $a; } }
        if ($l !== '') { if (strpos($l, 'v') === false) { $l = 'v' . $l; } $o[$q[0]] = $l; }
    }
    return $o;
}
function perm_serializa(array $p) { $s = array(); foreach ($p as $m => $l) { if ($l !== '') { $s[] = $m . ':' . $l; } } return implode(';', $s); }
/** Lê do formulário: $_POST['perm'][modulo][acao] */
function perm_do_post() {
    $o = array(); $mods = perm_modulos(); $in = isset($_POST['perm']) && is_array($_POST['perm']) ? $_POST['perm'] : array();
    foreach ($mods as $m => $_) {
        $l = ''; foreach (array('v', 'e', 'x') as $a) { if (!empty($in[$m][$a])) { $l .= $a; } }
        if ($l !== '' && strpos($l, 'v') === false) { $l = 'v' . $l; }
        if ($l !== '') { $o[$m] = $l; }
    }
    return $o;
}
function perm_garantir_colunas() {
    static $feito = false; if ($feito) { return; } $feito = true;
    try { $r = DBExecute('SELECT perfil, permissoes FROM usuario LIMIT 1'); } catch (Throwable $e) { $r = false; }
    if ($r === false) {
        try { DBExecute("ALTER TABLE usuario ADD COLUMN perfil VARCHAR(20) NOT NULL DEFAULT 'administrador'"); } catch (Throwable $e) {}
        try { DBExecute('ALTER TABLE usuario ADD COLUMN permissoes TEXT NULL'); } catch (Throwable $e) {}
    }
}
function perm_eh_master() { return !empty($_SESSION['master']); }
/** Perfil e permissões do usuário logado (lidos do banco a cada requisição, então mudanças valem na hora). */
function perm_atual() {
    static $c = null; if ($c !== null) { return $c; }
    if (perm_eh_master()) { return $c = array('perfil' => 'master', 'perm' => null, 'admin' => true); }
    $perfil = 'administrador'; $perm = '';
    if (!empty($_SESSION['id_user'])) {
        perm_garantir_colunas();
        try { $r = DBRead('usuario', 'WHERE id_usuario = ?', 'perfil, permissoes', array((int) $_SESSION['id_user'])); } catch (Throwable $e) { $r = false; }
        if ($r) { $perfil = $r[0]['perfil'] !== '' ? $r[0]['perfil'] : 'administrador'; $perm = (string) $r[0]['permissoes']; }
    }
    $perfis = perm_perfis(); if (!isset($perfis[$perfil])) { $perfil = 'personalizado'; }
    $admin = $perfil === 'administrador';
    return $c = array('perfil' => $perfil, 'perm' => $admin ? null : perm_parse($perm), 'admin' => $admin);
}
function perm_admin() { $p = perm_atual(); return $p['admin']; }
function perm_can($mod, $acao = 'v') {
    $p = perm_atual(); if ($p['admin']) { return true; }
    if ($mod === 'usuarios') { return false; }
    return isset($p['perm'][$mod]) && strpos($p['perm'][$mod], $acao) !== false;
}
function perm_mapa_scripts() {
    return array(
        'banners' => 'banners', 'banner_form' => 'banners', 'ordenar' => 'banners', 'servicos' => 'servicos', 'servico_form' => 'servicos',
        'eventos' => 'eventos', 'evento_form' => 'eventos', 'lista_evento' => 'eventos', 'clientes' => 'clientes', 'cliente_form' => 'clientes',
        'aniversariantes' => 'aniversariantes', 'emails' => 'emails', 'emails_api' => 'emails', 'logos' => 'logos', 'logo_form' => 'logos',
        'parceiros' => 'parceiros', 'parceiro_form' => 'parceiros', 'galeria' => 'galeria', 'galeria_form' => 'galeria', 'recados' => 'recados',
        'google' => 'google', 'google_form' => 'google', 'relatorios' => 'relatorios', 'usuarios' => 'usuarios', 'usuario_form' => 'usuarios',
    );
}
function perm_modulo_entidade($t) {
    $m = array('banner' => 'banners', 'servico' => 'servicos', 'galeria' => 'galeria', 'logo' => 'logos', 'parceiro' => 'parceiros', 'recado' => 'recados', 'google' => 'google', 'evento' => 'eventos', 'usuario' => 'usuarios', 'cliente' => 'clientes', 'crianca' => 'eventos');
    return isset($m[$t]) ? $m[$t] : '';
}
function perm_negar($msg = 'Você não tem permissão para esta ação.', $json = false) {
    $s = strtolower(pathinfo(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '', PATHINFO_FILENAME));
    $ajax = $json || in_array($s, array('emails_api', 'ordenar'), true) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']));
    if (function_exists('log_evento')) { log_evento('usuarios', 'acesso_negado', $msg . ' (' . $s . ')', 'aviso'); }
    if ($ajax) { http_response_code(403); header('Content-Type: application/json; charset=utf-8'); echo json_encode(array('ok' => false, 'erro' => $msg)); exit; }
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') { ui_go($msg, null, 'erro'); exit; }
    if (function_exists('panel_head')) { panel_head('Acesso restrito', 'fa-lock'); echo panel_vazio($msg . ' Peça ao administrador para liberar este menu.', 'fa-lock'); panel_foot(); }
    else { http_response_code(403); echo sec_h($msg); }
    exit;
}
/** Para scripts fora do painel (excluir, remanejar...): exige a ação no módulo, se houver sessão de usuário. */
function perm_exigir($mod, $acao) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { return; }
    if ($mod === '' || !perm_can($mod, $acao)) { perm_negar('Você não tem permissão para esta ação.'); }
}
/** Porteiro das páginas do painel (chamado no _base.php). */
function perm_guard() {
    $s = strtolower(pathinfo(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '', PATHINFO_FILENAME));
    $map = perm_mapa_scripts(); $GLOBALS['__perm_mod'] = ''; $GLOBALS['__perm_ro'] = false;
    if (!isset($map[$s])) { return; }
    $mod = $map[$s]; $GLOBALS['__perm_mod'] = $mod;
    if (!perm_can($mod, 'v')) { perm_negar('Você não tem permissão para acessar esta área.'); }
    $post = isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($post && !perm_can($mod, 'e')) { perm_negar('Você não tem permissão para cadastrar ou alterar nesta área.'); }
    $GLOBALS['__perm_ro'] = !perm_can($mod, 'e');
}
function perm_so_leitura() { return !empty($GLOBALS['__perm_ro']); }
