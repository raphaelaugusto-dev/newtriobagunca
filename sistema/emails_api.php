<?php
/** API JSON do módulo "Enviar e-mail" (somente administrador logado). */
define('UPLOAD_GUARD_OFF', true); // os anexos aqui não são só imagens; validados abaixo
require_once __DIR__ . '/_base.php';
require_once __DIR__ . '/_email.php';
require_once __DIR__ . '/_aniv.php';
header('Content-Type: application/json; charset=utf-8');
// qualquer erro/aviso do PHP vira JSON (nunca HTML), com o detalhe técnico separado da mensagem amigável
ob_start();
set_error_handler(function ($no, $msg, $file, $line) { if (!(error_reporting() & $no)) { return false; } throw new ErrorException($msg, 0, $no, $file, $line); });
set_exception_handler(function ($e) { log_evento('emails', 'erro_api', 'Erro no envio de e-mails: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')', 'erro'); trio_error_log('emails_api: ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine()); if (ob_get_level()) { ob_end_clean(); } http_response_code(500); echo json_encode(array('ok' => false, 'erro' => 'Não foi possível concluir o envio por um problema no servidor.', 'detalhe' => get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'), JSON_UNESCAPED_UNICODE); exit; });
register_shutdown_function(function () { $e = error_get_last(); if ($e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) { if (ob_get_level()) { ob_end_clean(); } http_response_code(500); echo json_encode(array('ok' => false, 'erro' => 'Não foi possível concluir o envio por um problema no servidor.', 'detalhe' => $e['message'] . ' (' . basename($e['file']) . ':' . $e['line'] . ')'), JSON_UNESCAPED_UNICODE); } });
function out($a, $code = 200) { if (ob_get_level()) { ob_end_clean(); } http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { out(array('ok' => false, 'erro' => 'Método inválido.'), 405); }
csrf_check();
$raiz = dirname(__DIR__);
$acao = isset($_POST['acao']) ? (string) $_POST['acao'] : '';

if ($acao === 'buscar') {
    $q = mb_substr(trim(isset($_POST['q']) ? (string) $_POST['q'] : ''), 0, 60);
    out(array('ok' => true, 'itens' => clientes_com_email($q, 30)));
}

if ($acao === 'checar') {   // o e-mail digitado pertence a um cliente que pediu para sair da lista?
    $e = trim(isset($_POST['email']) ? (string) $_POST['email'] : '');
    $o = filter_var($e, FILTER_VALIDATE_EMAIL) ? desc_optout_por_email($e) : null;
    out(array('ok' => true, 'optout' => (bool) $o, 'nome' => $o ? $o['nome'] : '', 'motivo' => $o ? $o['motivo'] : ''));
}

if ($acao === 'img') {
    $f = isset($_FILES['img']) ? $_FILES['img'] : array('error' => UPLOAD_ERR_NO_FILE);
    $up = safe_image_upload($f, $raiz . '/' . EMAIL_IMG_DIR, 'email');
    if (!$up[0]) { out(array('ok' => false, 'erro' => $up[2]), 400); }
    out(array('ok' => true, 'url' => email_base_url() . '/' . EMAIL_IMG_DIR . '/' . $up[1]));
}

if ($acao === 'preparar') {
    $assuntoRaw = isset($_POST['assunto64']) ? (string) base64_decode((string) $_POST['assunto64'], true) : (isset($_POST['assunto']) ? (string) $_POST['assunto'] : '');
    $corpoRaw = isset($_POST['corpo64']) ? (string) base64_decode((string) $_POST['corpo64'], true) : (isset($_POST['corpo']) ? (string) $_POST['corpo'] : '');
    $assunto = mb_substr(trim($assuntoRaw), 0, 150);
    $html = email_sanitize($corpoRaw);
    if ($assunto === '') { out(array('ok' => false, 'erro' => 'Informe o assunto.'), 400); }
    if (email_texto($html) === '' && strpos($html, '<img') === false) { out(array('ok' => false, 'erro' => 'Escreva a mensagem do e-mail.'), 400); }
    // destinatários (quem pediu para sair da lista NUNCA recebe; fica registrado no relatório)
    $dest = array(); $ignorados = array();
    $todosCli = clientes_com_email(); $porEmail = array();
    foreach ($todosCli as $c) { $porEmail[strtolower($c['email'])] = $c; }
    if (!empty($_POST['todos'])) { foreach ($todosCli as $c) { if ($c['optout']) { $ignorados[] = $c; } else { $dest[] = array('nome' => $c['nome'], 'email' => $c['email']); } } }
    else {
        $lista = isset($_POST['para']) && is_array($_POST['para']) ? array_slice($_POST['para'], 0, 2000) : array();
        $vistos = array();
        foreach ($lista as $e) {
            $e = trim((string) $e); $k = strtolower($e);
            if (!filter_var($e, FILTER_VALIDATE_EMAIL) || isset($vistos[$k])) { continue; }
            $vistos[$k] = 1;
            if (isset($porEmail[$k]) && $porEmail[$k]['optout']) { $ignorados[] = $porEmail[$k]; continue; }
            $dest[] = array('nome' => isset($porEmail[$k]) ? $porEmail[$k]['nome'] : '', 'email' => $e);
        }
    }
    if (!$dest && $ignorados) { out(array('ok' => false, 'erro' => 'Os destinatários escolhidos pediram para não receber mais e-mails, então nada foi enviado.'), 400); }
    if (!$dest) { out(array('ok' => false, 'erro' => 'Escolha pelo menos um destinatário.'), 400); }
    // anexos
    $id = bin2hex(random_bytes(10)); $dir = email_tmp_dir($id); $anexos = array(); $total = 0;
    $limpa = function () use ($id, $dir) { email_camp_apagar($id); email_rm_dir($dir); };
    if (isset($_FILES['anexos']) && is_array($_FILES['anexos']['name'])) {
        if (count($_FILES['anexos']['name']) > 10) { $limpa(); out(array('ok' => false, 'erro' => 'No máximo 10 anexos.'), 400); }
        foreach ($_FILES['anexos']['name'] as $i => $nome) {
            if ($_FILES['anexos']['error'][$i] === UPLOAD_ERR_NO_FILE) { continue; }
            $tmp = $_FILES['anexos']['tmp_name'][$i]; $sz = (int) $_FILES['anexos']['size'][$i];
            $ext = strtolower(pathinfo((string) $nome, PATHINFO_EXTENSION));
            if ($_FILES['anexos']['error'][$i] !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) { $limpa(); out(array('ok' => false, 'erro' => 'Falha ao enviar o anexo "' . $nome . '".'), 400); }
            if (!in_array($ext, email_ext_permitidas(), true)) { $limpa(); out(array('ok' => false, 'erro' => 'Tipo de anexo não permitido: ' . $nome), 400); }
            if ($sz > EMAIL_ANEXO_MAX) { $limpa(); out(array('ok' => false, 'erro' => 'O anexo "' . $nome . '" passa de 8 MB.'), 400); }
            $total += $sz;
            if ($total > EMAIL_ANEXO_TOTAL) { $limpa(); out(array('ok' => false, 'erro' => 'Os anexos juntos passam de 15 MB.'), 400); }
            if (!email_camp_anexo_salvar($id, count($anexos), basename((string) $nome), $tmp)) { $limpa(); out(array('ok' => false, 'erro' => 'Não foi possível guardar o anexo "' . $nome . '" no banco de dados.'), 500); }
            $anexos[] = array('nome' => basename((string) $nome), 'idx' => count($anexos));
        }
    }
    // histórico no banco (se a tabela ainda não existir, o envio segue normalmente)
    $logId = 0;
    if (DBCreate('emails_enviados', array('id_usuario' => (int) $_SESSION['id_user'], 'assunto' => $assunto, 'total_dest' => count($dest), 'enviados' => 0, 'falhas' => 0, 'todos_clientes' => !empty($_POST['todos']) ? 1 : 0, 'qtd_anexos' => count($anexos), 'concluido' => 0, 'data_envio' => date('Y-m-d H:i:s')))) { $logId = (int) DBInsertId(); }
    foreach ($ignorados as $ig) { try { DBCreate('emails_ignorados', array('id_email' => (int) $logId, 'id_cli' => (int) $ig['id'], 'nome' => $ig['nome'], 'email' => $ig['email'], 'motivo' => $ig['motivo'] !== '' ? $ig['motivo'] : 'Pediu para não receber mais e-mails', 'assunto' => $assunto, 'criado' => date('Y-m-d H:i:s'))); } catch (Throwable $e) { /* tabela ainda não existe */ } }
    email_rm_dir($dir);
    if (!email_camp_salvar($id, array('log' => $logId, 'assunto' => $assunto, 'html' => $html, 'dest' => $dest, 'aniv' => isset($_POST['aniv']) ? (int) $_POST['aniv'] : 0, 'anivf' => isset($_POST['anivf']) ? (int) $_POST['anivf'] : 0, 'anexos' => $anexos, 'criada' => time()))) { $limpa(); out(array('ok' => false, 'erro' => 'Não foi possível preparar o envio no banco de dados.'), 500); }
    log_evento('emails', 'campanha_criada', 'Envio iniciado: "' . $assunto . '" para ' . count($dest) . ' destinatário(s)' . (!empty($_POST['todos']) ? ' (todos os clientes)' : '') . ', ' . count($anexos) . ' anexo(s).', 'info', array('assunto' => $assunto, 'total' => count($dest)));
    out(array('ok' => true, 'id' => $id, 'total' => count($dest), 'ignorados' => count($ignorados)));
}

if ($acao === 'enviar') {
    $id = isset($_POST['id']) ? (string) $_POST['id'] : '';
    $c = preg_match('/^[a-f0-9]{20}$/', $id) ? email_camp_ler($id) : null;
    if (!$c) { out(array('ok' => false, 'erro' => 'Envio não encontrado. Recomece.'), 404); }
    $dir = email_tmp_dir($id);
    $ini = max(0, (int) (isset($_POST['inicio']) ? $_POST['inicio'] : 0));
    $lote = array_slice($c['dest'], $ini, 10); $t0 = microtime(true);
    $anexos = array();
    $anexos = email_camp_anexos_arquivos($id, $c['anexos'], $dir);
    @set_time_limit(120);
    $falhas = array(); $ok = 0;
    $feitos = 0;
    foreach ($lote as $d) {
        if ($feitos > 0 && microtime(true) - $t0 > 12) { break; } // evita estourar o tempo do servidor: o restante vai no próximo lote
        $feitos++;
        $primeiro = $d['nome'] !== '' ? mb_convert_case(strtok($d['nome'], ' '), MB_CASE_TITLE, 'UTF-8') : '';
        $html = str_replace(array('{nome}', '{NOME}'), sec_h($primeiro !== '' ? $primeiro : 'cliente'), $c['html']);
        if (email_enviar($d['email'], $c['assunto'], $html, $anexos, $raiz)) {
            $ok++;
            // e-mail de aniversário enviado ao aniversariante de hoje: o alerta deixa de aparecer
            if (!empty($c['anivf'])) { $an = aniv_por_id($c['anivf'], 'filho'); if ($an && $an['status'] === 'hoje' && strtolower($an['email']) === strtolower($d['email'])) { aniv_marcar_enviado_filho($_SESSION['id_user'], $an['id']); } }
            if (!empty($c['aniv'])) { $an = aniv_por_id($c['aniv']); if ($an && $an['status'] === 'hoje' && strtolower($an['email']) === strtolower($d['email'])) { aniv_marcar_enviado($_SESSION['id_user'], $an['id']); } }
        } else { $falhas[] = $d['email']; }
    }
    email_rm_dir($dir); // arquivos temporários do lote (a fila fica no banco)
    $prox = $ini + $feitos; $fim = $prox >= count($c['dest']);
    if (!empty($c['log'])) { DBExecute('UPDATE emails_enviados SET enviados = enviados + ?, falhas = falhas + ?, concluido = ? WHERE id_email = ?', array($ok, count($falhas), $fim ? 1 : 0, (int) $c['log'])); }
    foreach ($falhas as $fe) { log_evento('emails', 'email_falhou', 'FALHA ao enviar para ' . $fe . ' — ' . $c['assunto'], 'erro', array('para' => $fe, 'assunto' => $c['assunto'])); }
    if ($fim) { email_camp_apagar($id); log_evento('emails', 'campanha_concluida', 'Envio concluído: "' . $c['assunto'] . '" (' . count($c['dest']) . ' destinatário(s)).', 'sucesso', array('assunto' => $c['assunto'])); }
    out(array('ok' => true, 'enviados' => $ok, 'falhas' => $falhas, 'proximo' => $prox, 'total' => count($c['dest']), 'fim' => $fim));
}
out(array('ok' => false, 'erro' => 'Ação inválida.'), 400);
