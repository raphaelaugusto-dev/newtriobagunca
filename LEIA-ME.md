# Trio Bagunça — versão corrigida

## Instalação (ordem)
1. Faça backup do site e do banco.
2. Rode `migracao.sql` no banco (uma vez).
3. Envie os arquivos por cima do site (a pasta `img/` NÃO vem no zip e não deve ser apagada).
4. Copie `processos/config.local.php.example` para `processos/config.local.php` e preencha: senha do banco, token do PagSeguro, CRON_KEY. **Sem esse arquivo o site não conecta ao banco.**
5. Dê permissão de escrita nas pastas `processos/logs`, `img/banners`, `img/servicos`, `img/galeria`, `img/eventos`, `img/clientes`, `img/clientes_vips`, `img/parceiros_vips`.
6. A tarefa agendada (cron) de ingressos agora chama `processos/envia_ingresso.php?key=SUA_CRON_KEY`.
7. Troque a senha do banco e o token do PagSeguro: os antigos estavam no código e devem ser considerados expostos.

## Captcha (automático, sem imagem)
Por padrão o captcha é automático: mostra "Verificando… → Verificado", sem imagem e sem digitar nada. Opcionalmente use o Cloudflare Turnstile (gratuito):
Crie um widget em dash.cloudflare.com > Turnstile, copie as duas chaves e coloque `TURNSTILE_SITEKEY` e `TURNSTILE_SECRET` no `config.local.php`. Sem as chaves, o site usa uma verificação automática própria (sem digitar nada), que também funciona.

## O que mudou
Site: submenu à frente do banner; banner estável no recarregamento; CEP preenche o endereço (ViaCEP) e aviso de 8 caracteres na senha; contatos com captcha moderno e telefone/WhatsApp alinhados; fotos abrem sem distorção (lightbox próprio); grades de 16 fotos (4 linhas) com paginação abaixo, total de registros e botões Primeira/Última; campos obrigatórios destacados em todos os formulários; pop-up moderno no lugar de todo `alert`; Quem somos reorganizado; rodapé "Desenvolvido por: Raphael Augusto" com link para o WhatsApp.
Painel: cada menu virou uma lista com botão "Cadastrar" (Serviços e Recados com seletor); ícones em Font Awesome; layout moderno e responsivo; **Clientes** lista os clientes reais (busca, editar, excluir, cadastrar com o mesmo formulário do site); os logos antigos estão em "Logos de clientes".
Segurança: consultas preparadas (sem SQL injection), senhas com bcrypt (MD5 antigo migra no login), proteção CSRF, upload só de imagens reais, sessão segura, limite de tentativas de login, erros fora da tela.


## Layout
O layout do site (cabeçalho, menu, hovers, botão Espaço do cliente, rodapé e cores) voltou ao visual aprovado; o painel `/sistema` não foi alterado.

## Enviar e-mail (painel)
Menu "Enviar e-mail": busca clientes, envia para todos, imagem no corpo, anexos e {nome} personalizado. Usa a função mail() do servidor (remetente MAIL_FROM). As imagens do corpo ficam em img/emails/ (a pasta é criada automaticamente).

## Avisos no painel
Sininho no topo + bolinhas no menu (Recados e Clientes), atualizados a cada 1 min. Todos os usuários do sistema com e-mail recebem aviso por e-mail quando chega um comentário ou um cliente se cadastra pelo site. O controle de "novos clientes vistos" fica no banco (usuario.ultimo_cliente_visto) e o histórico de envios em emails_enviados — rode a migracao_2.sql antes de usar.

## Sessão, avisos e senha do painel
- Painel: sessão expira após 10 min sem atividade (popup "Sua sessão expirou"). Sininho e menu atualizam sozinhos a cada 15 s.
- "Esqueci minha senha" do colaborador: esqueci_senha_colaborador / recuperar_senha_colaborador (link válido por 2 h). Rode a migracao_3.sql antes.
- Todos os formulários mostram "Enviando…/Cadastrando…" no botão enquanto processam.

