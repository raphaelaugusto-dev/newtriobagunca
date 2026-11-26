<?php
require_once __DIR__ . '/../processos/config.php';
require_once __DIR__ . '/../processos/connection.php';
require_once __DIR__ . '/../processos/database.php';
sec_session_start();
client_remember_clear(true);   // apaga o "manter conectado" deste aparelho
sec_logout();
header('Location: ../LoginCliente');
