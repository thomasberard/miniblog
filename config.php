<?php
/*
  CONFIG.PHP — Paramètres de connexion MySQL
  ===========================================
  On centralise la config ici pour ne pas la répéter
  dans chaque fichier PHP.

  /!\ En production, ce fichier ne doit JAMAIS être
  accessible publiquement. On le place idéalement
  EN DEHORS du dossier public (htdocs/).

  Pour ce cours : adapte les valeurs ci-dessous à
  ton environnement (XAMPP, Laragon, WAMP...).
*/

// Hôte de la base de données
// "localhost" dans la quasi-totalité des cas en local
define('DB_HOST', 'localhost');

// Nom de la base de données
// À créer manuellement : CREATE DATABASE miniblog CHARACTER SET utf8mb4;;
define('DB_NAME', 'miniblog');

// Utilisateur MySQL
// XAMPP/WAMP par défaut : 'root'
define('DB_USER', 'root');

// Mot de passe MySQL
// XAMPP/WAMP par défaut : '' (vide)
define('DB_PASS', '');

// Port MySQL (3306 par défaut, rarement à changer)
define('DB_PORT', '3306');
