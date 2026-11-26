<?php
/**
 * Camada de banco com consultas preparadas.
 * Uso: DBRead('tabela', 'WHERE id = ?', '*', array($id));
 * Valores SEMPRE em $bind; nomes de tabela/coluna são validados.
 */
function DBIdent($name) {
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) { throw new InvalidArgumentException('Identificador inválido'); }
    return $name;
}
function DBFields($fields) {
    if ($fields === '*' || $fields === null) { return '*'; }
    $out = array();
    foreach (explode(',', $fields) as $f) {
        $f = trim($f);
        if ($f === '*' || preg_match('/^(COUNT|MAX|MIN|AVG|SUM)\(\*?\w*\)(\s+AS\s+\w+)?$/i', $f)) { $out[] = $f; continue; }
        $out[] = DBIdent($f);
    }
    return implode(', ', $out);
}
/* Garante a coluna de estrelas em recados (auto-correção) */
function recados_garantir_coluna() {
    static $ok = false; if ($ok) { return; } $ok = true;
    try { $r = DBExecute('SELECT estrelas FROM recados LIMIT 1'); } catch (Throwable $e) { $r = false; }
    if ($r === false) { try { DBExecute('ALTER TABLE recados ADD COLUMN estrelas TINYINT NOT NULL DEFAULT 0'); } catch (Throwable $e) { } }
}
function estrelas_html($n) {
    $n = max(0, min(5, (int) $n)); if (!$n) { return ''; }
    $h = '<span class="rec-estrelas" title="' . $n . ' de 5 estrelas" aria-label="' . $n . ' de 5 estrelas">';
    for ($i = 1; $i <= 5; $i++) { $h .= '<i class="' . ($i <= $n ? 'on' : '') . '">&#9733;</i>'; }
    return $h . '</span>';
}
function DBExecute($query, array $bind = array()) {
    $link = DBConnect();
    $stmt = mysqli_prepare($link, $query);
    if (!$stmt) { if (strpos($query, 'logs_sistema') !== false) { error_log('DB prepare: ' . mysqli_error($link) . ' | ' . $query); } if (strpos($query, 'logs_sistema') === false) { log_evento('sistema', 'erro_banco', 'Erro de banco (prepare): ' . mysqli_error($link) . ' | ' . mb_substr(preg_replace('/\s+/', ' ', $query), 0, 160), 'erro'); } return false; }
    if ($bind) {
        $types = str_repeat('s', count($bind));
        $refs = array();
        foreach (array_values($bind) as $i => $v) { $bind[$i] = ($v === null) ? null : (string) $v; $refs[] = &$bind[$i]; }
        array_unshift($refs, $types);
        call_user_func_array(array($stmt, 'bind_param'), $refs);
    }
    if (!mysqli_stmt_execute($stmt)) { if (strpos($query, 'logs_sistema') !== false) { error_log('DB exec: ' . mysqli_stmt_error($stmt) . ' | ' . $query); } if (strpos($query, 'logs_sistema') === false) { log_evento('sistema', 'erro_banco', 'Erro de banco: ' . mysqli_stmt_error($stmt) . ' | ' . mb_substr(preg_replace('/\s+/', ' ', $query), 0, 160), 'erro'); } mysqli_stmt_close($stmt); return false; }
    $res = mysqli_stmt_get_result($stmt);
    $GLOBALS['__db_affected'] = mysqli_stmt_affected_rows($stmt);
    $GLOBALS['__db_insert_id'] = mysqli_stmt_insert_id($stmt);
    mysqli_stmt_close($stmt);
    return ($res instanceof mysqli_result) ? $res : true;
}
function DBInsertId()    { return isset($GLOBALS['__db_insert_id']) ? $GLOBALS['__db_insert_id'] : 0; }
function DBAffectedRows(){ return isset($GLOBALS['__db_affected']) ? $GLOBALS['__db_affected'] : 0; }

function DBRead($table, $params = null, $fields = '*', array $bind = array()) {
    $q = 'SELECT ' . DBFields($fields) . ' FROM ' . DBIdent($table) . ($params ? ' ' . $params : '');
    $res = DBExecute($q, $bind);
    if (!($res instanceof mysqli_result) || !mysqli_num_rows($res)) { return false; }
    $data = array();
    while ($row = mysqli_fetch_assoc($res)) { $data[] = $row; }
    return $data;
}
function DBCount($table, $params = null, array $bind = array()) {
    $res = DBExecute('SELECT COUNT(*) AS n FROM ' . DBIdent($table) . ($params ? ' ' . $params : ''), $bind);
    if (!($res instanceof mysqli_result)) { return 0; }
    $r = mysqli_fetch_assoc($res);
    return (int) $r['n'];
}
function DBCreate($table, array $data) {
    $cols = array(); foreach (array_keys($data) as $c) { $cols[] = DBIdent($c); }
    $q = 'INSERT INTO ' . DBIdent($table) . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
    return DBExecute($q, array_values($data)) !== false;
}
function DBUpDate($table, array $data, $where = null, array $bind = array()) {
    $set = array(); foreach (array_keys($data) as $c) { $set[] = DBIdent($c) . ' = ?'; }
    $q = 'UPDATE ' . DBIdent($table) . ' SET ' . implode(', ', $set) . ($where ? ' WHERE ' . $where : '');
    return DBExecute($q, array_merge(array_values($data), $bind)) !== false;
}
function DBExcluir($table, $where = null, array $bind = array()) {
    return DBExecute('DELETE FROM ' . DBIdent($table) . ($where ? ' WHERE ' . $where : ''), $bind) !== false;
}
