"""Rattacher son compte : fiche libre, fiche gérée, entreprise absente, renoncement, états de la page. Instance de test, port 9443."""
import os, re
exec(open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'serie.py'), encoding='utf-8').read())
L_ = 'pmeRAT'; sir = lambda n: outil('siren', n); base = int(time.time()) % 70000000 + 10000000
def compte(nom, prenom='Test'):
    libre(); m = f'{nom}.{int(time.time() * 1000)}@exemple.test'; A.api('POST', '/inscription', {'email': m}); j = outil('courriel', m).split('#confirmer=')[1].split()[0]
    r = A.api('POST', '/inscription/fin', {'jeton': j, 'prenom': prenom, 'nom': nom.title(), 'mot_de_passe': MDP, 'conditions': True}); assert r.status == 200, r.texte
    n = membre(m); n.id = int(sql(f"SELECT ID FROM {{users}} WHERE user_email='{m}'")); n.m = m; libre(); return n
def piece(n):
    c = (f'--{L_}\r\nContent-Disposition: form-data; name="usage"\r\n\r\nverification\r\n--{L_}\r\nContent-Disposition: form-data; name="fichier"; filename="p.pdf"\r\nContent-Type: application/pdf\r\n\r\n').encode() + b'%PDF-1.4\n% ' + secrets.token_hex(6).encode() + b'\n1 0 obj<</Type/Catalog>>endobj\n%%EOF' + f'\r\n--{L_}--\r\n'.encode()
    r = n('POST', '/wp-json/pme/v1/fichiers', c, {'Content-Type': f'multipart/form-data; boundary={L_}'}); return json.loads(r.texte).get('id')
page = lambda n, q='': n('GET', '/mon-entreprise/' + q).texte
lien = lambda n, e='': sql(f"SELECT GROUP_CONCAT(etat) FROM {{rattachements}} WHERE user_id={n.id}")
rejoindre = lambda n, s, **k: n.api('POST', '/entreprises', {'siren': s, **k}); renoncer = lambda n: n.api('DELETE', '/moi/rattachement')
EA = M['a']['entreprise']; SA = sql(f'SELECT siren FROM {{entreprises}} WHERE id={EA}'); ES = O['source_1']; SS = sql(f'SELECT siren FROM {{entreprises}} WHERE id={ES}'); NS = sql(f'SELECT nom FROM {{entreprises}} WHERE id={ES}')

section('Visiteur')
t = page(A, f'?q={SA}'); verifie('Connectez-vous' in t and 'pme-ents' not in t and 'retour=%2Fmon-entreprise%2F' in t, 'visiteur : invité à se connecter, aucun résultat'); verifie(renoncer(A).status == 401 and rejoindre(A, SA).status == 401, 'visiteur : écritures refusées')

section('Recherche')
n = compte('recherche'); t = page(n); verifie('pme-trouver' in t and 'pme-ents' not in t and 'data-pme="ajouter"' not in t, 'avant recherche : ni résultat ni ajout')
for q in [SS, SS[:3] + '%20' + SS[3:6] + '%20' + SS[6:], NS.split()[-1], sql(f'SELECT siret FROM {{etablissements}} WHERE entreprise_id={ES} LIMIT 1')]: t = page(n, f'?q={q}'); verifie(f'/revendiquer/?fiche={ES}"' in t and 'data-pme="rejoindre"' not in t, f'fiche libre trouvée par {q}')
t = page(n, f'?q={SA}'); verifie(f'data-siren="{SA}"' in t and f'/revendiquer/?fiche={EA}"' not in t, 'fiche gérée : demander à rejoindre, pas revendiquer')
SF = sql(f"SELECT siren FROM {{entreprises}} WHERE id={M['f']['entreprise']}"); t = page(n, f'?q={SF}'); verifie('Faure Transport' not in t and 'Aucune entreprise trouvée' in t, 'fiche non publiée : ni nom ni existence')
for q in ['%3Cscript%3Ealert(1)%3C/script%3E', '%22%20onfocus%3D%22alert(1)', '%27%20OR%201%3D1%20--%20', '%25', 'x' * 500]: r = n('GET', f'/mon-entreprise/?q={q}'); verifie(r.status == 200 and '<script>alert' not in r.texte and '" onfocus="alert' not in r.texte and 'Référence :' not in r.texte, f'recherche piégée {q[:20]}')
verifie(n('GET', '/mon-entreprise/?q[]=a').status == 200, 'recherche en liste ignorée')

