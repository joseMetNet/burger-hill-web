/* Panel Burger Hill: imprimir, confirmaciones y guardado del estado al elegirlo (sin HTML dinámico) */
(function () {
  'use strict';
  document.querySelectorAll('.js-imprimir').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
  document.querySelectorAll('form.js-confirmar').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirmar') || '¿Confirmar?')) e.preventDefault(); });
  });
  // En la lista de reservas, elegir un estado lo guarda de una vez
  document.querySelectorAll('select.js-auto').forEach(function (s) {
    var b = s.form && s.form.querySelector('button'); if (b) b.hidden = true;
    s.addEventListener('change', function () { s.form.submit(); });
  });
})();
