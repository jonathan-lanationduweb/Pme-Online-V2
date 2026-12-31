<?php
// Espace membre : visibilité choisie par la personne (coupée au départ) et changement d'adresse en attente de confirmation.
return ['montee' => [
"ALTER TABLE {membres} ADD COLUMN visible TINYINT NOT NULL DEFAULT 0",
"CREATE TABLE {adresses} (
 user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY, email VARCHAR(100) NOT NULL, empreinte CHAR(64) NOT NULL UNIQUE,
 expire_le DATETIME NOT NULL, cree_le DATETIME NOT NULL, KEY email (email), KEY fin (expire_le)) ENGINE=InnoDB",
], 'descente' => ['adresses'], 'annulation' => ["ALTER TABLE {membres} DROP COLUMN visible"]];
