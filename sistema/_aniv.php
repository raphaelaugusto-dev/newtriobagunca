<?php
/** Aniversariantes (clientes.nasc_cli). A lógica de datas é feita em PHP para não depender de funções do banco. */
function aniv_meses() { return array(1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'); }
function aniv_primeiro($nome) {
    $p = preg_split('/\s+/', trim((string) $nome)); $n = $p ? $p[0] : '';
    return $n === '' ? 'cliente' : mb_convert_case(mb_strtolower($n, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
}
/** Todos os clientes com data de nascimento válida, com o status em relação a HOJE (hoje | passou | futuro). */
function aniv_todos() {
    static $cache = null; if ($cache !== null) { return $cache; }
    $cache = array();
    $r = DBRead('clientes', 'WHERE nasc_cli IS NOT NULL ORDER BY nome_cli', 'id_cli, nome_cli, email_cli, cel_cli, nasc_cli');
    if (!$r) { return $cache; }
    $anoAtual = (int) date('Y'); $hojeMD = (int) date('md');
    foreach ($r as $c) {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $c['nasc_cli'], $m)) { continue; }
        $a = (int) $m[1]; $mes = (int) $m[2]; $dia = (int) $m[3];
        if ($a < 1900 || !checkdate($mes, $dia, $a)) { continue; }
        if ($mes === 2 && $dia === 29 && !checkdate(2, 29, $anoAtual)) { $dia = 28; }
        $md = $mes * 100 + $dia;
        $cache[] = array('tipo' => 'cliente', 'id_cli' => (int) $c['id_cli'], 'id' => (int) $c['id_cli'], 'nome' => $c['nome_cli'], 'email' => trim((string) $c['email_cli']), 'cel' => $c['cel_cli'],
            'mes' => $mes, 'dia' => $dia, 'idade' => $anoAtual - $a, 'md' => $md, 'status' => $md === $hojeMD ? 'hoje' : ($md < $hojeMD ? 'passou' : 'futuro'),
            'email_ok' => (bool) filter_var($c['email_cli'], FILTER_VALIDATE_EMAIL));
    }
    // filhos (clientes_filhos): o e-mail vai para o endereço do responsável
    try { $fr = DBRead('clientes_filhos', 'WHERE nasc_filho IS NOT NULL', 'id_filho, id_cli, nome_filho, nasc_filho'); } catch (Exception $e) { $fr = false; }
    if ($fr) {
        $ids = array(); foreach ($fr as $f) { $ids[(int) $f['id_cli']] = true; }
        $resp = array(); $cr = DBRead('clientes', '', 'id_cli, nome_cli, email_cli, cel_cli');
        if ($cr) { foreach ($cr as $c) { if (isset($ids[(int) $c['id_cli']])) { $resp[(int) $c['id_cli']] = $c; } } }
        foreach ($fr as $f) {
            $c = isset($resp[(int) $f['id_cli']]) ? $resp[(int) $f['id_cli']] : null; if (!$c) { continue; }
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $f['nasc_filho'], $m)) { continue; }
            $a = (int) $m[1]; $mes = (int) $m[2]; $dia = (int) $m[3];
            if ($a < 1900 || !checkdate($mes, $dia, $a)) { continue; }
            if ($mes === 2 && $dia === 29 && !checkdate(2, 29, $anoAtual)) { $dia = 28; }
            $md = $mes * 100 + $dia;
            $cache[] = array('tipo' => 'filho', 'id' => (int) $f['id_filho'], 'id_cli' => (int) $c['id_cli'], 'nome' => $f['nome_filho'], 'resp' => $c['nome_cli'],
                'email' => trim((string) $c['email_cli']), 'cel' => $c['cel_cli'], 'mes' => $mes, 'dia' => $dia, 'idade' => $anoAtual - $a, 'md' => $md,
                'status' => $md === $hojeMD ? 'hoje' : ($md < $hojeMD ? 'passou' : 'futuro'), 'email_ok' => (bool) filter_var($c['email_cli'], FILTER_VALIDATE_EMAIL));
        }
    }
    usort($cache, function ($x, $y) { return $x['md'] !== $y['md'] ? $x['md'] - $y['md'] : strcasecmp($x['nome'], $y['nome']); });
    return $cache;
}
function aniv_do_mes($mes) { return array_values(array_filter(aniv_todos(), function ($a) use ($mes) { return $a['mes'] === (int) $mes; })); }
function aniv_hoje() { return array_values(array_filter(aniv_todos(), function ($a) { return $a['status'] === 'hoje'; })); }
function aniv_por_id($id, $tipo = 'cliente') { foreach (aniv_todos() as $a) { if ($a['tipo'] === $tipo && $a['id'] === (int) $id) { return $a; } } return null; }

