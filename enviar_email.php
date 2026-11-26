<?php
require_once __DIR__ . '/processos/config.php';
require_once __DIR__ . '/processos/captcha.php';
sec_session_start();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: contatos'); exit; }
csrf_check();
if (!empty($_POST['website'])) { ui_go('Mensagem enviada.', 'contatos', 'ok'); } // honeypot (robôs)

$key = 'contato_' . sec_ip();
if (throttle_blocked($key, 5, 3600)) { ui_go('Muitas mensagens enviadas em pouco tempo. Tente novamente mais tarde.', null, 'aviso'); }

function post($k, $max = 200) { return mb_substr(trim(isset($_POST[$k]) ? (string) $_POST[$k] : ''), 0, $max); }
$nome = post('nome', 80); $fone = post('fone', 20); $email = post('email', 80);
$contato = post('contato_por', 30); $assunto = post('assunto', 40); $msg = post('msg', 3000); $indic = post('indicacao', 40);
$aceito = !empty($_POST['aceito']) ? 'Aceita receber informações de serviços e promoções.' : '';

if ($nome === '') { ui_go('Digite seu nome!', null, 'erro'); }
if ($fone === '') { ui_go('Digite seu telefone!', null, 'erro'); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { ui_go('Digite um e-mail válido!', null, 'erro'); }
if ($msg === '') { ui_go('Escreva sua mensagem!', null, 'erro'); }
if (!captcha_verify()) { throttle_hit($key); ui_go('Não conseguimos confirmar a verificação de segurança. Tente novamente.', null, 'erro'); }

$h = function ($s) { return nl2br(sec_h($s)); };
$corpo = "<h2 style='margin:0 0 14px;color:#065681'>Nova mensagem pelo site</h2>"
 . "<table width='100%' cellpadding='6' style='border:1px solid #d5e3ec;font-size:14px'>"
 . ""
 . "<tr><td><b>Nome:</b></td><td>" . $h($nome) . "</td></tr>"
 . "<tr><td><b>E-mail:</b></td><td>" . $h($email) . "</td></tr>"
 . "<tr><td><b>Telefone:</b></td><td>" . $h($fone) . "</td></tr>"
 . "<tr><td><b>Contato por:</b></td><td>" . $h($contato) . "</td></tr>"
 . "<tr><td><b>Assunto:</b></td><td>" . $h($assunto) . "</td></tr>"
 . "<tr><td><b>Conheceu por:</b></td><td>" . $h($indic) . "</td></tr>"
 . "<tr><td colspan='2'>" . $h($aceito) . "</td></tr>"
 . "<tr><td colspan='2'><b>Mensagem:</b><br>" . $h($msg) . "</td></tr></table>";

$subject = '=?UTF-8?B?' . base64_encode('Contato do site' . ($assunto !== '' ? ' - ' . sec_header_value($assunto) : '')) . '?=';
$ok = @mail(mail_to(), $subject, chunk_split(base64_encode(email_layout($corpo))), "MIME-Version: 1.0\r\nContent-Type: text/html; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\nFrom: Site " . sec_header_value(cfg('nome_empresa')) . " <" . sec_header_value(mail_from()) . ">\r\nReply-To: " . sec_header_value($email) . "\r\n");
throttle_hit($key);
log_evento('site', 'contato', ($ok ? 'Mensagem do formulário de contato enviada' : 'FALHA ao enviar o formulário de contato') . ' (' . $email . ').', $ok ? 'sucesso' : 'erro', array('usuario' => 'visitante'));
if ($ok) { ui_go('Enviado com sucesso! Em breve entraremos em contato.', 'contatos', 'ok'); }
trio_error_log('mail() falhou em enviar_email.php');
ui_go('Não foi possível enviar agora. Tente pelo WhatsApp ' . cfg('whatsapp') . '.', null, 'erro');
