// Contrôle du dossier dist : manifeste complet, aucune adresse locale, aucun chemin de disque, aucun secret.
import fs from 'node:fs'; import path from 'node:path';
const d = path.join(import.meta.dirname, '..', 'dist'), ko = [];
const m = JSON.parse(fs.readFileSync(path.join(d, '.vite', 'manifest.json'), 'utf8')), e = m['src/main.js'];
if (!e?.isEntry || !e.css?.length) ko.push('entrée ou feuille de style absente du manifeste');
for (const x of Object.values(m)) for (const f of [x.file, ...(x.css ?? []), ...(x.assets ?? [])]) if (!fs.existsSync(path.join(d, f))) ko.push('fichier manquant : ' + f);
let octets = 0;
for (const f of fs.readdirSync(path.join(d, 'assets'))) {
  const c = fs.readFileSync(path.join(d, 'assets', f)); octets += c.length; if (!/\.(js|css)$/.test(f)) continue;
  const t = c.toString('utf8'); for (const r of [/localhost|127\.0\.0\.1|\.local\b/, /[A-Z]:[\\/](wamp|Users)/i, /BEGIN [A-Z ]*PRIVATE KEY/, /PME_DEV_/, /sourceMappingURL/]) if (r.test(t)) ko.push(`${f} contient ${r}`);
}
console.log(ko.length ? 'ÉCHEC\n' + ko.join('\n') : `dist conforme : ${Object.keys(m).length} entrées, ${Math.round(octets / 1024)} Ko`); process.exit(ko.length ? 1 : 0);
