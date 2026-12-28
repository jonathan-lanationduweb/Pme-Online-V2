// Fiche entreprise : onglets, suivre, partager (copie du lien).
PMEOutils.onglets(document.querySelectorAll('[role=tab]'));
const message = document.querySelector('.ge-message');
const annoncer = t => { message.textContent = t; message.classList.add('ge-message-vu'); clearTimeout(annoncer.m); annoncer.m = setTimeout(() => message.classList.remove('ge-message-vu'), 3500); };
const suivre = document.querySelector('.ge-suivre');
suivre.addEventListener('click', () => {
  const oui = suivre.getAttribute('aria-pressed') !== 'true';
  suivre.setAttribute('aria-pressed', String(oui));
  suivre.querySelector('span').textContent = oui ? 'Suivie' : 'Suivre';
  annoncer(oui ? 'Vous suivez Atelier Morel SARL.' : 'Vous ne suivez plus Atelier Morel SARL.');
});
