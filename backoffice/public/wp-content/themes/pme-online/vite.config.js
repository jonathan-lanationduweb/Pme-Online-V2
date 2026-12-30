import { defineConfig, loadEnv } from 'vite';
import fs from 'node:fs';
import path from 'node:path';

const ici = import.meta.dirname;
const temoin = path.join(ici, '.vite-dev');

/** Dit à WordPress que le serveur de développement tourne, et recharge la page quand un fichier PHP change. */
const wordpress = {
  name: 'pme-wordpress',
  apply: 'serve',
  configureServer(serveur) {
    const fin = () => fs.rmSync(temoin, { force: true });
    serveur.httpServer?.once('listening', () => fs.writeFileSync(temoin, String(serveur.httpServer.address().port)));
    serveur.httpServer?.once('close', fin);
    process.once('exit', fin);
    for (const s of ['SIGINT', 'SIGTERM', 'SIGHUP']) process.once(s, () => process.exit(0));
    serveur.watcher.add([path.join(ici, '*.php'), path.join(ici, 'inc')]);
    serveur.watcher.on('change', (f) => { if (f.endsWith('.php')) serveur.ws.send({ type: 'full-reload' }); });
  },
};

export default defineConfig(({ command, mode }) => {
  const e = loadEnv(mode, ici, 'PME_DEV_');
  const commun = { base: './', publicDir: false, build: { outDir: 'dist', emptyOutDir: true, manifest: true, target: 'es2022', sourcemap: false, rollupOptions: { input: 'src/main.js' } } };
  if (command !== 'serve') return commun;
  if (!e.PME_DEV_HOTE || !fs.existsSync(e.PME_DEV_CERT || '') || !fs.existsSync(e.PME_DEV_CLE || '')) {
    throw new Error('Copiez .env.example en .env.local et indiquez le certificat local : le site est en HTTPS, le serveur de développement doit l\'être aussi.');
  }
  const port = Number(e.PME_DEV_PORT || 5173);
  const origine = `https://${e.PME_DEV_HOTE}:${port}`;
  return {
    ...commun, base: '/', plugins: [wordpress],
    server: {
      host: '127.0.0.1', port, strictPort: true, origin: origine, allowedHosts: [e.PME_DEV_HOTE],
      https: { cert: fs.readFileSync(e.PME_DEV_CERT), key: fs.readFileSync(e.PME_DEV_CLE) },
      hmr: { host: e.PME_DEV_HOTE, port, protocol: 'wss' },
      // Seul le site public local peut lire les fichiers servis.
      cors: { origin: new RegExp(`^https://${e.PME_DEV_HOTE.replaceAll('.', '\\.')}(:\\d+)?$`) },
      fs: { strict: true, allow: [ici] },
    },
  };
});
