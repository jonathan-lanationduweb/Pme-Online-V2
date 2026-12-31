import './styles/polices.css';
import './styles/base.css';
import './styles/thematique.css';

// Menu mobile : une touche Échap ou un clic au dehors le referme.
const menu = document.querySelector('.menu-mobile');
document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && menu?.open) { menu.open = false; menu.querySelector('summary').focus(); } });
document.addEventListener('click', (e) => { if (menu?.open && !e.target.closest('.menu-mobile')) menu.open = false; });
menu?.addEventListener('toggle', () => { document.documentElement.classList.toggle('menu-ouvert', menu.open); });

// Déconnexion : même service que le reste du site. Le jeton est demandé au moment du clic.
document.addEventListener('click', async (e) => {
  const b = e.target.closest('[data-pme-deconnexion]'); if (!b) return;
  b.disabled = true;
  try {
    const s = await (await fetch('/wp-json/pme/v1/session', { headers: { Accept: 'application/json' } })).json();
    if (s.connecte) { const r = await fetch('/wp-json/pme/v1/session', { method: 'DELETE', headers: { 'X-WP-Nonce': s.nonce } }); if (!r.ok) throw new Error(); }
    try { Object.keys(localStorage).filter((k) => k.startsWith('pme-brouillon-')).forEach((k) => localStorage.removeItem(k)); } catch { /* stockage coupé */ }
    location.assign('/');
  } catch { b.disabled = false; b.textContent = 'Réessayer'; }
});