section('Rejoindre et renoncer')
verifie(renoncer(n).status == 404, 'rien à annuler'); a0 = int(sql(f"SELECT COUNT(*) FROM {{notifications}} WHERE user_id={M['a']['id']} AND genre='entreprise'"))
rs = tout(lambda i: rejoindre(n, SA).status, [(i,) for i in range(6)]); verifie(len([x for x in rs if x < 300]) == 1 and set(rs) <= {200, 201, 409} and lien(n) == 'demande', 'six demandes simultanées : une seule', rs); verifie(int(sql(f"SELECT COUNT(*) FROM {{notifications}} WHERE user_id={M['a']['id']} AND genre='entreprise'")) == a0 + 1, 'administrateur prévenu une fois')
t = page(n); verifie('Annuler ma demande' in t and 'Atelier Ardent' in t and 'pme-trouver' not in t, 'demande affichée')
verifie(n.api('POST', '/verifications', {'methode': 'A', 'fichiers': [1]}).status in (403, 409, 422) and n.api('PUT', f'/entreprises/{EA}', {'presentation': 'x'}).status in (403, 404, 422), 'en attente : aucun droit sur l\'entreprise')
o = compte('autre'); verifie(renoncer(o).status == 404 and lien(n) == 'demande', 'un autre membre ne peut pas annuler'); verifie(n.api('DELETE', '/moi/rattachement', {'user_id': o.id}).status in (400, 422) and lien(n) == 'demande', 'champ ajouté refusé')
verifie(n('DELETE', '/wp-json/pme/v1/moi/rattachement', json_={}, entetes={'Origin': 'https://evil.example'}).status in (400, 403) and lien(n) == 'demande', 'origine étrangère refusée'); x = n.nonce; n.nonce = 'faux'; verifie(renoncer(n).status in (401, 403) and lien(n) == 'demande', 'jeton faux refusé'); n.nonce = x
rs = tout(lambda i: renoncer(n).status, [(i,) for i in range(5)]); verifie(sorted(rs) == [200, 404, 404, 404, 404] and lien(n) == 'retire', 'cinq annulations simultanées : une seule', rs); verifie(rejoindre(n, SA).status < 300 and lien(n) == 'demande', 'nouvelle demande possible après annulation')
verifie(o.api('POST', f'/entreprises/{EA}/membres/{n.id}/decision', {'accepter': True}).status in (403, 404) and n.api('POST', f'/entreprises/{EA}/membres/{n.id}/decision', {'accepter': True}).status in (403, 404) and lien(n) == 'demande', 'seul l\'administrateur décide'); r = membre('a').api('POST', f'/entreprises/{EA}/membres/{n.id}/decision', {'accepter': True})
verifie(lien(n) == 'actif' and renoncer(n).status == 404 and lien(n) == 'actif', 'rattachement accepté : plus rien à annuler', (r.status, r.texte[:200])); t = page(n); verifie('Entreprise vérifiée' in t and 'data-pme="verifier"' not in t, 'collègue rattaché : entreprise déjà vérifiée')

section('Entreprise non publiée')
libre(); r = rejoindre(o, SF); verifie(r.status < 300 and 'Faure' not in r.texte, 'demande possible sans dévoiler le nom', r.texte); t = page(o); verifie('Faure' not in t and 'Annuler ma demande' in t, 'nom non dévoilé dans la page'); renoncer(o)

