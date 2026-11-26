<?php
/** Base das páginas do painel: autenticação, cabeçalho/rodapé e componentes. */
require_once __DIR__ . '/../processos/config.php';
require_once __DIR__ . '/../processos/connection.php';
require_once __DIR__ . '/../processos/database.php';
require_once __DIR__ . '/../processos/helpers.php';
sec_session_start();
if (!(isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && isset($_SESSION['time']) && $_SESSION['time'] > time())) {
    echo '<!doctype html><meta charset="utf-8"><script>top.location.href="../login";</script>'; exit;
}
$_SESSION['time'] = time() + ADMIN_TTL;
require_once __DIR__ . '/../processos/permissoes.php';
require_once __DIR__ . '/../processos/lixeira.php';
if (is_dir(dirname(__DIR__) . '/_lixeira')) { lixeira_expurgar(); }   // 1x por dia apaga o que está há mais de 30 dias na lixeira
perm_guard();

function panel_head($title, $icon = 'fa-circle', $tools = '', $head = '') {
    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">'
       . '<title>' . sec_h($title) . '</title>'
       . '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">'
       . '<link rel="stylesheet" href="../css/ui.css?v=2"><link rel="stylesheet" href="css/admin.css?v=3">'
       . '<script src="../js/jquery-1.9.0.min.js"></script><script src="../js/jquery.mask.min.js"></script><script src="../js/mask.js"></script><script src="../js/cep.js"></script><script src="../js/ui.js?v=2"></script>'
       . $head . (perm_so_leitura() ? '<script>window.__ro=1;</script>' : '') . '</head><body class="pg' . (perm_so_leitura() ? ' ro' : '') . '"><div class="wrap">'
       . '<div class="ph"><h1><i class="fa ' . sec_h($icon) . '"></i> ' . sec_h($title) . '</h1><div class="tools">' . $tools . '</div></div>';
}
function panel_foot() {
    echo '</div><script>document.addEventListener("change",function(e){var f=e.target;if(f.type!=="file")return;var n=f.parentNode.querySelector(".nome");if(n)n.textContent=f.files[0]?f.files[0].name:"Nenhum arquivo";var p=f.closest(".fld")&&f.closest(".fld").querySelector("img.prev");if(f.files[0]&&/^image/.test(f.files[0].type)){if(!p){p=document.createElement("img");p.className="prev";f.closest(".fld").appendChild(p);}p.src=URL.createObjectURL(f.files[0]);}});</script><script>(function(){var ph=document.querySelector(".ph");if(!ph||/voltar/i.test(ph.textContent))return;var r=document.referrer,ok=false;try{var u=new URL(r);ok=u.origin===location.origin&&/\/sistema\//.test(u.pathname)&&!/\/sistema\/(index\.php)?$/.test(u.pathname)&&u.pathname!==location.pathname;}catch(e){}if(!ok)return;var t=ph.querySelector(".tools");if(!t){t=document.createElement("div");t.className="tools";ph.appendChild(t);}var a=document.createElement("a");a.className="btn sec";a.href="#";a.innerHTML="<i class=\"fa fa-arrow-left\"></i> Voltar";a.onclick=function(e){e.preventDefault();history.back();};t.insertBefore(a,t.firstChild);})();</script>' . (perm_so_leitura() ? '<script>(function(){var f=/_form\.php$/.test(location.pathname),ph=document.querySelector(".ph"),b=document.createElement("div");b.style.cssText="background:#fff7e0;border:1px solid #f0d28a;color:#6b4e00;padding:10px 14px;margin:0 0 12px;border-radius:10px";b.innerHTML="<i class=\"fa fa-eye\"></i> Modo somente visualização: você não tem permissão para alterar esta área.";if(ph&&ph.parentNode){ph.parentNode.insertBefore(b,ph.nextSibling);}if(f){[].forEach.call(document.querySelectorAll("form input,form select,form textarea"),function(e){if(e.type!=="hidden"){e.disabled=true;}});[].forEach.call(document.querySelectorAll(".fbar button,.fbar [type=submit]"),function(e){e.style.display="none";});}else{[].forEach.call(document.querySelectorAll("form[method=post]"),function(x){x.style.display="none";});}})();</script>' : '') . '</body></html>';
}
function panel_btn_novo($href, $label) { if (!perm_can(isset($GLOBALS['__perm_mod']) ? $GLOBALS['__perm_mod'] : '', 'e')) { return ''; } return '<a class="btn verde" href="' . sec_h($href) . '"><i class="fa fa-plus"></i> ' . sec_h($label) . '</a>'; }
function panel_del($t, $id, $back, $msg = 'Deseja realmente excluir?') {
    if (!perm_can(perm_modulo_entidade($t), 'x')) { return ''; }
    $u = '../processos/excluir.php?t=' . urlencode($t) . '&id=' . (int) $id . '&back=' . urlencode($back);
    return '<a class="ib del" href="' . sec_h(csrf_url($u)) . '" data-confirm="' . sec_h($msg) . '" title="Excluir" aria-label="Excluir"><i class="fa fa-trash"></i></a>';
}
function panel_edit($href, $title = 'Alterar') { if (perm_so_leitura()) { return '<a class="ib" href="' . sec_h($href) . '" title="Visualizar" aria-label="Visualizar"><i class="fa fa-eye"></i></a>'; } return '<a class="ib" href="' . sec_h($href) . '" title="' . sec_h($title) . '" aria-label="' . sec_h($title) . '"><i class="fa fa-pencil"></i></a>'; }
function panel_pager($total, $per, $extra = '') {
    global $pg, $numreg, $countTotal, $pg_extra;
    $pg = page_num(); $numreg = $per; $countTotal = $total; $pg_extra = $extra;
    if ($total > 0) { echo '<div id="paginacao">'; include __DIR__ . '/../paginacao.php'; echo '</div>'; }
}
function panel_upload_field($name, $label, $required, $atual = '', $dir = '', $hint = '') {
    $h = '<div class="fld"><label class="lb2">' . sec_h($label) . ($required ? ' *' : '') . '</label><div class="upl"><label class="btn sec" for="f_' . $name . '"><i class="fa fa-camera"></i> Selecionar imagem</label>'
       . '<input type="file" name="' . $name . '" id="f_' . $name . '" accept="image/*"' . ($required ? ' required' : '') . '><span class="nome">' . ($atual ? sec_h($atual) : 'Nenhum arquivo') . '</span></div>';
    if ($atual && $dir) { $h .= '<img class="prev" src="../' . sec_h($dir) . '/' . sec_h(rawurlencode($atual)) . '" alt="">'; }
    if ($hint) { $h .= '<small>' . sec_h($hint) . '</small>'; }
    return $h . '</div>';
}
function panel_vazio($msg, $icon = 'fa-inbox') { return '<div class="card vazio"><i class="fa ' . $icon . '"></i>' . sec_h($msg) . '</div>'; }
function post_str($k, $max = 255) { return mb_substr(trim(isset($_POST[$k]) ? (string) $_POST[$k] : ''), 0, $max); }
