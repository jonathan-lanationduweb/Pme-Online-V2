import './styles/polices.css';
import './styles/base.css';
import './styles/front/commun.css';
import './styles/front/index.css';
import './styles/front/ressources.css';
import './styles/front/opportunites.css';
import './styles/front/guide.css';
import './styles/front/academie.css';
import './styles/front/blog.css';
import './styles/front/faq.css';
import './styles/front/forum.css';
import './styles/front/reseau.css';
import './styles/front/devis.css';
import './styles/front/juridique.css';
import './styles/front/article.css';
import './styles/front/appels.css';
import './styles/front/connexion.css';
import './styles/front/inscription.css';
import './styles/front/sujet.css';
import './styles/front/cours.css';
import './styles/front/mobile.css';
import './styles/thematique.css';

// Volets de l'en-tête et menu du téléphone : un seul ouvert à la fois. Échap ou un clic au dehors les referme.
const tete = document.getElementById('entete');
const volets = [...document.querySelectorAll('.entete details')];
const menu = document.querySelector('.menu-mobile');
const bouton = document.querySelector('[data-pme-menu]');
document.documentElement.classList.add('js');
document.addEventListener('keydown', (e) => { if (e.key !== 'Escape') return; const v = volets.find((x) => x.open); if (!v) return; v.open = false; const s = v.querySelector('summary'); (v === menu && !s.offsetParent ? bouton : s)?.focus(); });
document.addEventListener('click', (e) => { for (const v of volets) if (v.open && !v.contains(e.target) && !(v === menu && bouton?.contains(e.target))) v.open = false; });
for (const v of volets) v.addEventListener('toggle', () => { if (v.open) { for (const x of volets) if (x !== v && !x.contains(v)) x.open = false; v.querySelector('input[type="search"]')?.focus(); } });
bouton?.addEventListener('click', () => { if (menu) menu.open = !menu.open; });
menu?.addEventListener('toggle', () => { bouton?.setAttribute('aria-expanded', String(menu.open)); });

// Accueil : l'en-tête amarante devient nuit dès que la page défile.
if (tete?.classList.contains('entete-accueil')) { const suivre = () => tete.classList.toggle('entete-defile', scrollY > 8); addEventListener('scroll', suivre, { passive: true }); suivre(); }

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
