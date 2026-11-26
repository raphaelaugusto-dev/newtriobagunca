<?php
/** Validação de uploads: só imagens reais, tamanho limitado, nome aleatório. */
const UPLOAD_MAX_BYTES = 8388608; // 8 MB
function upload_allowed() { return array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'); }

/** @return array(ok, ext, error) */
function upload_validate(array $f) {
    if (!isset($f['error']) || is_array($f['error'])) { return array(false, '', 'Envio inválido.'); }
    if ($f['error'] === UPLOAD_ERR_NO_FILE) { return array(false, '', 'Nenhum arquivo enviado.'); }
    if ($f['error'] !== UPLOAD_ERR_OK) { return array(false, '', 'Falha no envio da imagem.'); }
    if ($f['size'] > UPLOAD_MAX_BYTES) { return array(false, '', 'Imagem maior que 8 MB.'); }
    if (!is_uploaded_file($f['tmp_name'])) { return array(false, '', 'Envio inválido.'); }
    $info = @getimagesize($f['tmp_name']);
    $mime = $info ? $info['mime'] : '';
    $allowed = upload_allowed();
    if (!isset($allowed[$mime])) { return array(false, '', 'Formato não permitido. Use JPG, PNG, GIF ou WEBP.'); }
    return array(true, $allowed[$mime], '');
}
/** Roda automaticamente quando há $_FILES: barra qualquer arquivo que não seja imagem válida. */
function upload_guard() {
    foreach ($_FILES as $f) {
        $list = array();
        if (is_array($f['name'])) {
            if (count($f['name']) > 40) { sec_deny(400, 'Envio inválido.'); }
            foreach ($f['name'] as $i => $_) {
                if (is_array($f['name'][$i])) { sec_deny(400, 'Envio inválido.'); }
                $list[] = array('name' => $f['name'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]);
            }
        } else { $list[] = $f; }
        foreach ($list as $one) {
            if ($one['error'] === UPLOAD_ERR_NO_FILE) { continue; }
            $r = upload_validate($one);
            if (!$r[0]) { sec_deny(400, $r[2]); }
        }
    }
}
/** Salva a imagem em $dir com nome aleatório. @return array(ok, name, error) */
function safe_image_upload(array $f, $dir, $prefix = 'img') {
    $r = upload_validate($f);
    if (!$r[0]) { return array(false, '', $r[2]); }
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) { return array(false, '', 'Pasta de destino indisponível.'); }
    $prefix = preg_replace('/[^a-z0-9_]/i', '', $prefix);
    $name = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $r[1];
    if (!move_uploaded_file($f['tmp_name'], rtrim($dir, '/') . '/' . $name)) { return array(false, '', 'Não foi possível salvar a imagem.'); }
    return array(true, $name, '');
}
function safe_unlink($dir, $name) {
    $name = basename((string) $name);
    if ($name !== '' && $name !== '.' && is_file(rtrim($dir, '/') . '/' . $name)) { @unlink(rtrim($dir, '/') . '/' . $name); }
}
