<?php
/** Recebe a nova ordem (arrastar e soltar) e grava. Resposta JSON. */
require_once __DIR__ . '/_imagens.php';
header('Content-Type: application/json; charset=utf-8');
$cfg = array(
    'banner' => array('tab' => 'banners', 'id' => 'id_banner', 'ordem' => 'ordem_banner'),
);
$t = isset($_POST['t']) ? (string) $_POST['t'] : '';
$ids = isset($_POST['ids']) ? array_values(array_unique(array_map('intval', explode(',', (string) $_POST['ids'])))) : array();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($cfg[$t]) || !$ids) { http_response_code(400); echo '{"ok":false}'; exit; }
csrf_check();
$c = $cfg[$t];
$validos = array();
foreach (img_ordenados($c) as $r) { $validos[] = (int) $r[$c['id']]; }
if (count($ids) !== count($validos) || array_diff($ids, $validos)) { http_response_code(409); echo '{"ok":false,"erro":"lista desatualizada"}'; exit; }
img_gravar_sequencia($c, $ids);
echo '{"ok":true}';