## Atualização — aniversariantes, CPF e senhas
- **Rode `migracao_4.sql`** no banco antes de usar. Ele (1) corrige `clientes.pass_cli` para VARCHAR(255) — com 50 caracteres a senha era gravada cortada e o cliente novo não conseguia logar — e (2) cria a tabela `aniversario_alertas`. É seguro rodar mais de uma vez. Clientes cadastrados antes da correção (senha cortada) precisam usar "Esqueci minha senha".
- Painel > **Aniversariantes** (menu) com filtros por mês e situação; card na página inicial; alertas azuis no canto inferior direito da página inicial (um por aniversariante do dia) que só fecham no "x" ou ao abrir o e-mail de aniversário (guardado por usuário/dia na tabela `aniversario_alertas`).
- O botão do e-mail abre `emails.php?aniv=ID` com destinatário, assunto e texto prontos (textos em `sistema/_aniv.php`: `aniv_assunto()` e `aniv_corpo()`).
- Todos os campos de senha têm o olhinho; campos de CPF mostram `023.***.***-52` com olhinho para revelar. Na edição de dados o CPF fica travado (cliente, painel e usuário do painel com CPF já preenchido) e o servidor ignora qualquer CPF enviado.
- "Esqueci minha senha" do painel agora avisa quando o usuário/e-mail não existe, ou não tem e-mail válido.

## Atualização — Espaço do Cliente
- **Rode `migracao_5.sql`** (cria `cliente_sessoes`, usada pelo "Manter-me conectado").
- Menu do cliente: Minhas reservas (`index.php`), Agendas do Espaço Bagunça (`agendas.php`), Meus Dados; "Olá, nome" + botão Sair.
- `reservar.php?id=` tem o formulário de reserva (antes ficava no `index.php`). O site continua levando o cliente para lá via `LoginCliente?event=ID`.
- "Manter conectado": cookie `trio_cli` (60 dias, só o hash fica no banco). Só termina ao clicar em Sair ou ao redefinir a senha. Sessão comum do cliente: 2 h de inatividade.
- Rodapé colado no fim da tela e com o copyright centralizado (site e área do cliente).

## Atualização — alerta de aniversário
- **Rode `migracao_6.sql`** (cria `aniversario_emails`). O alerta aparece a cada abertura da página inicial no dia do aniversário e só some depois que o e-mail de aniversário é enviado; o "x" apenas esconde até recarregar. Na tela Aniversariantes o botão vira "E-mail de aniversário já enviado".
- Na pré-visualização, `{nome}` mostra o nome do cliente (1 destinatário) ou "Nome de cada cliente" (vários).

## Atualização — filhos, WhatsApp e boas-vindas
- **Rode `migracao_7.sql`** (coluna `clientes.aceita_whatsapp` e tabela `clientes_filhos`). Se esquecer, o site tenta criar sozinho no primeiro cadastro.
- Cadastro (site, painel e "Meus dados"): seção "Dados dos filhos" com quantos filhos quiser (nome, nascimento, sexo, personagem favorito, TEA, restrição alimentar). Blocos totalmente vazios são ignorados.
- Checkbox de aceite de WhatsApp (começa desmarcado).
- Após cadastrar (site ou painel) o cliente recebe e-mail de boas-vindas com link para o site (`email_boas_vindas()` em `processos/notificar.php`). Pelo site o aviso é a mensagem festiva; pelo painel, "Cliente cadastrado com sucesso!".

