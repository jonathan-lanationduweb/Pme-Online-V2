"""Inscription : l'adresse d'abord, le mot de passe ensuite, par le seul propriétaire de l'adresse. Instance de test, port 9443."""
import hashlib, os
exec(open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'serie.py'), encoding='utf-8').read())
R = str(int(time.time())); adr = lambda x: f'{x}.{R}@exemple.test'; VIC = 'Voleur-' + secrets.token_hex(8); BON = 'Legitime-' + secrets.token_hex(8)
def lien(m): return outil('courriel', m).split('#confirmer=')[1].split()[0]
def fin(j, mdp=BON, **k): return A.api('POST', '/inscription/fin', {'jeton': j, 'prenom': 'Léa', 'nom': 'Vraie', 'mot_de_passe': mdp, 'conditions': True, **k})
def demande(m, **k): return A.api('POST', '/inscription', {'email': m, **k})
libre()

section('Adresse d\'un tiers')
m = adr('tiers'); r = demande(m, mot_de_passe=VIC, prenom='Faux', nom='Nom', conditions=True); verifie(r.status == 422 and r.j['code'] == 'champ_inconnu', 'mot de passe refusé dès la demande', r.texte); verifie(sql(f"SELECT COUNT(*) FROM {{inscriptions}} WHERE email='{m}'") == '0', 'demande refusée : rien en base')
r = demande(m); verifie(r.status == 200 and r.j == {'ok': True}, 'demande acceptée', r.texte); verifie(sql(f"SELECT COUNT(*) FROM {{users}} WHERE user_email='{m}'") == '0', 'aucun compte avant confirmation'); verifie(membre(m, VIC).reponse.status == 401, 'connexion avant confirmation refusée')
j = lien(m); r = A.api('POST', '/confirmation', {'jeton': j}); verifie(r.status == 200 and r.j == {'email': m}, 'ouverture du lien', r.texte); verifie(membre(m, VIC).reponse.status == 401 and sql(f"SELECT COUNT(*) FROM {{users}} WHERE user_email='{m}'") == '0', 'ouvrir le lien ne crée pas de compte')
verifie(j not in sql(f"SELECT CONCAT(empreinte,email) FROM {{inscriptions}} WHERE email='{m}'") and sql(f"SELECT empreinte FROM {{inscriptions}} WHERE email='{m}'") == hashlib.sha256(j.encode()).hexdigest(), 'seule l\'empreinte du lien est en base')
verifie(fin(j, 'court').status == 422 and fin(j, conditions=False).status == 422 and fin(j, prenom='').status == 422, 'saisie incomplète refusée'); r = fin(j); verifie(r.status == 200, 'lien encore valable après une erreur de saisie', r.texte)
verifie(membre(m, VIC).reponse.status == 401, 'mot de passe du tiers sans effet'); libre(); n = membre(m, BON); verifie(n.reponse.status == 200 and n.reponse.j['nom'] == 'Léa Vraie', 'le propriétaire se connecte', n.reponse.texte)

section('Liens')
verifie(fin(j, VIC).status == 422 and A.api('POST', '/confirmation', {'jeton': j}).status == 422 and membre(m, BON).reponse.status == 200, 'lien réutilisé refusé, mot de passe inchangé')
m = adr('expire'); demande(m); j = lien(m); outil('inscription_expiree', m); verifie(A.api('POST', '/confirmation', {'jeton': j}).status == 422 and fin(j).status == 422 and sql(f"SELECT COUNT(*) FROM {{users}} WHERE user_email='{m}'") == '0', 'lien expiré refusé')
libre(); m = adr('repete'); demande(m); j1 = lien(m); demande(m); j2 = lien(m); verifie(j1 != j2 and fin(j1).status == 422, 'nouveau lien : l\'ancien est révoqué'); demande(m); j3 = lien(m); [demande(m) for _ in range(4)]; verifie(lien(m) == j3 and sql(f"SELECT COUNT(*) FROM {{courriels}} WHERE destinataire='{m}'") == '3' and demande(m).j == {'ok': True}, 'trois liens par heure au plus, même réponse ensuite'); verifie(fin(j2).status == 422 and fin(j3).status == 200, 'seul le dernier lien sert')
libre(); m = adr('faux'); demande(m); j = lien(m)
for nom, x in [('au hasard', secrets.token_hex(32)), ('un caractère changé', j[:-1] + ('0' if j[-1] != '0' else '1')), ('tronqué', j[:32]), ('empreinte', hashlib.sha256(j.encode()).hexdigest()), ('majuscules', j.upper() + 'A'), ('injection', "' OR 1=1 -- "), ('vide', '')]: verifie(fin(x).status == 422, 'lien falsifié : ' + nom)
verifie(A.api('POST', '/inscription/fin', {'jeton': [j], 'prenom': 'A', 'nom': 'B', 'mot_de_passe': BON, 'conditions': True}).status == 422 and fin(j, email=adr('autre')).status == 422, 'liste ou adresse ajoutée refusées'); verifie(A.api('POST', '/inscription/fin', {'jeton': j}, entetes={'Origin': 'https://evil.example'}).status == 403, 'autre origine refusée')
verifie(fin(j, 'x' * 12).status == 422 and fin(j, 'faux.' + R + '-Aa1').status == 422, 'mot de passe trop simple refusé')

