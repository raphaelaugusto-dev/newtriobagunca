<?php require_once __DIR__ . '/_base.php'; require_once __DIR__ . '/../processos/google.php';
google_garantir_tabelas();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = isset($_POST['acao']) ? (string) $_POST['acao'] : '';
    if ($a === 'config') {
        cfg_set('google_place_id', post_str('place_id', 120)); cfg_set('google_link_ver', post_str('link_ver', 500)); cfg_set('google_link_avaliar', post_str('link_avaliar', 500));
        cfg_set('google_intervalo', (string) max(2, min(30, (int) post_str('intervalo', 3)))); cfg_set('google_qtd', (string) max(1, min(6, (int) post_str('qtd', 4))));
        cfg_set('google_ativo', !empty($_POST['ativo']) ? '1' : '0');
        $k = isset($_POST['api_key']) ? trim((string) $_POST['api_key']) : ''; if ($k !== '') { cfg_set('google_api_key', mb_substr($k, 0, 120)); }
        if (!empty($_POST['limpar_key'])) { cfg_set('google_api_key', ''); }
        log_evento('google', 'config_salva', 'Configurações das avaliações do Google alteradas.', 'sucesso');
        ui_go('Configurações salvas!', 'google.php', 'ok');
    }
    if ($a === 'sync') { list($ok, $msg, $n) = google_sincronizar(); log_evento('google', $ok ? 'sincronizou' : 'sync_falhou', $msg, $ok ? 'sucesso' : 'erro'); ui_go($msg, 'google.php', $ok ? 'ok' : 'erro'); }
    if ($a === 'toggle') { $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0); $r = DBRead('google_avaliacoes', 'WHERE id_aval = ?', 'ativo, autor', array($id)); if ($r) { DBUpDate('google_avaliacoes', array('ativo' => $r[0]['ativo'] ? 0 : 1), 'id_aval = ?', array($id)); log_evento('google', $r[0]['ativo'] ? 'ocultou' : 'exibiu', ($r[0]['ativo'] ? 'Avaliação ocultada do site: ' : 'Avaliação exibida no site: ') . $r[0]['autor'], 'info'); } ui_go($r ? ($r[0]['ativo'] ? 'Avaliação ocultada do site.' : 'Avaliação publicada no site.') : 'Avaliação não encontrada.', 'google.php?' . http_build_query(array('pg' => page_num())), $r ? 'ok' : 'erro'); }
}
$per = 10; $pg = page_num();
$total = DBCount('google_avaliacoes'); $ativas = DBCount('google_avaliacoes', 'WHERE ativo = 1');
$rows = DBRead('google_avaliacoes', 'ORDER BY id_aval DESC LIMIT ' . (int) (($pg - 1) * $per) . ', ' . $per);
panel_head('Avaliações do Google', 'fa-google', '<form method="post" style="margin:0">' . csrf_field() . '<input type="hidden" name="acao" value="sync"><button class="btn sec" type="submit" data-loading="Sincronizando…"><i class="fa fa-refresh"></i> Sincronizar com o Google</button></form>' . panel_btn_novo('google_form.php', 'Nova avaliação'));
$media = cfg_get('google_nota_media'); $totG = cfg_get('google_total'); $sync = cfg_get('google_sync_em');
echo '<div class="contagem">' . $total . ' avaliação(ões) cadastrada(s), ' . $ativas . ' visível(is) no site' . ($media !== '' ? ' · nota no Google: <b>' . sec_h($media) . '</b>' . ($totG !== '' ? ' (' . (int) $totG . ' avaliações)' : '') : '') . ($sync !== '' ? ' · última sincronização: ' . date('d/m/Y H:i', strtotime($sync)) : '') . '</div>';
$v = function ($k, $p = '') { return sec_h(cfg_get($k, $p)); };
echo '<details class="card" style="margin-bottom:16px"' . (cfg_get('google_place_id') === '' ? ' open' : '') . '><summary style="cursor:pointer;font-weight:700"><i class="fa fa-cog"></i> Configurações</summary><form method="post" autocomplete="off" style="margin-top:14px">' . csrf_field() . '<input type="hidden" name="acao" value="config"><div class="fgrid">'
   . '<div class="fld m12"><label class="lb2"><input type="checkbox" name="ativo" value="1"' . (cfg_get('google_ativo', '1') !== '0' ? ' checked' : '') . '> Mostrar o bloco de avaliações do Google na página inicial</label></div>'
   . '<div class="fld m6"><label class="lb2">Place ID da empresa no Google</label><input class="inp" type="text" name="place_id" maxlength="120" value="' . $v('google_place_id') . '"><small>Só para a sincronização automática. Veja o passo a passo no LEIA-ME.</small></div>'
   . '<div class="fld m6"><label class="lb2">Chave da API (Google Places)</label><input class="inp" type="password" name="api_key" maxlength="120" placeholder="' . (cfg_get('google_api_key') !== '' ? '•••••••• (já salva — preencha só para trocar)' : '') . '" autocomplete="new-password">' . (cfg_get('google_api_key') !== '' ? '<small><label><input type="checkbox" name="limpar_key" value="1"> Remover a chave salva</label></small>' : '') . '</div>'
   . '<div class="fld m6"><label class="lb2">Link "Ver todas as avaliações"</label><input class="inp" type="url" name="link_ver" maxlength="500" value="' . $v('google_link_ver') . '"></div>'
   . '<div class="fld m6"><label class="lb2">Link "Avaliar no Google"</label><input class="inp" type="url" name="link_avaliar" maxlength="500" value="' . $v('google_link_avaliar') . '"></div>'
   . '<div class="fld m6"><label class="lb2">Trocar a cada (segundos)</label><input class="inp" type="number" name="intervalo" min="2" max="30" value="' . $v('google_intervalo', '3') . '"></div>'
   . '<div class="fld m6"><label class="lb2">Quantas avaliações aparecem ao mesmo tempo (computador)</label><input class="inp" type="number" name="qtd" min="1" max="6" value="' . $v('google_qtd', '4') . '"></div>'
   . '</div><div class="fbar"><button class="btn verde" type="submit"><i class="fa fa-check"></i> Salvar configurações</button></div></form></details>';
