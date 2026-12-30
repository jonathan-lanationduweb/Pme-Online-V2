<?php
// Outils en ligne de commande. Refusés depuis le web.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
function pme_env(): string { $e = getenv('PME_ENV') ?: 'local'; if (!in_array($e, ['local', 'test', 'production'], true)) { exit("Environnement inconnu.\n"); } return $e; }
function pme_prive(): string { return rtrim(getenv('PME_PRIVE') ?: 'C:/wamp64/prive-pme-online', '/'); }
function pme_secrets(): array { $f = pme_prive() . '/secrets-' . pme_env() . '.php'; if (!is_file($f)) { exit("Secrets absents : lancez d'abord preparer.php.\n"); } return require $f; }
function pme_wordpress(): void { define('WP_USE_THEMES', false); require dirname(__DIR__) . '/wp-config.php'; }
/** Saisie masquée : le mot de passe n'apparaît ni à l'écran, ni dans l'historique, ni dans la liste des processus. */
function pme_lire_secret(string $q): string {
    fwrite(STDERR, $q);
    if (PHP_OS_FAMILY === 'Windows') { $p = proc_open(['powershell', '-NoProfile', '-Command', '$s=Read-Host -AsSecureString;[Console]::OutputEncoding=[Text.Encoding]::UTF8;[Console]::Out.Write([Runtime.InteropServices.Marshal]::PtrToStringBSTR([Runtime.InteropServices.Marshal]::SecureStringToBSTR($s)))'], [0 => STDIN, 1 => ['pipe', 'w'], 2 => STDERR], $t); $r = stream_get_contents($t[1]); proc_close($p); return (string) $r; }
    shell_exec('stty -echo'); $r = rtrim((string) fgets(STDIN), "\r\n"); shell_exec('stty echo'); fwrite(STDERR, "\n"); return $r;
}
