<?php
/** Mantém a sessão do painel viva enquanto o usuário está ativo (chamado pelo navegador). */
require_once __DIR__ . '/../processos/config.php';
require_admin();   // renova o prazo de ADMIN_IDLE; se expirou, responde 401
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
echo '{"ok":true}';
