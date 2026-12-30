<?php
// Réseau, messagerie, forum, devis, appels d'offres, signalements.
return ['montee' => [
"CREATE TABLE {publications} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, parent_id BIGINT UNSIGNED NULL,
 user_id BIGINT UNSIGNED NOT NULL, entreprise_id BIGINT UNSIGNED NOT NULL, texte TEXT NOT NULL,
 etat ENUM('publie','masque','supprime') NOT NULL DEFAULT 'publie', modifie_le DATETIME NULL, cree_le DATETIME NOT NULL,
 KEY fil (parent_id, etat, id), KEY auteur (user_id, id), KEY ent (entreprise_id, id),
 CONSTRAINT {fk}_pub_parent FOREIGN KEY (parent_id) REFERENCES {publications}(id), CONSTRAINT {fk}_pub_ent FOREIGN KEY (entreprise_id) REFERENCES {entreprises}(id)) ENGINE=InnoDB",
"CREATE TABLE {relations} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, petit_id BIGINT UNSIGNED NOT NULL, grand_id BIGINT UNSIGNED NOT NULL,
 demandeur_id BIGINT UNSIGNED NOT NULL, etat ENUM('invitee','acceptee','refusee') NOT NULL DEFAULT 'invitee', cree_le DATETIME NOT NULL,
 UNIQUE KEY paire (petit_id, grand_id), KEY g (grand_id, etat)) ENGINE=InnoDB",
"CREATE TABLE {suivis} (
 user_id BIGINT UNSIGNED NOT NULL, entreprise_id BIGINT UNSIGNED NOT NULL, cree_le DATETIME NOT NULL, PRIMARY KEY (user_id, entreprise_id), KEY e (entreprise_id),
 CONSTRAINT {fk}_sui_ent FOREIGN KEY (entreprise_id) REFERENCES {entreprises}(id)) ENGINE=InnoDB",
"CREATE TABLE {blocages} (
 user_id BIGINT UNSIGNED NOT NULL, bloque_id BIGINT UNSIGNED NOT NULL, cree_le DATETIME NOT NULL, PRIMARY KEY (user_id, bloque_id), KEY b (bloque_id)) ENGINE=InnoDB",
"CREATE TABLE {conversations} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, petit_id BIGINT UNSIGNED NOT NULL, grand_id BIGINT UNSIGNED NOT NULL, ouvert_par BIGINT UNSIGNED NOT NULL,
 etat ENUM('demande','ouverte','refusee') NOT NULL DEFAULT 'demande', petit_lu BIGINT UNSIGNED NOT NULL DEFAULT 0, grand_lu BIGINT UNSIGNED NOT NULL DEFAULT 0,
 cree_le DATETIME NOT NULL, actif_le DATETIME NOT NULL, UNIQUE KEY paire (petit_id, grand_id), KEY g (grand_id, actif_le)) ENGINE=InnoDB",
"CREATE TABLE {messages} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, conversation_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
 texte TEXT NOT NULL, fichier_id BIGINT UNSIGNED NOT NULL DEFAULT 0, etat ENUM('publie','masque','supprime') NOT NULL DEFAULT 'publie', cree_le DATETIME NOT NULL,
 KEY fil (conversation_id, id), KEY auteur (user_id, cree_le),
 CONSTRAINT {fk}_msg_conv FOREIGN KEY (conversation_id) REFERENCES {conversations}(id)) ENGINE=InnoDB",
"CREATE TABLE {categories} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, code VARCHAR(80) NOT NULL UNIQUE, nom VARCHAR(120) NOT NULL, description VARCHAR(255) NOT NULL DEFAULT '',
 position INT NOT NULL DEFAULT 0, actif TINYINT NOT NULL DEFAULT 1) ENGINE=InnoDB",
"CREATE TABLE {sujets} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, categorie_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
 titre VARCHAR(160) NOT NULL, texte TEXT NOT NULL, etat ENUM('publie','masque','supprime') NOT NULL DEFAULT 'publie',
 verrouille TINYINT NOT NULL DEFAULT 0, epingle TINYINT NOT NULL DEFAULT 0, solution_id BIGINT UNSIGNED NOT NULL DEFAULT 0, reponses INT UNSIGNED NOT NULL DEFAULT 0,
 modifie_le DATETIME NULL, cree_le DATETIME NOT NULL, actif_le DATETIME NOT NULL,
 KEY liste (etat, categorie_id, epingle, actif_le), KEY recent (etat, epingle, actif_le), KEY auteur (user_id, id), FULLTEXT KEY recherche (titre, texte),
 CONSTRAINT {fk}_suj_cat FOREIGN KEY (categorie_id) REFERENCES {categories}(id)) ENGINE=InnoDB",
"CREATE TABLE {reponses} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, sujet_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, texte TEXT NOT NULL,
 etat ENUM('publie','masque','supprime') NOT NULL DEFAULT 'publie', modifie_le DATETIME NULL, cree_le DATETIME NOT NULL,
 KEY fil (sujet_id, id), KEY auteur (user_id, id), CONSTRAINT {fk}_rep_suj FOREIGN KEY (sujet_id) REFERENCES {sujets}(id)) ENGINE=InnoDB",
"CREATE TABLE {revisions} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, objet VARCHAR(20) NOT NULL, objet_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, texte TEXT NOT NULL, cree_le DATETIME NOT NULL,
 KEY o (objet, objet_id)) ENGINE=InnoDB",
