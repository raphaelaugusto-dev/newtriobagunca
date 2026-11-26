<?php require_once __DIR__ . '/_base.php';
// Limpeza de arquivos não usados em TODO o site (raiz e subpastas). Só administrador/master.
// SEGURANÇA: nada é apagado direto. Os arquivos marcados vão para /_lixeira/<data>/ (mesma estrutura de pastas) e podem ser restaurados.
if (!perm_admin()) { perm_negar('Somente administradores podem usar a limpeza de arquivos.'); }
@set_time_limit(120);
require_once __DIR__ . '/../processos/lixeira.php';
lixeira_expurgar(true);
$root = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/');
$IMG = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'bmp', 'avif');
$COD = array('php', 'js', 'css', 'html', 'htm', 'json', 'xml', 'map');
$TEXTO = array('php', 'js', 'css', 'html', 'htm', 'json', 'xml', 'svg', 'map', 'htaccess', 'ini', 'conf', 'yml', 'yaml');
$PROT_NOMES = array('index.php', 'index.html', 'config.local.php', 'config.php', 'connection.php', 'database.php', 'robots.txt', 'sitemap.xml', 'php.ini', 'error_log', 'composer.json', 'composer.lock', 'gerar_hash_master.php', 'leia-me.md', 'manifest.json', 'sw.js', 'limpeza_arquivos.php');
$PULAR_DIRS = array('_lixeira', '.git', 'node_modules', 'cgi-bin', '.well-known');

