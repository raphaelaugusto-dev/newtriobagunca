<?php include "head.php"; ?>
<div id="corpo"><!--INICIO CORPO-->
	<div class="texto">
		<div id="titulos">
			PERSONAGENS VIVOS
		</div>
            <p>
                  Os personagens vivos estão disponíveis para fazer a alegria do se evento por 1 ou 2 horas, e a depender do desejo e necessidade do cliente e evento, esse tempo pode ser maior ou menor.
            </p>
            <p>
                  Prezamos pela qualidade do serviço, da caracterização e da construção do personagem. E diante disso, trabalhamos para que as características físicas, o vestuário e a 
                  atuação dos mesmos se aproximem bastante aos originais.  Os personagens do Trio Bagunça têm como diferencial a enorme interação com as crianças, a qual permite uma 
                  aproximação maior entre as crianças e os personagens, garantindo muita magia, criatividade e diversão. Além disso, otimizamos ainda mais a interação por meio da 
                  apresentação musical dos mesmos, que pode ser realizada por meio de uma entrada surpresa ou com uma dança antes dos parabéns. Hoje, o Trio Bagunça conta com diversas 
                  opções personagens vivos e mascotes humanizados, desde os mais clássicos e quase eternos, como também os que são novidades e febres do momento.
            </p>
            <p>
                  Para apresentar melhor as opções no site, os personagens estão divididos por letra das iniciais de seus nomes.
            </p>
<?php
$letra = isset($_GET['letra']) ? strtoupper(substr(trim($_GET['letra']), 0, 1)) : '';
if (!preg_match('/^[A-Z]$/', $letra)) { $letra = ''; }
$__ini = array();
$__q = DBExecute("SELECT DISTINCT UPPER(LEFT(nome_servico,1)) AS l FROM servicos WHERE tipo_servico = ?", array('Personagem Vivo'));
if ($__q instanceof mysqli_result) { while ($__x = mysqli_fetch_assoc($__q)) { $__ini[$__x['l']] = true; } }
?>
<nav class="alphabet" aria-label="Filtrar personagens por letra">
	<a href="personagens_vivos#personagens" class="<?php echo $letra === '' ? 'on' : ''; ?>">Todos</a>
	<?php foreach (range('A', 'Z') as $__l) { if (isset($__ini[$__l])) { echo '<a href="personagens_vivos?letra=' . $__l . '#personagens" class="' . ($letra === $__l ? 'on' : '') . '">' . $__l . '</a>'; } } ?>
</nav>
<div id="personagens"></div>
<?php $tipo = 'Personagem Vivo'; include '_galeria_servico.php'; ?>
	</div><!--FIM TEXTO-->
</div><!--FIM CORPO-->
<?php include "footer.php"; ?>