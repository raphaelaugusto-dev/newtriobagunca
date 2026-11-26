<?php
/** Moldura visual de TODOS os e-mails do site/sistema (logo + conteúdo + rodapé). $logo: URL ou "cid:...". */
function email_layout($corpo, $logo = null, $descadastrar = false) {
    if ($logo === null) { $logo = site_url() . '/' . cfg_logo_rel(); }
    return '<!doctype html><html><head><meta charset="utf-8"></head><body style="margin:0;background:#eaf3f9;font-family:Arial,Helvetica,sans-serif;color:#1c3347">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eaf3f9;padding:24px 10px"><tr><td align="center">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden">'
        . '<tr><td align="center" style="background:#065681;padding:18px"><img src="' . sec_h($logo) . '" alt="' . cfg_h('nome_empresa') . '" width="150" style="display:block;border:0"></td></tr>'
        . '<tr><td style="padding:28px 30px;font-size:16px;line-height:1.6">' . $corpo . '</td></tr>'
        . '<tr><td style="background:#043d5f;color:#cfe6f3;padding:18px 24px;font-size:13px;line-height:1.5" align="center">' . cfg_h('nome_empresa') . ' — ' . cfg_h('slogan') . '<br>' . cfg_h('telefone_fixo') . ' · ' . cfg_h('whatsapp') . ''
        . ($descadastrar ? '<br><br><span style="font-size:12px;color:#a9cfe4">Não quer mais receber as nossas novidades? 😢 <a href="' . sec_h(is_string($descadastrar) ? $descadastrar : '#') . '" style="color:#ffffff;text-decoration:underline">Clique aqui para sair da lista</a> e a gente para de enviar.</span>' : '') . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}
function email_botao($url, $texto) {
    return '<a href="' . sec_h($url) . '" style="display:inline-block;background:#7fb21a;color:#fff;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:10px">' . sec_h($texto) . '</a>';
}
/** Envia um e-mail HTML já dentro da moldura padrão. $replyTo opcional. */
function email_html($para, $assunto, $corpo, $replyTo = '') {
    $h = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\nFrom: " . sec_header_value(cfg('nome_empresa')) . " <" . sec_header_value(mail_from()) . ">\r\n" . ($replyTo !== '' ? 'Reply-To: ' . sec_header_value($replyTo) . "\r\n" : '');
    $ok = @mail(sec_header_value($para), '=?UTF-8?B?' . base64_encode(sec_header_value($assunto)) . '?=', chunk_split(base64_encode(email_layout($corpo))), $h);
    log_evento('emails', 'email_sistema', ($ok ? 'E-mail enviado' : 'FALHA ao enviar e-mail') . ' para ' . $para . ' — ' . $assunto, $ok ? 'sucesso' : 'erro', array('para' => $para, 'assunto' => $assunto));
    return $ok;
}

/** Avisos por e-mail para os usuários do sistema (novo comentário / novo cliente). Nunca interrompe o fluxo do site. */
function notificar_usuarios($assunto, $titulo, array $linhas, $botao = 'Abrir o painel') {
    try {
        $rows = DBRead('usuario', "WHERE email_usuario <> ''", 'nome_usuario, email_usuario');
        if (!$rows) { return; }
        $url = site_url() . '/sistema/';
        $li = '';
        foreach ($linhas as $k => $v) { $li .= '<tr><td style="padding:4px 12px 4px 0;color:#5d7487">' . sec_h($k) . '</td><td style="padding:4px 0"><b>' . sec_h($v) . '</b></td></tr>'; }
        $vistos = array();
        foreach ($rows as $u) {
            $e = trim($u['email_usuario']); $k = strtolower($e);
            if (!filter_var($e, FILTER_VALIDATE_EMAIL) || isset($vistos[$k])) { continue; }
            $vistos[$k] = 1;
            $nome = trim(strtok($u['nome_usuario'], ' '));
            $corpo = '<p style="margin:0 0 12px">Olá' . ($nome !== '' ? ', ' . sec_h($nome) : '') . '!</p><p style="margin:0 0 14px;font-size:18px;color:#065580"><b>' . sec_h($titulo) . '</b></p>'
                . '<table role="presentation" style="font-size:15px;margin-bottom:18px">' . $li . '</table>' . email_botao($url, $botao)
                . '<p style="margin:18px 0 0;font-size:12px;color:#7a8e9d">Você recebe este aviso por ser usuário do sistema do site.</p>';
            email_html($e, $assunto, $corpo);
        }
    } catch (Throwable $x) { trio_error_log('notificar_usuarios: ' . $x->getMessage()); }
}

