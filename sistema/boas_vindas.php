<?php require_once __DIR__ . '/_base.php'; require_once __DIR__ . '/_aniv.php';
$anivMes = count(aniv_do_mes((int) date('n'))); $anivHoje = count(aniv_hoje());
$n = array(
  array('banners.php', 'fa-picture-o', DBCount('banners'), 'Banners'),
  array('servicos.php', 'fa-star', DBCount('servicos'), 'Fotos de serviços'),
  array('eventos.php', 'fa-calendar', DBCount('agenda'), 'Eventos'),
  array('clientes.php', 'fa-users', DBCount('clientes'), 'Clientes'),
  array('galeria.php', 'fa-camera', DBCount('galeria'), 'Fotos na galeria'),
  array('aniversariantes.php', 'fa-birthday-cake', $anivMes, 'Aniversariantes do mês' . ($anivHoje ? ' (' . $anivHoje . ' hoje!)' : '')),
  array('recados.php?s=Não', 'fa-comments', DBCount('recados', "WHERE aprovacao = 'Não'"), 'Recados aguardando'),
);
panel_head('Bem-vindo(a), ' . $_SESSION['nome'], 'fa-home');
echo '<div class="stats">';
foreach ($n as $s) { echo '<a class="stat" href="' . sec_h($s[0]) . '"><i class="fa ' . $s[1] . '"></i><div><b>' . (int) $s[2] . '</b><span>' . sec_h($s[3]) . '</span></div></a>'; }
echo '</div>';
$alertas = aniv_alertas();
if ($alertas) {
    $j = array(); foreach ($alertas as $a) { $j[] = array('tipo' => $a['tipo'], 'resp' => isset($a['resp']) ? $a['resp'] : '', 'id' => $a['id'], 'nome' => $a['nome'], 'idade' => $a['idade'], 'email_ok' => $a['email_ok']); }
    echo '<div class="aniv-stack" id="anivStack" aria-live="polite"></div><script>window.ANIV = ' . json_encode(array('csrf' => csrf_token(), 'itens' => $j), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script><script src="js/aniv.js"></script>';
}
panel_foot();
