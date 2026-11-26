<?php
/**
 * Versão do sistema + histórico de alterações.
 * Regra (Semântica): a cada pedido entregue sobe a versão —
 *   correção de erro  -> 3ª parte (3.0.0 -> 3.0.1)
 *   melhoria/novidade -> 2ª parte (3.0.1 -> 3.1.0)
 *   mudança grande    -> 1ª parte (3.1.0 -> 4.0.0)
 * Para lançar uma versão: troque APP_VERSAO e acrescente um bloco NO TOPO de app_changelog().
 */
if (!defined('APP_VERSAO')) { define('APP_VERSAO', '3.6.1'); }
function app_changelog() {
    return array(
        array('3.6.1', '2026-11-24', 'patch', array(
            'Formulário do cliente: removidos o motivo e o detalhe; o aviso de preferência de e-mails só aparece quando o cliente optou por sair (desmarque a caixa e salve para ele voltar a receber).',
            'Páginas públicas de descadastro (pergunta e confirmação): layout mais largo e arejado, textos maiores e melhor no celular.',
        )),
        array('3.6.0', '2026-11-24', 'minor', array(
            'Descadastro de e-mails: o rodapé de todo e-mail enviado pelo sistema ganhou o link "Clique aqui para sair da lista". O cliente cai numa página com o nome dele, escolhe o motivo e confirma; também dá para voltar atrás.',
            'Formulário do cliente mostra se ele não quer receber e-mails (com data e motivo) e permite marcar/desmarcar manualmente (por exemplo, quando ele pede por resposta de e-mail).',
            'Enviar e-mail: ao escolher um cliente que saiu da lista aparece um alerta e o campo de busca é limpo; no envio para "todos os clientes" esses clientes são ignorados automaticamente.',
            'Relatórios: E-mails mostra quem NÃO recebeu e por quê; Clientes lista quem optou por não receber e-mails. Os e-mails também passam a levar o cabeçalho List-Unsubscribe (botão "cancelar inscrição" do Gmail).',
        )),
        array('3.5.0', '2026-11-23', 'minor', array(
            'Menu reorganizado: tudo que mexe no site agora fica em um só item, "Site", com submenus: Banners, Nossos Serviços, Eventos Trio Bagunça, Logos de clientes, Indicações, Galeria de Fotos, Recados, Avaliações do Google e Configurações do site (esta só para administradores).',
            'Serviços e Eventos renomeados para "Nossos Serviços" e "Eventos Trio Bagunça" (menu, telas e permissões). O contador de novos recados aparece também no item "Site".',
        )),
        array('3.4.1', '2026-11-23', 'bug', array(
            'Limpeza de arquivos: a lista marcada agora vai em um único campo (listas grandes perdiam itens pelo limite max_input_vars do PHP).',
            'Se o servidor negar permissão para mover/apagar, o sistema tenta um plano B (copiar e apagar) e, se ainda assim não der, mostra na página quais arquivos falharam e por quê — em vez de dizer que deu certo.',
        )),
        array('3.4.0', '2026-11-23', 'minor', array(
            'Configurações do site: o CEP vem primeiro e preenche rua, bairro, cidade e UF automaticamente (como no cadastro de clientes).',
            'Limpeza de arquivos: indicador de "carregando" ao procurar, mover, restaurar e esvaziar, para ninguém achar que travou.',
            'A lixeira agora apaga sozinha, de forma definitiva, os arquivos com mais de 30 dias; o aviso e cada lote mostram a data em que serão apagados.',
            'Nova migracao.sql única com TODAS as alterações de banco desde o início (segura: não apaga nem altera dados).',
        )),
        array('3.3.0', '2026-11-23', 'minor', array(
            'A limpeza passou para Configurações do site e agora varre TODO o site (da pasta principal às subpastas), não só imagens: acha arquivos que nenhuma página, estilo, script ou cadastro usa.',
            'Os arquivos marcados vão para a pasta _lixeira (com a mesma estrutura) e podem ser restaurados; só "Esvaziar lixeira" apaga de vez. Código (php/js/css) vem desmarcado por segurança.',
            'Confirmações da limpeza usam o popup do sistema, no lugar do alert do navegador.',
            'Galeria de fotos: miniaturas quadradas e alinhadas (corrigido o layout desconfigurado).',
        )),
        array('3.2.0', '2026-11-22', 'minor', array(
            'Novo módulo "Configurações do site" (só administrador/master, fora da grade de permissões): nome e CNPJ da empresa, logo, e-mails, telefones, WhatsApp, redes sociais e endereço.',
            'Esses dados passam a alimentar o site: logo (site, Espaço do Cliente, logins, painel e e-mails), e-mail que recebe o contato e remetente dos e-mails, telefones e WhatsApp, redes sociais, endereço do rodapé e dados do Google.',
            'Opções extras: frase de apresentação, descrição do site, TikTok, horário de atendimento, link do mapa e mensagem inicial do WhatsApp.',
        )),
        array('3.1.0', '2026-11-22', 'minor', array(
            'Aviso de sessão: a contagem de inatividade reinicia ao mexer no sistema (inclusive dentro das telas); faltando 1 minuto aparece um aviso com a contagem regressiva.',
            'Botão "Voltar" nas telas do painel que são abertas a partir de outra.',
            'Relatório de clientes mostra quais clientes atualizaram os próprios dados (e a data da última atualização de cada um).',
            'Nova tela "Limpeza de imagens" (Usuários > Limpeza de imagens): acha fotos sem uso e move para uma lixeira, sem apagar direto.',
        )),
        array('3.0.0', '2026-11-22', 'major', array(
            'Perfis de acesso (Administrador, Gerente, Padrão, Editor de conteúdo, Atendimento, Somente visualização e Personalizado) e permissões por menu: ver, cadastrar/alterar e excluir.',
            'Usuário só vê no menu o que tem permissão; o servidor bloqueia o acesso, o cadastro e a exclusão sem permissão.',
            'Usuário master oculto: o nome dele não aparece em logs nem relatórios.',
            'Número da versão no login do sistema e no rodapé do menu, com histórico de alterações.',
            'Plugin do Facebook carregado só quando o rodapé aparece (menos erros no console e página mais leve).',
        )),
        array('2.2.0', '2026-11-22', 'minor', array(
            'Recados: busca por nome, avaliação de 1 a 5 estrelas, média geral e estrelas no painel.',
            'Relatório de avaliações (distribuição, gráfico por dia e tabela completa).',
            'Rodapé com Facebook e Instagram; WhatsApp flutuante não cobre mais o rodapé.',
            'Fotos dos recados no painel sempre proporcionais.',
            'Gerador de hash da senha master pelo navegador, com olhinho e botão de copiar.',
        )),
        array('2.1.0', '2026-11-21', 'minor', array(
            'Tudo que o sistema guarda passa a ficar no banco de dados (limite de tentativas, fila de e-mails, erros).',
            'Avaliações do Google na página inicial, com rotação automática, e painel de gestão.',
            'Login do sistema com tema próprio; ícones de redes sociais redondos; ajustes de alinhamento.',
        )),
        array('2.0.0', '2026-11-21', 'major', array(
            'Site e Espaço do Cliente 100% responsivos (celular, tablet e computador).',
            'Novo visual "Festa" com as mesmas cores, animações e temas por página.',
            'Área do cliente com tema "clube VIP".',
        )),
        array('1.3.0', '2026-11-20', 'minor', array('Logs e relatórios por módulo, com gráficos e registro de atividades.', 'Origem do cadastro do cliente (site ou painel).')),
        array('1.2.0', '2026-11-19', 'minor', array('Filhos do cliente, aceite de WhatsApp e outro familiar no cadastro.', 'Manter conectado na área do cliente.', 'Controle do e-mail de aniversário (cliente e filhos).')),
        array('1.1.0', '2026-11-18', 'minor', array('Módulo de aniversariantes, sininho de avisos e histórico de e-mails enviados.', 'CPF mascarado, olhinho nas senhas e pop-ups modernos.')),
        array('1.0.0', '2026-11-17', 'major', array('Versão base corrigida: segurança, senhas com bcrypt, recuperação de senha, painel reorganizado e usuário master.')),
    );
}
