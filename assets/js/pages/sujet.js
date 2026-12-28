(function () {
  var toast = document.getElementById('gs-toast');
  function dire(t) { toast.textContent = t; toast.hidden = false; clearTimeout(toast.t); toast.t = setTimeout(function () { toast.hidden = true; }, 3000); }
  document.getElementById('gs-copier').addEventListener('click', function () {
    if (navigator.clipboard) navigator.clipboard.writeText(location.href).catch(function () {});
    dire('Lien du sujet copié');
  });
  document.getElementById('gs-linkedin').href = 'https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent(location.href);
  var ouvrir = document.getElementById('gs-ouvrir'), zone = document.getElementById('gs-zone');
  ouvrir.addEventListener('click', function () {
    var on = zone.hidden;
    zone.hidden = !on;
    ouvrir.setAttribute('aria-expanded', on);
    ouvrir.textContent = on ? 'Replier' : 'Écrire une réponse';
    if (on) document.getElementById('gs-texte').focus();
  });
  document.querySelector('.gs-plus').addEventListener('click', function () { this.textContent = 'Toutes les réponses sont affichées'; this.disabled = true; });
})();
