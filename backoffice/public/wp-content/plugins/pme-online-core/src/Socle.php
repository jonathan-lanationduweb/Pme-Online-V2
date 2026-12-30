<?php
declare(strict_types=1);
namespace PME;

/** Refus attendu : code stable pour l'API, message en clair pour la personne. */
final class Refus extends \RuntimeException {
    function __construct(public readonly string $motif, string $message, public readonly int $http = 422) { parent::__construct($message); }
    static function interdit(string $m = "Vous n'avez pas le droit de faire cette action."): self { return new self('interdit', $m, 403); }
    static function absent(string $m = 'Élément introuvable.'): self { return new self('introuvable', $m, 404); }
    static function conflit(string $m = 'Cet élément a changé entre-temps. Rechargez la page.'): self { return new self('conflit', $m, 409); }
}

/** Accès SQL : {table} devient le nom réel, tout le reste passe par prepare(). */
final class Db {
    private static int $niveau = 0;
    static function t(string $n): string { global $wpdb; return $wpdb->prefix . 'pme_' . $n; }
    static function sql(string $q, array $a = []): string {
        global $wpdb;
        $q = preg_replace_callback('/\{(\w+)\}/', static fn($m) => match ($m[1]) { 'users' => $wpdb->users, 'usermeta' => $wpdb->usermeta, 'posts' => $wpdb->posts, 'fk' => $wpdb->prefix . 'fk', default => self::t($m[1]) }, $q);
        return $a ? $wpdb->prepare($q, ...$a) : $q;
    }
    private static function verifier(mixed $r): mixed {
        global $wpdb;
        if ($wpdb->last_error !== '') { $e = $wpdb->last_error; $wpdb->last_error = ''; throw new \RuntimeException('SQL : ' . $e); }
        return $r;
    }
    static function exec(string $q, mixed ...$a): int { global $wpdb; $wpdb->last_error = ''; $r = $wpdb->query(self::sql($q, $a)); self::verifier($r); return (int) $r; }
    static function lignes(string $q, mixed ...$a): array { global $wpdb; $wpdb->last_error = ''; return self::verifier($wpdb->get_results(self::sql($q, $a), ARRAY_A)) ?: []; }
    static function ligne(string $q, mixed ...$a): ?array { return self::lignes($q, ...$a)[0] ?? null; }
    static function val(string $q, mixed ...$a): mixed { $l = self::ligne($q, ...$a); return $l === null ? null : reset($l); }
    static function n(string $q, mixed ...$a): int { return (int) self::val($q, ...$a); }
    static function inserer(string $t, array $d): int { global $wpdb; $wpdb->last_error = ''; $wpdb->insert(self::t($t), $d); self::verifier(null); return (int) $wpdb->insert_id; }
    static function modifier(string $t, array $d, array $ou): int { global $wpdb; $wpdb->last_error = ''; $r = $wpdb->update(self::t($t), $d, $ou); self::verifier(null); return (int) $r; }
    /** Transaction ; les appels imbriqués rejoignent la première. */
    static function tx(callable $f): mixed {
        global $wpdb;
        if (self::$niveau > 0) { return $f(); }
        self::$niveau = 1; $wpdb->query('START TRANSACTION');
        try { $r = $f(); $wpdb->query('COMMIT'); return $r; }
        catch (\Throwable $e) { $wpdb->query('ROLLBACK'); throw $e; }
        finally { self::$niveau = 0; }
    }
    static function doublon(\Throwable $e): bool { return str_contains($e->getMessage(), 'Duplicate entry'); }
}

final class Temps {
    static function sql(int $decalage = 0): string { return gmdate('Y-m-d H:i:s', time() + $decalage); }
    static function fr(?string $sql, string $f = 'd/m/Y à H:i'): string { return $sql ? wp_date($f, (int) strtotime($sql . ' UTC')) : 'jamais'; }
    static function iso(?string $sql): ?string { return $sql ? gmdate('Y-m-d\TH:i:s\Z', (int) strtotime($sql . ' UTC')) : null; }
}

