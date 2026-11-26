<?php
require_once __DIR__ . '/_base.php';
$per = 16; $pg = page_num();
$total = DBCount('galeria');
$rows = DBRead('galeria', 'ORDER BY id_galeria DESC LIMIT ' . (int) (($pg - 1) * $per) . ', ' . $per);
panel_head('Galeria de Fotos', 'fa-camera', panel_btn_novo('galeria_form.php', 'Cadastrar fotos'));
echo '<div class="contagem">' . $total . ' foto(s)</div>';
if (!$rows) { echo panel_vazio('Nenhuma foto cadastrada ainda.', 'fa-camera'); }
else {
    echo '<div class="fotos">'; $back = 'galeria.php' . ($pg > 1 ? '?pg=' . $pg : '');
    foreach ($rows as $r) {
        $img = '../img/galeria/' . rawurlencode($r['imagem_galeria']);
        echo '<div class="foto"><a class="th" href="' . sec_h($img) . '" data-lightbox="g"><img src="' . sec_h($img) . '" alt="" loading="lazy"></a><div class="leg"><span>#' . (int) $r['id_galeria'] . '</span>' . panel_del('galeria', $r['id_galeria'], $back, 'Deseja realmente excluir esta foto?') . '</div></div>';
    }
    echo '</div>'; panel_pager($total, $per);
}
panel_foot();
