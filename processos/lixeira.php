<?php
/** Lixeira do site (/_lixeira/<AAAAMMDD-HHMMSS>/...): arquivos movidos pela Limpeza de arquivos ficam 30 dias e depois são apagados sozinhos. */
if (defined('LIXEIRA_DIAS')) { return; }
define('LIXEIRA_DIAS', 30);

function lixeira_rm_dir($d) {
    if (!is_dir($d) || is_link($d)) { return 0; }
    $n = 0; $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) { if ($f->isDir()) { @rmdir($f->getPathname()); } elseif (@unlink($f->getPathname())) { $n++; } }
    @rmdir($d); return $n;
}
/** Data limite (timestamp) em que o lote deixa de existir. */
function lixeira_vence_em($lote) { $q = DateTime::createFromFormat('Ymd-His', $lote); return $q ? $q->getTimestamp() + LIXEIRA_DIAS * 86400 : 0; }
/** Apaga de vez os lotes com mais de 30 dias. $forcar ignora a checagem de "1x por dia". Retorna nº de arquivos apagados. */
function lixeira_expurgar($forcar = false) {
    $base = dirname(__DIR__) . '/_lixeira'; if (!is_dir($base)) { return 0; }
    $marca = $base . '/.expurgo'; if (!$forcar && is_file($marca) && filemtime($marca) > time() - 86400) { return 0; }
    @touch($marca); $n = 0;
    foreach (glob($base . '/*', GLOB_ONLYDIR) ?: array() as $d) {
        $v = lixeira_vence_em(basename($d));
        if ($v > 0 && $v <= time()) { $n += lixeira_rm_dir($d); }
    }
    if ($n > 0 && function_exists('log_evento')) { log_evento('sistema', 'limpeza_arquivos', 'Lixeira: ' . $n . ' arquivo(s) com mais de ' . LIXEIRA_DIAS . ' dias apagado(s) automaticamente.', 'info'); }
    return $n;
}
