/* Blocs PME-Online. Chaque écriture demande un jeton neuf, puis appelle l'API pme/v1, qui contrôle les droits. */
(() => {
  'use strict';
  const API = '/wp-json/pme/v1';
  const lire = async (r) => { const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.message || 'Le service ne répond pas. Réessayez dans un instant.'); return j; };
  const envoyer = async (methode, chemin, corps, entetes = {}) => {
    const s = await lire(await fetch(API + '/session')), h = { Accept: 'application/json', ...entetes }; if (s.nonce) h['X-WP-Nonce'] = s.nonce;
    const o = { method: methode, headers: h }; if (corps instanceof FormData) o.body = corps; else if (corps !== undefined) { h['Content-Type'] = 'application/json'; o.body = JSON.stringify(corps); }
    return lire(await fetch(API + chemin, o).catch(() => { throw new Error('Connexion impossible. Vérifiez votre réseau, puis réessayez.'); }));
  };
  const interne = (c, defaut) => (/^\/(?![/\\])[\w\-./?=&%]*$/.test(c || '') ? c : defaut);
  const deposer = async (champ) => {
    const f = [...champ.files]; if (!f.length) throw new Error('Ajoutez au moins un justificatif.'); if (f.length > 4) throw new Error('4 fichiers au plus.');
    if (f.some((x) => x.size > 8388608)) throw new Error('Un fichier dépasse 8 Mo.');
    const ids = []; for (const x of f) { const d = new FormData(); d.append('usage', 'verification'); d.append('fichier', x); ids.push((await envoyer('POST', '/fichiers', d)).id); } return ids;
  };
  const cle = () => ({ 'Idempotency-Key': crypto.randomUUID() });
  const succes = (f, texte) => { const z = f.closest('.pmew').querySelector('.pme-succes'); z.textContent = texte; z.hidden = false; f.hidden = true; z.focus(); };

  // Après la demande de lien : renvoi possible au bout d'une minute, ou retour à l'adresse.
  const patienter = (b) => { clearInterval(b.pmeAttente); let n = 60; const t = b.dataset.texte ??= b.textContent; b.disabled = true; const dire = () => { b.textContent = n ? `${t} (${n} s)` : t; if (!n--) { clearInterval(b.pmeAttente); b.disabled = false; } }; b.pmeAttente = setInterval(dire, 1000); dire(); };
  const demandee = (f, email) => { succes(f, `Un e-mail vient de partir vers ${email}. Ouvrez le lien qu'il contient pour confirmer votre adresse et choisir votre mot de passe. Il est valable 24 heures.`); const z = f.closest('.pmew').querySelector('[data-pme-renvoi]'); z.pmeEmail = email; z.hidden = false; patienter(z.querySelector('[data-pme-renvoyer]')); };

  const ACTIONS = {
    connexion: async (f, d) => { await envoyer('POST', '/session', { email: d.get('email'), mot_de_passe: d.get('mot_de_passe') }); location.assign(interne(new URLSearchParams(location.search).get('retour'), f.dataset.suite)); },
    inscription: async (f, d) => { await envoyer('POST', '/inscription', { email: d.get('email') }); demandee(f, d.get('email')); },
    terminer: async (f, d) => { if (d.get('mot_de_passe') !== d.get('confirmation')) throw new Error('Les deux mots de passe sont différents.'); await envoyer('POST', '/inscription/fin', { jeton: f.pmeJeton, prenom: d.get('prenom'), nom: d.get('nom'), mot_de_passe: d.get('mot_de_passe'), conditions: d.get('conditions') ? 1 : 0 }); f.pmeJeton = '';
      try { await envoyer('POST', '/session', { email: f.pmeEmail, mot_de_passe: d.get('mot_de_passe') }); location.assign(d.get('suite') === 'client' ? f.dataset.client : f.dataset.entreprise); } catch { f.closest('[data-pme-terminer]').hidden = true; succes(f, 'Votre adresse est confirmée et votre compte est créé. Vous pouvez vous connecter.'); } },
    oubli: async (f, d) => { await envoyer('POST', '/mot-de-passe/oubli', { email: d.get('email') }); succes(f, 'Si un compte correspond à cette adresse, un lien vient de lui être envoyé. Il est valable 30 minutes.'); },
    nouveau: async (f, d) => { if (d.get('mot_de_passe') !== d.get('confirmation')) throw new Error('Les deux mots de passe sont différents.'); await envoyer('POST', '/mot-de-passe', { cle: f.dataset.cle, mot_de_passe: d.get('mot_de_passe') }); succes(f.closest('[data-pme-nouveau]').firstElementChild, 'Votre mot de passe est enregistré. Vous pouvez vous connecter.'); },
    revendiquer: async (f, d) => {
      const fichiers = f.pmeFichiers ??= await deposer(f.elements.pieces); f.pmeCle ??= cle();
      await envoyer('POST', `/entreprises/${f.dataset.fiche}/revendication`, { methode: d.get('methode'), fichiers }, f.pmeCle); location.assign(f.dataset.suite);
    },
    rejoindre: async (f) => { await envoyer('POST', '/entreprises', { siren: f.dataset.siren }); location.assign(f.dataset.suite); },
    renoncer: async (f) => { await envoyer('DELETE', '/moi/rattachement'); location.assign(f.dataset.suite); },
    ajouter: async (f, d) => { const c = Object.fromEntries(['siren', 'nom', 'forme', 'code_postal', 'ville'].map((k) => [k, d.get(k).trim()])); if (d.get('secteur_id')) c.secteur_id = Number(d.get('secteur_id')); await envoyer('POST', '/entreprises', c); location.assign(f.dataset.suite); },
    verifier: async (f, d) => { const fichiers = f.pmeFichiers ??= await deposer(f.elements.pieces); f.pmeCle ??= cle(); await envoyer('POST', '/verifications', { methode: d.get('methode'), fichiers }, f.pmeCle); location.assign(f.dataset.suite); },
    completer: async (f) => { const fichiers = f.pmeFichiers ??= await deposer(f.elements.pieces); await envoyer('POST', `/verifications/${f.dataset.dossier}/complement`, { fichiers }, cle()); location.reload(); },
  };
  const dire = (zone, texte) => { zone.textContent = texte; zone.hidden = !texte; };

  document.addEventListener('submit', async (e) => {
    const f = e.target.closest('form[data-pme]'); if (!f) return; e.preventDefault(); if (f.getAttribute('aria-busy') === 'true' || f.closest('[data-apercu]')) return;
    const zone = f.querySelector('.pme-avis-erreur'); dire(zone, '');
    const faux = [...f.elements].find((x) => x.willValidate && !x.checkValidity());
    if (faux) { const l = f.querySelector(`label[for="${faux.id}"]`)?.textContent || 'Acceptation des conditions'; dire(zone, `${l} : ${faux.validity.valueMissing ? 'à renseigner.' : faux.validationMessage}`); faux.setAttribute('aria-invalid', 'true'); faux.focus(); return; }
    f.querySelectorAll('[aria-invalid]').forEach((x) => x.removeAttribute('aria-invalid'));
    const b = f.querySelector('button[type="submit"]'), t = b.textContent; f.setAttribute('aria-busy', 'true'); b.textContent = 'Envoi en cours…';
    try { await ACTIONS[f.dataset.pme](f, new FormData(f)); } catch (x) { dire(zone, x.message); if (f.elements.pieces && /pièce|fichier/i.test(x.message)) f.pmeFichiers = undefined; } finally { f.removeAttribute('aria-busy'); b.textContent = t; }
  });
  document.addEventListener('change', (e) => {
    if (e.target.matches('.pme-fichier')) { const f = e.target.form; f.pmeFichiers = f.pmeCle = undefined; dire(f.querySelector('.pme-avis-erreur'), ''); return; }
    if (e.target.name === 'methode') { e.target.form.pmeCle = undefined; return; }
    // Filtres de l'annuaire : la liste suit le choix. Sur petit écran, on attend le bouton.
    const f = e.target.form; if (f?.id === 'pme-filtres' && !f.closest('[data-apercu]') && (e.target.name === 'tri' || matchMedia('(min-width: 901px)').matches) && e.target.name !== 'q') f.requestSubmit();
  });
  document.addEventListener('click', async (e) => {
    const v = e.target.closest('[data-pme-voir]'); if (v) { const i = document.getElementById(v.dataset.pmeVoir), on = i.type === 'password'; i.type = on ? 'text' : 'password'; v.textContent = on ? 'Masquer' : 'Afficher'; v.setAttribute('aria-pressed', on); return; }
    const o = e.target.closest('[data-pme-filtres]'); if (o) { const z = document.getElementById(o.getAttribute('aria-controls')), on = z.toggleAttribute('data-ouvert'); o.setAttribute('aria-expanded', on); return; }
    const p = e.target.closest('.ga-pin'); if (p) { const r = document.getElementById('fiche-' + p.dataset.fiche); if (r) { e.preventDefault(); document.querySelectorAll('.ga-res-actif').forEach((x) => x.classList.remove('ga-res-actif')); r.classList.add('ga-res-actif'); r.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); r.querySelector('a').focus({ preventScroll: true }); } return; }
    const re = e.target.closest('[data-pme-renvoyer]'); if (re) { const z = re.closest('[data-pme-renvoi]'), er = z.querySelector('.pme-avis-erreur'); dire(er, ''); re.disabled = true; try { await envoyer('POST', '/inscription', { email: z.pmeEmail }); patienter(re); } catch (x) { dire(er, x.message); re.disabled = false; } return; }
    const co = e.target.closest('[data-pme-corriger]'); if (co) { const w = co.closest('.pmew'); w.querySelector('.pme-succes').hidden = w.querySelector('[data-pme-renvoi]').hidden = true; const g = w.querySelector('[data-pme="inscription"]'); g.hidden = false; g.elements.email.focus(); return; }
    const a = e.target.closest('[data-pme-annuler]'); if (a) {
      const z = a.closest('section').querySelector('.pme-avis-erreur'); if (!a.dataset.sur) { a.dataset.sur = 1; a.textContent = "Confirmer l'annulation"; return; }
      a.disabled = true; try { await envoyer('DELETE', '/verifications/' + a.dataset.pmeAnnuler); location.reload(); } catch (x) { dire(z, x.message); a.disabled = false; }
    }
  });
  // Liens reçus par e-mail : la clé est après le #, elle ne part jamais au serveur dans l'adresse.
  const h = location.hash, ins = document.querySelector('[data-pme="inscription"]'), mdp = document.querySelector('[data-pme="nouveau"]');
  if (h.startsWith('#confirmer=') && ins) {
    history.replaceState(null, '', location.pathname); const z = document.querySelector('[data-pme-terminer]'), f = z.querySelector('form'), j = h.slice(11);
    envoyer('POST', '/confirmation', { jeton: j }).then((r) => { f.pmeJeton = j; f.pmeEmail = r.email; ins.hidden = true; [...document.querySelectorAll('.pme-etapes li')].forEach((x, i) => (i === 1 ? x.setAttribute('aria-current', 'step') : x.removeAttribute('aria-current'))); z.hidden = false; const p = z.querySelector('.pme-adresse'); p.textContent = `Adresse confirmée : ${r.email}. Choisissez votre mot de passe pour créer le compte.`; p.focus(); }).catch((x) => dire(ins.querySelector('.pme-avis-erreur'), x.message));
  }
  if (h.startsWith('#cle=') && mdp) { history.replaceState(null, '', location.pathname); mdp.dataset.cle = decodeURIComponent(h.slice(5)); document.querySelector('[data-pme="oubli"]').hidden = true; mdp.closest('[data-pme-nouveau]').hidden = false; mdp.querySelector('input').focus(); }
})();
