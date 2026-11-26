<?php
// Notificação do PagSeguro (callback servidor-a-servidor). Configure esta URL no painel do PagSeguro.
require_once __DIR__ . '/../processos/config.php';
require_once __DIR__ . '/../processos/connection.php';
require_once __DIR__ . '/../processos/database.php';
require_once __DIR__ . '/PagSeguro.class.php';
if (isset($_POST['notificationType']) && $_POST['notificationType'] === 'transaction' && !empty($_POST['notificationCode'])) {
    $ps = new PagSeguro();
    $r = $ps->executeNotification(array('notificationCode' => preg_replace('/[^A-Za-z0-9\-]/', '', $_POST['notificationCode'])));
    if ($r && isset($r->status) && ((int) $r->status === 3 || (int) $r->status === 4) && !empty($r->code)) {
        DBUpDate('ingressos', array('status' => (string) $r->status), 'id_transacao = ?', array((string) $r->code));
    }
}
http_response_code(200);