## Atualização — outro familiar, aniversário dos filhos, master e acesso por link
- **Rode `migracao_8.sql`** (colunas `fam_*` em `clientes` e tabela `aniversario_emails_filhos`). O site também tenta criar sozinho.
- **Outro familiar** (site, painel e "Meus dados"): nome, nascimento, e-mail, parentesco e celular. Opcional; se o nome for preenchido, os outros 4 campos passam a ser obrigatórios (no navegador e no servidor).
- **Filhos aniversariantes**: aparecem na home (alerta azul), em Aniversariantes (com "filho(a) de ...") e o e-mail vai para o e-mail do responsável, com texto próprio. O alerta some após o envio, igual ao dos clientes.
- **Usuário master**: defina `MASTER_LOGIN` e `MASTER_HASH` no seu `processos/config.local.php` (veja o `.example`). Gere o hash abrindo `/processos/gerar_hash_master` no navegador (ou no terminal: `php processos/gerar_hash_master.php "SUA_SENHA"`) e apague o arquivo depois. Não existe no banco, por isso não aparece na lista, não pode ser excluído nem editado, e o login "master" fica reservado.
- **Cliente cadastrado pelo painel**: o formulário não pede mais usuário/senha. O e-mail leva um link (7 dias) para `criar_acesso`, onde o cliente escolhe usuário e senha. Na edição do cliente os campos usuário/senha continuam disponíveis; enquanto o cliente não criar o acesso aparece "acesso pendente" e o botão "Reenviar e-mail de acesso". "Esqueci minha senha" também envia esse link se o cliente ainda não tem acesso.
- **Senhas**: `pass_cli` agora é VARCHAR(255) e `senha_usuario` é TEXT. Senhas com mais de 72 caracteres são recusadas (limite do bcrypt), sem quebrar nada.

## Atualização — correções do ambiente de teste
- Excluir cliente: só bloqueia se houver reserva em evento que ainda não terminou; reservas de eventos passados não impedem.
- Links dos e-mails (recuperar senha, criar acesso, boas-vindas, avisos) e a logo usam o endereço de onde o pedido foi feito (dev, localhost ou produção) — `site_url()` em `processos/security.php`. Hosts desconhecidos caem em `SITE_URL`.
- Todos os e-mails do site/sistema usam a mesma moldura (`email_layout()`).
- Aniversariantes abre mostrando "Hoje" no mês atual.
- Enviar e-mail: a API sempre responde JSON; erros mostram mensagem amigável com o link "Ver detalhes técnicos". Lotes de envio limitados a ~12 s para não estourar o tempo do servidor. O popup tem altura máxima e a lista de falhas rola.
- Banners (e demais listas de imagem) sem registros não ficam mais em branco: aparece o aviso e o botão de cadastrar.

## Atualização — token de senha e alerta de aniversário
- Antes de gerar qualquer link de senha/acesso o sistema confere e cria sozinho as colunas `reset_token` (CHAR(64)) e `reset_expira` (DATETIME) em `clientes` e `usuario`. Se a gravação do token falhar, o e-mail não é enviado e aparece um aviso (e o motivo vai para o error_log do PHP).
- As tabelas `aniversario_emails` e `aniversario_emails_filhos` também são criadas sozinhas quando faltam; o alerta de aniversário do cliente some depois do envio do e-mail.
- Aniversariantes abre sempre em "Todos do mês".
- Mesmo assim, rode os `migracao*.sql` pendentes no banco de teste/produção.

## Atualização — Logs e relatórios
- **Rode `migracao_10.sql`** (tabela `logs_sistema` + colunas `origem_cadastro` e `cadastrado_por` em `clientes`). O site também cria sozinho se faltar.
- Novo menu **Logs e relatórios** (com submenus): Visão geral, Clientes, E-mails, Acessos e senhas, Usuários do sistema, Eventos e reservas, Aniversários, Banners, Serviços, Galeria, Recados, Indicações, Logos, Site público e Erros do sistema. Cada um tem a aba *Relatório* (números, gráficos por dia e tabelas) e a aba *Registro de atividades* (cada ocorrência: data/hora, nível sucesso/info/aviso/erro, ação, quem fez, IP), com filtro de período, nível e busca, e exportação em CSV.
- Registra: logins (sucesso, falha, bloqueio), pedidos de link de senha, cadastros de cliente (site ou painel e quem cadastrou), e-mails (módulo Enviar e-mail e e-mails automáticos, com falhas), e-mails de aniversário, exclusões e o resultado de cada operação do painel, erros de banco e erros fatais do PHP. Nunca grava senhas ou tokens.
- Clientes cadastrados antes desta versão aparecem com origem "não registrada".
- "Acesso pendente" do cliente aparece destacado no topo do formulário. A confirmação de senha mostra o aviso ao sair do campo, igual aos campos obrigatórios.

