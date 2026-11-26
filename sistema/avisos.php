<?php
/** JSON dos contadores (consultado a cada minuto pelo painel). Não renova o tempo da sessão. */
require_once __DIR__ . '/../processos/config.php';
require_once __DIR__ . '/../processos/connection.php';
require_once __DIR__ . '/../processos/database.php';
require_once __DIR__ . '/../processos/helpers.php';
require_once __DIR__ . '/_avisos.php';
sec_session_start();
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
if (!(isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && isset($_SESSION['time']) && $_SESSION['time'] > time())) { http_response_code(401); echo '{"ok":false}'; exit; }
require_once __DIR__ . '/../processos/permissoes.php';
$c = avisos_contar($_SESSION['id_user']);
if (!perm_can('recados', 'v')) { $c['recados'] = 0; }
if (!perm_can('clientes', 'v')) { $c['clientes'] = 0; }
echo json_encode(array('ok' => true, 'recados' => $c['recados'], 'clientes' => $c['clientes'], 'total' => $c['recados'] + $c['clientes']));