function la_rel($root, $p) { return ltrim(substr(str_replace('\\', '/', $p), strlen($root)), '/'); }
function la_tam($b) { return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : number_format($b / 1024, 0, ',', '.') . ' KB'; }
function la_lista($dir, $root, $pular) {
    $out = array(); $it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), function ($f) use ($pular, $root) {
        if ($f->isLink()) { return false; }
        if ($f->isDir()) { $rel = la_rel($root, $f->getPathname()); return !in_array($f->getFilename(), $pular, true) && $rel !== 'processos/logs'; }
        return true; }));
    foreach ($it as $f) { if ($f->isFile()) { $out[] = str_replace('\\', '/', $f->getPathname()); } }
    sort($out); return $out;
}
/** Retorna array('orfaos' => [rel => [tam, tipo]], 'total' => n, 'avisos' => [...]) */
function la_escanear($root, $IMG, $COD, $TEXTO, $PROT_NOMES, $PULAR_DIRS) {
    $todos = la_lista($root, $root, $PULAR_DIRS); $idx = array(); $textos = array(); $dirsDin = array();
    // 1) índice de tokens (nomes de arquivo citados) de todos os arquivos de texto
    foreach ($todos as $p) {
        $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION)); $nome = strtolower(basename($p));
        if (!in_array($ext, $TEXTO, true) && $nome !== '.htaccess') { continue; }
        if (filesize($p) > 3145728) { continue; }
        $t = @file_get_contents($p); if ($t === false) { continue; }
        $rel = la_rel($root, $p); $textos[$rel] = strtolower($t);
        if (preg_match_all('/[\w\-%~+@]+(?:\.[\w\-%~+@]+)*/u', $textos[$rel], $m)) {
            foreach (array_unique($m[0]) as $tok) { $idx[$tok][$rel] = true; }
        }
        if ($ext === 'php' && preg_match_all('/(?:glob|scandir|opendir|DirectoryIterator|readdir)\s*\(([^;]{0,200})/i', $t, $mm)) { foreach ($mm[1] as $a) { $dirsDin[] = strtolower($a); } }
    }
    // 2) nomes de arquivos guardados no banco (fotos, banners, logos...)
    $db = array();
    foreach (array(array('banners', 'img_banner'), array('servicos', 'imagem_servico'), array('galeria', 'imagem_galeria'), array('clientes_vips', 'img_cliente_vip'), array('parceiros', 'img_parceiro'), array('recados', 'fotos'), array('agenda', 'capa_evento'), array('configuracoes_site', 'valor')) as $tc) {
        try { $r = DBRead($tc[0], '', $tc[1]); if ($r) { foreach ($r as $x) { foreach (preg_split('/[,;|]+/', (string) $x[$tc[1]]) as $n) { $n = strtolower(trim(basename($n))); if ($n !== '') { $db[$n] = true; } } } } } catch (Throwable $e) { /* tabela ausente */ }
    }
    $orf = array(); $tot = 0;
    foreach ($todos as $p) {
        $rel = la_rel($root, $p); $nome = strtolower(basename($p)); $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
        if ($nome[0] === '.' || in_array($nome, $PROT_NOMES, true)) { continue; }
        $tot++;
        if (filemtime($p) > time() - 3600) { continue; }                 // enviado há menos de 1h
        if (isset($db[$nome])) { continue; }                              // usado por um cadastro
        $chaves = array($nome, rawurlencode($nome));
        $usado = false;
        foreach ($chaves as $k) { if (isset($idx[strtolower($k)])) { foreach ($idx[strtolower($k)] as $r => $_) { if ($r !== $rel) { $usado = true; break 2; } } } }
        if (!$usado && in_array($ext, array('php', 'html', 'htm'), true)) { $stem = preg_quote(substr($nome, 0, strrpos($nome, '.')), '#'); foreach ($textos as $r => $t) { if ($r !== $rel && preg_match('#[\'"/=]' . $stem . '[\'"?\#&/]#', $t)) { $usado = true; break; } } } // links sem ".php"
        if (!$usado && (preg_match('/^(license|licence|readme|changelog|copying|notice)/i', $nome) || in_array($ext, array('ttf', 'otf', 'woff', 'woff2', 'eot', 'dic', 'dat', 'pem', 'crt'), true))) { $dd2 = strtolower(basename(dirname($rel))); if ($dd2 !== '' && $dd2 !== '.') { foreach ($textos as $r => $t) { if ($r !== $rel && (strpos($t, '/' . $dd2 . '/') !== false || strpos($t, "'" . $dd2 . "'") !== false)) { $usado = true; break; } } } } // fontes/recursos de bibliotecas usados por pasta
        if (!$usado && !preg_match('/^[\w\-.%~+@]+$/u', $nome)) { foreach ($textos as $r => $t) { if ($r !== $rel && strpos($t, $nome) !== false) { $usado = true; break; } } } // nomes com espaço
        if (!$usado) { $dd = strtolower(dirname($rel)); $base = strtolower(basename($dd)); foreach ($dirsDin as $a) { if (($dd !== '.' && strpos($a, $dd) !== false) || ($base !== '' && $base !== '.' && strpos($a, "'" . $base . "'") !== false)) { $usado = true; break; } } } // pasta lida por glob/scandir
        if ($usado) { continue; }
        $tipo = in_array($ext, $IMG, true) ? 'img' : (in_array($ext, $COD, true) ? 'cod' : 'out');
        $orf[$rel] = array(filesize($p), $tipo);
    }
    return array('orfaos' => $orf, 'total' => $tot);
}
function la_rm_dir($d) { return lixeira_rm_dir($d); }
function la_prepara_lixeira($root) { $b = $root . '/_lixeira'; if (!is_dir($b)) { @mkdir($b, 0755, true); } if (!is_file($b . '/.htaccess')) { @file_put_contents($b . '/.htaccess', "Require all denied\nDeny from all\n"); } if (!is_file($b . '/index.html')) { @file_put_contents($b . '/index.html', ''); } return is_dir($b); }
function la_lotes($root) { $o = array(); foreach (glob($root . '/_lixeira/*', GLOB_ONLYDIR) ?: array() as $d) { $n = 0; $b = 0; foreach (la_lista($d, $d, array()) as $f) { $n++; $b += filesize($f); } $o[basename($d)] = array($n, $b); } krsort($o); return $o; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $acao = post_str('acao', 20);
    if ($acao === 'mover') {
        // A lista vai num único campo (um arquivo por linha): milhares de checkboxes estourariam o max_input_vars do PHP e perderiam itens.
        $sel = isset($_POST['lista']) ? preg_split('/\r\n|\n/', (string) $_POST['lista'], -1, PREG_SPLIT_NO_EMPTY) : array();
        if (!$sel && isset($_POST['arq']) && is_array($_POST['arq'])) { $sel = $_POST['arq']; }
        if (!$sel) { ui_go('Nenhum arquivo marcado.', 'limpeza_arquivos.php', 'aviso'); }
        $e = la_escanear($root, $IMG, $COD, $TEXTO, $PROT_NOMES, $PULAR_DIRS); $mov = 0; $lote = date('Ymd-His'); $falhas = array(); $ignor = 0;
        if (!la_prepara_lixeira($root)) { ui_go('Não consegui criar a pasta _lixeira no servidor: a pasta principal do site não tem permissão de escrita para o PHP. Ajuste a permissão da pasta (755/775 e dono igual ao do PHP) e tente de novo.', 'limpeza_arquivos.php', 'erro'); }
        foreach ($sel as $rel) {
            $rel = str_replace('\\', '/', trim((string) $rel));
            if ($rel === '' || strpos($rel, '..') !== false || !isset($e['orfaos'][$rel])) { $ignor++; continue; }   // só aceita o que a varredura confirma como órfão agora
            $de = $root . '/' . $rel; $para = $root . '/_lixeira/' . $lote . '/' . $rel;
            if (!is_file($de)) { $ignor++; continue; }
            if (!is_dir(dirname($para)) && !@mkdir(dirname($para), 0755, true)) { $falhas[$rel] = 'não foi possível criar a pasta na lixeira'; continue; }
            if (@rename($de, $para)) { $mov++; continue; }
            // plano B: copia e depois apaga o original
            if (@copy($de, $para)) { if (@unlink($de)) { $mov++; continue; } @unlink($para); $falhas[$rel] = 'a pasta "' . (dirname($rel) === '.' ? 'principal' : dirname($rel)) . '" não permite apagar arquivos (permissão/dono)'; continue; }
            $falhas[$rel] = 'sem permissão para mover';
        }
        log_evento('sistema', 'limpeza_arquivos', 'Moveu ' . $mov . ' arquivo(s) sem uso para a lixeira (_lixeira/' . $lote . ')' . ($falhas ? '; ' . count($falhas) . ' falharam: ' . implode(' | ', array_slice(array_keys($falhas), 0, 5)) : '') . '.', $falhas ? 'erro' : 'aviso');
        if ($falhas) { $_SESSION['la_falhas'] = array_slice($falhas, 0, 40, true); }
        if ($mov === 0) { ui_go('Nenhum arquivo foi movido. ' . ($falhas ? count($falhas) . ' falharam por permissão do servidor (detalhes na página).' : ($ignor ? 'Os arquivos marcados já não constam como sem uso (ou foram alterados).' : '')), 'limpeza_arquivos.php', 'erro'); }
        ui_go($mov . ' arquivo(s) movido(s) para a lixeira' . ($falhas ? ', mas ' . count($falhas) . ' NÃO puderam ser movidos (permissão do servidor; veja os detalhes na página)' : '') . '. Os movidos serão apagados definitivamente em ' . LIXEIRA_DIAS . ' dias (' . date('d/m/Y', time() + LIXEIRA_DIAS * 86400) . '); até lá você pode restaurá-los.', 'limpeza_arquivos.php', $falhas ? 'aviso' : 'ok');
    }
    if ($acao === 'restaurar') {
        $lote = basename(post_str('lote', 30)); $d = $root . '/_lixeira/' . $lote; $n = 0; $pul = 0;
        if ($lote !== '' && is_dir($d)) { foreach (la_lista($d, $d, array()) as $f) { $rel = la_rel($d, $f); $dest = $root . '/' . $rel; if (file_exists($dest)) { $pul++; continue; } if ((is_dir(dirname($dest)) || @mkdir(dirname($dest), 0755, true)) && @rename($f, $dest)) { $n++; } } la_rm_dir($d); @rmdir($d); }
        log_evento('sistema', 'limpeza_arquivos', 'Restaurou ' . $n . ' arquivo(s) da lixeira (' . $lote . ').', 'aviso');
        ui_go($n . ' arquivo(s) restaurado(s)' . ($pul ? ' (' . $pul . ' já existiam e ficaram na lixeira)' : '') . '.', 'limpeza_arquivos.php', 'ok');
    }
    if ($acao === 'esvaziar') {
        $n = 0; $resta = 0; foreach (glob($root . '/_lixeira/*', GLOB_ONLYDIR) ?: array() as $d) { $n += la_rm_dir($d); @rmdir($d); if (is_dir($d)) { $resta += count(la_lista($d, $d, array())); } }
        log_evento('sistema', 'limpeza_arquivos', 'Esvaziou a lixeira (' . $n . ' arquivo(s) apagado(s) definitivamente).', 'aviso');
        ui_go($n . ' arquivo(s) apagado(s) definitivamente.' . ($resta ? ' ' . $resta . ' NÃO puderam ser apagados (permissão do servidor: ajuste o dono/permissão da pasta _lixeira).' : ''), 'limpeza_arquivos.php', $resta ? 'aviso' : 'ok');
    }
    ui_go('Ação inválida.', 'limpeza_arquivos.php', 'erro');
}

