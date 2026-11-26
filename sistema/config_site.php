<?php require_once __DIR__ . '/_base.php';
// Configurações do site: só administrador/master (não aparece na grade de permissões).
if (!perm_admin()) { perm_negar('Somente administradores podem alterar as configurações do site.'); }
cfg_garantir_tabela();
$raiz = dirname(__DIR__); $dirLogo = $raiz . '/img/config';
$v = cfg_todos(true); $erros = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $n = array();
    foreach (array_keys(cfg_padroes()) as $k) { if ($k === 'logo') { continue; } $n[$k] = post_str($k, in_array($k, array('descricao_site', 'horario', 'logradouro', 'whatsapp_msg', 'mapa_url'), true) ? 300 : 150); }
    if ($n['nome_empresa'] === '') { $erros[] = 'Informe o nome da empresa.'; }
    if ($n['cnpj'] !== '' && !cfg_cnpj_valido($n['cnpj'])) { $erros[] = 'CNPJ inválido.'; }
    foreach (array('email_principal' => 'E-mail principal', 'email_remetente' => 'E-mail de envio') as $k => $r) { if ($n[$k] === '' || !filter_var($n[$k], FILTER_VALIDATE_EMAIL)) { $erros[] = $r . ' inválido.'; } }
    foreach (array('instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'mapa_url' => 'Link do mapa') as $k => $r) {
        if ($n[$k] !== '' && !preg_match('#^https?://#i', $n[$k])) { $n[$k] = 'https://' . $n[$k]; }
        if ($n[$k] !== '' && !filter_var($n[$k], FILTER_VALIDATE_URL)) { $erros[] = $r . ': endereço inválido (use o link completo).'; }
    }
    if ($n['whatsapp'] !== '' && strlen(cfg_digitos($n['whatsapp'])) < 10) { $erros[] = 'WhatsApp: informe o número com DDD.'; }
    if ($n['uf'] !== '' && !preg_match('/^[A-Za-z]{2}$/', $n['uf'])) { $erros[] = 'UF deve ter 2 letras.'; } else { $n['uf'] = strtoupper($n['uf']); }
    $f = isset($_FILES['logo']) ? $_FILES['logo'] : array('error' => UPLOAD_ERR_NO_FILE); $logoNova = '';
    if ($f['error'] !== UPLOAD_ERR_NO_FILE && !$erros) { $up = safe_image_upload($f, $dirLogo, 'logo'); if ($up[0]) { $logoNova = $up[1]; } else { $erros[] = $up[2]; } }
    if (isset($_POST['remover_logo']) && $_POST['remover_logo'] === '1' && $logoNova === '') { $logoNova = '-'; }
    if (!$erros) {
        $grava = function ($k, $val) { DBExecute('REPLACE INTO configuracoes_site (chave, valor, atualizado) VALUES (?, ?, ?)', array($k, $val, date('Y-m-d H:i:s'))); };
        $antes = cfg_todos(true); $mudou = array();
        foreach ($n as $k => $val) { if ($val !== $antes[$k]) { $mudou[] = $k; } $grava($k, $val); }
        if ($logoNova !== '') { $velha = basename($antes['logo']); $grava('logo', $logoNova === '-' ? '' : $logoNova); $mudou[] = 'logo'; if ($velha !== '') { safe_unlink($dirLogo, $velha); } }
        log_evento('sistema', 'config_site', 'Alterou as configurações do site' . ($mudou ? ' (' . implode(', ', $mudou) . ')' : ' (sem mudanças)') . '.', 'aviso');
        ui_go('Configurações salvas! O site já usa os novos dados.', 'config_site.php', 'ok');
    }
    $v = array_merge($v, $n);
}
panel_head('Configurações do site', 'fa-cogs', '<a class="btn sec" href="limpeza_arquivos.php" data-busy="Procurando arquivos sem uso no site inteiro… pode levar alguns segundos."><i class="fa fa-recycle"></i> Limpeza de arquivos</a>');
echo '<div class="card" style="padding:14px 18px;margin-bottom:14px">Estes dados aparecem no site: logo (topo, login, e-mails e painel), e-mail do formulário de contato, telefones, redes sociais e endereço do rodapé. Campos em branco usam o padrão atual do site.</div>';
if ($erros) { echo '<div class="card" style="padding:12px 18px;margin-bottom:14px;border-left:4px solid #c0392b;color:#8a1f12"><b>Corrija:</b><br>' . implode('<br>', array_map('sec_h', $erros)) . '</div>'; }
$in = function ($k, $label, $cls = 'm6', $extra = '', $dica = '') use ($v) { return '<div class="fld ' . $cls . '"><label class="lb2">' . sec_h($label) . '</label><input class="inp" type="text" name="' . $k . '" id="c_' . $k . '" value="' . sec_h($v[$k]) . '" ' . $extra . '>' . ($dica ? '<small>' . sec_h($dica) . '</small>' : '') . '</div>'; };
echo '<form class="card form-card" method="post" enctype="multipart/form-data">' . csrf_field() . '<div class="fgrid">';
echo '<h3 class="rel-h m12" style="grid-column:1/-1;margin:0">Empresa</h3>';
echo $in('nome_empresa', 'Nome da empresa (nome fantasia) *', 'm6', 'maxlength="150" required') . $in('razao_social', 'Razão social', 'm6', 'maxlength="150"') . $in('cnpj', 'CNPJ', 'm6', 'maxlength="18" inputmode="numeric" placeholder="00.000.000/0000-00"') . $in('slogan', 'Frase de apresentação', 'm6', 'maxlength="150"', 'Aparece no rodapé dos e-mails.');
echo $in('descricao_site', 'Descrição curta do site (Google)', 'm12', 'maxlength="300"', 'Usada nos dados estruturados do Google.');
echo panel_upload_field('logo', 'Logo do site', false, basename($v['logo']), 'img/config', 'Aparece no topo do site, Espaço do Cliente, telas de login, painel e e-mails. PNG com fundo transparente fica melhor. Sem envio, vale a logo atual.');
if ($v['logo'] !== '') { echo '<label style="grid-column:1/-1"><input type="checkbox" name="remover_logo" value="1"> Remover a logo enviada e voltar para a original</label>'; }
echo '<h3 class="rel-h m12" style="grid-column:1/-1;margin:14px 0 0">E-mails</h3>';
echo $in('email_principal', 'E-mail principal *', 'm6', 'maxlength="150" type="email" required', 'Recebe as mensagens do formulário de contato e é o endereço de resposta dos e-mails enviados.') . $in('email_remetente', 'E-mail de envio (remetente) *', 'm6', 'maxlength="150" required', 'Aparece como "de" nos e-mails. Use um e-mail do próprio domínio do site.');
echo '<h3 class="rel-h m12" style="grid-column:1/-1;margin:14px 0 0">Telefones</h3>';
echo $in('telefone_fixo', 'Telefone fixo', 'm4', 'maxlength="20" inputmode="tel" placeholder="(61) 3000-0000"') . $in('whatsapp', 'Celular / WhatsApp', 'm4', 'maxlength="20" inputmode="tel" placeholder="(61) 90000-0000"') . $in('whatsapp_msg', 'Mensagem inicial do WhatsApp', 'm4', 'maxlength="300"', 'Texto que já vem escrito quando o cliente clica.');
echo '<h3 class="rel-h m12" style="grid-column:1/-1;margin:14px 0 0">Redes sociais</h3>';
echo $in('instagram', 'Instagram', 'm6', 'maxlength="150" placeholder="https://www.instagram.com/seu_perfil/"') . $in('facebook', 'Facebook', 'm6', 'maxlength="150" placeholder="https://www.facebook.com/sua_pagina"') . $in('youtube', 'YouTube', 'm6', 'maxlength="150"') . $in('tiktok', 'TikTok (opcional)', 'm6', 'maxlength="150"', 'Em branco = o ícone não aparece.');
echo '<h3 class="rel-h m12" style="grid-column:1/-1;margin:14px 0 0">Endereço</h3>';
echo $in('cep', 'CEP', 'm4', 'maxlength="9" inputmode="numeric" placeholder="00000-000" autocomplete="off"', 'Digite o CEP: o endereço é preenchido sozinho.') . '<div class="fld m8"><small id="cepSt" style="display:block;padding-top:28px;color:#678"></small></div>';
echo $in('logradouro', 'Endereço (rua, número, complemento)', 'm8', 'maxlength="300"', 'Depois do CEP, complete com o número e o complemento (loja, andar...).') . $in('bairro', 'Bairro', 'm4', 'maxlength="150"') . $in('cidade', 'Cidade', 'm6', 'maxlength="150"') . $in('uf', 'UF', 'm2', 'maxlength="2"');
echo $in('horario', 'Horário de atendimento (opcional)', 'm6', 'maxlength="300"', 'Ex.: Seg a Sáb, 9h às 18h.') . $in('mapa_url', 'Link do mapa (Google Maps, opcional)', 'm6', 'maxlength="300"', 'Se preenchido, o endereço do rodapé vira link.');
echo '</div><div class="fbar"><button class="btn verde" type="submit"><i class="fa fa-check"></i> Salvar configurações</button></div></form>';
echo '<script>(function(){function m(id,f){var e=document.getElementById(id);if(!e)return;e.addEventListener("input",function(){e.value=f(e.value.replace(/\D/g,""));});}
m("c_cnpj",function(d){d=d.slice(0,14);return d.replace(/^(\d{2})(\d)/,"$1.$2").replace(/^(\d{2})\.(\d{3})(\d)/,"$1.$2.$3").replace(/\.(\d{3})(\d)/,".$1/$2").replace(/(\d{4})(\d)/,"$1-$2");});
m("c_cep",function(d){d=d.slice(0,8);return d.replace(/^(\d{5})(\d)/,"$1-$2");});
function tel(d){d=d.slice(0,11);if(d.length>10)return d.replace(/^(\d{2})(\d{5})(\d{0,4}).*/,"($1) $2-$3");if(d.length>6)return d.replace(/^(\d{2})(\d{4})(\d{0,4}).*/,"($1) $2-$3");if(d.length>2)return d.replace(/^(\d{2})(\d*)/,"($1) $2");return d;}
m("c_telefone_fixo",tel);m("c_whatsapp",tel);})();(function(){var c=document.getElementById("c_cep"),st=document.getElementById("cepSt"),last="";if(!c)return;function f(id,v){var e=document.getElementById(id);if(e)e.value=v||"";}function msg(t,erro){st.textContent=t;st.style.color=erro?"#c0392b":"#678";}function busca(){var cep=c.value.replace(/\D/g,"");if(cep.length!==8||cep===last)return;last=cep;msg("Buscando endereço…");var ctl=("AbortController" in window)?new AbortController():null,t=setTimeout(function(){if(ctl)ctl.abort();},8000);fetch("https://viacep.com.br/ws/"+cep+"/json/",ctl?{signal:ctl.signal}:{}).then(function(r){return r.json();}).then(function(j){clearTimeout(t);if(j.erro){msg("CEP não encontrado. Preencha o endereço manualmente.",true);return;}f("c_logradouro",(j.logradouro||"")+(j.logradouro?", ":""));f("c_bairro",j.bairro);f("c_cidade",j.localidade);f("c_uf",j.uf);msg("Endereço preenchido. Complete com o número e confira.");var l=document.getElementById("c_logradouro");if(l){l.focus();var n=l.value.length;try{l.setSelectionRange(n,n);}catch(e){}}}).catch(function(){clearTimeout(t);last="";msg("Não foi possível buscar o CEP agora. Preencha manualmente.",true);});}c.addEventListener("input",function(){if(c.value.replace(/\D/g,"").length===8)busca();});c.addEventListener("blur",busca);})();</script>';
panel_foot();
