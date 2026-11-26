<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/database.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { sec_deny(405, 'Método não permitido.'); }
require_once __DIR__ . '/permissoes.php'; perm_exigir('eventos', 'e');
csrf_check();
$idCrianca = isset($_POST['id_crianca']) ? (int) $_POST['id_crianca'] : 0;
$novo = isset($_POST['remanejamento']) ? (int) $_POST['remanejamento'] : 0;
$back = '../sistema/lista_evento.php?id=' . (isset($_POST['id_origem']) ? (int) $_POST['id_origem'] : 0);
$c = DBRead('crianca_evento', 'WHERE id_crianca = ?', '*', array($idCrianca));
$ev = DBRead('agenda', 'WHERE id_agenda = ?', '*', array($novo));
if (!$c || !$ev) { ui_go('Criança ou evento não encontrado.', $back, 'erro'); }
$c = $c[0]; $ev = $ev[0];
if ((int) $c['id_evento'] === $novo) { ui_go('A criança já está neste evento.', $back, 'aviso'); }
DBExecute('UPDATE agenda SET inscritos = inscritos + 1 WHERE id_agenda = ? AND inscritos < qtd', array($novo));
if (DBAffectedRows() < 1) { ui_go('Evento lotado, escolha outro evento.', $back, 'aviso'); }
DBExecute('UPDATE agenda SET inscritos = GREATEST(inscritos - 1, 0) WHERE id_agenda = ?', array($c['id_evento']));
DBUpDate('crianca_evento', array('id_evento' => $novo), 'id_crianca = ?', array($idCrianca));
ui_go('Criança remanejada com sucesso!', $back, 'ok');
