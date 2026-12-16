/* Google Analytics 4 de Burger Hill, mediante la etiqueta de Google GTM-NZQ8WBKR.
   Si se deja TAG_ID vacío, no se carga nada.
   Los nombres de los eventos coinciden con los que muestra el panel administrativo (/admin/analytics.php). */
(function () {
  'use strict';
  var TAG_ID = 'GTM-NZQ8WBKR';
  if (!/^(GTM|G)-[A-Z0-9]+$/.test(TAG_ID)) return;

  var s = document.createElement('script'); s.async = true;
  s.src = 'https://www.googletagmanager.com/' + (TAG_ID.indexOf('GTM-') === 0 ? 'gtm.js' : 'gtag/js') + '?id=' + encodeURIComponent(TAG_ID);
  document.head.appendChild(s);
  window.dataLayer = window.dataLayer || [];
  var gtag = window.gtag = function () { window.dataLayer.push(arguments); };
  gtag('js', new Date());
  if (TAG_ID.indexOf('G-') === 0) gtag('config', TAG_ID);

  var sede = function () { var b = document.querySelector('#rsSedes [aria-pressed="true"]'); return b ? b.textContent.trim() : ''; };
  document.addEventListener('click', function (e) {
    var el = e.target.closest && e.target.closest('a, button');
    if (!el) return;
    var href = el.getAttribute('href') || '';
    if (el.getAttribute('aria-disabled') === 'true') return;
    if (el.id === 'rsEnviar') {
      var pax = Number((document.getElementById('rsPax') || {}).textContent) || 0;
      gtag('event', 'reserva_enviada', { sede: sede(), personas: pax });
      gtag('event', 'generate_lead', { lead_source: 'reserva', value: pax });
    } else if (el.id === 'bzEnviar') {
      gtag('event', 'opinion_enviada', { estrellas: document.querySelectorAll('#bzEstrellas .on').length });
    } else if (href.indexOf('bibisoft') > -1) {
      gtag('event', 'pedir_domicilio', { link_text: el.textContent.trim().slice(0, 40) });
      gtag('event', 'generate_lead', { lead_source: 'pedido' });
    } else if (href.indexOf('wa.me') > -1) {
      gtag('event', /patrocinador/i.test(href) ? 'patrocinador' : 'contact', { method: 'whatsapp' });
    } else if (href.indexOf('instagram.com') > -1) {
      gtag('event', 'click_instagram', { cuenta: href.replace(/^.*instagram\.com\/([^/?]+).*$/, '$1') });
    } else if (/google\.[a-z.]+\/maps|maps\.app\.goo\.gl|goo\.gl\/maps|waze\.com/.test(href)) {
      gtag('event', 'como_llegar', {});
    }
  }, true);
  document.addEventListener('play', function (e) {
    var v = e.target; if (!v || v.tagName !== 'VIDEO' || v.dataset.gaVisto) return;
    v.dataset.gaVisto = '1'; gtag('event', 'video_play', { video: v.id || 'video' });
  }, true);
})();
