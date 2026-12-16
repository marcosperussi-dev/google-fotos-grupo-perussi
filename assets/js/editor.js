/* Google Fotos — Grupo Perussi: bloco do editor */
(function (wp) {
  'use strict';
  var el = wp.element.createElement;
  var Fragment = wp.element.Fragment;
  var InspectorControls = wp.blockEditor.InspectorControls;
  var PanelBody = wp.components.PanelBody;
  var TextControl = wp.components.TextControl;
  var SelectControl = wp.components.SelectControl;
  var ToggleControl = wp.components.ToggleControl;
  var Placeholder = wp.components.Placeholder;
  var ServerSideRender = wp.serverSideRender;

  var MODOS = [
    { label: 'Grade (fotos lado a lado)', value: 'grade' },
    { label: 'Mosaico (alturas variadas)', value: 'mosaico' },
    { label: 'Carrossel (foto grande + miniaturas)', value: 'carrossel' },
    { label: 'Slideshow (foto grande, passa sozinho)', value: 'slideshow' },
    { label: 'Lista (uma foto por linha)', value: 'lista' }
  ];

  wp.blocks.registerBlockType('grupo-perussi/google-fotos', {
    title: 'Google Fotos',
    description: 'Mostra as fotos de um álbum público do Google Fotos.',
    icon: 'format-gallery',
    category: 'media',
    attributes: {
      url: { type: 'string', default: '' },
      modo: { type: 'string', default: 'grade' },
      colunas: { type: 'string', default: '3' },
      limite: { type: 'string', default: '0' },
      ordem: { type: 'string', default: 'album' },
      lightbox: { type: 'string', default: 'sim' },
      titulo: { type: 'string', default: 'sim' },
      link: { type: 'string', default: 'nao' }
    },
    edit: function (props) {
      var a = props.attributes;
      function set(chave) {
        return function (valor) {
          var novo = {};
          novo[chave] = valor;
          props.setAttributes(novo);
        };
      }
      function simNao(chave) {
        return function (valor) {
          var novo = {};
          novo[chave] = valor ? 'sim' : 'nao';
          props.setAttributes(novo);
        };
      }

      var controles = el(InspectorControls, null,
        el(PanelBody, { title: 'Google Fotos', initialOpen: true },
          el(TextControl, {
            label: 'URL do álbum público',
            help: 'No Google Fotos, abra o álbum, toque em Compartilhar e copie o link.',
            value: a.url,
            onChange: set('url'),
            placeholder: 'https://photos.app.goo.gl/...'
          }),
          el(SelectControl, {
            label: 'Modo de exibição',
            value: a.modo,
            options: MODOS,
            onChange: set('modo')
          }),
          el(SelectControl, {
            label: 'Colunas (grade e mosaico)',
            value: a.colunas,
            options: ['2', '3', '4', '5', '6'].map(function (n) { return { label: n, value: n }; }),
            onChange: set('colunas')
          }),
          el(TextControl, {
            label: 'Limite de fotos (0 = todas; o restante abre no botão "mostrar mais...")',
            type: 'number',
            value: a.limite,
            onChange: set('limite')
          }),
          el(SelectControl, {
            label: 'Ordem das fotos',
            value: a.ordem,
            options: [
              { label: 'Ordem do álbum', value: 'album' },
              { label: 'Ordem inversa', value: 'inversa' }
            ],
            onChange: set('ordem')
          }),
          el(ToggleControl, {
            label: 'Ampliar ao clicar (lightbox)',
            checked: a.lightbox === 'sim',
            onChange: simNao('lightbox')
          }),
          el(ToggleControl, {
            label: 'Mostrar o título do álbum',
            checked: a.titulo === 'sim',
            onChange: simNao('titulo')
          }),
          el(ToggleControl, {
            label: 'Mostrar link para o álbum no Google Fotos',
            checked: a.link === 'sim',
            onChange: simNao('link')
          }),
          el('p', { className: 'gfotos-gp-credito' },
            'Feito por ',
            el('a', { href: 'https://grupoperussi.cloud', target: '_blank', rel: 'noopener' }, 'Grupo Perussi'),
            ' — grupoperussi.cloud'
          )
        )
      );

      if (!a.url) {
        return el(Fragment, null, controles,
          el(Placeholder, {
            icon: 'format-gallery',
            label: 'Google Fotos',
            instructions: 'Cole a URL do álbum público do Google Fotos e escolha o modo de exibição.'
          },
            el(TextControl, {
              label: 'URL do álbum público',
              value: a.url,
              onChange: set('url'),
              placeholder: 'https://photos.app.goo.gl/...'
            }),
            el(SelectControl, {
              label: 'Modo de exibição',
              value: a.modo,
              options: MODOS,
              onChange: set('modo')
            }),
            el('p', { className: 'gfotos-gp-credito' },
              'Feito por ',
              el('a', { href: 'https://grupoperussi.cloud', target: '_blank', rel: 'noopener' }, 'Grupo Perussi'),
              ' — grupoperussi.cloud'
            )
          )
        );
      }

      return el(Fragment, null, controles,
        el(ServerSideRender, {
          block: 'grupo-perussi/google-fotos',
          attributes: a
        })
      );
    },
    save: function () { return null; }
  });
})(window.wp);