/** Validation des entrées : seuls les champs déclarés sortent, avec le bon type et la bonne taille. */
final class Saisie {
    static function lire(array $source, array $schema): array {
        $o = [];
        foreach ($schema as $nom => $r) {
            $present = array_key_exists($nom, $source) && $source[$nom] !== null && $source[$nom] !== '';
            if (!$present) {
                if (!empty($r['requis'])) { throw new Refus('champ_requis', 'Champ obligatoire : ' . ($r['nom'] ?? $nom) . '.'); }
                if (!empty($r['vide']) && ($source[$nom] ?? null) === '') { $o[$nom] = ''; } // Vidé volontairement : à distinguer d'un champ absent.
                elseif (array_key_exists('defaut', $r)) { $o[$nom] = $r['defaut']; }
                continue;
            }
            $o[$nom] = self::un($source[$nom], $r, $r['nom'] ?? $nom);
        }
        return $o;
    }
    private static function un(mixed $v, array $r, string $nom): mixed {
        $non = static fn(string $m) => throw new Refus('champ_invalide', ucfirst($nom) . ' : ' . $m);
        $type = $r['type'] ?? 'texte';
        if ($type === 'liste') {
            if (!is_array($v) || count($v) > ($r['max'] ?? 20)) { $non('liste non valide.'); }
            return array_values(array_map(fn($x) => self::un($x, $r['de'], $nom), $v));
        }
        if ($type === 'bool') { return in_array($v, [true, 1, '1', 'true', 'on'], true) ? 1 : 0; }
        if (!is_scalar($v)) { $non('format non valide.'); }
        $v = trim((string) $v);
        if (!mb_check_encoding($v, 'UTF-8')) { $non('texte illisible.'); }
        switch ($type) {
            case 'entier': if (!preg_match('/^\d{1,15}$/D', $v)) { $non('nombre entier attendu.'); } $n = (int) $v; if ($n < ($r['min'] ?? 0) || $n > ($r['max'] ?? PHP_INT_MAX)) { $non('valeur hors limites.'); } return $n;
            case 'montant': $v = str_replace([' ', "\u{a0}", "\u{202f}", '€', ','], ['', '', '', '', '.'], $v); if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $v)) { $non('montant attendu, par exemple 1 250,50.'); } return (int) round((float) $v * 100);
            case 'choix': if (!in_array($v, $r['parmi'], true)) { $non('choix non reconnu.'); } return $v;
            case 'date': $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v); if (!$d || $d->format('Y-m-d') !== $v) { $non('date attendue au format AAAA-MM-JJ.'); } return $v;
            case 'email': $v = strtolower($v); if (strlen($v) > 100 || !is_email($v)) { $non('adresse e-mail non valide.'); } return $v;
            case 'url': if (strlen($v) > 255 || !preg_match('#^https?://[^\s<>"\']+$#iD', $v) || !wp_http_validate_url($v)) { $non('adresse web attendue, commençant par https://.'); } return esc_url_raw($v, ['https', 'http']);
            case 'siren': $v = preg_replace('/\s+/', '', $v); if (!self::siren($v)) { $non('numéro à 9 chiffres non valide.'); } return $v;
            case 'secret': $v = (string) $v; if (strlen($v) > 4096) { $non('trop long.'); } return $v;
        }
        $v = $type === 'long' ? sanitize_textarea_field($v) : sanitize_text_field($v);
        $l = mb_strlen($v);
        if ($l > ($r['max'] ?? 160)) { $non('trop long (' . ($r['max'] ?? 160) . ' caractères au plus).'); }
        if ($l < ($r['min'] ?? (empty($r['requis']) ? 0 : 1))) { $non('trop court (' . ($r['min'] ?? 1) . ' caractères au moins).'); }
        return $v;
    }
    /** Clé de Luhn. Contrôle la forme du numéro, pas l'existence de l'entreprise. */
    static function siren(string $s): bool {
        if (!preg_match('/^\d{9}$/D', $s) || $s === '000000000') { return false; }
        $t = 0; foreach (str_split($s) as $i => $c) { $x = (int) $c * ($i % 2 ? 2 : 1); $t += $x > 9 ? $x - 9 : $x; } return $t % 10 === 0;
    }
}

