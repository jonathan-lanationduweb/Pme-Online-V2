<?php
/**
 * Ajoute les hôtes de PME-Online à Wamp, sans toucher aux autres sites. Aucun redémarrage ici.
 *   php wamp.php installer   |   php wamp.php retirer
 * Copie de sauvegarde avant écriture, contrôle de syntaxe après : en cas d'erreur, tout est remis en place.
 */
declare(strict_types=1);
require __DIR__ . '/commun.php'; $mode = $argv[1] ?? ''; if (!in_array($mode, ['installer', 'retirer'], true)) { exit("Usage : php wamp.php installer | retirer\n"); }
$ap = getenv('PME_APACHE') ?: (glob('C:/wamp64/bin/apache/apache2*')[0] ?? ''); $racine = str_replace('\\', '/', dirname(__DIR__, 2)); $prive = pme_prive(); $h = "$ap/conf/httpd.conf"; $v = "$ap/conf/extra/httpd-vhosts.conf"; $x = "$ap/conf/extra/pme-online.conf";
$avant = [$h => file_get_contents($h), $v => file_get_contents($v), $x => is_file($x) ? file_get_contents($x) : null]; $copie = "$prive/sauvegardes/wamp-" . date('Ymd-His'); mkdir($copie, 0700, true); foreach ($avant as $f => $c) { if ($c !== null) { file_put_contents("$copie/" . basename($f), $c); } } echo "Copies de sauvegarde : $copie\n";
$deb = '# >>> PME-Online'; $fin = '# <<< PME-Online'; $sans = static fn(string $t): string => preg_replace('/\R?' . preg_quote($deb, '/') . '.*?' . preg_quote($fin, '/') . '\R?/s', '', $t); $nl = static fn(string $t): string => str_contains($t, "\r\n") ? "\r\n" : "\n";
$nh = $sans($avant[$h]); $nv = $sans($avant[$v]);
if ($mode === 'installer') {
    foreach (['ssl_module' => 'mod_ssl.so', 'socache_shmcb_module' => 'mod_socache_shmcb.so', 'headers_module' => 'mod_headers.so', 'rewrite_module' => 'mod_rewrite.so'] as $m => $so) { if (!preg_match("/^LoadModule\s+$m\s/m", $nh)) { $nh = preg_replace("/^#\s*(LoadModule\s+$m\s)/m", '$1', $nh, 1, $n); if ($n !== 1) { exit("Module introuvable : $m\n"); } } }
    $e = $nl($nh); $nh = rtrim($nh) . "$e$deb$e" . "Include conf/extra/pme-online.conf$e$fin$e"; $e = $nl($nv); $b = '';
    foreach (['www', '', 'admin'] as $p) { $nom = ($p === '' ? '' : "$p.") . 'pme-online.local'; $cible = 'https://' . ($p === 'admin' ? 'admin' : 'www') . '.pme-online.local/'; $b .= "<VirtualHost *:80>$e  ServerName $nom$e  DocumentRoot \"$racine\"$e  Redirect permanent \"/\" \"$cible\"$e  <Directory \"$racine/\">$e    Options None$e    AllowOverride None$e    Require local$e  </Directory>$e</VirtualHost>$e"; }
    $nv = rtrim($nv) . "$e$deb : redirection vers HTTPS (hôtes HTTPS : conf/extra/pme-online.conf)$e$b$fin$e";
    file_put_contents($x, "# PME-Online : écrit par backoffice/outils/wamp.php\nDefine PME_RACINE \"$racine\"\nDefine PME_CERTS \"$prive/certificats\"\nDefine PME_ENV local\nDefine PME_PORT 443\nDefine PME_CIBLE https://www.pme-online.local\nInclude \"$racine/backoffice/apache/pme-online-https.conf\"\n");
}
file_put_contents($h, $nh); file_put_contents($v, $nv); if ($mode === 'retirer' && is_file($x)) { unlink($x); }
exec(escapeshellarg("$ap/bin/httpd.exe") . ' -t 2>&1', $s, $c); echo implode("\n", $s) . "\n";
if ($c !== 0) { foreach ($avant as $f => $t) { $t === null ? @unlink($f) : file_put_contents($f, $t); } exit("Syntaxe refusée : fichiers remis en place.\n"); } echo "Prêt. Redémarrez Apache pour appliquer.\n";
