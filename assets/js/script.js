/* Google Fotos — Grupo Perussi */
(function () {
  'use strict';

  function initPalco(raiz, automatico) {
    var todosSlides = raiz.querySelectorAll('.gfotos-gp-slide');
    if (!todosSlides.length) return;
    var todosMinis = raiz.querySelectorAll('.gfotos-gp-mini');
    function visiveis(lista) {
      return Array.prototype.filter.call(lista, function (el) {
        return !el.classList.contains('gfotos-gp-oculto');
      });
    }
    var slides = visiveis(todosSlides);
    var minis = visiveis(todosMinis);
    raiz.gfotosAtualizarPalco = function () {
      slides = visiveis(todosSlides);
      minis = visiveis(todosMinis);
      mostrar(atual);
    };
    var contador = raiz.querySelector('.gfotos-gp-contador');
    var atual = 0;
    var timer = null;

    function mostrar(i) {
      atual = (i + slides.length) % slides.length;
      slides.forEach(function (s, j) { s.classList.toggle('gfotos-gp-ativo', j === atual); });
      minis.forEach(function (m, j) { m.classList.toggle('gfotos-gp-ativo', j === atual); });
      if (contador) contador.textContent = (atual + 1) + ' / ' + slides.length;
    }
    function reiniciar() {
      if (!automatico) return;
      clearInterval(timer);
      timer = setInterval(function () { mostrar(atual + 1); }, 4500);
    }
    var ant = raiz.querySelector('.gfotos-gp-ant');
    var prox = raiz.querySelector('.gfotos-gp-prox');
    if (ant) ant.addEventListener('click', function () { mostrar(atual - 1); reiniciar(); });
    if (prox) prox.addEventListener('click', function () { mostrar(atual + 1); reiniciar(); });
    todosMinis.forEach(function (m) {
      m.addEventListener('click', function () {
        mostrar(parseInt(m.getAttribute('data-gfotos-ir'), 10) || 0);
        reiniciar();
      });
    });
    reiniciar();
  }

  function initLightbox(raiz) {
    var links = Array.prototype.slice.call(raiz.querySelectorAll('[data-gfotos-ampliar]'));
    if (!links.length) return;
    var atual = 0;
    var caixa = null;

    function fechar() {
      if (caixa) { caixa.remove(); caixa = null; }
      document.removeEventListener('keydown', teclado);
    }
    function mostrar(i) {
      atual = (i + links.length) % links.length;
      caixa.querySelector('img').src = links[atual].href;
      caixa.querySelector('.gfotos-gp-lb-contador').textContent = (atual + 1) + ' / ' + links.length;
    }
    function teclado(e) {
      if (e.key === 'Escape') fechar();
      if (e.key === 'ArrowLeft') mostrar(atual - 1);
      if (e.key === 'ArrowRight') mostrar(atual + 1);
    }
    function abrir(i) {
      fechar();
      caixa = document.createElement('div');
      caixa.className = 'gfotos-gp-lightbox';
      caixa.innerHTML =
        '<button type="button" class="gfotos-gp-lb-fechar" aria-label="Fechar">&times;</button>' +
        '<button type="button" class="gfotos-gp-lb-ant" aria-label="Foto anterior">&#8249;</button>' +
        '<img alt="">' +
        '<button type="button" class="gfotos-gp-lb-prox" aria-label="Próxima foto">&#8250;</button>' +
        '<span class="gfotos-gp-lb-contador"></span>';
      document.body.appendChild(caixa);
      caixa.querySelector('.gfotos-gp-lb-fechar').addEventListener('click', fechar);
      caixa.querySelector('.gfotos-gp-lb-ant').addEventListener('click', function () { mostrar(atual - 1); });
      caixa.querySelector('.gfotos-gp-lb-prox').addEventListener('click', function () { mostrar(atual + 1); });
      caixa.addEventListener('click', function (e) { if (e.target === caixa) fechar(); });
      document.addEventListener('keydown', teclado);
      mostrar(i);
    }
    links.forEach(function (link, i) {
      link.addEventListener('click', function (e) {
        e.preventDefault();
        abrir(i);
      });
    });
  }

  function initMostrarMais(raiz) {
    var botao = raiz.querySelector('[data-gfotos-mais]');
    if (!botao) return;
    var lote = parseInt(botao.getAttribute('data-gfotos-mais'), 10) || 0;
    botao.addEventListener('click', function () {
      // Revela o próximo lote em cada grupo (itens, slides, miniaturas).
      ['.gfotos-gp-item', '.gfotos-gp-slide', '.gfotos-gp-mini'].forEach(function (seletor) {
        var ocultos = raiz.querySelectorAll(seletor + '.gfotos-gp-oculto');
        Array.prototype.slice.call(ocultos, 0, lote).forEach(function (el) {
          el.classList.remove('gfotos-gp-oculto');
        });
      });
      if (raiz.gfotosAtualizarPalco) raiz.gfotosAtualizarPalco();
      if (!raiz.querySelector('.gfotos-gp-oculto')) {
        var wrap = botao.closest('.gfotos-gp-mais-wrap');
        if (wrap) wrap.remove(); else botao.remove();
      }
    });
  }

  document.querySelectorAll('.gfotos-gp').forEach(function (raiz) {
    initMostrarMais(raiz);
    if (raiz.classList.contains('gfotos-gp-carrossel')) initPalco(raiz, false);
    if (raiz.classList.contains('gfotos-gp-slideshow')) initPalco(raiz, true);
    if (raiz.getAttribute('data-gfotos-lightbox')) initLightbox(raiz);
  });
})();
