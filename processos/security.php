<?php
/** Funções de segurança compartilhadas: saída, sessão, CSRF, senhas, login, rate limit. */

function sec_h($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function sec_ip() { return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0'; }
function sec_header_value($s) { return trim(preg_replace('/[\r\n\0]+/', ' ', (string) $s)); }
function page_num($key = 'pg') { $p = isset($_GET[$key]) ? (int) $_GET[$key] : 1; return $p < 1 ? 1 : $p; }

function sec_https() { return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https'); }

function sec_session_start() {
    if (session_status() === PHP_SESSION_ACTIVE) { return; }
    session_set_cookie_params(array('lifetime' => 0, 'path' => '/', 'secure' => sec_https(), 'httponly' => true, 'samesite' => 'Lax'));
    session_start();
}
function sec_logout() {
    sec_session_start();
    $_SESSION = array();
    if (ini_get('session.use_cookies')) { $p = session_get_cookie_params(); setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']); }
    session_destroy();
}
function sec_deny($code = 403, $msg = 'Acesso negado.') { http_response_code($code); die($msg); }

/** A requisição veio do próprio site? (defesa extra contra CSRF em links GET de exclusão) */
function sec_same_origin() {
    $host = strtolower(preg_replace('/:\d+$/', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''));
    foreach (array('HTTP_ORIGIN', 'HTTP_REFERER') as $h) {
        if (!empty($_SERVER[$h])) { $o = parse_url($_SERVER[$h], PHP_URL_HOST); return $o && strtolower($o) === $host; }
    }
    return false;
}

/* ---------- CSRF ---------- */
function csrf_token() {
    sec_session_start();
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . sec_h(csrf_token()) . '">'; }
function csrf_url($url) { return $url . (strpos($url, '?') === false ? '?' : '&') . 'csrf=' . urlencode(csrf_token()); }
function csrf_check() {
    sec_session_start();
    $t = isset($_POST['csrf']) ? $_POST['csrf'] : (isset($_GET['csrf']) ? $_GET['csrf'] : '');
    if (empty($_SESSION['csrf']) || !is_string($t) || !hash_equals($_SESSION['csrf'], $t)) { sec_deny(403, 'Sessão expirada ou requisição inválida. Volte e tente novamente.'); }
}

/* ---------- Senhas ---------- */
function password_make($plain) { return password_hash((string) $plain, PASSWORD_DEFAULT); }
/** @return array(ok, needs_rehash) — aceita bcrypt e o MD5 legado (migra no login). */
function password_check($plain, $stored) {
    $plain = (string) $plain; $stored = (string) $stored;
    if (preg_match('/^\$2[aby]\$/', $stored)) { return array(password_verify($plain, $stored), password_needs_rehash($stored, PASSWORD_DEFAULT)); }
    if (preg_match('/^[a-f0-9]{32}$/i', $stored)) {
        $legacy = htmlspecialchars(stripslashes(trim($plain))); // o sistema antigo gravava assim
        foreach (array($plain, $legacy) as $cand) { if (hash_equals(strtolower($stored), md5($cand))) { return array(true, true); } }
    }
    return array(false, false);
}
function password_fake_check($plain) { password_verify((string) $plain, '$2y$10$.vGA1O9wmRjrwAVXD98HNOgsNpDczlqm3Jq7KnEd1rVAGv3Fykk1a'); }

/* ---------- Limite de tentativas (grava no BANCO: tabela throttle_tentativas) ---------- */
function throttle_chave($key) { return sha1((string) $key); }
function throttle_garantir_tabela() {
    static $feito = false; if ($feito) { return; } $feito = true;
    try { DBExecute('CREATE TABLE IF NOT EXISTS throttle_tentativas (id BIGINT NOT NULL AUTO_INCREMENT, chave CHAR(40) NOT NULL, criado INT NOT NULL, PRIMARY KEY (id), KEY idx_chave (chave, criado)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'); } catch (Throwable $e) { /* ignora */ }
}
function throttle_db() { return function_exists('DBExecute') && function_exists('DBCount'); }
function throttle_count($key, $window = 900) {
    if (!throttle_db()) { return 0; }
    return (int) DBCount('throttle_tentativas', 'WHERE chave = ? AND criado > ?', array(throttle_chave($key), time() - (int) $window));
}
function throttle_hit($key) {
    if (!throttle_db()) { return; }
    $ok = DBExecute('INSERT INTO throttle_tentativas (chave, criado) VALUES (?, ?)', array(throttle_chave($key), time()));
    if ($ok === false) { throttle_garantir_tabela(); DBExecute('INSERT INTO throttle_tentativas (chave, criado) VALUES (?, ?)', array(throttle_chave($key), time())); }
    if (mt_rand(1, 100) === 1) { DBExecute('DELETE FROM throttle_tentativas WHERE criado < ?', array(time() - 86400)); } // limpeza automática
}
function throttle_clear($key) { if (throttle_db()) { DBExecute('DELETE FROM throttle_tentativas WHERE chave = ?', array(throttle_chave($key))); } }
function throttle_blocked($key, $max = 8, $window = 900) { return throttle_count($key, $window) >= $max; }

/* ---------- Login / guardas ---------- */
if (!defined('ADMIN_IDLE')) { define('ADMIN_IDLE', 600); }
if (!defined('ADMIN_TTL')) { define('ADMIN_TTL', ADMIN_IDLE + 120); } // o servidor tolera 2 min a mais que o aviso na tela, para o pop-up sempre aparecer primeiro // painel: sessão expira após 10 min sem uso
function login_admin(array $u) { sec_session_start(); session_regenerate_id(true); $_SESSION['login'] = $u['login_usuario']; $_SESSION['nome'] = $u['nome_usuario']; $_SESSION['id_user'] = (int) $u['id_usuario']; $_SESSION['time'] = time() + ADMIN_TTL; $_SESSION['role'] = 'admin'; }
/** URL do site para links de e-mail: usa o endereço de onde o pedido veio (teste, localhost ou produção); hosts desconhecidos caem em SITE_URL (evita host forjado). */
function site_url() {
    $h = strtolower(preg_replace('/[^A-Za-z0-9.\-:]/', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''));
    $nome = preg_replace('/:\d+$/', '', $h);
    $prod = strtolower((string) parse_url(SITE_URL, PHP_URL_HOST));
    $ok = $nome !== '' && ($nome === 'localhost' || $nome === '127.0.0.1' || $nome === $prod || substr($nome, -strlen('triobagunca.com.br') - 1) === '.triobagunca.com.br');
    if (!$ok) { return rtrim(SITE_URL, '/'); }
    return (sec_https() ? 'https' : 'http') . '://' . $h . (defined('BASE_URL') ? BASE_URL : '');
}
/** Usuário master: definido em config.local.php (MASTER_LOGIN / MASTER_HASH), sem registro no banco. */
function master_ativo() { return defined('MASTER_LOGIN') && defined('MASTER_HASH') && MASTER_LOGIN !== '' && MASTER_HASH !== ''; }
function master_login_confere($login, $senha) { return master_ativo() && strtolower(trim($login)) === strtolower(MASTER_LOGIN) && password_verify((string) $senha, MASTER_HASH); }
function login_master() { sec_session_start(); session_regenerate_id(true); $_SESSION['login'] = MASTER_LOGIN; $_SESSION['nome'] = 'Master'; $_SESSION['id_user'] = 0; $_SESSION['master'] = true; $_SESSION['time'] = time() + ADMIN_TTL; $_SESSION['role'] = 'admin'; }
function login_client(array $c) { sec_session_start(); session_regenerate_id(true); $_SESSION['login'] = $c['login_cli']; $_SESSION['id_cli'] = (int) $c['id_cli']; $_SESSION['nome_cli'] = $c['nome_cli']; $_SESSION['time'] = time() + CLIENT_IDLE; $_SESSION['role'] = 'client'; }

/* ---------- "Manter conectado" do cliente (cookie + tabela cliente_sessoes; só termina ao clicar em Sair) ---------- */
const CLI_COOKIE = 'trio_cli';
const CLI_LEMBRAR_DIAS = 60;
const CLIENT_IDLE = 7200;
function client_cookie_set($valor, $expira) {
    setcookie(CLI_COOKIE, $valor, array('expires' => $expira, 'path' => '/', 'secure' => sec_https(), 'httponly' => true, 'samesite' => 'Lax'));
}
function client_remember_issue($idCli) {
    if (!function_exists('DBCreate') || headers_sent()) { return; }
    try {
        $raw = bin2hex(random_bytes(32));
        $ok = DBCreate('cliente_sessoes', array('id_cli' => (int) $idCli, 'token' => hash('sha256', $raw), 'criado' => date('Y-m-d H:i:s'),
            'expira' => date('Y-m-d H:i:s', time() + 86400 * CLI_LEMBRAR_DIAS), 'agente' => substr(isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '', 0, 120)));
        if ($ok) { client_cookie_set(DBInsertId() . ':' . $raw, time() + 86400 * CLI_LEMBRAR_DIAS); }
    } catch (Exception $e) { trio_error_log('cliente_sessoes: ' . $e->getMessage()); }
}
function client_remember_clear($revogar = true) {
    if ($revogar && function_exists('DBExcluir') && !empty($_COOKIE[CLI_COOKIE]) && preg_match('/^(\d+):/', (string) $_COOKIE[CLI_COOKIE], $m)) {
        try { DBExcluir('cliente_sessoes', 'id_sessao = ?', array((int) $m[1])); } catch (Exception $e) {}
    }
    if (!headers_sent()) { client_cookie_set('', time() - 86400); }
    unset($_COOKIE[CLI_COOKIE]);
}
function client_remember_restore() {
    if (empty($_COOKIE[CLI_COOKIE]) || !function_exists('DBRead')) { return false; }
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && isset($_SESSION['time']) && $_SESSION['time'] > time()) { return false; } // não derruba o painel aberto
    if (!preg_match('/^(\d+):([a-f0-9]{64})$/', (string) $_COOKIE[CLI_COOKIE], $m)) { return false; }
    try {
        $r = DBRead('cliente_sessoes', 'WHERE id_sessao = ? AND expira > ?', '*', array((int) $m[1], date('Y-m-d H:i:s')));
        if (!$r || !hash_equals((string) $r[0]['token'], hash('sha256', $m[2]))) { client_remember_clear(false); return false; }
        $c = DBRead('clientes', 'WHERE id_cli = ?', '*', array((int) $r[0]['id_cli']));
        if (!$c) { client_remember_clear(true); return false; }
        login_client($c[0]);
        DBUpDate('cliente_sessoes', array('expira' => date('Y-m-d H:i:s', time() + 86400 * CLI_LEMBRAR_DIAS)), 'id_sessao = ?', array((int) $m[1]));
        client_cookie_set((string) $_COOKIE[CLI_COOKIE], time() + 86400 * CLI_LEMBRAR_DIAS);
        return true;
    } catch (Exception $e) { return false; }
}
/** Cliente com sessão ativa (ou recuperada pelo "manter conectado")? */
function client_logged_in() {
    sec_session_start();
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'client' && isset($_SESSION['time']) && $_SESSION['time'] > time()) { return true; }
    return client_remember_restore();
}

function _require_role($role, $loginUrl) {
    sec_session_start();
    $ok = isset($_SESSION['role']) && $_SESSION['role'] === $role && isset($_SESSION['time']) && $_SESSION['time'] > time();
    if (!$ok && $role === 'client' && client_remember_restore()) { $ok = true; }
    if (!$ok) {
        $_SESSION = array();
        if (!headers_sent() && $loginUrl) { header('Location: ' . $loginUrl); exit; }
        sec_deny(401, 'Sessão expirada. Entre novamente.');
    }
    $_SESSION['time'] = time() + ($role === 'admin' ? ADMIN_TTL : CLIENT_IDLE);
}
function require_admin($loginUrl = null)  { _require_role('admin', $loginUrl); }
function require_client($loginUrl = null) { _require_role('client', $loginUrl); }
function require_admin_or_cron() {
    if (defined('CRON_KEY') && CRON_KEY !== '' && isset($_GET['key']) && hash_equals(CRON_KEY, (string) $_GET['key'])) { return; }
    require_admin();
}

/* ---------- Pop-up moderno no servidor (mensagem + redirecionamento) ---------- */
function ui_go($msg, $url = null, $type = 'ok') {
    if (function_exists('log_evento')) { log_evento(log_modulo_script(isset($_GET['t']) && basename($_SERVER['SCRIPT_NAME']) === 'excluir.php' ? (string) $_GET['t'] : ''), 'resultado', $msg, $type === 'ok' ? 'sucesso' : ($type === 'erro' ? 'erro' : 'aviso')); }
    $b = BASE_URL;
    $to = $url === null ? 'history.back()' : 'location.href=' . json_encode($url);
    echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<link rel="stylesheet" href="' . $b . '/css/ui.css?v=2"><script src="' . $b . '/js/ui.js?v=2"></script></head><body style="background:#eef6fb">'
       . '<script>UI.alert(' . json_encode($msg) . ',{type:' . json_encode($type) . '}).then(function(){' . $to . '});</script></body></html>';
    exit;
}
