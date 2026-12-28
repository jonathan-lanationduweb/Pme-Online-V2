(function () {
  document.querySelectorAll('.gcs-rejoindre').forEach(function (b) {
    var avant = b.textContent;
    b.addEventListener('click', function () {
      var on = b.getAttribute('aria-pressed') !== 'true';
      b.setAttribute('aria-pressed', on);
      b.textContent = on ? b.dataset.on : avant;
    });
  });
  var type = 'tout', q = document.getElementById('gcs-q');
  function appliquer() {
    var v = q.value.toLowerCase(), n = 0;
    document.querySelectorAll('.gcs-carte').forEach(function (c) {
      var ok = (type === 'tout' || c.dataset.t === type) && c.textContent.toLowerCase().indexOf(v) > -1;
      c.hidden = !ok; if (ok) n++;
    });
    document.getElementById('gcs-vide').hidden = n > 0;
  }
  document.querySelectorAll('.gcs-filtres .puce').forEach(function (b, i, tous) {
    b.addEventListener('click', function () { tous.forEach(function (x) { x.setAttribute('aria-pressed', x === b); }); type = b.dataset.t; appliquer(); });
  });
  q.addEventListener('input', appliquer);
})();
