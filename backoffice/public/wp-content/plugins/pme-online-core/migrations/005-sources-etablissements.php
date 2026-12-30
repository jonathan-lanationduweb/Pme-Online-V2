<?php
// Fiches venues d'une source externe, établissements (SIRET), écarts à revoir et revendication.
return ['montee' => [
"ALTER TABLE {entreprises}
 ADD COLUMN activite VARCHAR(160) NOT NULL DEFAULT '', ADD COLUMN naf VARCHAR(8) NOT NULL DEFAULT '',
 ADD COLUMN effectif VARCHAR(60) NOT NULL DEFAULT '', ADD COLUMN taille ENUM('','tpe','pe','me','eti') NOT NULL DEFAULT '',
 ADD COLUMN creation DATE NULL, ADD COLUMN adresse VARCHAR(200) NOT NULL DEFAULT '',
 ADD COLUMN latitude DECIMAL(8,5) NULL, ADD COLUMN longitude DECIMAL(8,5) NULL,
 ADD COLUMN source_ref VARCHAR(80) NULL, ADD COLUMN source_etat ENUM('aucune','a_jour','retiree') NOT NULL DEFAULT 'aucune',
 ADD COLUMN source_le DATETIME NULL, ADD COLUMN source_empreinte CHAR(64) NOT NULL DEFAULT '',
 ADD UNIQUE KEY source_ref (source_ref), ADD KEY taille (taille)",
"ALTER TABLE {verifications} ADD COLUMN revendication TINYINT NOT NULL DEFAULT 0",
"CREATE TABLE {etablissements} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, entreprise_id BIGINT UNSIGNED NOT NULL,
 siret CHAR(14) NOT NULL UNIQUE, siege TINYINT NOT NULL DEFAULT 0, nom VARCHAR(160) NOT NULL DEFAULT '',
 adresse VARCHAR(200) NOT NULL DEFAULT '', code_postal VARCHAR(5) NOT NULL DEFAULT '', ville VARCHAR(120) NOT NULL DEFAULT '',
 etat ENUM('ouvert','ferme') NOT NULL DEFAULT 'ouvert', source_le DATETIME NOT NULL,
 KEY ent (entreprise_id, etat), CONSTRAINT {fk}_eta_ent FOREIGN KEY (entreprise_id) REFERENCES {entreprises}(id)) ENGINE=InnoDB",
"CREATE TABLE {ecarts} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, entreprise_id BIGINT UNSIGNED NOT NULL,
 champ VARCHAR(40) NOT NULL, valeur_source VARCHAR(500) NOT NULL DEFAULT '', valeur_actuelle VARCHAR(500) NOT NULL DEFAULT '',
 etat ENUM('a_revoir','accepte','garde') NOT NULL DEFAULT 'a_revoir', cree_le DATETIME NOT NULL, decide_par BIGINT UNSIGNED NOT NULL DEFAULT 0, decide_le DATETIME NULL,
 KEY file_attente (etat, cree_le), KEY ent (entreprise_id, champ), CONSTRAINT {fk}_eca_ent FOREIGN KEY (entreprise_id) REFERENCES {entreprises}(id)) ENGINE=InnoDB",
"CREATE TABLE {sources} (
 code VARCHAR(40) NOT NULL PRIMARY KEY, etat ENUM('jamais','disponible','indisponible') NOT NULL DEFAULT 'jamais',
 succes DATETIME NULL, echec DATETIME NULL, echecs INT UNSIGNED NOT NULL DEFAULT 0, reprise_le DATETIME NULL, bilan VARCHAR(300) NOT NULL DEFAULT '') ENGINE=InnoDB",
], 'descente' => ['sources', 'ecarts', 'etablissements'], 'annulation' => [
"ALTER TABLE {verifications} DROP COLUMN revendication",
"ALTER TABLE {entreprises} DROP COLUMN activite, DROP COLUMN naf, DROP COLUMN effectif, DROP COLUMN taille, DROP COLUMN creation, DROP COLUMN adresse, DROP COLUMN latitude, DROP COLUMN longitude, DROP COLUMN source_ref, DROP COLUMN source_etat, DROP COLUMN source_le, DROP COLUMN source_empreinte",
]];
