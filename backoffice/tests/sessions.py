"""Ouvre des sessions fictives sur l'instance de test et rend leurs cookies à ecrans.mjs."""
import http.client, json, os, re, socket, ssl, urllib.parse
P = os.environ.get('PME_PRIVE', 'C:/wamp64/prive-pme-online'); J = json.load(open(P + '/jeu-test.json', encoding='utf-8')); X = ssl.create_default_context(cafile=P + '/certificats/pme-online-ca.crt'); H = 'admin.pme-online.local'; o = {}
def req(m, corps=None, ck=''):
    c = http.client.HTTPSConnection(H, 9443); c.sock = X.wrap_socket(socket.create_connection(('127.0.0.1', 9443), 60), server_hostname=H); c.request(m, '/acces-equipe/', corps, {'Host': H + ':9443', 'Cookie': ck, 'Origin': f'https://{H}:9443', 'Content-Type': 'application/x-www-form-urlencoded'}); r = c.getresponse(); return r.read().decode(), [x.split(';')[0] for x in r.headers.get_all('Set-Cookie') or []]
for l in ('chef.un', 'support.un', 'audit.un', 'verif.un', 'integ.un'):
    t, ck = req('GET'); _, s = req('POST', urllib.parse.urlencode({'_jeton': re.search(r'name="_jeton" value="(\w+)"', t)[1], 'identifiant': l, 'mot_de_passe': J['mdp'], 'retour': '/'}), '; '.join(ck)); o[l] = [x.split('=', 1) for x in s if x.split('=', 1)[1]]
print(json.dumps({'cookies': o, 'objets': J['objets'], 'membres': J['membres'], 'equipe': {k: v for k, v in J['equipe'].items()}}))
