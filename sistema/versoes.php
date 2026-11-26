<?php require_once __DIR__ . '/_base.php';
require_once __DIR__ . '/../processos/versao.php';
panel_head('Versões do sistema', 'fa-code-fork');
echo '<div class="card" style="padding:14px 18px;margin-bottom:14px"><b>Versão atual: ' . sec_h(APP_VERSAO) . '</b><br><small>Correção de erro sobe o último número; melhoria sobe o do meio; mudança grande sobe o primeiro.</small></div>';
$tipos = array('major' => 'Grande', 'minor' => 'Melhoria', 'patch' => 'Correção');
foreach (app_changelog() as $v) {
    echo '<div class="card" style="padding:14px 18px;margin-bottom:12px"><div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><b style="font-size:18px">v' . sec_h($v[0]) . '</b><span class="lv ' . ($v[2] === 'patch' ? 'av' : ($v[2] === 'major' ? 'ok' : 'info')) . '">' . sec_h($tipos[$v[2]]) . '</span><small>' . sec_h(date('d/m/Y', strtotime($v[1]))) . '</small></div><ul style="margin:8px 0 0 18px">';
    foreach ($v[3] as $i) { echo '<li>' . sec_h($i) . '</li>'; }
    echo '</ul></div>';
}
panel_foot();
