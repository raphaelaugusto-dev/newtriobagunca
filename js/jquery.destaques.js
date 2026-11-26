/* Banner rotativo. Inicia só depois que TODAS as imagens carregaram (window load),
   evitando banners sobrepostos/embaralhados ao recarregar a página. */
(function ($) {
  $(window).on('load', function () {
    var $ul = $('#blocoDestaques ul');
    if (!$ul.length) { return; }
    if (!$('#blocoDestaques div.paginas').length && $ul.children().length > 1) {
      $('<div></div>').addClass('paginas').insertBefore($ul);
    }
    $ul.cycle({
      fx: 'fade', speed: 700, timeout: 5000, fit: 0, containerResize: 0, slideResize: 0,
      pager: 'div.paginas', pause: true, pauseOnPagerHover: true,
      before: function () { $('#blocoDestaques').removeClass('carregando'); }
    });
    $('#blocoDestaques').addClass('pronto');
  });
})(jQuery);