final class Frein {
    static function ip(): string { return (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'); }
    private static function cle(string $s): string { return hash_hmac('sha256', $s, wp_salt('nonce')); }
    /** Compte un essai et refuse au-delà de $max par fenêtre. Atomique. */
    static function compter(string $sujet, int $max, int $fenetre): void {
        $k = self::cle($sujet); $t = time();
        // LAST_INSERT_ID garde le rang de cette demande : relire le compteur refuserait aussi les premières quand plusieurs arrivent ensemble.
        $x = Db::exec('INSERT INTO {freins} (cle,n,fin) VALUES (%s,1,%d) ON DUPLICATE KEY UPDATE n=LAST_INSERT_ID(IF(fin<=%d,1,n+1)), fin=IF(fin<=%d,%d,fin)', $k, $t + $fenetre, $t, $t, $t + $fenetre);
        if (($x === 1 ? 1 : Db::n('SELECT LAST_INSERT_ID()')) > $max) { throw new Refus('trop_de_demandes', 'Trop de demandes. Réessayez plus tard.', 429); }
    }
    static function bloque(string $sujet, int $max): bool { return Db::n('SELECT n FROM {freins} WHERE cle=%s AND fin>%d', self::cle($sujet), time()) >= $max; }
    static function oublier(string $sujet): void { Db::exec('DELETE FROM {freins} WHERE cle=%s', self::cle($sujet)); }
}

/** Journal en ajout seul : aucune fonction de l'application ne modifie ni n'efface une ligne. */
final class Journal {
    private const SECRETS = '/pass|mot_de_passe|secret|token|jeton|cle$|texte|message|besoin|proposition|email/i';
    static function noter(string $action, string $objet = '', int $id = 0, string $motif = '', array $detail = [], ?int $acteur = null): void {
        foreach ($detail as $k => $v) { if (preg_match(self::SECRETS, (string) $k)) { $detail[$k] = '[modifié]'; } }
        Db::inserer('journal', ['acteur_id' => $acteur ?? get_current_user_id(), 'action' => $action, 'objet' => $objet, 'objet_id' => $id, 'motif' => mb_substr($motif, 0, 500),
            'detail' => $detail ? wp_json_encode($detail, JSON_UNESCAPED_UNICODE) : null, 'origine' => substr(hash_hmac('sha256', Frein::ip(), wp_salt('auth')), 0, 16), 'cree_le' => Temps::sql()]);
    }
}

final class Migrations {
    static function appliquer(): array {
        Db::exec('CREATE TABLE IF NOT EXISTS {migrations} (nom VARCHAR(80) NOT NULL PRIMARY KEY, empreinte CHAR(64) NOT NULL, applique_le DATETIME NOT NULL) ENGINE=InnoDB');
        $fait = array_column(Db::lignes('SELECT nom FROM {migrations}'), 'nom'); $neuf = [];
        global $wpdb; $c = $wpdb->get_charset_collate();
        foreach (self::fichiers() as $nom => $f) {
            if (in_array($nom, $fait, true)) { continue; }
            foreach ((require $f)['montee'] as $q) { Db::exec(str_starts_with($q, 'CREATE TABLE') ? "$q $c" : $q); }
            Db::inserer('migrations', ['nom' => $nom, 'empreinte' => hash_file('sha256', $f), 'applique_le' => Temps::sql()]); $neuf[] = $nom;
        }
        return $neuf;
    }
    /** Retour arrière de la dernière migration. Refuse si une table contient des données, sauf base de test. */
    static function reculer(): string {
        $nom = (string) Db::val('SELECT nom FROM {migrations} ORDER BY nom DESC LIMIT 1'); if ($nom === '') { return ''; }
        $tables = (require self::fichiers()[$nom])['descente'];
        if (PME_ENV !== 'test') { foreach ($tables as $t) { if (Db::n("SELECT COUNT(*) FROM {{$t}}")) { throw new \RuntimeException("La table $t contient des données : sauvegardez puis restaurez, ne reculez pas."); } } }
        foreach ($tables as $t) { Db::exec("DROP TABLE {{$t}}"); } foreach ((require self::fichiers()[$nom])['annulation'] ?? [] as $q) { Db::exec($q); }
        Db::exec('DELETE FROM {migrations} WHERE nom=%s', $nom); return $nom;
    }
    static function fichiers(): array { $o = []; foreach (glob(dirname(__DIR__) . '/migrations/*.php') as $f) { $o[basename($f, '.php')] = $f; } ksort($o); return $o; }
}
