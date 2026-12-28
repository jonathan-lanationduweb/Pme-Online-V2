(() => {
  const fiches = [...document.querySelectorAll('.gg-f')], q = document.getElementById('gg-q');
  let rub = '';
  const filtrer = () => {
    const t = q.value.trim(); let n = 0;
    fiches.forEach(f => { const ok = (!rub || f.dataset.rub === rub) && (!t || PMEOutils.contient(f.textContent, t)); f.hidden = !ok; if (ok) n++; });
    document.getElementById('gg-vide').hidden = n > 0;
    document.getElementById('gg-grille').classList.toggle('gg-filtree', !!(rub || t));
  };
  document.querySelectorAll('.gg-rub').forEach(b => b.onclick = () => { document.querySelectorAll('.gg-rub').forEach(x => x.setAttribute('aria-pressed', x === b)); rub = b.dataset.rub; filtrer(); });
  q.addEventListener('input', filtrer);
  q.form.onsubmit = e => { e.preventDefault(); filtrer(); };
  /* guide.html?q=… : recherche lancée depuis la loupe de l'en-tête */
  if (PMEOutils.parametre('q')) { q.value = PMEOutils.parametre('q'); filtrer(); document.getElementById('gg-grille').scrollIntoView({ block: 'center' }); }
})();
