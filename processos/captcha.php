<?php
/**
 * Verificação anti-robô sem digitar nada:
 *  - Com chaves do Cloudflare Turnstile (TURNSTILE_SITEKEY/SECRET): usa o Turnstile.
 *  - Sem chaves: verificação automática própria (token assinado + tempo mínimo + execução de JavaScript + campo isca).
 */
function captcha_modern() { return TURNSTILE_SITEKEY !== '' && TURNSTILE_SECRET !== ''; }
function captcha_secret() { return hash('sha256', DB_PASSWORD . '|' . DB_DATABASE . '|trio-captcha'); }
function captcha_sign($ts) { return substr(hash_hmac('sha256', (string) $ts, captcha_secret()), 0, 24); }
function captcha_answer($sig) { return strrev(substr($sig, 0, 10)); }

function captcha_widget() {
    if (captcha_modern()) {
        return '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>'
             . '<div class="captcha-box"><div class="cf-turnstile" data-sitekey="' . sec_h(TURNSTILE_SITEKEY) . '" data-language="pt-br" data-theme="light"></div></div>'
             . '<span class="dica-campo"><i class="fa fa-shield"></i> Verificação de segurança automática.</span>';
    }
    $ts = time(); $sig = captcha_sign($ts);
    return '<div class="captcha-box captcha-auto" id="cap-auto" data-ts="' . $ts . '" data-sig="' . $sig . '" data-ans="' . sec_h(captcha_answer($sig)) . '">'
         . '<input type="hidden" name="cap_ts" value="' . $ts . '"><input type="hidden" name="cap_sig" value="' . $sig . '"><input type="hidden" name="cap_js" value="">'
         . '<div style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden" aria-hidden="true"><label>Não preencha<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>'
         . '<span class="cap-ic" aria-hidden="true"></span><span class="cap-txt" role="status" aria-live="polite">Verificando…</span><span class="cap-marca"><i class="fa fa-shield"></i> Proteção automática</span></div>'
         . '<script>(function(){var b=document.getElementById("cap-auto");if(!b)return;var f=b.querySelector("[name=cap_js]");var t=b.querySelector(".cap-txt");function ok(){f.value=b.getAttribute("data-ans");b.classList.add("ok");t.textContent="Verificado";}setTimeout(ok,1400);})();</script>';
}

function captcha_verify() {
    if (captcha_modern()) {
        $tok = isset($_POST['cf-turnstile-response']) ? (string) $_POST['cf-turnstile-response'] : '';
        if ($tok === '') { return false; }
        $post = http_build_query(array('secret' => TURNSTILE_SECRET, 'response' => $tok, 'remoteip' => sec_ip()));
        $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
        $out = false;
        if (function_exists('curl_init')) {
            $c = curl_init($url); curl_setopt_array($c, array(CURLOPT_POST => true, CURLOPT_POSTFIELDS => $post, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8));
            $out = curl_exec($c); curl_close($c);
        } else {
            $out = @file_get_contents($url, false, stream_context_create(array('http' => array('method' => 'POST', 'header' => 'Content-type: application/x-www-form-urlencoded', 'content' => $post, 'timeout' => 8))));
        }
        $j = $out ? json_decode($out, true) : null;
        return is_array($j) && !empty($j['success']);
    }
    if (!empty($_POST['website'])) { return false; }
    $ts = isset($_POST['cap_ts']) ? (int) $_POST['cap_ts'] : 0;
    $sig = isset($_POST['cap_sig']) ? (string) $_POST['cap_sig'] : '';
    $js = isset($_POST['cap_js']) ? (string) $_POST['cap_js'] : '';
    if ($ts < 1 || $sig === '' || !hash_equals(captcha_sign($ts), $sig)) { return false; }
    $age = time() - $ts;
    if ($age < 3 || $age > 7200) { return false; }
    return hash_equals(captcha_answer($sig), $js);
}
