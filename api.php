<?php
/*
  PHP — LE SERVEUR
  ================
  PHP s'exécute côté SERVEUR, pas dans le navigateur.
  L'utilisateur ne voit jamais ce code — il voit seulement
  ce que PHP décide d'envoyer en réponse.

  Ce fichier joue le rôle d'une mini-API :
    - Il reçoit des requêtes HTTP (GET ou POST)
    - Il parle à la base de données MySQL
    - Il répond toujours en JSON

  Endpoints disponibles :
    GET  api.php               → retourne toutes les notes
    POST api.php (action=ajouter)   → crée une note
    POST api.php (action=supprimer) → supprime une note
*/


/* ============================================================
   HEADER JSON
   
   On déclare qu'on va toujours répondre en JSON.
   Sans ça, le navigateur ne saurait pas comment interpréter
   la réponse.
   
   Access-Control-Allow-Origin permet à JS de faire des fetch()
   vers cette API (protection CORS).
============================================================ */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');


/* ============================================================
   CONNEXION À LA BASE DE DONNÉES (SQLite)
   
   SQLite = une BDD dans un simple fichier .db
   Pas besoin d'installer MySQL, parfait pour apprendre.
   
   PDO = PHP Data Objects, l'interface standard pour parler
   à une base de données en PHP.
   
   ATTR_ERRMODE → si une requête échoue, PHP lève une exception
   au lieu de planter silencieusement (beaucoup plus facile à debugger)
============================================================ */
/*
  On charge les paramètres de connexion depuis config.php.
  require_once = "inclure ce fichier une seule fois".
  Si config.php est absent, PHP s'arrête avec une erreur fatale.
*/
require_once 'config.php';

