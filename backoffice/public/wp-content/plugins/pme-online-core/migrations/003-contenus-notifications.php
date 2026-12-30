<?php
// Notifications, courriels, pages légales, progression, idempotence.
return ['montee' => [
"CREATE TABLE {notifications} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, genre VARCHAR(20) NOT NULL, titre VARCHAR(200) NOT NULL, lien VARCHAR(200) NOT NULL DEFAULT '',
 cle CHAR(40) NOT NULL, lu_le DATETIME NULL, cree_le DATETIME NOT NULL, UNIQUE KEY unique_cle (user_id, cle), KEY liste (user_id, lu_le, id)) ENGINE=InnoDB",
"CREATE TABLE {courriels} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, cle CHAR(40) NOT NULL UNIQUE, destinataire VARCHAR(190) NOT NULL, sujet VARCHAR(200) NOT NULL, texte TEXT NOT NULL,
 etat ENUM('a_envoyer','envoye','echec') NOT NULL DEFAULT 'a_envoyer', essais INT UNSIGNED NOT NULL DEFAULT 0, prochain INT UNSIGNED NOT NULL DEFAULT 0, cree_le DATETIME NOT NULL, envoye_le DATETIME NULL,
 KEY file_attente (etat, prochain)) ENGINE=InnoDB",
"CREATE TABLE {pages} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, code ENUM('conditions','confidentialite','mentions-legales') NOT NULL, numero INT UNSIGNED NOT NULL, titre VARCHAR(160) NOT NULL, texte MEDIUMTEXT NOT NULL,
 etat ENUM('brouillon','publiee','archivee') NOT NULL DEFAULT 'brouillon', cree_par BIGINT UNSIGNED NOT NULL, cree_le DATETIME NOT NULL, publie_par BIGINT UNSIGNED NOT NULL DEFAULT 0, publie_le DATETIME NULL,
 UNIQUE KEY v (code, numero), KEY e (code, etat)) ENGINE=InnoDB",
"CREATE TABLE {consentements} (
 user_id BIGINT UNSIGNED NOT NULL, page_id BIGINT UNSIGNED NOT NULL, cree_le DATETIME NOT NULL, PRIMARY KEY (user_id, page_id), CONSTRAINT {fk}_con_page FOREIGN KEY (page_id) REFERENCES {pages}(id)) ENGINE=InnoDB",
"CREATE TABLE {progressions} (
 user_id BIGINT UNSIGNED NOT NULL, cours_id BIGINT UNSIGNED NOT NULL, module VARCHAR(20) NOT NULL, fait_le DATETIME NOT NULL, PRIMARY KEY (user_id, cours_id, module), KEY c (cours_id)) ENGINE=InnoDB",
"CREATE TABLE {idempotence} (
 cle CHAR(64) NOT NULL PRIMARY KEY, requete CHAR(64) NOT NULL, code INT NOT NULL DEFAULT 0, reponse JSON NULL, cree_le INT UNSIGNED NOT NULL, KEY c (cree_le)) ENGINE=InnoDB",
], 'descente' => ['idempotence','progressions','consentements','pages','courriels','notifications']];