/** Cria sozinho (se faltar) as tabelas de controle de e-mail de aniversário (migracao_6 e migracao_8). */
function aniv_garantir_tabelas() {
    static $feito = false; if ($feito) { return; } $feito = true;
    try {
        DBExecute("CREATE TABLE IF NOT EXISTS aniversario_emails (id_cli INT NOT NULL, dia DATE NOT NULL, id_usuario INT NOT NULL DEFAULT 0, enviado_em DATETIME NULL, PRIMARY KEY (id_cli, dia)) ENGINE=InnoDB DEFAULT CHARSET=latin1");
        DBExecute("CREATE TABLE IF NOT EXISTS aniversario_emails_filhos (id_filho INT NOT NULL, dia DATE NOT NULL, id_usuario INT NOT NULL DEFAULT 0, enviado_em DATETIME NULL, PRIMARY KEY (id_filho, dia)) ENGINE=InnoDB DEFAULT CHARSET=latin1");
    } catch (Throwable $e) { trio_error_log('aniv_garantir_tabelas: ' . $e->getMessage()); }
}
/** Clientes que já receberam o e-mail de aniversário HOJE (tabela aniversario_emails; se não existir, ninguém consta como enviado). */
function aniv_enviados_hoje() {
    aniv_garantir_tabelas();
    try { $r = DBRead('aniversario_emails', 'WHERE dia = ?', 'id_cli', array(date('Y-m-d'))); } catch (Exception $e) { $r = false; }
    $o = array(); if ($r) { foreach ($r as $x) { $o[] = (int) $x['id_cli']; } } return $o;
}
function aniv_marcar_enviado($uid, $idCli) {
    try {
        if (in_array((int) $idCli, aniv_enviados_hoje(), true)) { return true; }
        $ok = DBCreate('aniversario_emails', array('id_cli' => (int) $idCli, 'dia' => date('Y-m-d'), 'id_usuario' => (int) $uid, 'enviado_em' => date('Y-m-d H:i:s')));
        if (!$ok) { trio_error_log('aniv_marcar_enviado: falha ao gravar id_cli=' . (int) $idCli); } else { log_evento('aniversarios', 'email_aniversario', 'E-mail de aniversário enviado ao cliente #' . (int) $idCli . '.', 'sucesso', array('id_cli' => (int) $idCli, 'id_usuario' => (int) $uid)); }
        return (bool) $ok;
    } catch (Exception $e) { return false; }
}
/** Aniversariantes de hoje que ainda NÃO receberam o e-mail (o alerta aparece a cada abertura da página até o envio). */
function aniv_alertas() {
    $e = aniv_enviados_hoje(); $ef = aniv_enviados_filhos_hoje();
    return array_values(array_filter(aniv_hoje(), function ($a) use ($e, $ef) { return !in_array($a['id'], $a['tipo'] === 'filho' ? $ef : $e, true); }));
}
function aniv_enviado($a) { return in_array($a['id'], $a['tipo'] === 'filho' ? aniv_enviados_filhos_hoje() : aniv_enviados_hoje(), true); }

