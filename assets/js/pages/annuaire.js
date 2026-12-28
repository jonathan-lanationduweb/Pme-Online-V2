// Annuaire : filtres et tri sur place, lien liste <-> carte (données fictives).
const f = document.getElementById('ga-filtres');
const liste = document.getElementById('ga-resultats');
const cartes = [...liste.children];
const pin = id => document.querySelector(`[data-pin="${id}"]`);
const q0 = new URLSearchParams(location.search).get('q');
if (q0) f.q.value = q0;

function maj() {
  const q = f.q.value.trim().toLowerCase();
  let n = 0;
  cartes.forEach(c => {
    const d = c.dataset;
    const ok = (!f.metier.value || d.metier === f.metier.value) && (!f.region.value || d.region === f.region.value)
      && (!f.taille.value || d.taille === f.taille.value) && (!f.verifiees.checked || d.v === '1')
      && (!f.ao.checked || d.ao === '1') && (!q || c.textContent.toLowerCase().includes(q));
    c.hidden = !ok;
    pin(d.id).classList.toggle('ga-pin-off', !ok);
    if (ok) n++;
  });
  document.getElementById('ga-compte').textContent = n;
  document.getElementById('ga-compte-mot').textContent = n > 1 ? 'résultats' : 'résultat';
  document.getElementById('ga-vide').hidden = n > 0;
  const tri = document.getElementById('ga-tri').value;
  const cle = { pertinence: c => +c.dataset.ordre, nom: c => c.querySelector('h3 a').textContent, recentes: c => -c.dataset.an }[tri];
  [...cartes].sort((a, b) => { const x = cle(a), y = cle(b); return x < y ? -1 : x > y ? 1 : 0; }).forEach(c => liste.append(c));
}
f.addEventListener('input', maj);
document.getElementById('ga-tri').addEventListener('change', maj);
f.addEventListener('reset', () => setTimeout(maj));
f.addEventListener('submit', e => { e.preventDefault(); maj(); });

cartes.forEach(c => {
  const p = pin(c.dataset.id);
  c.addEventListener('mouseenter', () => p.classList.add('ga-pin-actif'));
  c.addEventListener('mouseleave', () => p.classList.remove('ga-pin-actif'));
  c.addEventListener('focusin', () => p.classList.add('ga-pin-actif'));
  c.addEventListener('focusout', () => p.classList.remove('ga-pin-actif'));
  p.addEventListener('click', () => { c.scrollIntoView({ block: 'center', behavior: 'smooth' }); c.querySelector('h3 a').focus({ preventScroll: true }); });
});

const voir = document.querySelector('.ga-voir-carte');
voir.addEventListener('click', () => {
  const o = voir.getAttribute('aria-expanded') !== 'true';
  voir.setAttribute('aria-expanded', String(o));
  voir.querySelector('span').textContent = o ? 'Voir la liste' : 'Voir la carte';
  document.querySelector('.ga-corps').classList.toggle('ga-carte-ouverte', o);
});
maj();

/* Mobile : les filtres restent rangés derrière un seul bouton */
{
  const ouvrir = document.getElementById('ga-ouvrir'), voirRes = document.getElementById('ga-voir');
  const etat = o => { f.classList.toggle('ouvert', o); ouvrir.setAttribute('aria-expanded', String(o)); };
  const libelles = () => {
    const n = [f.metier.value, f.region.value, f.taille.value, f.verifiees.checked, f.ao.checked].filter(Boolean).length;
    ouvrir.querySelector('span').textContent = n ? `Filtrer (${n} choisi${n > 1 ? 's' : ''})` : 'Filtrer';
    const r = +document.getElementById('ga-compte').textContent;
    voirRes.textContent = r > 1 ? `Voir les ${r} entreprises` : r ? 'Voir l\'entreprise' : 'Aucun résultat';
  };
  ouvrir.addEventListener('click', () => etat(!f.classList.contains('ouvert')));
  voirRes.addEventListener('click', () => { etat(false); document.querySelector('.ga-liste-tete').scrollIntoView({ block: 'start' }); });
  f.addEventListener('input', libelles);
  f.addEventListener('reset', () => setTimeout(libelles, 10));
  libelles();
}
