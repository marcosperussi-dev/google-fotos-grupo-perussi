/* Google Fotos — Grupo Perussi: botão do editor clássico */
(function ($) {
  'use strict';
  $(function () {
    var modal = $('#gfotos-gp-modal');
    if (!modal.length) return;

    $(document).on('click', '[data-gfotos-abrir]', function () {
      modal.removeAttr('hidden');
      $('#gfotos-gp-url').trigger('focus');
    });
    modal.on('click', '[data-gfotos-fechar]', function () {
      modal.attr('hidden', true);
    });
    modal.on('click', function (e) {
      if (e.target === modal[0]) modal.attr('hidden', true);
    });
    modal.on('click', '[data-gfotos-inserir]', function () {
      var url = $.trim($('#gfotos-gp-url').val());
      if (!url) {
        alert('Cole a URL do álbum público do Google Fotos.');
        $('#gfotos-gp-url').trigger('focus');
        return;
      }
      var shortcode = '[google_fotos url="' + url.replace(/"/g, '') + '"'
        + ' modo="' + $('#gfotos-gp-modo').val() + '"'
        + ' colunas="' + $('#gfotos-gp-colunas').val() + '"'
        + ' limite="' + ($('#gfotos-gp-limite').val() || '0') + '"'
        + ' lightbox="' + ($('#gfotos-gp-lightbox').is(':checked') ? 'sim' : 'nao') + '"'
        + ' titulo="' + ($('#gfotos-gp-titulo').is(':checked') ? 'sim' : 'nao') + '"'
        + ' link="' + ($('#gfotos-gp-link').is(':checked') ? 'sim' : 'nao') + '"]';
      if (window.wp && wp.media && wp.media.editor) {
        wp.media.editor.insert(shortcode);
      } else if (window.send_to_editor) {
        window.send_to_editor(shortcode);
      }
      modal.attr('hidden', true);
    });
  });
})(jQuery);
