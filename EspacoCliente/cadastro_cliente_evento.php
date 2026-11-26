<?php
require_once __DIR__ . '/../processos/config.php';
require_once __DIR__ . '/../processos/connection.php';
require_once __DIR__ . '/../processos/database.php';
require_once __DIR__ . '/../processos/helpers.php';
require_client('../LoginCliente');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
csrf_check();

$idCli = (int) $_SESSION['id_cli'];                 // sempre o cliente logado (nunca vem do formulário)
$idEvent = isset($_POST['idevento']) ? (int) $_POST['idevento'] : 0;
$nomes = isset($_POST['crianca']) && is_array($_POST['crianca']) ? array_values($_POST['crianca']) : array();
$nasc  = isset($_POST['nascimento']) && is_array($_POST['nascimento']) ? array_values($_POST['nascimento']) : array();
$tea   = isset($_POST['tea']) && is_array($_POST['tea']) ? array_values($_POST['tea']) : array();
$ali   = isset($_POST['alimentar']) && is_array($_POST['alimentar']) ? array_values($_POST['alimentar']) : array();
$tipo  = isset($_POST['tipo']) && is_array($_POST['tipo']) ? array_values($_POST['tipo']) : array();

$ag = DBRead('agenda', "WHERE id_agenda = ? AND status = '1' AND local = 'Espaço Bagunça'", '*', array($idEvent));
if (!$ag) { ui_go('Evento indisponível.', 'index.php', 'erro'); }
$ag = $ag[0];
$qtd = count($nomes);
if ($qtd < 1 || $qtd > 10) { ui_go('Informe de 1 a 10 crianças.', null, 'erro'); }

$criancas = array();
for ($i = 0; $i < $qtd; $i++) {
    $n = trim((string) $nomes[$i]); $dt = data_iso(isset($nasc[$i]) ? $nasc[$i] : '');
    if ($n === '' || mb_strlen($n) > 50 || $dt === '' || $dt > date('Y-m-d')) { ui_go('Confira o nome e a data de nascimento da criança ' . ($i + 1) . '.', null, 'erro'); }
    $t = (isset($tea[$i]) && $tea[$i] === 'S') ? 'S' : 'N';
    $a = (isset($ali[$i]) && $ali[$i] === 'S') ? 'S' : 'N';
    $criancas[] = array('id_cliente' => $idCli, 'id_evento' => $idEvent, 'nome_crianca' => $n, 'nascimento' => $dt, 'tea' => $t, 'restricao_alimentar' => $a, 'tipo_restricao' => $a === 'S' ? mb_substr(trim((string) (isset($tipo[$i]) ? $tipo[$i] : '')), 0, 50) : '');
}

// Reserva as vagas de forma atômica (evita passar do limite com dois cliques simultâneos)
if ((int) $ag['qtd'] > 0) {
    DBExecute('UPDATE agenda SET inscritos = inscritos + ? WHERE id_agenda = ? AND inscritos + ? <= qtd', array($qtd, $idEvent, $qtd));
    if (DBAffectedRows() < 1) { ui_go('Não há vagas suficientes para este evento.', 'reservar.php?id=' . $idEvent, 'aviso'); }
} else {
    DBExecute('UPDATE agenda SET inscritos = inscritos + ? WHERE id_agenda = ?', array($qtd, $idEvent));
}
$ok = true;
foreach ($criancas as $c) { $c['send_email'] = 0; if (!DBCreate('crianca_evento', $c)) { $ok = false; } }
if ($ok) { ui_go('Pronto! Reserva realizada com sucesso! Você receberá um e-mail com a confirmação (verifique também o spam). Obrigado!', 'index.php', 'ok'); }
ui_go('Houve um problema ao registrar a reserva. Entre em contato conosco.', 'index.php', 'erro');
