(function () {
  var onglets = document.querySelectorAll('[role="tab"]');
  onglets.forEach(function (o, i) {
    function choisir(x) {
      onglets.forEach(function (y) { var on = y === x; y.setAttribute('aria-selected', on); y.tabIndex = on ? 0 : -1; document.getElementById(y.getAttribute('aria-controls')).hidden = !on; });
      x.focus();
    }
    o.addEventListener('click', function () { choisir(o); });
    o.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') choisir(onglets[(i + 1) % onglets.length]);
      if (e.key === 'ArrowLeft') choisir(onglets[(i - 1 + onglets.length) % onglets.length]);
    });
  });
  document.querySelectorAll('.gce-filtres .puce').forEach(function (b, i, tous) {
    b.addEventListener('click', function () { tous.forEach(function (x) { x.setAttribute('aria-pressed', x === b); }); });
  });
  document.querySelectorAll('.gce-bascule').forEach(function (b) {
    var avant = b.textContent;
    b.addEventListener('click', function () { var on = b.getAttribute('aria-pressed') !== 'true'; b.setAttribute('aria-pressed', on); b.textContent = on ? b.dataset.on : avant; });
  });
  var bouton = document.getElementById('gce-participer'), nb = document.getElementById('gce-engages'), piste = document.getElementById('gce-piste');
  bouton.addEventListener('click', function () {
    var on = bouton.getAttribute('aria-pressed') !== 'true';
    var v = on ? 8 : 7;
    bouton.setAttribute('aria-pressed', on);
    bouton.textContent = on ? 'Engagée, annuler' : 'Je participe';
    nb.textContent = v;
    piste.setAttribute('aria-valuenow', v);
    piste.querySelector('span').style.setProperty('--v', v / 10);
  });
})();
