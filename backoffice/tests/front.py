"""Le front servi en HTTPS local est identique, fichier par fichier, à la version de référence dans Git. Usage : python front.py [port]"""
import http.client, os, socket, ssl, subprocess, sys, urllib.parse, re
P = os.environ.get('PME_PRIVE', 'C:/wamp64/prive-pme-online'); port = int(sys.argv[1]) if len(sys.argv) > 1 else 443; H = 'www.pme-online.local'; R = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
X = ssl.create_default_context(cafile=P + '/certificats/pme-online-ca.crt'); c = http.client.HTTPSConnection(H, port); c.sock = X.wrap_socket(socket.create_connection(('127.0.0.1', port)), server_hostname=H); ok, ko, mixte = 0, [], []
l = [f for f in subprocess.run(['git', '-C', R, 'ls-tree', '-r', '-z', '--name-only', '5805d49'], capture_output=True).stdout.decode().split('\0') if f and not re.search(r'(^|/)\.|\.md$', f)]
for f in l:
    c.request('GET', '/' + urllib.parse.quote(f), headers={'Host': H if port == 443 else f'{H}:{port}'}); r = c.getresponse(); b = r.read(); v = open(os.path.join(R, f), 'rb').read()
    if r.status == 200 and b == v: ok += 1
    else: ko.append((f, r.status))
    if f.endswith(('.html', '.css')) and re.search(rb'''(src|href)=["']http://(?!www\.w3)[^"']+\.(js|css|png|jpe?g|svg|woff2)|url\(["']?http://''', b): mixte.append(f)
print(f'{ok}/{len(l)} fichiers du front identiques, écarts : {ko[:5]}, contenu mixte : {mixte}'); sys.exit(bool(ko or mixte))