if (!$rows) { echo panel_vazio('Nenhuma avaliação cadastrada. Clique em "Nova avaliação" ou configure e sincronize com o Google.', 'fa-google'); }
else {
    $back = 'google.php?' . http_build_query(array('pg' => $pg));
    foreach ($rows as $r) {
        $est = str_repeat('★', (int) $r['nota']) . str_repeat('☆', 5 - (int) $r['nota']);
        echo '<div class="rec"' . ($r['ativo'] ? '' : ' style="opacity:.6"') . '><div class="corpo"><b>' . sec_h($r['autor']) . '</b> <span style="color:#e6a700;letter-spacing:2px">' . $est . '</span><span class="meta">' . sec_h($r['quando'] ?: ($r['data_aval'] ? date('d/m/Y', strtotime($r['data_aval'])) : '')) . ' · ' . ($r['origem'] === 'a' ? 'importada do Google' : 'cadastrada manualmente') . ($r['ativo'] ? '' : ' · <b>oculta no site</b>') . '</span><p>' . nl2br(sec_h($r['texto'])) . '</p><div class="acoes">'
           . '<form method="post" style="margin:0">' . csrf_field() . '<input type="hidden" name="acao" value="toggle"><input type="hidden" name="id" value="' . (int) $r['id_aval'] . '"><button class="btn sec peq" type="submit"><i class="fa ' . ($r['ativo'] ? 'fa-eye-slash' : 'fa-eye') . '"></i> ' . ($r['ativo'] ? 'Ocultar' : 'Exibir') . '</button></form>'
           . panel_edit('google_form.php?id=' . (int) $r['id_aval']) . panel_del('google', $r['id_aval'], $back, 'Excluir esta avaliação?') . '</div></div></div>';
    }
    panel_pager($total, $per);
}
panel_foot();