## Responsivo (celular, tablet, notebook, TV)
- Novo `css/mobile.css` (carregado por último no site e na área do cliente) + sanfona de submenus em `js/ui.js`.
- Menu ≤1070px: hambúrguer, menu fechado não ocupa espaço, largura total, submenus abrem ao tocar, botão "Espaço do cliente" compacto.
- Rodapé/Facebook empilhados sem estourar a tela; imagens, vídeos e tabelas limitados à largura.
- Painel: `shell.css`, `admin.css`, `emails.css` com tabelas roláveis, filtros e formulários empilhados, campos 16px (sem zoom no iPhone).
- Testado de 320px a 1920px (0 páginas com rolagem horizontal).

## Visual "Festa" (site público + área do cliente)
- Novos: `css/festa.css` e `js/festa.js` (ligados em `head.php` e `EspacoCliente/head.php`). O painel não usa.
- Mesmas cores, logo, textos e imagens. Bandeirinhas no topo e no rodapé, balões flutuando ao fundo, menu em pílulas, botões e cartões com animações, confete ao clicar, itens aparecem ao rolar, WhatsApp flutuante.
- Início: grade de atalhos para os serviços (`index.php`). WhatsApp flutuante em `footer.php`.
- Respeita "reduzir movimento" do sistema do visitante. Para desligar tudo: remova as 2 linhas de festa.css/festa.js dos head.php.

## Temas por página
- Novo `css/temas.css` (ligado em `head.php`); o `<body>` agora recebe `class="pg-<página>"` (e `serv` nos serviços).
- Animação Infantil/serviços: textos em balões de fala. Personagens Vivos: holofote + letras-bolha + estrela no hover. Camarim Fashion: brilho dourado e estrelinhas. Oficina de Slime: gosma verde escorrendo e bolhas subindo. Pintura: respingos de tinta. Online/Vídeos: janela de tela com neon. Eventos/Agenda/Espaço Bagunça: luzes de palco e cartões em formato de ingresso. Contatos: envelope aéreo. Quem Somos/Galeria: fotos tipo polaroid.
- Para desligar: remova a linha do temas.css no head.php.

## Temas — rodada 2
- `css/temas.css` (v2) agora também cobre: Contação de Histórias (cortina de teatro), Nossos Clientes/Parceiros (crachás), Galeria (fita adesiva), Eventos Anteriores (memórias), Login/Esqueci/Recuperar/Criar acesso (convite com borda colorida e chave), Cadastro e Meus Dados (carteirinha).
- Área do Cliente: `EspacoCliente/head.php` carrega festa.css + temas.css e o `<body>` recebe `class="cli pg-cli-..."`. Minhas Reservas = ingressos com chips coloridos; Agendas = ingressos + luzes de palco; Reservar = detalhes em etiquetas e blocos coloridos por criança.

