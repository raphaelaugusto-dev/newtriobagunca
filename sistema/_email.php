<?php
require_once __DIR__ . '/../processos/descadastro.php';
/** Funções do módulo "Enviar e-mail": limpeza do HTML, montagem MIME e envio. */

const EMAIL_IMG_DIR = 'img/emails';
const EMAIL_ANEXO_MAX = 8388608;        // 8 MB por anexo
const EMAIL_ANEXO_TOTAL = 15728640;     // 15 MB no total
function email_ext_permitidas() { return array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'zip'); }

/** URL pública da raiz do site (sem barra final). */
function email_base_url() {
    return (sec_https() ? 'https' : 'http') . '://' . preg_replace('/[^A-Za-z0-9.\-:]/', '', $_SERVER['HTTP_HOST']) . BASE_URL;
}
function email_tmp_dir($id = '') {
    $d = sys_get_temp_dir() . '/trio_mail' . ($id !== '' ? '/' . $id : '');
    if (!is_dir($d)) { @mkdir($d, 0700, true); }
    return $d;
}
/* ---------- Fila de envio em massa NO BANCO (email_campanhas / email_campanha_anexos) ---------- */
const EMAIL_CHUNK = 300000; // bytes por pedaço de anexo (vira ~400 KB em base64: cabe em qualquer max_allowed_packet)
function email_camp_garantir() {
    static $feito = false; if ($feito) { return; } $feito = true;
    DBExecute('CREATE TABLE IF NOT EXISTS email_campanhas (id CHAR(20) NOT NULL, dados LONGTEXT NOT NULL, criado DATETIME NOT NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    DBExecute('CREATE TABLE IF NOT EXISTS email_campanha_anexos (id_anexo BIGINT NOT NULL AUTO_INCREMENT, campanha CHAR(20) NOT NULL, indice INT NOT NULL, parte INT NOT NULL, nome VARCHAR(255) NOT NULL, dados LONGTEXT NOT NULL, PRIMARY KEY (id_anexo), KEY idx_camp (campanha, indice, parte)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}
function email_camp_salvar($id, array $dados) {
    email_camp_garantir();
    DBExecute('DELETE FROM email_campanhas WHERE criado < ?', array(date('Y-m-d H:i:s', time() - 2 * 86400))); // limpa envios abandonados
    DBExecute('DELETE FROM email_campanha_anexos WHERE campanha NOT IN (SELECT id FROM email_campanhas)');
    return DBCreate('email_campanhas', array('id' => $id, 'dados' => json_encode($dados), 'criado' => date('Y-m-d H:i:s')));
}
function email_camp_ler($id) {
    email_camp_garantir();
    $r = DBRead('email_campanhas', 'WHERE id = ?', 'dados', array($id));
    return $r ? json_decode($r[0]['dados'], true) : null;
}
function email_camp_anexo_salvar($id, $indice, $nome, $caminho) {
    email_camp_garantir();
    $fh = fopen($caminho, 'rb'); if (!$fh) { return false; }
    $p = 0; $ok = true;
    while (!feof($fh)) { $buf = fread($fh, EMAIL_CHUNK); if ($buf === false || $buf === '') { break; } if (!DBCreate('email_campanha_anexos', array('campanha' => $id, 'indice' => $indice, 'parte' => $p++, 'nome' => $nome, 'dados' => base64_encode($buf)))) { $ok = false; break; } }
    fclose($fh); return $ok;
}
/** Remonta os anexos do banco em arquivos temporários (só durante o lote) e devolve [nome, caminho]. */
function email_camp_anexos_arquivos($id, array $lista, $dir) {
    $out = array();
    foreach ($lista as $a) {
        $arq = $dir . '/a' . (int) $a['idx'] . '.bin'; $fh = fopen($arq, 'wb'); if (!$fh) { continue; }
        $r = DBRead('email_campanha_anexos', 'WHERE campanha = ? AND indice = ? ORDER BY parte', 'dados', array($id, (int) $a['idx']));
        if ($r) { foreach ($r as $p) { fwrite($fh, base64_decode($p['dados'])); } }
        fclose($fh); $out[] = array('nome' => $a['nome'], 'caminho' => $arq);
    }
    return $out;
}
function email_camp_apagar($id) {
    DBExecute('DELETE FROM email_campanha_anexos WHERE campanha = ?', array($id));
    DBExecute('DELETE FROM email_campanhas WHERE id = ?', array($id));
}
function email_rm_dir($d) {
    if (!is_dir($d)) { return; }
    foreach (scandir($d) as $f) { if ($f !== '.' && $f !== '..') { @unlink($d . '/' . $f); } }
    @rmdir($d);
}

/** Mantém só tags/atributos seguros (o corpo vem de um editor no navegador). */
function email_sanitize($html) {
    $permit = array('p', 'br', 'div', 'span', 'b', 'strong', 'i', 'em', 'u', 'ul', 'ol', 'li', 'a', 'img', 'h1', 'h2', 'h3', 'blockquote', 'hr');
    $dom = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8"?><div id="raiz">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $raiz = $dom->getElementById('raiz');
    if (!$raiz) { return ''; }
    $base = email_base_url() . '/' . EMAIL_IMG_DIR . '/';
    $limpar = function (DOMNode $n) use (&$limpar, $permit, $base, $dom) {
        for ($i = $n->childNodes->length - 1; $i >= 0; $i--) {
            $c = $n->childNodes->item($i);
            if ($c->nodeType === XML_ELEMENT_NODE) {
                $tag = strtolower($c->nodeName);
                if (!in_array($tag, $permit, true)) {
                    if (in_array($tag, array('script', 'style', 'iframe', 'object', 'embed', 'form', 'link', 'meta'), true)) { $n->removeChild($c); continue; }
                    $limpar($c);
                    while ($c->firstChild) { $n->insertBefore($c->firstChild, $c); }
                    $n->removeChild($c); continue;
                }
                $keep = array();
                foreach (iterator_to_array($c->attributes) as $a) {
                    $nm = strtolower($a->nodeName); $v = trim($a->nodeValue);
                    if ($tag === 'a' && $nm === 'href' && preg_match('#^(https?://|mailto:)#i', $v)) { $keep['href'] = $v; }
                    elseif ($tag === 'img' && $nm === 'src' && strpos($v, $base) === 0 && preg_match('#^[A-Za-z0-9_\-]+\.(jpg|png|gif|webp)$#', substr($v, strlen($base)))) { $keep['src'] = $v; }
                    elseif ($tag === 'img' && $nm === 'alt') { $keep['alt'] = mb_substr($v, 0, 100); }
                    elseif ($nm === 'style') {
                        $ok = array();
                        foreach (explode(';', $v) as $d) {
                            if (preg_match('/^\s*(text-align)\s*:\s*(left|right|center|justify)\s*$/i', $d, $m)) { $ok[] = 'text-align:' . strtolower($m[2]); }
                            elseif (preg_match('/^\s*color\s*:\s*(#[0-9a-f]{3,6}|rgb\(\s*\d+\s*,\s*\d+\s*,\s*\d+\s*\))\s*$/i', $d, $m)) { $ok[] = 'color:' . $m[1]; }
                        }
                        if ($ok) { $keep['style'] = implode(';', $ok); }
                    }
                }
                foreach (iterator_to_array($c->attributes) as $a) { $c->removeAttribute($a->nodeName); }
                foreach ($keep as $k => $v) { $c->setAttribute($k, $v); }
                if ($tag === 'a') { $c->setAttribute('target', '_blank'); }
                if ($tag === 'img') { $c->setAttribute('style', 'max-width:100%;height:auto;border-radius:8px'); if (!isset($keep['src'])) { $n->removeChild($c); continue; } }
                $limpar($c);
            } elseif ($c->nodeType !== XML_TEXT_NODE) { $n->removeChild($c); }
        }
    };
    $limpar($raiz);
    $out = '';
    foreach ($raiz->childNodes as $c) { $out .= $dom->saveHTML($c); }
    return trim($out);
}

/** Texto simples (alternativa para clientes de e-mail sem HTML). */
function email_texto($html) {
    $t = preg_replace('#<br\s*/?>|</(p|div|li|h[1-3]|blockquote)>#i', "\n", $html);
    return trim(html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8'));
}

/** Moldura visual do e-mail (logo + conteúdo + rodapé). */
function email_moldura($corpo, $para = '') { return email_layout($corpo, 'cid:logo-trio', $para !== '' ? desc_url($para) : true); }

/** Monta e envia uma mensagem MIME (HTML + texto + imagens embutidas + anexos). */
function email_enviar($para, $assunto, $htmlCorpo, array $anexos, $raiz) {
    $b1 = 'trio_m_' . bin2hex(random_bytes(8)); $b2 = 'trio_r_' . bin2hex(random_bytes(8)); $b3 = 'trio_a_' . bin2hex(random_bytes(8));
    $base = email_base_url() . '/' . EMAIL_IMG_DIR . '/';
    $inline = array();
    $html = preg_replace_callback('#src="' . preg_quote($base, '#') . '([A-Za-z0-9_\-]+\.(?:jpg|png|gif|webp))"#', function ($m) use (&$inline) {
        $cid = 'img' . (count($inline) + 1) . '@trio';
        $inline[$cid] = $m[1];
        return 'src="cid:' . $cid . '"';
    }, $htmlCorpo);
    $html = email_moldura($html, $para);
    $partes = array();
    $mimeImg = array('jpg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp');
    $parte = function ($tipo, $nome, $cid, $dados, $disp) {
        return 'Content-Type: ' . $tipo . '; name="' . $nome . '"' . "\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: " . $disp . '; filename="' . $nome . '"' . ($cid ? "\r\nContent-ID: <" . $cid . '>' : '') . "\r\n\r\n" . chunk_split(base64_encode($dados));
    };
    $logo = cfg_logo_arquivo();
    $rel = '--' . $b2 . "\r\nContent-Type: multipart/alternative; boundary=\"" . $b3 . "\"\r\n\r\n"
        . '--' . $b3 . "\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode(email_texto($htmlCorpo) . "\n\n---\nNão quer mais receber nossas novidades? Saia da lista: " . desc_url($para))) . "\r\n"
        . '--' . $b3 . "\r\nContent-Type: text/html; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "\r\n"
        . '--' . $b3 . "--\r\n";
    if (is_file($logo)) { $rel .= '--' . $b2 . "\r\n" . $parte(cfg_logo_mime(), 'logo.' . pathinfo($logo, PATHINFO_EXTENSION), 'logo-trio', file_get_contents($logo), 'inline') . "\r\n"; }
    foreach ($inline as $cid => $arq) {
        $f = $raiz . '/' . EMAIL_IMG_DIR . '/' . $arq;
        if (is_file($f)) { $rel .= '--' . $b2 . "\r\n" . $parte($mimeImg[pathinfo($arq, PATHINFO_EXTENSION)], $arq, $cid, file_get_contents($f), 'inline') . "\r\n"; }
    }
    $rel .= '--' . $b2 . "--\r\n";
    $corpo = '--' . $b1 . "\r\nContent-Type: multipart/related; boundary=\"" . $b2 . "\"\r\n\r\n" . $rel . "\r\n";
    foreach ($anexos as $a) {
        $nome = preg_replace('/[^A-Za-z0-9._\- ]/', '_', $a['nome']);
        $corpo .= '--' . $b1 . "\r\n" . $parte('application/octet-stream', $nome, '', file_get_contents($a['caminho']), 'attachment') . "\r\n";
    }
    $corpo .= '--' . $b1 . "--\r\n";
    $headers = "MIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"" . $b1 . "\"\r\n"
        . 'From: ' . sec_header_value(cfg('nome_empresa')) . ' <' . sec_header_value(mail_from()) . ">\r\nReply-To: " . sec_header_value(mail_to()) . "\r\nList-Unsubscribe: <" . desc_url($para) . ">, <mailto:" . sec_header_value(mail_to()) . "?subject=Nao%20receber%20mais%20e-mails>\r\n";
    return @mail(sec_header_value($para), '=?UTF-8?B?' . base64_encode(sec_header_value($assunto)) . '?=', $corpo, $headers);
}

/** Clientes com e-mail válido (sem repetidos). */
function clientes_com_email($q = '', $limite = 0) {
    desc_garantir();
    $w = "WHERE email_cli <> ''"; $b = array();
    if ($q !== '') { $w .= ' AND (nome_cli LIKE ? OR email_cli LIKE ?)'; $b = array('%' . $q . '%', '%' . $q . '%'); }
    $rows = DBRead('clientes', $w . ' ORDER BY nome_cli ASC' . ($limite ? ' LIMIT ' . (int) $limite : ''), 'id_cli, nome_cli, email_cli, nao_receber_email, nao_receber_motivo', $b);
    if (!$rows) { return array(); }
    $res = array(); $idx = array();
    foreach ($rows as $r) {
        $e = trim($r['email_cli']); $k = strtolower($e);
        if (!filter_var($e, FILTER_VALIDATE_EMAIL)) { continue; }
        $sair = (int) $r['nao_receber_email'] === 1;
        if (isset($idx[$k])) { if ($sair) { $res[$idx[$k]]['optout'] = true; $res[$idx[$k]]['motivo'] = (string) $r['nao_receber_motivo']; } continue; }   // mesmo e-mail em 2 cadastros: se um saiu, vale a saída
        $idx[$k] = count($res); $res[] = array('id' => (int) $r['id_cli'], 'nome' => $r['nome_cli'], 'email' => $e, 'optout' => $sair, 'motivo' => $sair ? (string) $r['nao_receber_motivo'] : '');
    }
    return $res;
}

