<?php
/**
 * Avaliações do Google — tudo no BANCO (tabelas google_avaliacoes e config_site).
 * Fonte dos dados: cadastro manual no painel e/ou sincronização com a Google Places API (opcional).
 */
function google_garantir_tabelas() {
    static $feito = false; if ($feito) { return; } $feito = true;
    DBExecute("CREATE TABLE IF NOT EXISTS config_site (chave VARCHAR(60) NOT NULL, valor TEXT NULL, alterado DATETIME NULL, PRIMARY KEY (chave)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    DBExecute("CREATE TABLE IF NOT EXISTS google_avaliacoes (id_aval INT NOT NULL AUTO_INCREMENT, autor VARCHAR(120) NOT NULL, foto VARCHAR(500) NULL, nota TINYINT NOT NULL DEFAULT 5, texto TEXT NOT NULL, quando VARCHAR(60) NULL, data_aval DATE NULL, link VARCHAR(500) NULL, ativo TINYINT(1) NOT NULL DEFAULT 1, origem CHAR(1) NOT NULL DEFAULT 'm', hash_aval CHAR(40) NULL, criado DATETIME NOT NULL, PRIMARY KEY (id_aval), UNIQUE KEY uq_hash (hash_aval), KEY idx_ativo (ativo, id_aval)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function cfg_get($chave, $padrao = '') {
    $r = DBRead('config_site', 'WHERE chave = ?', 'valor', array($chave));
    if ($r === false) { google_garantir_tabelas(); $r = DBRead('config_site', 'WHERE chave = ?', 'valor', array($chave)); }
    return $r ? (string) $r[0]['valor'] : $padrao;
}
function cfg_set($chave, $valor) {
    google_garantir_tabelas();
    $agora = date('Y-m-d H:i:s');
    if (DBCount('config_site', 'WHERE chave = ?', array($chave))) { return DBUpDate('config_site', array('valor' => (string) $valor, 'alterado' => $agora), 'chave = ?', array($chave)); }
    return DBCreate('config_site', array('chave' => $chave, 'valor' => (string) $valor, 'alterado' => $agora));
}
/** Avaliações ativas para o site (mais recentes primeiro). */
function google_avaliacoes_site() {
    $r = DBRead('google_avaliacoes', 'WHERE ativo = 1 ORDER BY COALESCE(data_aval, DATE(criado)) DESC, id_aval DESC LIMIT 60');
    return $r ?: array();
}
function google_hash($autor, $texto) { return sha1(mb_strtolower(trim($autor)) . '|' . mb_strtolower(trim($texto))); }
/** Sincroniza com a Google Places API (New). Retorna array(ok, mensagem, novas). A chave e o Place ID ficam no banco (config_site). */
function google_sincronizar() {
    $key = cfg_get('google_api_key'); $pid = cfg_get('google_place_id');
    if ($key === '' || $pid === '') { return array(false, 'Informe a chave da API e o Place ID em "Configurações" antes de sincronizar.', 0); }
    if (!function_exists('curl_init')) { return array(false, 'A extensão cURL do PHP não está ativa neste servidor.', 0); }
    $url = 'https://places.googleapis.com/v1/places/' . rawurlencode($pid) . '?languageCode=pt-BR';
    $ch = curl_init($url);
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => array('X-Goog-Api-Key: ' . $key, 'X-Goog-FieldMask: rating,userRatingCount,reviews,googleMapsUri')));
    $resp = curl_exec($ch); $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    if ($resp === false) { return array(false, 'Não foi possível falar com o Google: ' . $err, 0); }
    $j = json_decode($resp, true);
    if ($http !== 200 || !is_array($j)) { $m = (is_array($j) && isset($j['error']['message'])) ? $j['error']['message'] : ('Resposta inesperada (HTTP ' . $http . ').'); return array(false, 'O Google recusou o pedido: ' . $m, 0); }
    if (isset($j['rating'])) { cfg_set('google_nota_media', number_format((float) $j['rating'], 1, '.', '')); }
    if (isset($j['userRatingCount'])) { cfg_set('google_total', (int) $j['userRatingCount']); }
    if (!empty($j['googleMapsUri']) && cfg_get('google_link_ver') === '') { cfg_set('google_link_ver', $j['googleMapsUri']); }
    $novas = 0;
    foreach ((isset($j['reviews']) && is_array($j['reviews'])) ? $j['reviews'] : array() as $rv) {
        $autor = isset($rv['authorAttribution']['displayName']) ? (string) $rv['authorAttribution']['displayName'] : 'Cliente Google';
        $texto = isset($rv['text']['text']) ? (string) $rv['text']['text'] : (isset($rv['originalText']['text']) ? (string) $rv['originalText']['text'] : '');
        if (trim($texto) === '') { continue; } // só entram avaliações com comentário
        $h = google_hash($autor, $texto);
        if (DBCount('google_avaliacoes', 'WHERE hash_aval = ?', array($h))) { continue; }
        $data = (isset($rv['publishTime']) && strtotime($rv['publishTime'])) ? date('Y-m-d', strtotime($rv['publishTime'])) : null;
        DBCreate('google_avaliacoes', array('autor' => mb_substr($autor, 0, 120), 'foto' => isset($rv['authorAttribution']['photoUri']) ? mb_substr((string) $rv['authorAttribution']['photoUri'], 0, 500) : null, 'nota' => max(1, min(5, (int) (isset($rv['rating']) ? $rv['rating'] : 5))), 'texto' => $texto,
            'quando' => isset($rv['relativePublishTimeDescription']) ? mb_substr((string) $rv['relativePublishTimeDescription'], 0, 60) : null, 'data_aval' => $data, 'link' => isset($rv['googleMapsUri']) ? mb_substr((string) $rv['googleMapsUri'], 0, 500) : null, 'ativo' => 1, 'origem' => 'a', 'hash_aval' => $h, 'criado' => date('Y-m-d H:i:s')));
        $novas++;
    }
    cfg_set('google_sync_em', date('Y-m-d H:i:s'));
    return array(true, $novas ? ($novas . ' avaliação(ões) nova(s) importada(s).') : 'Tudo certo, nenhuma avaliação nova no momento.', $novas);
}
