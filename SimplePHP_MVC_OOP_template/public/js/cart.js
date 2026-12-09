(function () {
  function dinero(valor, moneda) {
    return moneda + valor.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  function iniciarFormulario(form) {
    var entrada = form.querySelector('#fecha_entrada');
    var salida = form.querySelector('#fecha_salida');
    var adultos = form.querySelector('#adultos');
    var ninos = form.querySelector('#ninos');
    var resNoches = document.getElementById('resNoches');
    var resTotal = document.getElementById('resTotal');
    var pa = parseFloat(form.getAttribute('data-precio-adulto')) || 0;
    var pn = parseFloat(form.getAttribute('data-precio-nino')) || 0;
    var moneda = form.getAttribute('data-moneda') || '$';

    function aFecha(texto) {
      var p = texto.split('-');
      if (p.length !== 3) { return null; }
      return new Date(Date.UTC(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10)));
    }

    function calcular() {
      var a = aFecha(entrada.value);
      var b = aFecha(salida.value);
      var nA = parseInt(adultos.value, 10) || 0;
      var nN = parseInt(ninos.value, 10) || 0;
      if (a && !entrada.readOnly) {
        var siguiente = new Date(a.getTime() + 86400000);
        salida.min = siguiente.toISOString().slice(0, 10);
      }
      if (!a || !b || b <= a) {
        resNoches.textContent = '—';
        resTotal.textContent = '—';
        return;
      }
      var noches = Math.round((b - a) / 86400000);
      resNoches.textContent = noches + (noches === 1 ? ' noche' : ' noches');
      resTotal.textContent = dinero(noches * (nA * pa + nN * pn), moneda);
    }

    [entrada, salida, adultos, ninos].forEach(function (campo) {
      campo.addEventListener('input', calcular);
      campo.addEventListener('change', calcular);
    });
    calcular();
  }

  function iniciar() {
    var form = document.getElementById('cartForm');
    if (form) { iniciarFormulario(form); }

    var confirmables = document.querySelectorAll('form[data-confirm]');
    Array.prototype.forEach.call(confirmables, function (f) {
      f.addEventListener('submit', function (e) {
        if (!window.confirm(f.getAttribute('data-confirm'))) { e.preventDefault(); }
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }
})();
