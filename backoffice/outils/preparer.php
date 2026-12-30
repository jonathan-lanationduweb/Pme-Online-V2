<?php
/** Prépare un environnement : dossier privé, secrets, base et compte limité. Sans effet sur ce qui existe déjà. */
declare(strict_types=1);
require __DIR__ . '/commun.php';
$env = pme_env(); $prive = pme_prive(); $f = "$prive/secrets-$env.php"; if ($env === 'production') { exit("La production se prépare à la main : voir docs/EXPLOITATION.md.\n"); }
foreach (['', '/journaux', '/sauvegardes', "/fichiers-$env"] as $d) { if (!is_dir($prive . $d)) { mkdir($prive . $d, 0700, true); } }
if (!is_file($f)) {
    $port = $env === 'test' ? ':9443' : ''; $nom = $env === 'test' ? 'pme_online_v2_test' : 'pme_online_v2'; $k = static fn() => base64_encode(random_bytes(32));
    $s = ['hote_public' => 'www.pme-online.local' . $port, 'hote_admin' => 'admin.pme-online.local' . $port, 'db_hote' => '127.0.0.1:3306', 'db_nom' => $nom, 'db_utilisateur' => $nom, 'db_mot_de_passe' => bin2hex(random_bytes(24)), 'cle_wp' => $k(), 'cle_fichiers' => $k(), 'cle_api' => $k(), 'cle_sauvegarde' => $k(),
        'smtp' => '127.0.0.1:1025', 'antivirus' => $env === 'test' ? 'simulation' : (is_file('C:/Program Files/Windows Defender/MpCmdRun.exe') ? 'C:/Program Files/Windows Defender/MpCmdRun.exe' : '')];
    file_put_contents($f, "<?php\n// Secrets de PME-Online ($env). Ne jamais copier dans Git, un courriel ou une capture.\nreturn " . var_export($s, true) . ";\n", LOCK_EX); echo "Secrets créés : $f\n";
}
$s = pme_secrets(); mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
[$h, $p] = explode(':', $s['db_hote']); $u = getenv('PME_DB_ADMIN') ?: 'root'; $db = new mysqli($h, $u, getenv('PME_DB_ADMIN_MDP') ?: '', '', (int) $p); $n = $s['db_nom'];
$existe = $db->query("SELECT 1 FROM information_schema.schemata WHERE schema_name='$n'")->num_rows;
if (!$existe) { $db->query("CREATE DATABASE `$n` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci"); echo "Base créée : $n\n"; }
$mdp = $db->real_escape_string($s['db_mot_de_passe']);
foreach (['127.0.0.1', 'localhost'] as $hote) { $db->query("CREATE USER IF NOT EXISTS '$n'@'$hote' IDENTIFIED BY '$mdp'"); $db->query("GRANT SELECT,INSERT,UPDATE,DELETE,CREATE,ALTER,INDEX,DROP,REFERENCES ON `" . str_replace('_', '\_', $n) . "`.* TO '$n'@'$hote'"); }
echo "Compte limité à la base $n : prêt.\n";
