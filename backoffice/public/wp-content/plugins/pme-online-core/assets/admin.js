'use strict';
document.querySelectorAll('[data-voir]').forEach(b => b.addEventListener('click', () => {
  const c = document.getElementById(b.dataset.voir), v = c.type === 'password';
  c.type = v ? 'text' : 'password'; b.textContent = v ? 'Masquer' : 'Afficher'; b.setAttribute('aria-pressed', String(v)); c.focus();
}));
// La clé du lien reçu par e-mail est après le # : elle n'est jamais envoyée dans une adresse, puis disparaît de la barre.
const cle = document.querySelector('form[data-cle] input[name=cle]');
if (cle && location.hash.startsWith('#cle=')) { cle.value = decodeURIComponent(location.hash.slice(5)); history.replaceState(null, '', location.pathname); }
// Un seul envoi par formulaire, avec un état d'attente visible.
document.querySelectorAll('form[method=post]').forEach(f => f.addEventListener('submit', e => {
  if (f.dataset.envoi) { e.preventDefault(); return; } f.dataset.envoi = '1';
  const b = f.querySelector('button:not([type=button])'); if (b) { b.setAttribute('aria-disabled', 'true'); b.textContent = 'En cours…'; }
}));
window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
