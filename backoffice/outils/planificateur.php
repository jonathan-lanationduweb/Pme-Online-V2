<?php
/** Lancé chaque minute par le planificateur de Windows. Ne dépend d'aucune visite. */
declare(strict_types=1);
require __DIR__ . '/commun.php'; set_time_limit(300); pme_wordpress(); $ko = 0;
foreach (PME\Taches::lancer($argv[1] ?? '') as $n => $r) { echo date('c') . " $n : $r\n"; $ko += (int) str_starts_with($r, 'ÉCHEC'); } exit($ko ? 1 : 0);