## Rodada 3 — ajustes, banco e Avaliações do Google
- Letras de Personagens Vivos centralizadas; "Voltar" das telas de senha agora no canto direito da página; login do sistema com tema "sala de controle"; redes sociais do rodapé em círculos de marca (sem quadrado branco).
- **Tudo no banco (migracao_11.sql):** limite de tentativas (`throttle_tentativas`), fila de e-mails em massa com anexos (`email_campanhas`, `email_campanha_anexos`), erros do PHP (vão para Logs e relatórios > Erros), avaliações e configurações (`google_avaliacoes`, `config_site`). Logs e relatórios já eram 100% banco (`logs_sistema`). Continuam como arquivo apenas: as imagens enviadas (pasta `img/`, o banco guarda o nome) e a sessão de login do PHP.
- **Avaliações do Google:** menu "Avaliações do Google" no painel (cadastrar, editar, ocultar, excluir, sincronizar). Aparece na página inicial abaixo dos comentários do site, trocando a cada X segundos (configurável).

### Como pegar as avaliações do Google (sincronização automática, opcional)
1. Em https://console.cloud.google.com crie um projeto, ative a **Places API (New)** e crie uma **chave de API** (restrinja ao IP do servidor e à Places API; é preciso ativar o faturamento — há cota gratuita mensal).
2. Descubra o **Place ID** da empresa em https://developers.google.com/maps/documentation/places/web-service/place-id (busque pelo nome/endereço).
3. No painel > Avaliações do Google > Configurações, informe Place ID e chave e clique em "Sincronizar com o Google". Obs.: a API devolve no máximo as **5 avaliações mais relevantes**; as demais você cadastra manualmente (copie do Google) — as novas importadas nunca duplicam.
4. Links: "Ver todas" = página da empresa no Google Maps; "Avaliar" = link de pedir avaliação (Google Perfil da Empresa > "Pedir avaliações").

## Rodada 4
- Submenu do menu desktop não some mais ao mover o mouse (sem vão + atraso ao esconder).
- Recados: busca por nome, avaliação de 1 a 5 estrelas no formulário (coluna `recados.estrelas`), estrelas no canto do comentário, média geral e estrelas no painel.
- Rode `migracao_12.sql` (o site também cria a coluna sozinho se faltar).
- Links "Esqueci minha senha" / "Criar minha conta" redesenhados nos logins.

## Rodada 5
- Relatório de avaliações (média, distribuição, gráfico por dia e tabela completa) em Logs e relatórios > Recados.
- Fotos dos recados no painel sempre redondas/proporcionais.
- Rodapé com Facebook + Instagram lado a lado; WhatsApp flutuante não cobre mais o rodapé.
- `migracao.sql` único e seguro substitui todas as migrações anteriores.

## Versão 3.0.0
- **Versão do sistema:** definida em `processos/versao.php` (`APP_VERSAO` + histórico). Aparece no login do sistema e no rodapé do menu (clicando abre o histórico). Cada pedido entregue sobe a versão: correção = 3º número, melhoria = 2º, mudança grande = 1º.
- **Perfis e permissões** (Usuários do Sistema): Administrador, Gerente, Padrão, Editor de conteúdo, Atendimento, Somente visualização e Personalizado. Por menu: Ver / Cadastrar e alterar / Excluir. Ao escolher o perfil as caixas são preenchidas sozinhas. Usuários já existentes continuam Administrador. Gerenciar usuários é exclusivo do Administrador e do master.
- **Master oculto:** o que o master faz não grava o nome dele em logs e relatórios (campo em branco) e o login dele não é registrado.
- **Facebook/Instagram** no rodapé só carregam quando o rodapé chega perto da tela.
- Rode o `migracao.sql` atualizado (cria `usuario.perfil` e `usuario.permissoes`; o site também cria sozinho se faltar).


## Versão 3.1.0
- **Sessão expirada**: a contagem de 10 min zera a cada movimento/clique/tecla (também dentro das telas). Com 1 min restante aparece um aviso com contagem; o servidor tolera 2 min a mais, para o pop-up sempre aparecer antes de a sessão cair de fato.
- **Voltar**: botão em telas abertas a partir de outra (formulários, detalhes etc.).
- **Relatório de clientes**: card e tabela "Clientes que atualizaram os próprios dados" + coluna "Última atualização".
- (substituída na 3.3.0 por Limpeza de arquivos)
- Excluir/trocar imagens já remove o arquivo antigo do servidor (banners, serviços, galeria, logos, indicações, recados e eventos). Usuários não têm foto no sistema.
- Não há alteração de banco: não precisa rodar SQL.

