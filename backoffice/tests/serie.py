"""Base des petites séries HTTP : les outils de recette.py et un seul processus PHP d'aide. À charger par exec."""
import json, os, subprocess, sys, time, secrets
sys.argv = [sys.argv[0], 'aucune']; ICI = os.path.dirname(os.path.abspath(__file__))
exec(open(os.path.join(ICI, 'recette.py'), encoding='utf-8').read().split("if PARTIE in ('', 'droits', 'hotes'):")[0])
AIDE = subprocess.Popen([PHP, '-d', 'xdebug.mode=off', os.path.join(ICI, 'aide.php'), 'serie'], stdin=subprocess.PIPE, stdout=subprocess.PIPE, text=True, encoding='utf-8', env=ENV)
def outil(c, a=''):
    AIDE.stdin.write(json.dumps([c, str(a)]) + '\n'); AIDE.stdin.flush(); e, t = json.loads(AIDE.stdout.readline())
    if e != 'ok': raise RuntimeError(t)
    return t.strip()
sql = lambda q: outil('sql', q)
def libre(): outil('liberer', '')
def fin_serie(nom): print(f'\n[{nom}] {ok} vérifications réussies, {len(ko)} échec(s)'); [print(' -', x) for x in ko]; sys.exit(bool(ko))