section('Fiche libre')
libre(); r = rejoindre(o, SS); verifie(r.status == 409 and r.j['code'] == 'fiche_a_revendiquer' and lien(o) in ('retire',), 'fiche libre : à revendiquer, jamais rattachée directement', r.texte)
r = o.api('POST', f'/entreprises/{ES}/revendication', {'methode': 'A', 'fichiers': [piece(o)]}, entetes={'Idempotency-Key': secrets.token_hex(16)}); verifie(r.status < 300, 'revendication déposée', r.texte); r = renoncer(o); verifie(r.status == 409 and 'dossier' in r.texte and 'demande' in lien(o), 'une revendication s\'annule depuis le dossier', r.texte); verifie('Voir mon dossier' in page(o) and 'data-pme="renoncer"' not in page(o), 'page : renvoi vers le dossier')
p = compte('second'); verifie('déjà examinée' in page(p, f'?q={SS}') and f'/revendiquer/?fiche={ES}"' not in page(p, f'?q={SS}'), 'second membre : demande déjà en cours')

section('Entreprise absente')
s1 = sir(base); t = page(p, f'?q={s1}'); verifie('Aucune entreprise trouvée' in t and 'data-pme="ajouter"' in t, 'ajout proposé'); verifie(rejoindre(p, '123456789', nom='X').status == 422 and rejoindre(p, s1).status == 422 and rejoindre(p, s1, nom='X', badge='verifie').status in (400, 422) and rejoindre(p, s1, nom='X', source_etat='a_jour').status in (400, 422), 'numéro faux, nom absent ou champ interdit refusés')
libre(); q = compte('presque'); rs = tout(lambda k, s: rejoindre(k, s, nom='Société <b>Neuve</b>').status, [(p, s1), (q, s1)] * 3); verifie(sql(f"SELECT COUNT(*) FROM {{entreprises}} WHERE siren='{s1}'") == '1' and sql(f"SELECT COUNT(*) FROM {{rattachements}} r JOIN {{entreprises}} e ON e.id=r.entreprise_id WHERE e.siren='{s1}' AND r.etat='actif'") == '1', 'ajouts simultanés par deux personnes : une entreprise, un seul rattaché', rs)
g, h = (p, q) if lien(p) == 'actif' else (q, p); t = page(g); verifie('Non vérifiée' in t and 'data-pme="verifier"' in t and '<b>Neuve' not in t, 'ajoutée : non vérifiée, texte neutralisé'); verifie('Aucune entreprise trouvée' in page(compte('curieux'), f'?q={s1}'), 'ajoutée : absente de l\'annuaire'); verifie(sql(f"SELECT role FROM {{rattachements}} WHERE user_id={g.id}") == 'membre', 'ajouter une entreprise ne rend pas administrateur')
r = g.api('POST', '/verifications', {'methode': 'A', 'fichiers': [piece(g)]}, entetes={'Idempotency-Key': secrets.token_hex(16)}); verifie(r.status < 300, 'justificatif déposé', r.texte); t = page(g); verifie('en cours d' in t and 'data-pme="verifier"' not in t, 'pas de second dépôt')

section('Compte suspendu')
z = compte('suspendu'); sql(f"UPDATE {{membres}} SET etat='suspendu' WHERE user_id={z.id}"); t = page(z, f'?q={SA}'); verifie('pme-ents' not in t and 'data-pme="rejoindre"' not in t, 'suspendu : page sans action'); verifie(rejoindre(z, SA).status in (401, 403) and renoncer(z).status in (401, 403), 'suspendu : écritures refusées')

section('Inscription et connexion')
t = A('GET', '/inscription/').texte; verifie('Renvoyer l&#039;e-mail' in t or "Renvoyer l'e-mail" in t, 'renvoi présent'); verifie(all(x in t for x in ['value="entreprise"', 'value="client"']) and not re.search('google', re.sub(r'<head.*?</head>', '', t, flags=re.S), re.I), 'choix présent, aucun bouton Google'); t = A('GET', '/connexion/').texte; verifie('Rester connect' not in t and 'Lien de confirmation non reçu' in t, 'pas de « Rester connecté »')
r = A.api('POST', '/inscription/fin', {'jeton': '0' * 64, 'prenom': 'A', 'nom': 'B', 'mot_de_passe': MDP, 'conditions': True, 'suite': 'entreprise'}); verifie(r.status in (400, 422) and r.j['code'] == 'champ_inconnu', 'le choix n\'est jamais envoyé au serveur', r.texte)
fin_serie('rattachement')
