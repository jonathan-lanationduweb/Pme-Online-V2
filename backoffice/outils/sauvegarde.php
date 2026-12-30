<?php
/**
 * Sauvegarde chiffrée (base et pièces) et restauration.
 *   php sauvegarde.php creer                     crée une sauvegarde, garde les 14 dernières
 *   php sauvegarde.php essai [fichier]           restaure dans une base jetable, compare, puis la supprime
 *   php sauvegarde.php restaurer fichier base    restaure dans une base vide déjà créée
 * La clé est dans le fichier des secrets : sans elle, la sauvegarde est illisible. Conservez-en une copie à part.
 */
declare(strict_types=1);
require __DIR__ . '/commun.php'; $s = pme_secrets(); $env = pme_env(); $prive = pme_prive(); $dossier = "$prive/sauvegardes"; $cle = base64_decode($s['cle_sauvegarde'], true); $bin = getenv('PME_MYSQL_BIN') ?: (glob('C:/wamp64/bin/mysql/mysql8*/bin')[0] ?? ''); $entete = "PME-SAUVEGARDE-1\n";
/** Les mots de passe passent par un fichier temporaire privé, jamais par la ligne de commande. */
$mysql = static function (string $prog, array $args, array $c, array $flux) use ($bin, $prive): void {
    [$h, $p] = explode(':', $c[0]); $f = "$prive/mysql-" . bin2hex(random_bytes(6)) . '.cnf'; file_put_contents($f, "[client]\nhost=$h\nport=$p\nuser={$c[1]}\npassword=\"" . addcslashes($c[2], '"\\') . "\"\n");
    try { $pr = proc_open(["$bin/$prog", "--defaults-extra-file=$f", ...$args], $flux + [2 => ['pipe', 'w']], $t); $e = stream_get_contents($t[2]); if (proc_close($pr) !== 0) { throw new RuntimeException("$prog : $e"); } } finally { unlink($f); }
};
$creer = static function () use ($mysql, $s, $env, $prive, $dossier, $cle, $entete): string {
    if (!is_dir($dossier)) { mkdir($dossier, 0700, true); } $sql = "$prive/dump-" . bin2hex(random_bytes(6)) . '.sql'; $nom = "$dossier/pme-$env-" . gmdate('Ymd-His') . '.enc';
    try {
        $mysql('mysqldump.exe', ['--single-transaction', '--no-tablespaces', '--skip-lock-tables', '--set-gtid-purged=OFF', '--default-character-set=utf8mb4', '--hex-blob', "--result-file=$sql", $s['db_nom']], [$s['db_hote'], $s['db_utilisateur'], $s['db_mot_de_passe']], [1 => ['pipe', 'w']]);
        [$etat, $tete] = sodium_crypto_secretstream_xchacha20poly1305_init_push($cle); $o = fopen("$nom.part", 'xb'); fwrite($o, $entete . $tete); $ecrire = static function (string $d, bool $fin = false) use (&$etat, $o): void { $c = sodium_crypto_secretstream_xchacha20poly1305_push($etat, $d, '', $fin ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : 0); if (fwrite($o, pack('N', strlen($c)) . $c) === false) { throw new RuntimeException('écriture'); } };
        foreach (array_merge(['base.sql' => $sql], ...array_map(static fn($f) => ['pieces/' . basename($f) => $f], glob("$prive/fichiers-$env/*.bin"))) as $n => $f) { $ecrire('F' . json_encode([$n, filesize($f), hash_file('sha256', $f)])); $i = fopen($f, 'rb'); while (($b = fread($i, 1 << 20)) !== '' && $b !== false) { $ecrire('D' . $b); } fclose($i); }
        $ecrire('Z', true); fclose($o); rename("$nom.part", $nom);
    } finally { if (is_file($sql)) { unlink($sql); } if (is_file("$nom.part")) { unlink("$nom.part"); } }
    $l = glob("$dossier/pme-$env-*.enc"); sort($l); foreach (array_slice($l, 0, -14) as $v) { unlink($v); } return $nom;
};
$ouvrir = static function (string $f, string $vers) use ($cle, $entete): array {
    $i = fopen($f, 'rb') ?: throw new RuntimeException('Fichier introuvable.'); if (fread($i, strlen($entete)) !== $entete) { throw new RuntimeException('Format inconnu.'); } $etat = sodium_crypto_secretstream_xchacha20poly1305_init_pull(fread($i, 24), $cle); $l = []; $o = null; $fini = false; $cour = null;
    $clore = static function () use (&$o, &$cour, $vers): void { if ($o) { fclose($o); if (hash_file('sha256', "$vers/{$cour[0]}") !== $cour[2]) { throw new RuntimeException("Empreinte différente : {$cour[0]}"); } $o = null; } };
    while (($t = fread($i, 4)) !== '' && $t !== false) { $r = sodium_crypto_secretstream_xchacha20poly1305_pull($etat, stream_get_contents($i, unpack('N', $t)[1])); if ($r === false) { throw new RuntimeException('Sauvegarde altérée ou mauvaise clé.'); } [$d, $tag] = $r;
        if ($d[0] === 'F') { $clore(); $cour = json_decode(substr($d, 1), true); if (!preg_match('#^(base\.sql|pieces/[a-f0-9]{48}\.bin)$#D', $cour[0])) { throw new RuntimeException('Nom inattendu.'); } @mkdir(dirname("$vers/{$cour[0]}"), 0700, true); $o = fopen("$vers/{$cour[0]}", 'xb'); $l[] = $cour; } elseif ($d[0] === 'D') { fwrite($o, substr($d, 1)); } else { $clore(); $fini = $tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL; } }
    fclose($i); if (!$fini) { throw new RuntimeException('Sauvegarde incomplète.'); } return $l;
};
$vider = static function (string $d) use (&$vider): void { foreach (glob("$d/*") as $f) { is_dir($f) ? $vider($f) : unlink($f); } @rmdir($d); };
$mode = $argv[1] ?? ''; $tmp = "$prive/restauration-" . bin2hex(random_bytes(5)); register_shutdown_function(static function () use ($tmp, $vider): void { if (is_dir($tmp)) { $vider($tmp); } });
try {
    if ($mode === 'creer') { $f = $creer(); echo 'Sauvegarde : ' . $f . ' (' . round(filesize($f) / 1024) . " Ko)\n"; exit; }
    if ($mode === 'essai') {
        $f = $argv[2] ?? $creer(); $t0 = microtime(true); mkdir($tmp, 0700); $l = $ouvrir($f, $tmp); mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); [$h, $p] = explode(':', $s['db_hote']); $adm = [$s['db_hote'], getenv('PME_DB_ADMIN') ?: 'root', getenv('PME_DB_ADMIN_MDP') ?: '']; $db = new mysqli($h, $adm[1], $adm[2], '', (int) $p); $b = 'pme_online_v2_essai_' . bin2hex(random_bytes(4)); $db->query("CREATE DATABASE `$b` CHARACTER SET utf8mb4");
        try { $mysql('mysql.exe', ['--default-character-set=utf8mb4', $b], $adm, [0 => ['file', "$tmp/base.sql", 'r'], 1 => ['pipe', 'w']]); $n = $lig = 0; $ko = [];
            foreach ($db->query("SELECT table_name t FROM information_schema.tables WHERE table_schema='{$s['db_nom']}'")->fetch_all(MYSQLI_ASSOC) as $x) { $t = $x['t'] ?? $x['T'] ?? reset($x); $c = static fn($d) => $db->query("CHECKSUM TABLE `$d`.`$t`")->fetch_assoc()['Checksum']; $n++; $lig += (int) $db->query("SELECT COUNT(*) n FROM `$b`.`$t`")->fetch_assoc()['n']; if ($c($s['db_nom']) !== $c($b)) { $ko[] = $t; } }
            printf("Restauration dans la base jetable %s : %d tables, %d lignes, %d pièce(s), %.1f s.\n%s\n", $b, $n, $lig, count($l) - 1, microtime(true) - $t0, $ko ? 'DIFFÉRENCES : ' . implode(', ', $ko) . ' (normal seulement si la base a changé depuis la sauvegarde)' : 'Toutes les sommes de contrôle sont identiques.'); $code = $ko ? 1 : 0;
        } finally { $db->query("DROP DATABASE `$b`"); echo "Base jetable supprimée.\n"; } exit($code);
    }
    if ($mode === 'restaurer' && isset($argv[2], $argv[3]) && preg_match('/^\w{1,64}$/D', $argv[3])) {
        [$h, $p] = explode(':', $s['db_hote']); $db = new mysqli($h, $s['db_utilisateur'], $s['db_mot_de_passe'], $argv[3], (int) $p); if ($db->query('SHOW TABLES')->num_rows) { throw new RuntimeException("La base {$argv[3]} n'est pas vide : rien n'est écrasé."); }
        mkdir($tmp, 0700); $l = $ouvrir($argv[2], $tmp); $mysql('mysql.exe', ['--default-character-set=utf8mb4', $argv[3]], [$s['db_hote'], $s['db_utilisateur'], $s['db_mot_de_passe']], [0 => ['file', "$tmp/base.sql", 'r'], 1 => ['pipe', 'w']]); $n = 0; foreach (glob("$tmp/pieces/*.bin") as $f) { $v = "$prive/fichiers-$env/" . basename($f); if (!is_file($v)) { copy($f, $v); $n++; } } echo "Base {$argv[3]} restaurée, $n pièce(s) remise(s) en place.\n"; exit;
    }
    exit("Usage : php sauvegarde.php creer | essai [fichier] | restaurer fichier base\n");
} catch (Throwable $e) { fwrite(STDERR, 'ÉCHEC : ' . $e->getMessage() . "\n"); exit(1); }
