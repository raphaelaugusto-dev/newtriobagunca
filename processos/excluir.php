<?php
/** Exclusão central do painel: exige administrador logado, token CSRF e origem do próprio site. */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/database.php';
require_admin();
csrf_check();
if (!sec_same_origin()) { sec_deny(403, 'Origem não permitida.'); }

$root = dirname(__DIR__);
$map = array(
    'banner'   => array('banners', 'id_banner', 'img_banner', 'img/banners', 'Banner'),
    'servico'  => array('servicos', 'id_servico', 'imagem_servico', 'img/servicos', 'Foto'),
    'galeria'  => array('galeria', 'id_galeria', 'imagem_galeria', 'img/galeria', 'Foto'),
    'logo'     => array('clientes_vips', 'id_cliente_vip', 'img_cliente_vip', 'img/clientes_vips', 'Logo'),
    'parceiro' => array('parceiros', 'id_parceiro', 'img_parceiro', 'img/parceiros_vips', 'Indicação'),
    'recado'   => array('recados', 'id_recado', 'fotos', 'img/clientes', 'Recado'),
    'google'   => array('google_avaliacoes', 'id_aval', null, null, 'Avaliação'),
    'evento'   => array('agenda', 'id_agenda', 'capa_evento', 'img/eventos', 'Evento'),
    'usuario'  => array('usuario', 'id_usuario', null, null, 'Usuário'),
    'cliente'  => array('clientes', 'id_cli', null, null, 'Cliente'),
    'crianca'  => array('crianca_evento', 'id_crianca', null, null, 'Criança'),
);
$t = isset($_GET['t']) ? (string) $_GET['t'] : '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$back = isset($_GET['back']) && preg_match('/^[a-z0-9_]+\.php(\?[A-Za-z0-9=&_%\-]*)?$/', $_GET['back']) ? '../sistema/' . $_GET['back'] : null;
if (!isset($map[$t]) || $id < 1) { ui_go('Requisição inválida.', $back, 'erro'); }
require_once __DIR__ . '/permissoes.php';
if (!perm_can(perm_modulo_entidade($t), 'x')) { perm_negar('Você não tem permissão para excluir nesta área.'); }
list($tab, $idc, $imgc, $dir, $nome) = $map[$t];
$row = DBRead($tab, "WHERE $idc = ?", '*', array($id));
if (!$row) { ui_go($nome . ' não encontrado(a).', $back, 'aviso'); }
$row = $row[0];

if ($t === 'usuario') {
    if ($id === (int) $_SESSION['id_user']) { ui_go('Você não pode excluir o seu próprio usuário.', $back, 'aviso'); }
    if (DBCount('usuario') <= 1) { ui_go('Não é possível excluir o último usuário.', $back, 'aviso'); }
}
// só impede a exclusão se houver reserva em evento que ainda não terminou (reservas de eventos passados não bloqueiam)
if ($t === 'cliente' && DBCount('crianca_evento', 'WHERE id_cliente = ? AND id_evento IN (SELECT id_agenda FROM agenda WHERE COALESCE(NULLIF(data_final, "0000-00-00"), data_inicio) >= ?)', array($id, date('Y-m-d'))) > 0) { ui_go('Este cliente possui reservas em eventos futuros. Remova as reservas antes de excluir.', $back, 'aviso'); }
if ($t === 'evento' && DBCount('crianca_evento', 'WHERE id_evento = ?', array($id)) > 0) { ui_go('Este evento possui crianças inscritas. Remova ou remaneje as inscrições antes de excluir.', $back, 'aviso'); }
if ($t === 'crianca') { DBExecute('UPDATE agenda SET inscritos = GREATEST(inscritos - 1, 0) WHERE id_agenda = ?', array($row['id_evento'])); }

if (DBExcluir($tab, "$idc = ?", array($id))) {
    if ($imgc && $dir) { safe_unlink($root . '/' . $dir, $row[$imgc]); }
    $rot = ''; foreach (array('nome_cli', 'nome_usuario', 'evento', 'nome_crianca', 'nome_recado', 'titulo', 'nome') as $k) { if (!empty($row[$k])) { $rot = $row[$k]; break; } }
    log_evento(log_modulo_script($t), 'exclusao', 'Excluiu ' . mb_strtolower($nome) . ' #' . $id . ($rot !== '' ? ' (' . $rot . ')' : '') . '.', 'aviso');
    ui_go($nome . ' excluído(a) com sucesso!', $back, 'ok');
}
ui_go('Problema ao excluir, tente novamente!', $back, 'erro');
