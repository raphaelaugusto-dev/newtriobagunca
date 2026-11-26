<?php
/** Contadores do "sininho" do painel. "Novos clientes" = cadastrados depois da última visita do usuário à lista de clientes
 *  (guardado no banco: usuario.ultimo_cliente_visto). Se a migração SQL ainda não foi rodada, os contadores de clientes ficam em 0. */
function avisos_max_cliente() { $r = DBRead('clientes', '', 'MAX(id_cli) AS m'); return $r ? (int) $r[0]['m'] : 0; }
function avisos_marcar_clientes($uid) {
    DBUpDate('usuario', array('ultimo_cliente_visto' => avisos_max_cliente()), 'id_usuario = ?', array((int) $uid));
}
function avisos_contar($uid) {
    $u = DBRead('usuario', 'WHERE id_usuario = ?', 'ultimo_cliente_visto', array((int) $uid));
    $novos = $u ? (int) DBCount('clientes', 'WHERE id_cli > ?', array((int) $u[0]['ultimo_cliente_visto'])) : 0;
    return array('recados' => (int) DBCount('recados', 'WHERE aprovacao = ?', array('Não')), 'clientes' => $novos);
}
