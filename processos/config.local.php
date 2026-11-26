<?php
// Copie para config.local.php (mesma pasta) e preencha. NUNCA publique este arquivo.
if ($_SERVER['HTTP_HOST'] == 'localhost') {
    //CONEXÃO COM O BANCO LOCAL
    define ('DB_HOSTNAME','localhost'); //NOME DO SERVIDOR
    define ('DB_USERNAME','root'); //USUARIO DO BANCO DE DADOS
    define ('DB_PASSWORD', ''); //SENHA DO BD "SENHA EM BRANCO É NULL"
    define ('DB_DATABASE','triob261_bd'); //NOME DO BANCO DE DADOS
} else if ($_SERVER['HTTP_HOST'] == 'dev.triobagunca.com.br') {
    //CONEXÃO COM O BANCO DE PRODUÇÃO
    define ('DB_HOSTNAME','localhost'); //NOME DO SERVIDOR
    define ('DB_USERNAME','triob261_admin'); //USUARIO DO BANCO DE DADOS
    define ('DB_PASSWORD', '002128'); //SENHA DO BD "SENHA EM BRANCO É NULL"
    define ('DB_DATABASE','triob261_dev'); //NOME DO BANCO DE DADOS
} else {
    //CONEXÃO COM O BANCO DE PRODUÇÃO
    define ('DB_HOSTNAME','localhost'); //NOME DO SERVIDOR
    define ('DB_USERNAME','triob261_admin'); //USUARIO DO BANCO DE DADOS
    define ('DB_PASSWORD', '002128'); //SENHA DO BD "SENHA EM BRANCO É NULL"
    define ('DB_DATABASE','triob261_bd'); //NOME DO BANCO DE DADOS
}

define('DB_CHARSET',  'utf8');

define('APP_DEBUG', false);
define('MAIL_TO',   'triobaguncafesta@gmail.com');
define('SITE_URL',  'https://www.triobagunca.com.br');

// Usuário MASTER do painel (opcional): acessa tudo, não existe no banco e não aparece na lista de usuários.
// Gere o hash com:  php processos/gerar_hash_master.php "SUA_SENHA"   e cole o resultado abaixo.
define('MASTER_LOGIN', 'master');
define('MASTER_HASH', '$2y$10$3kjaDeDnWD9gWaZQnbOJKOdSZAZVIOomEhWM6iQkVlLhnoSKGcGnW');

// PagSeguro
define('PAGSEGURO_EMAIL',   'financeirotriobagunca@gmail.com');
define('PAGSEGURO_TOKEN',   'COLOQUE_O_TOKEN');
define('PAGSEGURO_SANDBOX', false);

// Chave para tarefas agendadas (cron) que chamam processos/envia_ingresso.php?key=...
define('CRON_KEY', 'GERE_UMA_CHAVE_LONGA_ALEATORIA');

// Captcha Cloudflare Turnstile (gratuito): https://dash.cloudflare.com/ > Turnstile
define('TURNSTILE_SITEKEY', '');
define('TURNSTILE_SECRET',  '');
