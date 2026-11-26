<?php
/**
 * Registro de eventos do site/painel (tabela logs_sistema), usado pelos relatórios em Logs e relatórios.
 * log_evento() NUNCA interrompe o fluxo: qualquer falha aqui é ignorada. Nunca registre senhas ou tokens.
 */
function log_modulos() {
    return array(
        'geral' => 'Visão geral', 'clientes' => 'Clientes', 'emails' => 'E-mails', 'acessos' => 'Acessos e senhas', 'usuarios' => 'Usuários do sistema',
        'eventos' => 'Eventos e reservas', 'aniversarios' => 'Aniversários', 'banners' => 'Banners', 'servicos' => 'Serviços', 'galeria' => 'Galeria de fotos',
        'recados' => 'Recados', 'indicacoes' => 'Indicações', 'logos' => 'Logos de clientes', 'site' => 'Site público', 'google' => 'Avaliações do Google', 'erros' => 'Erros do sistema',
    );
}
/** Descobre o módulo pelo script em execução (usado pelo ui_go e pelos erros). */
function log_modulo_script($t = '') {
    if ($t !== '') {
        $m = array('banner' => 'banners', 'servico' => 'servicos', 'galeria' => 'galeria', 'logo' => 'logos', 'parceiro' => 'indicacoes', 'recado' => 'recados', 'google' => 'google', 'evento' => 'eventos', 'usuario' => 'usuarios', 'cliente' => 'clientes', 'crianca' => 'eventos');
        if (isset($m[$t])) { return $m[$t]; }
    }
    $s = strtolower(pathinfo(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '', PATHINFO_FILENAME));
    $mapa = array(
        'banners' => 'banners', 'banner_form' => 'banners', 'servicos' => 'servicos', 'servico_form' => 'servicos',
        'eventos' => 'eventos', 'evento_form' => 'eventos', 'lista_evento' => 'eventos', 'remaneja_crianca_evento' => 'eventos', 'cadastro_cliente_evento' => 'eventos', 'reservar' => 'eventos', 'envia_ingresso' => 'eventos',
        'clientes' => 'clientes', 'cliente_form' => 'clientes', 'cadastrar-me' => 'clientes', 'dados_cliente' => 'clientes',
        'usuarios' => 'usuarios', 'usuario_form' => 'usuarios', 'perfil_usuario' => 'usuarios', 'esqueci_senha_colaborador' => 'acessos', 'recuperar_senha_colaborador' => 'acessos',
        'login' => 'acessos', 'logincliente' => 'acessos', 'logout' => 'acessos', 'esqueci_minha_senha' => 'acessos', 'recuperar_senha' => 'acessos', 'criar_acesso' => 'acessos',
        'galeria' => 'galeria', 'galeria_form' => 'galeria', 'logos' => 'logos', 'logo_form' => 'logos', 'parceiros' => 'indicacoes', 'parceiro_form' => 'indicacoes',
        'recados' => 'recados', 'google' => 'google', 'google_form' => 'google', 'emails' => 'emails', 'emails_api' => 'emails', 'enviar_email' => 'site', 'aniversariantes' => 'aniversarios',
    );
    return isset($mapa[$s]) ? $mapa[$s] : 'site';
}
function log_garantir_tabela() {
    try {
        DBExecute("CREATE TABLE IF NOT EXISTS logs_sistema (id_log BIGINT NOT NULL AUTO_INCREMENT, criado DATETIME NOT NULL, nivel VARCHAR(10) NOT NULL DEFAULT 'info', modulo VARCHAR(30) NOT NULL DEFAULT 'site', acao VARCHAR(40) NOT NULL DEFAULT '', descricao VARCHAR(500) NOT NULL DEFAULT '', id_usuario INT NULL, id_cli INT NULL, usuario VARCHAR(80) NOT NULL DEFAULT '', ip VARCHAR(45) NOT NULL DEFAULT '', url VARCHAR(200) NOT NULL DEFAULT '', detalhes TEXT NULL, PRIMARY KEY (id_log), KEY idx_logs_criado (criado), KEY idx_logs_modulo (modulo, criado), KEY idx_logs_nivel (nivel, criado)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) { /* ignora */ }
}
/**
 * @param string $nivel sucesso | info | aviso | erro
 * @param array  $extra id_cli, id_usuario, usuario (sobrescrevem o da sessão) e qualquer outro dado vai para "detalhes"
 */
function log_evento($modulo, $acao, $descricao, $nivel = 'info', array $extra = array()) {
    static $dentro = false, $n = 0;
    if ($dentro || !function_exists('DBCreate')) { return false; }
    $dentro = true;
    try {
        if (session_status() === PHP_SESSION_ACTIVE || isset($_SESSION)) { /* sessão já aberta */ } elseif (function_exists('sec_session_start') && !headers_sent()) { @sec_session_start(); }
        $idU = null; $idC = null; $nome = 'visitante';
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') { $idU = isset($_SESSION['id_user']) ? (int) $_SESSION['id_user'] : null; $nome = (isset($_SESSION['nome']) ? $_SESSION['nome'] : 'usuário'); if (!empty($_SESSION['master'])) { $idU = null; $nome = ''; if ((string) $modulo === 'acessos') { $dentro = false; return true; } } }
        elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'client') { $idC = isset($_SESSION['id_cli']) ? (int) $_SESSION['id_cli'] : null; $nome = (isset($_SESSION['nome_cli']) ? $_SESSION['nome_cli'] : 'cliente'); }
        foreach (array('id_usuario' => 'idU', 'id_cli' => 'idC', 'usuario' => 'nome') as $k => $v) { if (array_key_exists($k, $extra)) { $$v = $extra[$k]; unset($extra[$k]); } }
        $url = isset($_SERVER['SCRIPT_NAME']) ? (string) $_SERVER['SCRIPT_NAME'] : '';
        $row = array('criado' => date('Y-m-d H:i:s'), 'nivel' => in_array($nivel, array('sucesso', 'info', 'aviso', 'erro'), true) ? $nivel : 'info',
            'modulo' => mb_substr((string) $modulo, 0, 30), 'acao' => mb_substr((string) $acao, 0, 40), 'descricao' => mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string) $descricao))), 0, 500),
            'id_usuario' => $idU, 'id_cli' => $idC, 'usuario' => mb_substr((string) $nome, 0, 80), 'ip' => mb_substr(function_exists('sec_ip') ? sec_ip() : '', 0, 45),
            'url' => mb_substr($url, 0, 200), 'detalhes' => $extra ? json_encode($extra, JSON_UNESCAPED_UNICODE) : null);
        $ok = DBCreate('logs_sistema', $row);
        if (!$ok) { log_garantir_tabela(); $ok = DBCreate('logs_sistema', $row); }
        // limpeza: mantém 400 dias (roda de vez em quando)
        if ($ok && ++$n === 1 && mt_rand(1, 200) === 1) { DBExecute('DELETE FROM logs_sistema WHERE criado < ?', array(date('Y-m-d H:i:s', time() - 400 * 86400))); }
        $dentro = false; return (bool) $ok;
    } catch (Throwable $e) { $dentro = false; return false; }
}
// Erros fatais do PHP (tela branca) ficam registrados em "Erros do sistema".
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) {
        log_evento('sistema', 'erro_fatal', $e['message'] . ' (' . basename($e['file']) . ':' . $e['line'] . ')', 'erro');
    }
});

/** Registra um erro técnico NO BANCO (Logs e relatórios > Erros). Só usa o arquivo do PHP se o banco estiver fora do ar. */
function trio_error_log($msg) {
    $ok = log_evento('sistema', 'erro_php', (string) $msg, 'erro');
    if (!$ok) { @error_log((string) $msg); }
    return $ok;
}
// Avisos/erros do PHP (warnings etc.) também vão para o banco, no máximo 5 por requisição.
set_error_handler(function ($no, $str, $file, $line) {
    static $n = 0;
    if (!(error_reporting() & $no)) { return false; }
    if (in_array($no, array(E_NOTICE, E_USER_NOTICE, E_DEPRECATED, E_USER_DEPRECATED, E_STRICT), true)) { return false; }
    if (++$n <= 5) { trio_error_log('PHP: ' . $str . ' (' . basename($file) . ':' . $line . ')'); }
    return defined('APP_DEBUG') && APP_DEBUG ? false : true;
});
