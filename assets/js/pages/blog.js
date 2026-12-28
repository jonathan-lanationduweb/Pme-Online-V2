(function () {
  var g = document.getElementById('gbl-grille');
  document.querySelectorAll('.gbl-puces .puce').forEach(function (b) {
    b.addEventListener('click', function () {
      var c = b.dataset.cat, n = 0;
      g.querySelectorAll('li').forEach(function (li) { var ok = !c || li.dataset.cat === c; li.hidden = !ok; if (ok) n++; });
      document.getElementById('gbl-vide').hidden = n > 0;
      document.querySelectorAll('.gbl-puces .puce').forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
    });
  });
})();
