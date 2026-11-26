<?php
/**
 * Configuração central. Os segredos (senha do banco, tokens) ficam em
 * config.local.php, que NÃO vai para o zip. Copie config.local.php.example.
 */
if (defined('TRIO_CONFIG_LOADED')) { return; }
define('TRIO_CONFIG_LOADED', true);

$__local = __DIR__ . '/config.local.php';
if (is_file($__local)) { require $__local; }

$__host = strtolower(preg_replace('/:\d+$/', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost'));
$__def = array(
    'DB_HOSTNAME' => 'localhost',
    'DB_USERNAME' => ($__host === 'localhost') ? 'root' : '',
    'DB_PASSWORD' => '',
    'DB_DATABASE' => ($__host === 'dev.triobagunca.com.br' || $__host === 'localhost') ? 'triob261_dev' : 'triob261_bd',
    'DB_CHARSET'  => 'utf8',
    'APP_DEBUG'   => false,
    'MAIL_TO'     => 'triobaguncafesta@gmail.com',
    'MAIL_FROM'   => 'site@triobagunca.com.br',
    'SITE_URL'    => 'https://www.triobagunca.com.br',
    'PAGSEGURO_EMAIL'   => '',
    'PAGSEGURO_TOKEN'   => '',
    'PAGSEGURO_SANDBOX' => true,
    'CRON_KEY'    => '',
    // Cloudflare Turnstile (captcha moderno). Vazio = usa a verificação automática própria.
    'TURNSTILE_SITEKEY' => '',
    'TURNSTILE_SECRET'  => '',
);
foreach ($__def as $k => $v) { if (!defined($k)) { define($k, $v); } }
unset($__local, $__host, $__def, $k, $v);

// Caminho do site relativo à raiz do domínio ('' ou '/subpasta'); usado para achar css/js em qualquer página.
if (!defined('BASE_URL')) {
    $__root = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $__app  = realpath(dirname(__DIR__));
    $__b = ($__root && $__app && strpos($__app, $__root) === 0) ? str_replace('\\', '/', substr($__app, strlen($__root))) : '';
    define('BASE_URL', rtrim($__b, '/'));
    unset($__root, $__app, $__b);
}

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
@ini_set('error_log', __DIR__ . '/logs/php-error.log');
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/notificar.php';
require_once __DIR__ . '/logs.php';
if (!empty($_FILES) && !defined("UPLOAD_GUARD_OFF")) { upload_guard(); }
require_once __DIR__ . '/site_config.php';
