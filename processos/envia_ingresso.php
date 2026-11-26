<?php
/** Envia o e-mail de confirmação das reservas ainda não notificadas. Chame por cron: envia_ingresso.php?key=CRON_KEY */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/helpers.php';
require_admin_or_cron();
require_once __DIR__ . '/permissoes.php'; perm_exigir('eventos', 'e');
header('Content-Type: text/plain; charset=utf-8');

$pend = DBRead('crianca_evento', 'WHERE send_email = 0', '*');
if (!$pend) { echo "Nada a enviar.\n"; exit; }
$h = function ($s) { return sec_h($s); };
foreach ($pend as $c) {
    $cli = DBRead('clientes', 'WHERE id_cli = ?', '*', array($c['id_cliente']));
    $ev  = DBRead('agenda', 'WHERE id_agenda = ?', '*', array($c['id_evento']));
    if (!$cli || !$ev) { continue; }
    $cli = $cli[0]; $ev = $ev[0];
    $idade = ($c['nascimento'] && $c['nascimento'] !== '0000-00-00') ? (new DateTime($c['nascimento']))->diff(new DateTime('today'))->y . ' anos' : '-';
    $valor = ((float) $ev['valor'] == 0) ? 'Grátis!' : moeda_br($ev['valor']);
    $msg = "<h2 style='margin:0 0 14px;color:#065681;text-align:center'>Confirmação de evento 🎟️</h2>"
      . "<p>O Trio Bagunça confirma:</p><p>Você acaba de garantir passagem para o Espaço Bagunça!</p>"
      . "<p>Fique atento às informações sobre a data e o horário de início e fim das atividades.</p>"
      . "<p>Atenção, este ingresso não dá direito a reembolso, então caso a criança informada não possa ir, você tem até 24 horas do evento para colocar outra criança em seu lugar, ou então, reagendar para uma atividade futura de igual valor.</p>"
      . "<p>O não cumprimento deste passo acarretará na perda do valor.</p>"
      . "<p>Nossa loja possui muita diversão e segurança, acompanhe tudo pelo sistema de câmera na recepção, caso deseje.</p>"
      . "<p>O espaço das atividades é exclusivo para as crianças. Contamos com banheiro privativo na própria loja, sistema de energia elétrica inteligente à prova de choque, cozinha completa para refeições quando a atividade assim estabelecer e muito mais!</p>"
      . "<p>Venha conhecer e se apaixonar por essa nova forma de brincar.</p>"
      . "<div style='border:1px solid #b7d3e4;background:#f3f9fd;border-radius:10px;padding:14px'><div style='font-size:20px;font-weight:bold;text-align:center'>" . $h($ev['evento']) . "</div>"
      . "<p><b>Responsável:</b> " . $h($cli['nome_cli']) . " &nbsp; <b>CPF:</b> " . $h($cli['cpf_cli']) . "</p>"
      . "<p><b>Criança:</b> " . $h($c['nome_crianca']) . " &nbsp; <b>Idade:</b> " . $h($idade) . "</p>"
      . "<p style='text-align:center;font-size:18px;border-top:1px solid #b7d3e4;border-bottom:1px solid #b7d3e4;padding:8px'>" . data_br($ev['data_inicio']) . " - " . semana_pt($ev['data_inicio']) . " das " . $h($ev['hora_inicio']) . " às " . $h($ev['hora_termino']) . "</p>"
      . "<p><b>Local:</b> " . $h($ev['local']) . "</p><p><b>Valor:</b> " . $h($valor) . "</p></div>";
    if (email_html($cli['email_cli'], 'Confirmação de Evento', $msg)) {
        DBUpDate('crianca_evento', array('send_email' => 1), 'id_crianca = ?', array($c['id_crianca']));
        echo 'Enviado para ' . $cli['nome_cli'] . "\n";
    } else { echo 'Falha ao enviar para ' . $cli['nome_cli'] . "\n"; }
}
