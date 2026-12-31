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
  /** Ouvre une page du site. La même adresse est rechargée : changer seulement l'ancre ne relirait rien. */
  const aller = (c) => { const u = new URL(c || location.href, location.origin); if (u.origin !== location.origin) return location.reload(); if (u.pathname + u.search === location.pathname + location.search) { history.replaceState(null, '', u.pathname + u.search + u.hash); location.reload(); } else location.assign(u); };
  const deposer = async (champ) => {
    const f = [...champ.files]; if (!f.length) throw new Error('Ajoutez au moins un justificatif.'); if (f.length > 4) throw new Error('4 fichiers au plus.');
    if (f.some((x) => x.size > 8388608)) throw new Error('Un fichier dépasse 8 Mo.');
    const ids = []; for (const x of f) { const d = new FormData(); d.append('usage', champ.dataset.usage || 'verification'); d.append('fichier', x); ids.push((await envoyer('POST', '/fichiers', d)).id); } return ids;
  };
  const cle = () => ({ 'Idempotency-Key': crypto.randomUUID() });
  const succes = (f, texte) => { const z = f.closest('.pmew').querySelector('.pme-succes'); z.textContent = texte; z.hidden = false; f.hidden = true; z.focus(); };

  // Après la demande de lien : renvoi possible au bout d'une minute, ou retour à l'adresse.
  const patienter = (b) => { clearInterval(b.pmeAttente); let n = 60; const t = b.dataset.texte ??= b.textContent; b.disabled = true; const dire = () => { b.textContent = n ? `${t} (${n} s)` : t; if (!n--) { clearInterval(b.pmeAttente); b.disabled = false; } }; b.pmeAttente = setInterval(dire, 1000); dire(); };
  const demandee = (f, email) => { succes(f, `Un e-mail vient de partir vers ${email}. Ouvrez le lien qu'il contient pour confirmer votre adresse et choisir votre mot de passe. Il est valable 24 heures.`); const z = f.closest('.pmew').querySelector('[data-pme-renvoi]'); z.pmeEmail = email; z.hidden = false; patienter(z.querySelector('[data-pme-renvoyer]')); };

  // Formulaires de l'espace membre : les noms des champs sont ceux de l'API, qui contrôle tout.
  const corps = async (f) => {
    const o = {};
    for (const x of f.elements) {
      if (!x.name || x.dataset.hors !== undefined || x.type === 'submit' || x.type === 'button') continue;
      if (x.type === 'file') { if (x.files.length) o[x.name] = (f.pmeFichiers ??= await deposer(x))[0]; }
      else if (x.dataset.type === 'absents') { o[x.name] ??= []; if (!x.checked) o[x.name].push(x.value); }
      else if (x.type === 'checkbox') o[x.name] = x.checked;
      else o[x.name] = x.dataset.type === 'lignes' ? x.value.split('\n').map((l) => l.trim()).filter(Boolean) : x.value;
    }
    return o;
  };
  /** Un second envoi identique reprend la même clé : pas de doublon si la réponse s'est perdue. */
  const poster = (f, chemin, c) => { const t = chemin + JSON.stringify(c); if (f.pmeTexte !== t) { f.pmeTexte = t; f.pmeCle = cle(); } return envoyer('POST', chemin, c, f.pmeCle); };
  const memoire = (f) => 'pme-brouillon-' + f.dataset.brouillon;
  const annoncer = (f, texte) => { let z = f.nextElementSibling; if (!z?.matches('.pme-fait')) { z = document.createElement('p'); z.className = 'pme-avis pme-fait'; z.setAttribute('role', 'status'); z.tabIndex = -1; f.after(z); } z.textContent = texte; z.hidden = false; f.querySelectorAll('[autocomplete$="-password"]').forEach((x) => { x.value = ''; }); if (f.dataset.methode === 'POST') f.hidden = true; z.focus(); };
  /** Crée ou met à jour le brouillon, puis renvoie son numéro. Après un échec d'envoi, le même brouillon est repris. */
  const enregistrer = async (f, base) => {
    const c = await corps(f);
    if (f.dataset.methode === 'POST') { const { id } = await poster(f, base, c); Object.assign(f.dataset, { methode: 'PUT', chemin: `${base}/${id}`, version: 1 }); return id; }
    delete c.fichier_id; await envoyer('PUT', f.dataset.chemin, { ...c, version: Number(f.dataset.version) }); f.dataset.version = Number(f.dataset.version) + 1; return Number(f.dataset.chemin.split('/').pop());
  };

  const ACTIONS = {
    api: async (f, d) => {
      if (f.elements.confirmation && f.elements.confirmation.value !== d.get('mot_de_passe')) throw new Error('Les deux mots de passe sont différents.');
      const c = await corps(f), r = f.dataset.methode === 'POST' ? await poster(f, f.dataset.chemin, c) : await envoyer(f.dataset.methode, f.dataset.chemin, c);
      if (f.dataset.brouillon) try { localStorage.removeItem(memoire(f)); } catch { /* stockage coupé */ }
      if (f.dataset.succes) annoncer(f, f.dataset.succes); else aller((f.dataset.suite || '').replace('{id}', r.id));
    },
    demande: async (f, d, brouillon) => {
      const e = [...f.querySelectorAll('.px-choisies input')].map((x) => Number(x.value)); if (!brouillon && !e.length) { f.querySelector('#pme-dest').focus(); throw new Error('Choisissez au moins une entreprise.'); }
      const id = await enregistrer(f, '/devis'); if (!brouillon) await envoyer('POST', `/devis/${id}/envoi`, { entreprises: e }); aller(f.dataset.suite.replace('{id}', id));
    },
    appel: async (f, d, brouillon) => { const id = await enregistrer(f, '/appels'); if (!brouillon) await envoyer('POST', `/appels/${id}/etat`, { etat: 'publie' }); aller(f.dataset.suite.replace('{id}', id)); },
    offre: async (f, d, brouillon) => { await envoyer('PUT', f.dataset.chemin, { ...(await corps(f)), envoyer: !brouillon }); aller(); },
    repondre: async (f) => { await poster(f, `/conversations/${f.dataset.conversation}/messages`, { texte: f.elements.texte.value }); f.pmeTexte = ''; f.reset(); await suivre(); f.elements.texte.focus(); },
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
    if (faux) { const l = f.querySelector(`label[for="${faux.id}"]`)?.textContent || faux.closest('label')?.textContent.trim() || 'Ce champ'; dire(zone, `${l} : ${faux.validity.valueMissing ? 'à renseigner.' : faux.validationMessage}`); faux.setAttribute('aria-invalid', 'true'); faux.focus(); return; }
    f.querySelectorAll('[aria-invalid]').forEach((x) => x.removeAttribute('aria-invalid'));
    const b = e.submitter || f.querySelector('button[type="submit"]'), t = b.textContent; f.setAttribute('aria-busy', 'true'); b.textContent = 'Envoi en cours…';
    try { await ACTIONS[f.dataset.pme](f, new FormData(f), e.submitter?.name === 'brouillon'); } catch (x) { dire(zone, x.message); if ((f.elements.pieces || f.elements.fichier_id) && /pièce|fichier/i.test(x.message)) f.pmeFichiers = undefined; } finally { f.removeAttribute('aria-busy'); b.textContent = t; }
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

  // --- Espace membre --------------------------------------------------------
  const el = (nom, texte, classe) => { const x = document.createElement(nom); if (texte) x.textContent = texte; if (classe) x.className = classe; return x; };
  const zoneErreur = (b) => { for (let p = b.parentElement; p; p = p.parentElement) { const z = p.querySelector(':scope > [data-pme-erreur]'); if (z) return z; if (p.matches('.pmew')) break; } const z = el('p', '', 'pme-avis pme-avis-erreur'); z.setAttribute('role', 'alert'); z.dataset.pmeErreur = ''; b.closest('.pmew').append(z); return z; };
  const telecharger = (blob, nom) => { const a = el('a'), u = URL.createObjectURL(blob); a.href = u; a.download = nom; document.body.append(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(u), 1000); };
  const occuper = async (b, f) => { const z = zoneErreur(b); dire(z, ''); b.disabled = true; try { await f(); } catch (x) { dire(z, x.message); } finally { b.disabled = false; } };
  const CLICS = {
    'data-pme-appel': (b) => {
      if (b.dataset.confirme && !b.dataset.sur) { const t = b.innerHTML; b.dataset.sur = 1; b.textContent = b.dataset.confirme; setTimeout(() => { delete b.dataset.sur; b.innerHTML = t; }, 6000); return; }
      const [m, c] = b.dataset.pmeAppel.split(' '); return occuper(b, async () => { await envoyer(m, c, b.dataset.corps ? JSON.parse(b.dataset.corps) : (m === 'POST' ? {} : undefined)); aller(b.dataset.suite); });
    },
    'data-pme-piece': (b) => occuper(b, async () => { const s = await lire(await fetch(API + '/session')), r = await fetch(API + '/fichiers/' + b.dataset.pmePiece, { headers: { 'X-WP-Nonce': s.nonce || '' } }); if (!r.ok) await lire(r); telecharger(await r.blob(), b.dataset.nom); }),
    'data-pme-export': (b) => occuper(b, async () => telecharger(new Blob([JSON.stringify(await envoyer('GET', '/moi/export'), null, 2)], { type: 'application/json' }), 'mes-donnees-pme-online.json')),
    'data-pme-copier': async (b) => { const t = b.pmeAvant ??= b.textContent; try { await navigator.clipboard.writeText(b.dataset.pmeCopier); b.textContent = 'Lien copié'; } catch { b.textContent = 'Copie impossible'; } setTimeout(() => { b.textContent = t; }, 2500); },
    'data-pme-apercu': (b) => { const f = b.form, z = f.parentElement.querySelector('[data-pme-rendu]'); z.replaceChildren(el('h2', f.elements.titre.value || 'Sans titre', 'pme-h2'), ...f.elements.texte.value.split(/\n{2,}/).filter((x) => x.trim()).map((x) => el('p', x))); z.hidden = false; },
    'data-pme-chercher': (b) => occuper(b, async () => {
      const f = b.closest('[data-pme-destinataires]'), l = f.querySelector('[data-pme-trouvees]'), q = f.querySelector('#pme-dest').value.trim(); l.replaceChildren(el('li', 'Recherche en cours…', 'muet'));
      try { const r = await envoyer('GET', '/entreprises?verifiees=1&q=' + encodeURIComponent(q)); if (!r.elements.length) { l.replaceChildren(el('li', 'Aucune entreprise vérifiée ne correspond.', 'muet')); return; }
        l.replaceChildren(...r.elements.map((x) => { const li = el('li'), d = el('div'), a = el('button', 'Ajouter', 'btn btn-contour btn-petit'); d.append(el('strong', x.nom), el('p', [x.activite, x.ville].filter(Boolean).join(', '), 'muet')); a.type = 'button'; a.dataset.pmeAjouter = x.id; a.dataset.nom = x.nom; a.dataset.ville = x.ville || ''; a.append(el('span', ' : ' + x.nom, 'sr')); li.append(d, a); return li; }));
      } catch (x) { l.replaceChildren(); throw x; }
    }),
    'data-pme-ajouter': (b) => {
      const f = b.closest('[data-pme-destinataires]'), l = f.querySelector('.px-choisies'), z = zoneErreur(b); dire(z, '');
      if ([...l.querySelectorAll('input')].some((x) => x.value === b.dataset.pmeAjouter)) return dire(z, 'Cette entreprise est déjà choisie.'); if (l.children.length >= Number(f.dataset.max)) return dire(z, f.dataset.max + ' entreprises au plus.');
      const li = el('li'), i = el('input'), s = el('span'), o = el('button', 'Retirer', 'btn px-discret btn-petit'); i.type = 'hidden'; i.name = 'entreprises'; i.value = b.dataset.pmeAjouter; i.dataset.hors = ''; s.append(el('strong', b.dataset.nom), ' ', el('span', b.dataset.ville, 'muet')); o.type = 'button'; o.dataset.pmeOter = ''; o.append(el('span', ' : ' + b.dataset.nom, 'sr')); li.append(i, s, o); l.append(li); b.closest('li').remove(); f.querySelector('#pme-dest').focus();
    },
    'data-pme-oter': (b) => { const f = b.closest('[data-pme-destinataires]'); b.closest('li').remove(); f.querySelector('#pme-dest').focus(); },
    'data-pme-anciens': (b) => occuper(b, async () => { const r = await envoyer('GET', `/conversations/${fil.dataset.pmeDiscussion}?avant=${fil.dataset.premier}`), h = fil.scrollHeight; fil.prepend(...r.messages.map(bulle)); if (r.messages.length) fil.dataset.premier = r.messages[0].id; fil.scrollTop += fil.scrollHeight - h; if (!r.plus) b.hidden = true; }),
  };
  document.addEventListener('click', (e) => {
    const n = Object.keys(CLICS).find((k) => e.target.closest(`button[${k}]`)); if (n) { const b = e.target.closest(`button[${n}]`); if (!b.disabled && !b.closest('[data-apercu]')) CLICS[n](b); return; }
    // Une notification ouverte est lue. Un nouvel onglet demandé par la personne reste possible.
    const l = e.target.closest('a[data-pme-lu]'); if (l && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey) { e.preventDefault(); envoyer('POST', '/notifications/lues', { id: Number(l.dataset.pmeLu) }).catch(() => {}).finally(() => aller(l.href)); }
  });
  document.addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.id === 'pme-dest') { e.preventDefault(); e.target.closest('[data-pme-destinataires]').querySelector('[data-pme-chercher]').click(); } });

  // Conversation ouverte : les nouveaux messages arrivent seuls, tant que la page est affichée.
  const fil = document.querySelector('[data-pme-discussion]'), jour = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'short', timeStyle: 'short', timeZone: 'Europe/Paris' });
  const bulle = (m) => { const li = el('li'), p = el('p', m.texte ?? 'Message retiré.', 'px-bulle'), i = el('p', (m.a_moi ? 'Vous' : 'Reçu') + ', ' + jour.format(new Date(m.cree_le)), 'muet'); if (m.a_moi) li.dataset.moi = ''; else if (m.texte !== null) { const a = el('a', 'Signaler', 'px-discret'); a.href = `${fil.dataset.signaler}?objet=message&id=${m.id}`; i.append(' ', a); } li.append(p, i); return li; };
  let encours = null;
  const suivre = () => encours ??= (async () => { const r = await envoyer('GET', `/conversations/${fil.dataset.pmeDiscussion}?apres=${fil.dataset.dernier}`), l = r.messages.filter((m) => m.id > Number(fil.dataset.dernier)); if (l.length) { fil.append(...l.map(bulle)); fil.dataset.dernier = l.at(-1).id; fil.scrollTop = fil.scrollHeight; } })().finally(() => { encours = null; });
  if (fil && !fil.closest('[data-apercu]')) { fil.scrollTop = fil.scrollHeight; setInterval(() => { if (!document.hidden) suivre().catch(() => {}); }, 15000); }

  // Brouillon du forum : dans ce navigateur seulement.
  document.querySelectorAll('form[data-brouillon]').forEach((f) => {
    if (f.closest('[data-apercu]')) return; try { const b = JSON.parse(localStorage.getItem(memoire(f)) || '{}'); for (const [k, v] of Object.entries(b)) if (f.elements[k] && !f.elements[k].value) f.elements[k].value = v; } catch { /* brouillon illisible */ }
    f.addEventListener('input', () => { try { localStorage.setItem(memoire(f), JSON.stringify(Object.fromEntries(new FormData(f)))); } catch { /* stockage coupé */ } });
  });

  // Liens reçus par e-mail : la clé est après le #, elle ne part jamais au serveur dans l'adresse.
  const h = location.hash, ins = document.querySelector('[data-pme="inscription"]'), mdp = document.querySelector('[data-pme="nouveau"]');
  if (h.startsWith('#confirmer=') && ins) {
    history.replaceState(null, '', location.pathname); const z = document.querySelector('[data-pme-terminer]'), f = z.querySelector('form'), j = h.slice(11);
    envoyer('POST', '/confirmation', { jeton: j }).then((r) => { f.pmeJeton = j; f.pmeEmail = r.email; ins.hidden = true; [...document.querySelectorAll('.pme-etapes li')].forEach((x, i) => (i === 1 ? x.setAttribute('aria-current', 'step') : x.removeAttribute('aria-current'))); z.hidden = false; const p = z.querySelector('.pme-adresse'); p.textContent = `Adresse confirmée : ${r.email}. Choisissez votre mot de passe pour créer le compte.`; p.focus(); }).catch((x) => dire(ins.querySelector('.pme-avis-erreur'), x.message));
  }
  const adr = document.querySelector('[data-pme-adresse]');
  if (h.startsWith('#adresse=') && adr) { history.replaceState(null, '', location.pathname); const dit = (t, faux) => { adr.classList.toggle('pme-avis-erreur', !!faux); dire(adr, t); adr.focus(); }; envoyer('POST', '/adresse/confirmation', { jeton: h.slice(9) }).then(() => { document.querySelectorAll('[data-pme-ancienne]').forEach((x) => { x.hidden = true; }); dit('Votre nouvelle adresse est confirmée. Utilisez-la pour vous connecter.'); }).catch((x) => dit(x.message, true)); }
  if (h.startsWith('#cle=') && mdp) { history.replaceState(null, '', location.pathname); mdp.dataset.cle = decodeURIComponent(h.slice(5)); document.querySelector('[data-pme="oubli"]').hidden = true; mdp.closest('[data-pme-nouveau]').hidden = false; mdp.querySelector('input').focus(); }
})();
