<?php
// Comptes, entreprises, vérification, pièces, sécurité et journal.
return ['montee' => [
"CREATE TABLE {membres} (
 user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 etat ENUM('a_confirmer','actif','suspendu','supprime') NOT NULL DEFAULT 'a_confirmer',
 fonction VARCHAR(120) NOT NULL DEFAULT '',
 nom_complet_public TINYINT NOT NULL DEFAULT 0,
 preferences JSON NULL,
 suspendu_motif VARCHAR(500) NOT NULL DEFAULT '',
 vu_le DATETIME NULL, cree_le DATETIME NOT NULL,
 KEY etat (etat, cree_le)) ENGINE=InnoDB",
"CREATE TABLE {secteurs} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 code VARCHAR(80) NOT NULL UNIQUE, nom VARCHAR(120) NOT NULL, position INT NOT NULL DEFAULT 0, actif TINYINT NOT NULL DEFAULT 1) ENGINE=InnoDB",
"CREATE TABLE {entreprises} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 siren CHAR(9) NOT NULL UNIQUE,
 nom VARCHAR(160) NOT NULL, forme VARCHAR(60) NOT NULL DEFAULT '',
 secteur_id BIGINT UNSIGNED NULL, code_postal VARCHAR(5) NOT NULL DEFAULT '', ville VARCHAR(120) NOT NULL DEFAULT '',
 presentation TEXT NOT NULL, services JSON NULL, site VARCHAR(255) NOT NULL DEFAULT '', reseaux JSON NULL,
 etat ENUM('active','suspendue') NOT NULL DEFAULT 'active',
 visible TINYINT NOT NULL DEFAULT 1,
 badge ENUM('aucun','verifie','a_renouveler','retire') NOT NULL DEFAULT 'aucun',
 badge_le DATETIME NULL, badge_fin DATETIME NULL, badge_motif VARCHAR(500) NOT NULL DEFAULT '',
 provenance VARCHAR(40) NOT NULL DEFAULT 'declaration',
 version INT UNSIGNED NOT NULL DEFAULT 1, cree_par BIGINT UNSIGNED NOT NULL DEFAULT 0, cree_le DATETIME NOT NULL, modifie_le DATETIME NOT NULL,
 KEY annuaire (etat, visible, badge, nom), KEY secteur (secteur_id), KEY cp (code_postal), KEY fin (badge, badge_fin),
 CONSTRAINT {fk}_ent_secteur FOREIGN KEY (secteur_id) REFERENCES {secteurs}(id) ON DELETE SET NULL) ENGINE=InnoDB",
"CREATE TABLE {rattachements} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 entreprise_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
 role ENUM('membre','proprietaire') NOT NULL DEFAULT 'membre',
 etat ENUM('demande','actif','refuse','retire') NOT NULL DEFAULT 'demande',
 cree_le DATETIME NOT NULL, decide_par BIGINT UNSIGNED NOT NULL DEFAULT 0,
 UNIQUE KEY couple (entreprise_id, user_id), KEY membre (user_id, etat),
 CONSTRAINT {fk}_rat_ent FOREIGN KEY (entreprise_id) REFERENCES {entreprises}(id)) ENGINE=InnoDB",
"CREATE TABLE {fichiers} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL, usage_type VARCHAR(20) NOT NULL, usage_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 nom VARCHAR(160) NOT NULL, mime VARCHAR(60) NOT NULL, taille INT UNSIGNED NOT NULL, empreinte CHAR(64) NOT NULL, stockage CHAR(48) NOT NULL UNIQUE,
 etat ENUM('quarantaine','sain','rejete','efface') NOT NULL DEFAULT 'quarantaine', cree_le DATETIME NOT NULL,
 KEY usage_objet (usage_type, usage_id), KEY etat (etat), KEY auteur (user_id)) ENGINE=InnoDB",
"CREATE TABLE {verifications} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 entreprise_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
 methode ENUM('A','B','C','D') NOT NULL,
 etat ENUM('deposee','en_revue','complement','approuvee','refusee','annulee') NOT NULL DEFAULT 'deposee',
 agent_id BIGINT UNSIGNED NOT NULL DEFAULT 0, message VARCHAR(1000) NOT NULL DEFAULT '', motif VARCHAR(500) NOT NULL DEFAULT '',
 version INT UNSIGNED NOT NULL DEFAULT 1, cree_le DATETIME NOT NULL, decide_le DATETIME NULL,
 KEY file_attente (etat, cree_le), KEY ent (entreprise_id, etat),
 CONSTRAINT {fk}_ver_ent FOREIGN KEY (entreprise_id) REFERENCES {entreprises}(id)) ENGINE=InnoDB",
"CREATE TABLE {jetons} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, genre VARCHAR(20) NOT NULL,
 empreinte CHAR(64) NOT NULL UNIQUE, expire_le DATETIME NOT NULL, utilise_le DATETIME NULL, KEY u (user_id, genre)) ENGINE=InnoDB",
"CREATE TABLE {freins} (
 cle CHAR(64) NOT NULL PRIMARY KEY, n INT UNSIGNED NOT NULL, fin INT UNSIGNED NOT NULL, KEY fin (fin)) ENGINE=InnoDB",
"CREATE TABLE {journal} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, acteur_id BIGINT UNSIGNED NOT NULL, action VARCHAR(60) NOT NULL,
 objet VARCHAR(40) NOT NULL DEFAULT '', objet_id BIGINT UNSIGNED NOT NULL DEFAULT 0, motif VARCHAR(500) NOT NULL DEFAULT '',
 detail JSON NULL, origine CHAR(16) NOT NULL DEFAULT '', cree_le DATETIME NOT NULL,
 KEY objet (objet, objet_id, id), KEY acteur (acteur_id, id), KEY action (action, id)) ENGINE=InnoDB",
"CREATE TABLE {taches} (
 nom VARCHAR(40) NOT NULL PRIMARY KEY, debut DATETIME NULL, succes DATETIME NULL, echec DATETIME NULL, echecs INT UNSIGNED NOT NULL DEFAULT 0, bilan VARCHAR(255) NOT NULL DEFAULT '') ENGINE=InnoDB",
], 'descente' => ['taches','journal','freins','jetons','verifications','fichiers','rattachements','entreprises','secteurs','membres']];
