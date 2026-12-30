<?php
// Avis : une seule adresse qui existe. Invitations : date de la réponse, pour le délai avant une nouvelle demande.
return ['montee' => [
"ALTER TABLE {relations} ADD COLUMN repondu_le DATETIME NULL",
// Date de réponse inconnue pour les anciens refus : le délai part d'aujourd'hui, dans le sens qui protège la personne sollicitée.
"UPDATE {relations} SET repondu_le=UTC_TIMESTAMP() WHERE etat='refusee'",
"UPDATE {notifications} SET lien='/mon-dossier/' WHERE lien='/pages/profil.html'",
"UPDATE {notifications} SET lien='/notifications/' WHERE lien LIKE '/pages/%'",
], 'descente' => [], 'annulation' => ["ALTER TABLE {relations} DROP COLUMN repondu_le"]];
