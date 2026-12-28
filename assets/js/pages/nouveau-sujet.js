(function () {
  var sujets = [
    ['Répondre à un premier marché public : par où commencer ?', 6],
    ['Sous-traiter un lot de chantier : quel contrat ?', 12],
    ['Facturation électronique : quelle plateforme choisir ?', 14],
    ['Relancer un client qui ne paie pas : mise en demeure ou appel ?', 48],
    ['Embaucher un premier salarié : CDI ou CDD ?', 22],
    ['Renouvellement du bail commercial : le propriétaire peut-il tout augmenter ?', 11],
    ['Assurance du véhicule utilisé par un apprenti', 3]
  ];
  function norm(t) { return t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
  var form = document.getElementById('gns-form');
  var titre = document.getElementById('gns-titre'), texte = document.getElementById('gns-texte');
  var simB = document.getElementById('gns-similaires'), simL = document.getElementById('gns-similaires-liste');
  var brouillon = document.getElementById('gns-brouillon'), modifie = false;
  titre.addEventListener('input', function () {
    document.getElementById('ap-titre').textContent = titre.value || 'Le titre de votre sujet';
    var mots = norm(titre.value).split(/[^a-z0-9]+/).filter(function (m) { return m.length > 3; });
    var t = mots.length ? sujets.filter(function (s) { var n = norm(s[0]); return mots.some(function (m) { return n.indexOf(m) > -1; }); }).slice(0, 3) : [];
    simL.innerHTML = t.map(function (s) { return '<li><a href="sujet.html" target="_blank">' + s[0] + '</a><span class="mono">' + s[1] + ' rép.</span></li>'; }).join('');
    simB.hidden = !t.length;
  });
  texte.addEventListener('input', function () {
    var v = texte.value.trim();
    document.getElementById('ap-texte').innerHTML = v ? v.split(/\n\s*\n/).map(function (p) { return '<p>' + esc(p).replace(/\n/g, '<br>') + '</p>'; }).join('') : '<p class="gns-ap-vide">Votre texte apparaîtra ici.</p>';
    var n = texte.value.length;
    document.getElementById('gns-compte').textContent = n + (n > 1 ? ' caractères' : ' caractère');
  });
  form.addEventListener('change', function (e) {
    if (e.target.name === 'salle') document.getElementById('ap-salle').textContent = e.target.value;
  });
  form.addEventListener('input', function () { modifie = true; brouillon.textContent = 'Modifications non enregistrées'; });
  document.getElementById('gns-fichiers').addEventListener('change', function () {
    var noms = Array.prototype.map.call(this.files, function (f) { return f.name; });
    document.getElementById('gns-pieces').innerHTML = noms.map(function (n) { return '<li>' + esc(n) + '</li>'; }).join('');
    document.getElementById('ap-pieces').innerHTML = noms.map(function (n) { return '<li>' + esc(n) + '</li>'; }).join('');
  });
  document.getElementById('gns-enregistrer').addEventListener('click', function () {
    var d = new Date();
    brouillon.textContent = 'Brouillon enregistré à ' + String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
    modifie = false;
  });
  document.getElementById('gns-annuler').addEventListener('click', function (e) {
    if (modifie && !confirm('Quitter sans enregistrer ? Votre saisie sera perdue.')) e.preventDefault();
  });
  form.addEventListener('submit', function (e) {
    var okT = titre.value.trim().length > 0, okX = texte.value.trim().length > 0;
    document.getElementById('gns-err-titre').hidden = okT;
    document.getElementById('gns-err-texte').hidden = okX;
    titre.setAttribute('aria-invalid', !okT); texte.setAttribute('aria-invalid', !okX);
    e.preventDefault();
    if (!okT || !okX) { (okT ? texte : titre).focus(); return; }
    location.href = 'sujet.html';
  });
})();