/** Filhos que já tiveram o e-mail de aniversário enviado HOJE (tabela aniversario_emails_filhos). */
function aniv_enviados_filhos_hoje() {
    aniv_garantir_tabelas();
    try { $r = DBRead('aniversario_emails_filhos', 'WHERE dia = ?', 'id_filho', array(date('Y-m-d'))); } catch (Exception $e) { $r = false; }
    $o = array(); if ($r) { foreach ($r as $x) { $o[] = (int) $x['id_filho']; } } return $o;
}
function aniv_marcar_enviado_filho($uid, $idFilho) {
    try {
        if (in_array((int) $idFilho, aniv_enviados_filhos_hoje(), true)) { return true; }
        log_evento('aniversarios', 'email_aniversario_filho', 'E-mail de aniversário do filho #' . (int) $idFilho . ' enviado ao responsável.', 'sucesso', array('id_usuario' => (int) $uid));
        return (bool) DBCreate('aniversario_emails_filhos', array('id_filho' => (int) $idFilho, 'dia' => date('Y-m-d'), 'id_usuario' => (int) $uid, 'enviado_em' => date('Y-m-d H:i:s')));
    } catch (Exception $e) { return false; }
}
/** E-mail para o responsável sobre o aniversário do filho ({nome} = primeiro nome do responsável). */
function aniv_assunto_filho($filho) { return 'Feliz aniversário, ' . aniv_primeiro($filho) . '! Equipe Trio Bagunça deseja um dia mágico'; }
function aniv_corpo_filho($filho) {
    $f = sec_h(aniv_primeiro($filho));
    return '<h1 style="text-align:center">🎂🎈🎉</h1>'
        . '<h2 style="text-align:center;color:#1574a8">Parabéns, ' . $f . '!</h2>'
        . '<p>Olá, {nome}! Hoje é um dia muito especial: <b>' . $f . '</b> está de aniversário! 🥳</p>'
        . '<p>Toda a equipe do <b>Trio Bagunça</b> deseja um dia cheio de alegria, risadas, doces e muita diversão para o(a) ' . $f . ' e para toda a família.</p>'
        . '<p>Quando quiser comemorar com a gente, é só chamar: levamos os personagens, a brincadeira e a bagunça do bem. 🎈</p>'
        . '<p style="text-align:center">Com muito carinho,<br><b>Equipe Trio Bagunça</b> 🎂</p>';
}

/** Assunto e corpo do e-mail de aniversário (o corpo usa {nome}, trocado pelo primeiro nome no envio). */
function aniv_assunto($nome) { return 'Feliz aniversário, ' . aniv_primeiro($nome) . '! Equipe Trio Bagunça deseja um dia mágico'; }
function aniv_corpo() {
    return '<h1 style="text-align:center">🎂🎈🎉</h1>'
        . '<h2 style="text-align:center;color:#1574a8">Parabéns, {nome}!</h2>'
        . '<p style="text-align:center"><b>Hoje o dia é todo seu!</b></p>'
        . '<p>Toda a equipe do <b>Trio Bagunça</b> parou tudo (até a bagunça!) só para desejar um aniversário cheio de alegria, risadas, doces e abraços apertados. 🥳</p>'
        . '<p>Que este novo ano de vida chegue com muita saúde, momentos inesquecíveis ao lado de quem você ama e mil motivos para sorrir. E que a festa continue, porque quem faz aniversário merece comemorar o ano inteiro!</p>'
        . '<p>Obrigado por fazer parte da nossa história e por nos deixar criar tantos sorrisos ao seu lado. Quando o próximo aniversário estiver chegando, é só chamar: a gente leva os personagens, a diversão e a bagunça do bem. 🎈</p>'
        . '<p style="text-align:center">Com muito carinho,<br><b>Equipe Trio Bagunça</b> 🎂</p>';
}
