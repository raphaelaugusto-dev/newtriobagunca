<?php
// Conexão única e reutilizada. Erros vão para o log, nunca para a tela.
function DBConnect() {
    static $link = null;
    if ($link instanceof mysqli) { return $link; }
    mysqli_report(MYSQLI_REPORT_OFF);
    $link = @mysqli_connect(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE);
    if (!$link) {
        error_log('DB connect: ' . mysqli_connect_error());
        http_response_code(500);
        die('Serviço temporariamente indisponível.');
    }
    mysqli_set_charset($link, DB_CHARSET);
    return $link;
}
function DBClose($link = null) { /* conexão reaproveitada; fecha ao fim do script */ }
