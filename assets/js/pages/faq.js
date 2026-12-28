// FAQ : recherche qui filtre les questions, thème courant dans le sommaire.
const champ = document.getElementById('gf-q');
const themes = [...document.querySelectorAll('.gf-theme')];
const sans = PMEOutils.norm;
champ.addEventListener('input', () => {
  const q = sans(champ.value.trim());
  let total = 0;
  themes.forEach(t => {
    let n = 0;
    t.querySelectorAll('details').forEach(d => {
      const ok = !q || sans(d.textContent).includes(q);
      d.hidden = !ok;
      d.open = !!q && ok;
      if (ok) n++;
    });
    t.hidden = n === 0;
    const c = document.querySelector(`[data-n="${t.id}"]`);
    c.textContent = n;
    c.closest('li').classList.toggle('gf-zero', n === 0);
    total += n;
  });
  document.getElementById('gf-etat').textContent = total + (total > 1 ? ' questions' : ' question');
  document.getElementById('gf-vide').hidden = total > 0;
});
const liens = [...document.querySelectorAll('.gf-index a')];
const io = new IntersectionObserver(es => es.forEach(e => {
  if (!e.isIntersecting) return;
  liens.forEach(a => a.hash === '#' + e.target.id ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current'));
}), { rootMargin: '-30% 0px -60% 0px' });
themes.forEach(t => io.observe(t));
const section = document.getElementById(location.hash.slice(1)), cible = section && section.querySelector('details');
if (cible) cible.open = true;
