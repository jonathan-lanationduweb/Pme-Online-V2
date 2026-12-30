<?php
// Une ligne par session : deux connexions simultanées ne s'effacent plus, et une session révoquée ne peut pas réapparaître.
return ['montee' => ["CREATE TABLE {sessions} (
 user_id BIGINT UNSIGNED NOT NULL, verificateur CHAR(64) NOT NULL, expire INT UNSIGNED NOT NULL, vu INT UNSIGNED NOT NULL, donnees JSON NOT NULL,
 PRIMARY KEY (user_id, verificateur), KEY expire (expire)) ENGINE=InnoDB"], 'descente' => ['sessions']];