section('Simultané')
libre(); m = adr('course'); rs = tout(lambda _: demande(m).status, [(i,) for i in range(8)]); verifie(set(rs) == {200} and sql(f"SELECT COUNT(*) FROM {{inscriptions}} WHERE email='{m}'") == '1', 'huit demandes : une seule en attente', rs)
libre(); h = sql(f"SELECT empreinte FROM {{inscriptions}} WHERE email='{m}'"); demande(m); j = lien(m); rs = tout(lambda i: (fin(j, f'Course-{i}-{R}-abcdef').status, i), [(i,) for i in range(8)]); g = [i for s, i in rs if s == 200]; verifie(len(g) == 1 and all(s in (200, 422) for s, _ in rs) and sql(f"SELECT COUNT(*) FROM {{users}} WHERE user_email='{m}'") == '1', 'huit fins d\'inscription : un seul compte', rs)
libre(); verifie([membre(m, f'Course-{i}-{R}-abcdef').reponse.status for i in range(4)].count(200) == (1 if g and g[0] < 4 else 0) and membre(m, f'Course-{g[0]}-{R}-abcdef').reponse.status == 200, 'seul le mot de passe retenu ouvre le compte')

section('Adresses connues et anciens comptes')
libre(); k0 = int(sql(f"SELECT COUNT(*) FROM {{inscriptions}}")); r1, r2, r3 = demande(M['a']['email']), demande('chef.un@exemple.test'), demande(adr('inconnu')); verifie(r1.texte == r2.texte == r3.texte and r1.status == r2.status == r3.status == 200, 'même réponse pour membre, équipe ou inconnu'); verifie(int(sql("SELECT COUNT(*) FROM {inscriptions}")) == k0 + 1 and 'déjà un compte' in outil('courriel', M['a']['email']) and '#confirmer' not in outil('courriel', M['a']['email']), 'membre : aucun lien, un avis'); verifie(membre('a').reponse.status == 200, 'compte existant intact')
m = adr('ancien'); outil('compte_a_confirmer', f'{m}|{VIC}'); verifie(membre(m, VIC).reponse.status == 401, 'ancien compte non confirmé : connexion refusée'); r = A.api('POST', '/mot-de-passe/oubli', {'email': m}); verifie(r.status == 200 and '#confirmer=' in outil('courriel', m) and '#cle=' not in outil('courriel', m), 'mot de passe oublié : reprend l\'inscription')
verifie(sql(f"SELECT m.etat FROM {{membres}} m JOIN {{users}} u ON u.ID=m.user_id WHERE u.user_email='{m}'") == 'a_confirmer', 'toujours non confirmé'); verifie(fin(lien(m)).status == 200 and membre(m, VIC).reponse.status == 401 and membre(m, BON).reponse.j.get('nom') == 'Léa Vraie', 'reprise : identité et mot de passe remplacés')
verifie(sql("SELECT COUNT(*) FROM {journal} WHERE detail LIKE '%exemple.test%' AND action='inscription'") == '0', 'journal sans adresse'); libre(); verifie([demande(adr(f'lot{i}')).status for i in range(11)] == [200] * 10 + [429], 'dix demandes par heure et par poste')
libre(); fin_serie('inscription')
