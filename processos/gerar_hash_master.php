<?php
// Gerador de hash da senha do usuário master.
// Acesse pela URL (ex.: https://seusite.com.br/processos/gerar_hash_master) ou pelo terminal:
//   php processos/gerar_hash_master.php "SUA_SENHA"
// Nada é gravado nem registrado. APAGUE este arquivo do servidor quando não precisar mais.
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex, nofollow');
$erro = ''; $linha = '';
if (PHP_SAPI === 'cli') {
    $senha = isset($argv[1]) ? $argv[1] : '';
} else {
    $senha = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['senha'])) ? (string) $_POST['senha'] : null;
}
if ($senha !== null) {
    if (strlen($senha) < 12 || strlen($senha) > 72) { $erro = 'Informe uma senha de 12 a 72 caracteres.'; }
    else { $linha = "define('MASTER_HASH', '" . password_hash($senha, PASSWORD_DEFAULT) . "');"; }
}
if (PHP_SAPI === 'cli') { echo $erro ? $erro . "\n" : $linha . "\n"; exit($erro ? 1 : 0); }
?><!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8"><meta name="robots" content="noindex,nofollow"><title>Gerar hash do master</title></head>
<body>
<h3>Gerar hash da senha master</h3>
<form method="post" autocomplete="off">
  <p>
    <span style="display:inline-flex;align-items:center;border:1px solid #999;padding:2px 6px;background:#fff">
      <input type="password" id="senha" name="senha" size="38" placeholder="Senha (12 a 72 caracteres)" autofocus autocomplete="new-password" style="border:0;outline:0">
      <button type="button" id="olho" title="Mostrar/ocultar senha" aria-label="Mostrar senha" style="border:0;background:none;cursor:pointer;padding:2px;color:#555"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
    </span>
    <input type="submit" value="Gerar hash">
  </p>
</form>
<?php if ($erro) { echo '<p style="color:#b00">' . htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') . '</p>'; } ?>
<?php if ($linha) { ?>
<p>Copie a linha abaixo para o seu <code>processos/config.local.php</code>:</p>
<div style="position:relative;display:inline-block">
<textarea id="hash" rows="3" cols="90" readonly onclick="this.select()" style="padding-right:40px"><?php echo htmlspecialchars($linha, ENT_QUOTES, 'UTF-8'); ?></textarea>
<button type="button" id="copiar" title="Copiar" aria-label="Copiar" style="position:absolute;top:6px;right:6px;border:1px solid #999;background:#fff;cursor:pointer;padding:4px;color:#555"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg></button>
</div>
<span id="msg" style="margin-left:8px;color:#070"></span>
<p><small>O hash muda a cada geração, mas todos validam a mesma senha. A senha não é salva em lugar nenhum. Apague este arquivo do servidor depois de usar.</small></p>
<?php } ?>
<script>
(function(){
  var olhos={ver:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>',ocultar:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.9 10.9 0 0 1 12 20C5 20 1 12 1 12a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.1 9.1 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'};
  var i=document.getElementById('senha'),b=document.getElementById('olho');
  b.addEventListener('click',function(){var v=i.type==='password';i.type=v?'text':'password';b.innerHTML=v?olhos.ocultar:olhos.ver;b.setAttribute('aria-label',v?'Ocultar senha':'Mostrar senha');});
  var c=document.getElementById('copiar');
  if(c){c.addEventListener('click',function(){
    var t=document.getElementById('hash'),m=document.getElementById('msg');
    function ok(){m.textContent='Copiado!';setTimeout(function(){m.textContent='';},2000);}
    function velho(){t.focus();t.select();try{document.execCommand('copy')?ok():m.textContent='Selecione e copie (Ctrl+C).';}catch(e){m.textContent='Selecione e copie (Ctrl+C).';}}
    if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(t.value).then(ok,velho);}else{velho();}
  });}
})();
</script>
</body></html>
