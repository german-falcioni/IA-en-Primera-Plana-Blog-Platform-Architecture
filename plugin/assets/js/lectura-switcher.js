/**
 * IA en Primera Plana — selector de nivel de lectura.
 *
 * Swap entre FÁCIL / NORMAL / EXPERTO sin recargar la página.
 *
 * El template publica los 3 bodies en divs ocultos dentro de
 * #gf-bodies (cada uno con data-nivel=facil|normal|experto). El
 * cuerpo activo se renderiza en #gf-art-body. Este script escucha
 * clicks en .gf-lec-opt y hace el swap.
 *
 * También maneja el reading progress bar del tope de la página.
 */
(function () {
  'use strict';

  function ready(fn) {
    if (document.readyState !== 'loading') { fn(); }
    else { document.addEventListener('DOMContentLoaded', fn); }
  }

  ready(function () {
    var host   = document.querySelector('.gf-blog-article');
    if (!host) { return; }

    var buttons = host.querySelectorAll('.gf-lec-opt');
    var target  = host.querySelector('#gf-art-body');
    var bodies  = host.querySelector('#gf-bodies');
    var progress = host.querySelector('.gf-progress');

    if (!buttons.length || !target || !bodies) { return; }

    function setNivel(nivel) {
      var src = bodies.querySelector('[data-nivel="' + nivel + '"]');
      if (!src) { return; }

      // Swap content.
      target.innerHTML = src.innerHTML;

      // Update button states.
      for (var i = 0; i < buttons.length; i++) {
        var b = buttons[i];
        if (b.getAttribute('data-nivel') === nivel) { b.classList.add('on'); }
        else { b.classList.remove('on'); }
      }

      // Update URL hash (suave, sin jump).
      try {
        var url = new URL(window.location.href);
        url.searchParams.set('nivel', nivel);
        window.history.replaceState({}, '', url.toString());
      } catch (e) { /* noop */ }
    }

    // Click handler.
    for (var i = 0; i < buttons.length; i++) {
      buttons[i].addEventListener('click', function (e) {
        e.preventDefault();
        var nivel = this.getAttribute('data-nivel');
        if (nivel) { setNivel(nivel); }
      });
    }

    // Init desde ?nivel=... si viene, o desde el default del server.
    try {
      var params = new URLSearchParams(window.location.search);
      var reqNivel = params.get('nivel');
      if (reqNivel && ['facil', 'normal', 'experto'].indexOf(reqNivel) !== -1) {
        setNivel(reqNivel);
      }
    } catch (e) { /* noop */ }

    // Preguntas — toggle .gf-open al hacer click en cada .gf-q-item.
    var qItems = host.querySelectorAll('.gf-questions .gf-q-item');
    for (var qi = 0; qi < qItems.length; qi++) {
      (function (item) {
        function toggle() { item.classList.toggle('gf-open'); }
        item.addEventListener('click', toggle);
        item.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); }
        });
      })(qItems[qi]);
    }

    // Reading progress bar.
    if (progress) {
      function updateProgress() {
        var scrollY = window.pageYOffset || document.documentElement.scrollTop;
        var viewportH = window.innerHeight;
        var fullH = document.documentElement.scrollHeight;
        var pct = Math.min(100, Math.max(0, (scrollY / (fullH - viewportH)) * 100));
        progress.style.width = pct + '%';

        // También actualizar el .gf-progress-box del sidebar si existe.
        var fill = host.querySelector('.gf-progress-box .gf-fill');
        if (fill) { fill.style.width = pct + '%'; }
        var pctLabel = host.querySelector('.gf-progress-box .gf-pct');
        if (pctLabel) { pctLabel.textContent = Math.round(pct) + '% leído'; }
      }
      window.addEventListener('scroll', updateProgress, { passive: true });
      window.addEventListener('resize', updateProgress);
      updateProgress();
    }
  });
})();
