$(document).ready(function(){
	/* .cpf é tratado em ui.js (máscara 000.***.***-00 com olhinho) */
	$(".fixo").mask("(99) 9999-9999");
	$(".cel").mask("(99) 99999-9999");
	$(".moeda").mask("#.##0,00", {reverse: true});
	$(".hora").mask("99:99");
	$(".data").mask("99/99/9999");
	$(".cep").mask("99.999-999");
})