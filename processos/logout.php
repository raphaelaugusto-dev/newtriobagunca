<?php
require_once __DIR__ . '/config.php';
if (function_exists('log_evento')) { sec_session_start(); if (isset($_SESSION['role'])) { log_evento('acessos', 'logout', 'Saiu do painel.', 'info'); } }
sec_logout();
header('Location: ../login');
