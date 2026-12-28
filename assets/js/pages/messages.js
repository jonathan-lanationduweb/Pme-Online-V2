(function () {
  var cadre = document.getElementById('gm-cadre');
  var convs = document.querySelectorAll('#gm-convs li');
  var vide = document.getElementById('gm-vide');
  var filtre = 'tout';
  function appliquer() {
    var q = document.getElementById('gm-q').value.toLowerCase();
    var n = 0;
    convs.forEach(function (li) {
      var ok = (filtre === 'tout' || li.dataset.etat === filtre) && li.textContent.toLowerCase().indexOf(q) > -1;
      li.hidden = !ok; if (ok) n++;
    });
    vide.hidden = n > 0;
  }
  document.querySelectorAll('.gm-onglets .puce').forEach(function (b, i, tous) {
    b.addEventListener('click', function () {
      tous.forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
      filtre = b.dataset.f; appliquer();
    });
  });
  document.getElementById('gm-q').addEventListener('input', appliquer);
  document.querySelectorAll('a.gm-conv').forEach(function (a) {
    a.addEventListener('click', function (e) {
      e.preventDefault();
      document.querySelectorAll('a.gm-conv').forEach(function (x) { x.removeAttribute('aria-current'); });
      a.setAttribute('aria-current', 'true');
      a.classList.remove('gm-nonlu');
      var p = a.querySelector('.gm-pastille'); if (p) p.remove();
      cadre.classList.add('gm-voir');
      document.getElementById('gm-texte').focus({ preventScroll: true });
    });
  });
  document.getElementById('gm-retour').addEventListener('click', function () { cadre.classList.remove('gm-voir'); });
  document.querySelectorAll('[data-rep]').forEach(function (b) {
    b.addEventListener('click', function () { b.parentNode.outerHTML = '<span class="gm-meta">' + b.dataset.rep + '</span>'; });
  });
  var fil = document.getElementById('gm-fil');
  var texte = document.getElementById('gm-texte');
  document.getElementById('gm-repondre').addEventListener('submit', function () {
    var v = texte.value.trim(); if (!v) return;
    var d = document.createElement('div');
    d.className = 'gm-bulle gm-moi gm-nouvelle';
    var p = document.createElement('p'); p.textContent = v;
    var h = document.createElement('span'); h.className = 'gm-heure mono'; h.textContent = 'à l’instant · envoyé';
    d.appendChild(p); d.appendChild(h); fil.appendChild(d);
    texte.value = ''; fil.scrollTop = fil.scrollHeight;
  });
  texte.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); document.getElementById('gm-envoyer').click(); } });
  document.getElementById('gm-bloquer').addEventListener('click', function () {
    if (confirm('Bloquer Hélène Bonnard ? Elle ne pourra plus vous écrire.')) { this.lastChild.textContent = 'Contact bloqué'; }
  });
  fil.scrollTop = fil.scrollHeight;
  /* Lien direct depuis la bulle de l'en-tête : messages.html#c=nom */
  function ouvrirDepuisAdresse() {
    var m = location.hash.match(/^#c=([\w-]+)/); if (!m) return;
    var li = document.querySelector('#gm-convs li[data-c="' + m[1] + '"]'); if (!li) return;
    var a = li.querySelector('a.gm-conv');
    if (a) a.click(); else { li.scrollIntoView({ block: 'center' }); li.classList.add('gm-cible'); }
  }
  ouvrirDepuisAdresse();
  window.addEventListener('hashchange', ouvrirDepuisAdresse);
})();