try {
    /*
      DSN = Data Source Name : chaîne qui décrit comment se connecter.
      Format MySQL : "mysql:host=...;dbname=...;port=...;charset=..."
      
      charset=utf8mb4 → support complet de l'UTF-8 (emojis inclus).
      Sans ça, certains caractères spéciaux peuvent être mal enregistrés.
      
      Comparaison avec SQLite :
        SQLite  → 'sqlite:notes.db'  (juste un fichier)
        MySQL   → DSN complet avec hôte, BDD, port, charset
      
      Le reste du code (requêtes, fetch, etc.) est IDENTIQUE.
      C'est tout l'intérêt de PDO : on change le driver, pas le code.
    */
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";port=" . DB_PORT . ";charset=utf8mb4";

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        /*
          Options PDO passées directement au constructeur :
          
          ERRMODE_EXCEPTION → toute erreur SQL lève une exception
          (au lieu de retourner false silencieusement)
          
          FETCH_ASSOC → fetchAll() retourne des tableaux associatifs
          par défaut : ['id' => 1, 'titre' => '...']
          au lieu de tableaux doubles : [0 => 1, 'id' => 1, ...]
          
          EMULATE_PREPARES false → utilise les vraies requêtes préparées
          MySQL (plus sécurisé, légèrement plus performant)
        */
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    /*
      On crée la table si elle n'existe pas encore.
      "IF NOT EXISTS" → pas d'erreur si on relance le script.

      Différences MySQL vs SQLite :
        - INT AUTO_INCREMENT  (SQLite : INTEGER AUTOINCREMENT)
        - VARCHAR(255)        (SQLite : TEXT pour tout)
        - TEXT pour le contenu long
        - CURRENT_TIMESTAMP   (identique)
        
      ENGINE=InnoDB → moteur transactionnel de MySQL,
      celui qu'on utilise toujours (supporte les clés étrangères,
      les transactions, etc.)
      
      DEFAULT CHARSET=utf8mb4 → cohérent avec le charset du DSN
    */
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notes (
            id      INT AUTO_INCREMENT PRIMARY KEY,
            titre   VARCHAR(255) NOT NULL,
            contenu TEXT NOT NULL,
            cree_le DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

} catch (PDOException $e) {
    /*
      Si la connexion échoue, on arrête tout et on répond
      avec un message d'erreur en JSON.
      http_response_code(500) = "Internal Server Error"
    */
    http_response_code(500);
    echo json_encode(['erreur' => 'Connexion BDD impossible : ' . $e->getMessage()]);
    exit;
}


/* ============================================================
   ROUTAGE
   
   On regarde quelle méthode HTTP a été utilisée pour savoir
   quoi faire :
     GET  → lire les données
     POST → créer ou supprimer
============================================================ */
$methode = $_SERVER['REQUEST_METHOD'];


/* ============================================================
   GET → Lire toutes les notes
============================================================ */
if ($methode === 'GET') {

    /*
      Requête préparée : on sépare le SQL du code PHP.
      Ici pas de paramètres, donc on peut utiliser query() directement.
      
      fetchAll(PDO::FETCH_ASSOC) → tableau associatif :
        ['id' => 1, 'titre' => '...', ...]
      au lieu d'un tableau indexé :
        [0 => 1, 'id' => 1, ...]
    */
    $stmt = $pdo->query("SELECT * FROM notes ORDER BY cree_le DESC");
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /*
      json_encode() transforme le tableau PHP en chaîne JSON.
      JavaScript pourra ensuite le relire avec JSON.parse()
      ou .json() sur une Response fetch.
      
      Exemple de réponse :
      [
        {"id":"1","titre":"Ma note","contenu":"...","cree_le":"2024-01-15 10:30:00"},
        ...
      ]
    */
    echo json_encode($notes);
    exit;
}


/* ============================================================
   POST → Créer ou supprimer une note
   
   On récupère "action" depuis $_POST pour savoir quoi faire.
   $_POST contient les données envoyées dans le corps de la requête.
============================================================ */
if ($methode === 'POST') {

    $action = $_POST['action'] ?? '';
    // ?? '' signifie : si 'action' n'existe pas, utiliser ''


    /* --------------------------------------------------------
       ACTION : ajouter une note
    -------------------------------------------------------- */
    if ($action === 'ajouter') {

        /*
          On récupère et nettoie les données reçues.
          trim() supprime les espaces en début/fin.
          htmlspecialchars() convertit < > & en entités HTML
          pour éviter les injections XSS.
        */
        $titre   = trim(htmlspecialchars($_POST['titre']   ?? ''));
        $contenu = trim(htmlspecialchars($_POST['contenu'] ?? ''));

        /* Validation côté serveur — TOUJOURS valider en PHP,
           même si HTML a "required". L'utilisateur peut
           contourner le HTML avec Postman ou curl. */
        if (empty($titre) || empty($contenu)) {
            http_response_code(400); // 400 = Bad Request
            echo json_encode(['erreur' => 'Titre et contenu sont obligatoires.']);
            exit;
        }

        /*
          Requête préparée avec paramètres nommés (:titre, :contenu).
          JAMAIS écrire : "INSERT INTO notes VALUES ('$titre')"
          → risque d'injection SQL si $titre contient des guillemets.
          
          Avec les paramètres préparés, PDO échappe automatiquement.
        */
        $stmt = $pdo->prepare("
            INSERT INTO notes (titre, contenu)
            VALUES (:titre, :contenu)
        ");
        $stmt->execute([
            ':titre'   => $titre,
            ':contenu' => $contenu,
        ]);

        /* lastInsertId() retourne l'id auto-généré par SQLite */
        $id = $pdo->lastInsertId();

        /* On répond avec la note créée et son id */
        http_response_code(201); // 201 = Created
        echo json_encode([
            'succes' => true,
            'note'   => [
                'id'      => $id,
                'titre'   => $titre,
                'contenu' => $contenu,
                'cree_le' => date('Y-m-d H:i:s'),
            ]
        ]);
        exit;
    }


    /* --------------------------------------------------------
       ACTION : supprimer une note
    -------------------------------------------------------- */
    if ($action === 'supprimer') {

        $id = intval($_POST['id'] ?? 0);
        // intval() force la conversion en entier → protection injection

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['erreur' => 'ID invalide.']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM notes WHERE id = :id");
        $stmt->execute([':id' => $id]);

        echo json_encode(['succes' => true]);
        exit;
    }

    /* Action inconnue */
    http_response_code(400);
    echo json_encode(['erreur' => "Action '$action' inconnue."]);
    exit;
}


/* ============================================================
   Méthode HTTP non supportée (PUT, DELETE, PATCH...)
============================================================ */
http_response_code(405); // 405 = Method Not Allowed
echo json_encode(['erreur' => "Méthode '$methode' non supportée."]);
