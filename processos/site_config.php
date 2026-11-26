<?php
/**
 * Configurações do site (nome, CNPJ, logo, e-mails, telefones, redes sociais, endereço).
 * Ficam na tabela configuracoes_site (chave/valor), editadas em Painel > Configurações do site.
 * Se algo não estiver preenchido, vale o padrão abaixo (o que o site já usava), então nada quebra.
 */
if (defined('SITE_CONFIG_LOADED')) { return; }
define('SITE_CONFIG_LOADED', true);

function cfg_padroes() {
    return array(
        'nome_empresa'    => 'Trio Bagunça',
        'razao_social'    => '',
        'cnpj'            => '',
        'slogan'          => 'Personagens, Eventos e Festas Infantis',
        'descricao_site'  => 'Animação infantil, personagens vivos e eventos em Brasília',
        'logo'            => '',
        'email_principal' => defined('MAIL_TO') ? MAIL_TO : 'triobaguncafesta@gmail.com',
        'email_remetente' => defined('MAIL_FROM') ? MAIL_FROM : 'site@triobagunca.com.br',
        'telefone_fixo'   => '(61) 3797-8080',
        'whatsapp'        => '(61) 99181-5767',
        'whatsapp_msg'    => 'Olá, vim pelo site e gostaria de mais informações!',
        'instagram'       => 'https://www.instagram.com/triobaguncafesta/',
        'facebook'        => 'https://www.facebook.com/TrioBagunca',
        'youtube'         => 'https://www.youtube.com/channel/UCTovfsXk0kaDz4IgSfoxNgw',
        'tiktok'          => '',
        'cep'             => '71936-250',
        'logradouro'      => 'Avenida das Araucárias S/N Lote 1525, Loja 44 - 2° Piso - Metrópole Shopping',
        'bairro'          => 'Águas Claras',
        'cidade'          => 'Brasília',
        'uf'              => 'DF',
        'horario'         => '',
        'mapa_url'        => '',
    );
}
function cfg_garantir_tabela() {
    try { DBExecute("CREATE TABLE IF NOT EXISTS configuracoes_site (chave VARCHAR(40) NOT NULL, valor TEXT NULL, atualizado DATETIME NULL, PRIMARY KEY (chave)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); } catch (Throwable $e) { /* ignora */ }
}
/** Todas as configurações (padrão + o que foi salvo). Lê o banco uma única vez por requisição. */
function cfg_todos($recarregar = false) {
    static $c = null; if ($c !== null && !$recarregar) { return $c; }
    $c = cfg_padroes();
    try {
        if (!function_exists('DBRead')) { require_once __DIR__ . '/connection.php'; require_once __DIR__ . '/database.php'; }
        $r = DBRead('configuracoes_site', '', 'chave, valor');
        if ($r) { foreach ($r as $x) { if (array_key_exists($x['chave'], $c) && trim((string) $x['valor']) !== '') { $c[$x['chave']] = (string) $x['valor']; } } }
    } catch (Throwable $e) { /* tabela ainda não existe: vale o padrão */ }
    return $c;
}
function cfg($k) { $c = cfg_todos(); return isset($c[$k]) ? $c[$k] : ''; }
function cfg_h($k) { return htmlspecialchars(cfg($k), ENT_QUOTES, 'UTF-8'); }

function mail_to() { return cfg('email_principal'); }        // onde chegam as mensagens do formulário de contato (e para onde vão as respostas)
function mail_from() { return cfg('email_remetente'); }      // remetente dos e-mails enviados pelo site

function cfg_digitos($s) { return preg_replace('/\D+/', '', (string) $s); }
/** Link do WhatsApp (api.whatsapp.com) com a mensagem padrão; vazio se não houver número. */
function cfg_wa_url($msg = null) {
    $n = cfg_digitos(cfg('whatsapp')); if ($n === '') { return ''; }
    if (strlen($n) <= 11) { $n = '55' . $n; }
    return 'https://api.whatsapp.com/send?phone=' . $n . '&text=' . rawurlencode($msg === null ? cfg('whatsapp_msg') : $msg);
}
/** WhatsApp sem o DDD "(61) " na frente, só para exibir curto no rodapé (ex.: 99181-5767). */
function cfg_whatsapp_curto() { return preg_replace('/^\s*\(?\d{2}\)?\s*/', '', cfg('whatsapp')); }
function cfg_endereco() {
    $p = array(); if (cfg('logradouro') !== '') { $p[] = cfg('logradouro'); }
    $s = implode(' - ', array_filter(array(cfg('logradouro'), cfg('bairro'))));
    $cid = trim(cfg('cidade') . (cfg('uf') !== '' ? '/' . cfg('uf') : ''), '/ ');
    return trim($s . ($cid !== '' ? ($s !== '' ? '; ' : '') . $cid : '') . (cfg('cep') !== '' ? ' - CEP ' . cfg('cep') : ''));
}
/** Caminho da logo relativo à raiz do site ("img/config/xxx.png" ou a logo original). */
function cfg_logo_rel() {
    $l = basename(cfg('logo'));
    if ($l !== '' && is_file(dirname(__DIR__) . '/img/config/' . $l)) { return 'img/config/' . $l; }
    return 'img/logo-trio.png';
}
/** URL da logo para uso em páginas ($pre = '' na raiz, '../' em subpastas). */
function cfg_logo($pre = '') { return $pre . cfg_logo_rel(); }
function cfg_logo_arquivo() { return dirname(__DIR__) . '/' . cfg_logo_rel(); }
function cfg_logo_mime() { $e = strtolower(pathinfo(cfg_logo_rel(), PATHINFO_EXTENSION)); return $e === 'png' ? 'image/png' : ($e === 'gif' ? 'image/gif' : ($e === 'webp' ? 'image/webp' : 'image/jpeg')); }
/** Usuário do Instagram a partir da URL (para o cartão do rodapé). */
function cfg_ig_usuario() { $p = trim((string) parse_url(cfg('instagram'), PHP_URL_PATH), '/'); return $p !== '' ? explode('/', $p)[0] : ''; }
function cfg_cnpj_valido($c) {
    $c = cfg_digitos($c); if (strlen($c) !== 14 || preg_match('/^(\d)\1{13}$/', $c)) { return false; }
    foreach (array(12, 13) as $t) { $s = 0; $p = $t - 7; for ($i = 0; $i < $t; $i++) { $s += (int) $c[$i] * $p--; if ($p < 2) { $p = 9; } } $d = $s % 11 < 2 ? 0 : 11 - $s % 11; if ((int) $c[$t] !== $d) { return false; } }
    return true;
}