"CREATE TABLE {devis} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, titre VARCHAR(160) NOT NULL, besoin TEXT NOT NULL,
 secteur_id BIGINT UNSIGNED NULL, lieu VARCHAR(120) NOT NULL DEFAULT '', budget VARCHAR(80) NOT NULL DEFAULT '', echeance DATE NULL, fichier_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 etat ENUM('brouillon','envoyee','choisie','close','expiree') NOT NULL DEFAULT 'brouillon', version INT UNSIGNED NOT NULL DEFAULT 1,
 cree_le DATETIME NOT NULL, envoye_le DATETIME NULL, expire_le DATETIME NULL, clos_le DATETIME NULL,
 KEY auteur (user_id, id), KEY fin (etat, expire_le)) ENGINE=InnoDB",
"CREATE TABLE {devis_reponses} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, devis_id BIGINT UNSIGNED NOT NULL, entreprise_id BIGINT UNSIGNED NOT NULL,
 etat ENUM('en_attente','repondue','retenue','declinee') NOT NULL DEFAULT 'en_attente', montant BIGINT UNSIGNED NULL, delai VARCHAR(80) NOT NULL DEFAULT '', message TEXT NOT NULL,
 fichier_id BIGINT UNSIGNED NOT NULL DEFAULT 0, repondu_par BIGINT UNSIGNED NOT NULL DEFAULT 0, repondu_le DATETIME NULL,
 UNIQUE KEY couple (devis_id, entreprise_id), KEY recues (entreprise_id, etat),
 CONSTRAINT {fk}_dr_devis FOREIGN KEY (devis_id) REFERENCES {devis}(id), CONSTRAINT {fk}_dr_ent FOREIGN KEY (entreprise_id) REFERENCES {entreprises}(id)) ENGINE=InnoDB",
"CREATE TABLE {appels} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, entreprise_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, titre VARCHAR(160) NOT NULL,
 secteur_id BIGINT UNSIGNED NULL, zone VARCHAR(120) NOT NULL DEFAULT '', texte TEXT NOT NULL, budget_min BIGINT UNSIGNED NULL, budget_max BIGINT UNSIGNED NULL, limite_le DATETIME NOT NULL,
 visibilite ENUM('membres','verifiees') NOT NULL DEFAULT 'membres', fichier_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 etat ENUM('brouillon','publie','clos','attribue','annule') NOT NULL DEFAULT 'brouillon', masque TINYINT NOT NULL DEFAULT 0, version INT UNSIGNED NOT NULL DEFAULT 1,
 cree_le DATETIME NOT NULL, publie_le DATETIME NULL,
 KEY liste (etat, masque, limite_le), KEY ent (entreprise_id, id), CONSTRAINT {fk}_ap_ent FOREIGN KEY (entreprise_id) REFERENCES {entreprises}(id)) ENGINE=InnoDB",
"CREATE TABLE {offres} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, appel_id BIGINT UNSIGNED NOT NULL, entreprise_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
 proposition TEXT NOT NULL, montant BIGINT UNSIGNED NULL, fichier_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 etat ENUM('brouillon','envoyee','preselection','retenue','non_retenue','retiree') NOT NULL DEFAULT 'brouillon', cree_le DATETIME NOT NULL, modifie_le DATETIME NOT NULL,
 UNIQUE KEY couple (appel_id, entreprise_id), KEY ent (entreprise_id), CONSTRAINT {fk}_of_ap FOREIGN KEY (appel_id) REFERENCES {appels}(id), CONSTRAINT {fk}_of_ent FOREIGN KEY (entreprise_id) REFERENCES {entreprises}(id)) ENGINE=InnoDB",
"CREATE TABLE {signalements} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL DEFAULT 0, email VARCHAR(190) NOT NULL DEFAULT '',
 objet VARCHAR(20) NOT NULL, objet_id BIGINT UNSIGNED NOT NULL, auteur_id BIGINT UNSIGNED NOT NULL DEFAULT 0, motif VARCHAR(30) NOT NULL, description VARCHAR(2000) NOT NULL DEFAULT '', fichier_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 etat ENUM('nouveau','en_cours','traite') NOT NULL DEFAULT 'nouveau', agent_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 decision ENUM('','rejet','masquage','avertissement','suspension') NOT NULL DEFAULT '', decision_motif VARCHAR(500) NOT NULL DEFAULT '', decide_par BIGINT UNSIGNED NOT NULL DEFAULT 0, decide_le DATETIME NULL,
 version INT UNSIGNED NOT NULL DEFAULT 1, cree_le DATETIME NOT NULL, KEY file_attente (etat, cree_le), KEY o (objet, objet_id), KEY auteur (auteur_id)) ENGINE=InnoDB",
"CREATE TABLE {recours} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, signalement_id BIGINT UNSIGNED NOT NULL UNIQUE, user_id BIGINT UNSIGNED NOT NULL, texte VARCHAR(2000) NOT NULL,
 etat ENUM('depose','accepte','rejete') NOT NULL DEFAULT 'depose', motif VARCHAR(500) NOT NULL DEFAULT '', decide_par BIGINT UNSIGNED NOT NULL DEFAULT 0, decide_le DATETIME NULL, cree_le DATETIME NOT NULL,
 KEY e (etat, id), CONSTRAINT {fk}_rec_sig FOREIGN KEY (signalement_id) REFERENCES {signalements}(id)) ENGINE=InnoDB",
], 'descente' => ['recours','signalements','offres','appels','devis_reponses','devis','revisions','reponses','sujets','categories','messages','conversations','blocages','suivis','relations','publications']];
