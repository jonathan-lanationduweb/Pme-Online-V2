"""Le front statique, gardé dans le dépôt comme référence, est identique à la version 5805d49. WordPress répond maintenant à son adresse : on compare donc les fichiers, plus les pages servies."""
import os, re, subprocess, sys
R = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))); REF = '5805d49'
git = lambda *a: [f for f in subprocess.run(['git', '-C', R, *a], capture_output=True, check=True).stdout.decode().split('\0') if f]
garde = lambda f: not re.search(r'(^|/)\.|\.md$', f); l = [f for f in git('ls-tree', '-r', '-z', '--name-only', REF) if garde(f)]
ko = [f for f in git('diff', '-z', '--name-only', REF, '--', '.', ':!backoffice') + git('ls-files', '-z', '-o', '--exclude-standard', '--', '.', ':!backoffice') if garde(f)]
print(f'{len(l) - len(set(ko) & set(l))}/{len(l)} fichiers du front identiques, écarts : {ko[:5]}'); sys.exit(bool(ko or not l))
