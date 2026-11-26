<?php
/**
 * Descadastro de e-mails (opt-out): o cliente clica no link do rodapé do e-mail, escolhe o motivo e deixa de receber
 * os e-mails enviados pelo módulo "Enviar e-mail". E-mails essenciais (recuperar senha, acesso) continuam sendo enviados.
 */
if (defined('DESCADASTRO_LOADED')) { return; }
define('DESCADASTRO_LOADED', true);

function desc_motivos() {
    return array(
        'excesso'     => 'Recebo e-mails demais',
        'interesse'   => 'Não tenho mais interesse nos serviços',
        'filhos'      => 'Meus filhos já cresceram',
        'nao_cadastrei' => 'Não me lembro de ter me cadastrado',
        'irrelevante' => 'O conteúdo não é relevante para mim',
        'outro_canal' => 'Prefiro ser avisado por outro canal (WhatsApp, redes sociais)',
        'outro'       => 'Outro motivo',
    );
}
/** Garante as colunas/tabela necessárias (auto-reparo; a migracao.sql também cria). */
function desc_garantir() {
    static $ok = null; if ($ok !== null) { return; } $ok = true;
    try { $r = DBExecute('SELECT nao_receber_email, nao_receber_motivo, nao_receber_data FROM clientes LIMIT 1'); } catch (Throwable $e) { $r = false; }
    if ($r === false) {
        foreach (array('nao_receber_email TINYINT(1) NOT NULL DEFAULT 0', 'nao_receber_motivo VARCHAR(255) NULL', 'nao_receber_data DATETIME NULL') as $c) { try { DBExecute('ALTER TABLE clientes ADD COLUMN ' . $c); } catch (Throwable $e2) { /* já existe */ } }
    }
    try { $r = DBExecute('SELECT id_ign FROM emails_ignorados LIMIT 1'); } catch (Throwable $e) { $r = false; }
    if ($r === false) { try { DBExecute("CREATE TABLE IF NOT EXISTS emails_ignorados (id_ign INT NOT NULL AUTO_INCREMENT, id_email INT NOT NULL DEFAULT 0, id_cli INT NOT NULL DEFAULT 0, nome VARCHAR(150) NULL, email VARCHAR(150) NULL, motivo VARCHAR(255) NULL, assunto VARCHAR(150) NULL, criado DATETIME NOT NULL, PRIMARY KEY (id_ign), KEY idx_ign_email (id_email), KEY idx_ign_criado (criado)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); } catch (Throwable $e2) { /* ignora */ } }
}
function desc_secret() { return hash('sha256', DB_PASSWORD . '|' . DB_DATABASE . '|trio-descadastro'); }
function desc_b64($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function desc_unb64($s) { $r = base64_decode(strtr((string) $s, '-_', '+/'), true); return $r === false ? '' : $r; }
function desc_token($email) { return substr(hash_hmac('sha256', strtolower(trim($email)), desc_secret()), 0, 32); }
/** Link único do descadastro para um e-mail (não precisa de login). */
function desc_url($email) { return site_url() . '/descadastrar?e=' . desc_b64(strtolower(trim($email))) . '&t=' . desc_token($email); }
function desc_email_do_link($e, $t) { $m = strtolower(trim(desc_unb64($e))); return ($m !== '' && is_string($t) && hash_equals(desc_token($m), $t)) ? $m : ''; }
/** Clientes com este e-mail. */
function desc_clientes($email) { desc_garantir(); $r = DBRead('clientes', 'WHERE LOWER(email_cli) = ?', 'id_cli, nome_cli, email_cli, nao_receber_email, nao_receber_motivo, nao_receber_data', array(strtolower(trim($email)))); return $r ? $r : array(); }
/** Se o e-mail pertence a cliente que optou por sair: retorna array(nome, motivo, data), senão null. */
function desc_optout_por_email($email) { foreach (desc_clientes($email) as $c) { if ((int) $c['nao_receber_email'] === 1) { return array('id' => (int) $c['id_cli'], 'nome' => $c['nome_cli'], 'motivo' => (string) $c['nao_receber_motivo'], 'data' => (string) $c['nao_receber_data']); } } return null; }
function desc_definir($email, $sair, $motivo = '') {
    desc_garantir();
    return DBExecute('UPDATE clientes SET nao_receber_email = ?, nao_receber_motivo = ?, nao_receber_data = ? WHERE LOWER(email_cli) = ?', array($sair ? 1 : 0, $sair ? mb_substr($motivo, 0, 255) : null, $sair ? date('Y-m-d H:i:s') : null, strtolower(trim($email))));
}