panel_head('Limpeza de arquivos', 'fa-recycle', '<a class="btn sec" href="config_site.php"><i class="fa fa-arrow-left"></i> Voltar às configurações</a>');
echo '<div class="card" style="padding:14px 18px;margin-bottom:14px">Varre o site inteiro (da pasta principal até as subpastas) e procura arquivos que <b>nenhuma página, estilo, script ou cadastro cita</b>: fotos de exclusões antigas, backups, arquivos de teste etc. Nada é apagado na hora: os marcados vão para a pasta <code>_lixeira</code> (com a mesma estrutura de pastas) e ficam lá por <b>' . LIXEIRA_DIAS . ' dias</b>: nesse período podem ser <b>restaurados</b>; depois disso são <b>apagados definitivamente</b> (automaticamente). Arquivos enviados na última hora e arquivos essenciais do sistema são ignorados.<br><small><b>Atenção:</b> arquivos de código (php, js, css) só devem ser movidos se você tem certeza — por isso vêm desmarcados.</small></div>';
if (!empty($_SESSION['la_falhas'])) { echo '<div class="card" style="padding:12px 18px;margin-bottom:14px;border-left:4px solid #c0392b"><b>Estes arquivos não puderam ser movidos (o servidor negou a permissão):</b><ul style="margin:6px 0 6px 18px">'; foreach ($_SESSION['la_falhas'] as $f => $m) { echo '<li>' . sec_h($f) . ' — <small>' . sec_h($m) . '</small></li>'; } echo '</ul><small>Solução: no servidor/FTP, deixe a pasta com permissão 755 (ou 775) e o mesmo dono do PHP (ou peça à hospedagem para ajustar). Depois repita a limpeza.</small></div>'; unset($_SESSION['la_falhas']); }
$e = la_escanear($root, $IMG, $COD, $TEXTO, $PROT_NOMES, $PULAR_DIRS); $orf = $e['orfaos'];
$tit = array('img' => 'Imagens', 'out' => 'Outros arquivos (backups, zips, textos...)', 'cod' => 'Código (php, js, css, html) — confira antes');
if (!$orf) { echo '<div class="card" style="padding:14px 18px;margin-bottom:12px"><b>Nenhum arquivo sem uso encontrado</b> entre ' . (int) $e['total'] . ' arquivos verificados. 🎉</div>'; }
else {
    $tb = 0; foreach ($orf as $o) { $tb += $o[0]; }
    echo '<form method="post" id="fLimpa" data-confirm="Mover os arquivos marcados para a lixeira? Eles ficam guardados por 30 dias (dá para restaurar) e depois são apagados definitivamente." data-ok="Mover para a lixeira" data-busy="Movendo arquivos para a lixeira…">' . csrf_field() . '<input type="hidden" name="acao" value="mover"><input type="hidden" name="lista" id="laLista">';
    echo '<div class="card" style="padding:12px 18px;margin-bottom:12px"><b>' . count($orf) . ' arquivo(s) sem uso</b> de ' . (int) $e['total'] . ' verificados · ' . la_tam($tb) . ' <span style="float:right"><a href="#" id="laTodos">marcar todos (exceto código)</a> · <a href="#" id="laNenhum">desmarcar todos</a></span></div>';
    foreach (array('img', 'out', 'cod') as $t) {
        $g = array(); foreach ($orf as $rel => $o) { if ($o[1] === $t) { $g[dirname($rel) === '.' ? '(pasta principal)' : dirname($rel)][] = $rel; } }
        if (!$g) { continue; }
        echo '<h3 class="rel-h">' . sec_h($tit[$t]) . '</h3>'; ksort($g);
        foreach ($g as $dir => $arqs) {
            echo '<details class="card" style="padding:10px 16px;margin-bottom:8px"' . (count($g) <= 3 ? ' open' : '') . '><summary><b>' . sec_h($dir) . '</b> <small>(' . count($arqs) . ')</small></summary><div style="margin-top:8px">';
            foreach ($arqs as $rel) {
                $thumb = $t === 'img' ? '<img src="../' . sec_h(str_replace('%2F', '/', rawurlencode($rel))) . '" alt="" loading="lazy" style="width:40px;height:40px;object-fit:cover;border-radius:6px;border:1px solid #ddd;margin-right:8px;vertical-align:middle">' : '';
                echo '<label style="display:flex;align-items:center;padding:3px 0"><input type="checkbox" class="la-ck" data-t="' . $t . '" value="' . sec_h($rel) . '"' . ($t === 'cod' ? '' : ' checked') . ' style="margin-right:8px">' . $thumb . '<span style="word-break:break-all">' . sec_h(basename($rel)) . ' <small style="color:#789">' . la_tam($orf[$rel][0]) . '</small></span></label>';
            }
            echo '</div></details>';
        }
    }
    echo '<div class="fbar"><button class="btn verde" type="submit"><i class="fa fa-recycle"></i> Mover marcados para a lixeira</button></div></form>';
    echo '<script>document.getElementById("fLimpa").addEventListener("submit",function(){var l=[];document.querySelectorAll(".la-ck:checked").forEach(function(c){l.push(c.value);});document.getElementById("laLista").value=l.join("\\n");},true);document.getElementById("laTodos").onclick=function(e){e.preventDefault();document.querySelectorAll(".la-ck").forEach(function(c){c.checked=c.dataset.t!=="cod";});};document.getElementById("laNenhum").onclick=function(e){e.preventDefault();document.querySelectorAll(".la-ck").forEach(function(c){c.checked=false;});};</script>';
}
$lotes = la_lotes($root);
echo '<h3 class="rel-h">Lixeira <small style="font-weight:400">(arquivos ficam ' . LIXEIRA_DIAS . ' dias e depois são apagados sozinhos)</small></h3>';
if (!$lotes) { echo '<div class="card" style="padding:12px 18px"><small>A lixeira está vazia.</small></div>'; }
else {
    foreach ($lotes as $l => $x) {
        $q = DateTime::createFromFormat('Ymd-His', $l); $quando = $q ? $q->format('d/m/Y H:i') : $l;
        echo '<div class="card" style="padding:12px 18px;margin-bottom:8px;display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap"><span><b>' . sec_h($quando) . '</b> · ' . $x[0] . ' arquivo(s) · ' . la_tam($x[1]) . '<br><small style="color:#a15c00">Apagado definitivamente em ' . date('d/m/Y', lixeira_vence_em($l)) . ' (' . max(0, (int) ceil((lixeira_vence_em($l) - time()) / 86400)) . ' dia(s))</small></span><form method="post" data-confirm="Restaurar estes arquivos para os lugares de origem?" data-ok="Restaurar" data-busy="Restaurando arquivos…">' . csrf_field() . '<input type="hidden" name="acao" value="restaurar"><input type="hidden" name="lote" value="' . sec_h($l) . '"><button class="btn sec" type="submit"><i class="fa fa-undo"></i> Restaurar</button></form></div>';
    }
    echo '<form method="post" data-confirm="Apagar DEFINITIVAMENTE tudo que está na lixeira? Isso não pode ser desfeito." data-ok="Apagar para sempre" data-busy="Apagando arquivos…">' . csrf_field() . '<input type="hidden" name="acao" value="esvaziar"><button class="btn" style="background:#c0392b;color:#fff" type="submit"><i class="fa fa-trash"></i> Esvaziar lixeira</button></form>';
}
panel_foot();
