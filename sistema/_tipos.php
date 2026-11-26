<?php
/** Tipos de serviço: chave exibida => valores gravados no banco (Pintura aceita o nome antigo também). */
function servico_tipos() {
    return array(
        'Animação Infantil' => array('Animação Infantil'),
        'Animação Online' => array('Animação Online'),
        'Camarim Fashion' => array('Camarim Fashion'),
        'Contação de História' => array('Contação de História'),
        'Oficina de Slime' => array('Oficina de Slime'),
        'Personagem Vivo' => array('Personagem Vivo'),
        'Pintura de Corporal' => array('Pintura de Corporal', 'Pintura de Rosto'),
        'Vídeo Chamada Mágica' => array('Vídeo Chamada Mágica'),
        'Vídeo Personalizado Mágico' => array('Vídeo Personalizado Mágico'),
    );
}