/** E-mail com botão de link (redefinição de senha, criar acesso, boas-vindas). */
function email_com_link($para, $assunto, $nome, $texto, $botao, $url, $cabecalho = '', $aviso = true) {
    $nome = trim(strtok((string) $nome, ' '));
    $corpo = '<p style="margin:0 0 12px">Olá' . ($nome !== '' ? ', ' . sec_h($nome) : '') . '!</p><p style="margin:0 0 20px">' . $texto . '</p>' . email_botao($url, $botao)
        . '<p style="margin:20px 0 0;font-size:13px;color:#5d7487">Se o botão não funcionar, copie e cole este endereço no navegador:<br><span style="word-break:break-all">' . sec_h($url) . '</span></p>'
        . ($aviso ? '<p style="margin:14px 0 0;font-size:12px;color:#7a8e9d">Se você não fez este pedido, ignore este e-mail: nada será alterado.</p>' : '');
    return email_html($para, $assunto, $corpo);
}

/** Mensagem de boas-vindas (a mesma no cadastro feito pelo site e pelo painel). */
function cliente_texto_boas_vindas() {
    return '<b style="font-size:19px;color:#065681">Você agora faz parte da família Trio Bagunça! 🎉</b><br><br>Seu cadastro foi realizado com sucesso e, logo, logo, você vai receber as nossas informações sobre os eventos e as novidades. Fique ligado(a)!';
}
function email_boas_vindas($para, $nome, $linkAcesso = null) {
    $site = site_url() . '/';
    $txt = cliente_texto_boas_vindas();
    if ($linkAcesso) {
        $txt .= '<br><br>Para acessar o <b>Espaço do Cliente</b>, é só criar o seu usuário e a sua senha pelo botão abaixo (o link vale por 7 dias).<br><br>Você também pode visitar o nosso site: <a href="' . sec_h($site) . '">' . sec_h($site) . '</a>';
        return email_com_link($para, 'Bem-vindo(a) à família Trio Bagunça! 🎉', $nome, $txt, 'Criar meu usuário e senha', $linkAcesso, 'Trio Bagunça · Personagens, Eventos e Festas Infantis', false);
    }
    return email_com_link($para, 'Bem-vindo(a) à família Trio Bagunça! 🎉', $nome, $txt, 'Visitar o site', $site, 'Trio Bagunça · Personagens, Eventos e Festas Infantis', false);
}
/** Garante (cria/ajusta se faltar) reset_token CHAR(64) e reset_expira DATETIME em clientes e usuario (migracao.sql / migracao_3.sql). */
function reset_garantir_colunas() {
    static $feito = false; if ($feito) { return; } $feito = true;
    foreach (array('clientes', 'usuario') as $t) {
        try {
            $r = DBExecute("SHOW COLUMNS FROM $t LIKE 'reset_token'");
            $linha = ($r instanceof mysqli_result) ? mysqli_fetch_assoc($r) : null;
            if (!$linha) { DBExecute("ALTER TABLE $t ADD COLUMN reset_token CHAR(64) NULL"); }
            elseif (preg_match('/\((\d+)\)/', (string) $linha['Type'], $m) && (int) $m[1] < 64) { DBExecute("ALTER TABLE $t MODIFY reset_token CHAR(64) NULL"); }
            $r = DBExecute("SHOW COLUMNS FROM $t LIKE 'reset_expira'");
            if (!($r instanceof mysqli_result) || !mysqli_fetch_assoc($r)) { DBExecute("ALTER TABLE $t ADD COLUMN reset_expira DATETIME NULL"); }
        } catch (Throwable $e) { trio_error_log('reset_garantir_colunas ' . $t . ': ' . $e->getMessage()); }
    }
}
/** Gera o link (7 dias) para o cliente criar usuário e senha; grava o token no cliente. */
function cliente_link_acesso($idCli) {
    reset_garantir_colunas();
    $tok = bin2hex(random_bytes(32));
    if (!DBUpDate('clientes', array('reset_token' => hash('sha256', $tok), 'reset_expira' => date('Y-m-d H:i:s', time() + 7 * 86400)), 'id_cli = ?', array((int) $idCli))) { trio_error_log('cliente_link_acesso: não gravou o token (id_cli=' . (int) $idCli . ')'); return null; }
    return site_url() . '/criar_acesso?token=' . $tok;
}