## Versão 3.2.0 — Configurações do site
- Menu **Configurações do site** (só administrador/master; não aparece na grade de permissões). Campos: empresa (nome, razão social, CNPJ validado, frase, descrição), **logo**, e-mail principal (recebe o contato) e e-mail de envio, telefone fixo, WhatsApp + mensagem inicial, Instagram/Facebook/YouTube/TikTok, endereço completo, horário e link do mapa.
- Tabela `configuracoes_site` criada sozinha (ou rode `migracao_13.sql`). Campo em branco = vale o padrão que o site já usava, então nada quebra.
- Passa a usar essas configurações: topo do site, Espaço do Cliente, telas de login, painel, e-mails (logo/rodapé/remetente), formulário de contato, rodapé, página de contatos e dados do Google (JSON-LD).
- Logo enviada fica em `img/config/` (a pasta `img/` não vai no zip — mantenha a sua).

## Versão 3.3.0
- **Limpeza de arquivos** (`sistema/limpeza_arquivos.php`, botão em Configurações do site; só administrador/master): varre o site todo, lista arquivos que ninguém referencia (imagens, backups, código...), move os marcados para `/_lixeira/<data>/` e permite **restaurar** ou **esvaziar**. Nada é apagado direto; arquivos de código vêm desmarcados. Substitui a "Limpeza de imagens" da 3.1.0.
- Galeria de fotos com miniaturas quadradas (admin.css v=3).
- Sem alteração de banco.

## Versão 3.4.0
- Configurações do site: CEP primeiro, com busca automática do endereço (ViaCEP).
- Indicador "carregando" (`UI.busy`, atributo `data-busy` em links/formulários) na Limpeza de arquivos.
- Lixeira: lotes com mais de 30 dias são apagados automaticamente (1x por dia ao usar o painel, e ao abrir a Limpeza). `processos/lixeira.php`.
- `migracao.sql` consolidada com TODAS as alterações de banco (inclui `configuracoes_site`); substitui migracao_2 … migracao_13. Segura: sem DROP/DELETE/TRUNCATE.

## Versão 3.4.1 (correção)
- Limpeza de arquivos: lista enviada em campo único (evita o limite `max_input_vars`); plano B copiar+apagar; falhas de permissão do servidor agora são listadas na tela (dono/permissão das pastas precisa permitir o PHP apagar/mover arquivos).

## Versão 3.5.0
- Menu do painel: item **Site** com submenus (Banners, Nossos Serviços, Eventos Trio Bagunça, Logos de clientes, Indicações, Galeria de Fotos, Recados, Avaliações do Google, Configurações do site). Respeita as permissões de cada usuário (item some se nenhum submenu for permitido). Sem alteração de banco.

## Versão 3.6.1 — Ajustes do descadastro

- Formulário do cliente: sem motivo/detalhe; o aviso só aparece quando o cliente optou por sair (desmarque a caixa e salve para voltar a enviar).
- Páginas públicas de descadastro com layout mais largo.

## Versão 3.6.0 — Descadastro de e-mails
- Rodapé dos e-mails do módulo "Enviar e-mail" tem o link de saída (`descadastrar.php`, link assinado por e-mail, sem login). Também envia o cabeçalho `List-Unsubscribe`.
- Banco: `clientes.nao_receber_email / nao_receber_motivo / nao_receber_data` e tabela `emails_ignorados` (criados sozinhos ao usar; também estão na `migracao.sql`).
- Quem saiu nunca recebe: seleção individual mostra alerta, "todos os clientes" ignora e registra. E-mails essenciais (recuperar senha/acesso) continuam.
- Relatórios: E-mails (não enviados + motivo) e Clientes (quem optou por sair).
