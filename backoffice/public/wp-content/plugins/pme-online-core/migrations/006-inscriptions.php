<?php
// Inscription : une adresse en attente n'a ni compte ni mot de passe. Une seule ligne par adresse, donc un seul lien valable.
return ['montee' => [
"CREATE TABLE {inscriptions} (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, email VARCHAR(100) NOT NULL UNIQUE,
 empreinte CHAR(64) NOT NULL UNIQUE, expire_le DATETIME NOT NULL, cree_le DATETIME NOT NULL, KEY fin (expire_le)) ENGINE=InnoDB",
// Comptes créés par l'ancien parcours et jamais confirmés : leur mot de passe a pu être choisi par quelqu'un d'autre. Il est annulé, sans retour possible.
"UPDATE {users} u JOIN {membres} m ON m.user_id=u.ID SET u.user_pass='!', u.user_activation_key='' WHERE m.etat='a_confirmer'",
"DELETE FROM {jetons} WHERE genre='confirmation'",
], 'descente' => ['inscriptions']];
