// Fiche entreprise : onglets, suivre, partager (copie du lien).
const onglets = [...document.querySelectorAll('[role=tab]')];
const choisir = o => onglets.forEach(t => {
  const oui = t === o;
  t.setAttribute('aria-selected', String(oui));
  t.tabIndex = oui ? 0 : -1;
  document.getElementById(t.getAttribute('aria-controls')).hidden = !oui;
});
onglets.forEach((o, i) => {
  o.addEventListener('click', () => choisir(o));
  o.addEventListener('keydown', e => {
    const d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
    if (d) { const n = onglets[(i + d + onglets.length) % onglets.length]; choisir(n); n.focus(); }
  });
});
const message = document.querySelector('.ge-message');
const annoncer = t => { message.textContent = t; message.classList.add('ge-message-vu'); clearTimeout(annoncer.m); annoncer.m = setTimeout(() => message.classList.remove('ge-message-vu'), 3500); };
const suivre = document.querySelector('.ge-suivre');
suivre.addEventListener('click', () => {
  const oui = suivre.getAttribute('aria-pressed') !== 'true';
  suivre.setAttribute('aria-pressed', String(oui));
  suivre.querySelector('span').textContent = oui ? 'Suivie' : 'Suivre';
  annoncer(oui ? 'Vous suivez Atelier Morel SARL.' : 'Vous ne suivez plus Atelier Morel SARL.');
});
document.querySelector('.ge-partager').addEventListener('click', () => {
  navigator.clipboard?.writeText(location.href).catch(() => {});
  annoncer('Lien de la fiche copié.');
});
