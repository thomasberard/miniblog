# TP — Application Todo List

**Module** : Développement Web — HTML / CSS / JavaScript / PHP  
**Niveau** : B1  
**Durée estimée** : 12h  
**Rendu** : Dépôt GitHub + démo fonctionnelle  

---

## Contexte

Vous allez développer une application de gestion de tâches complète, de la base de données à l'interface utilisateur.

L'application doit permettre à plusieurs utilisateurs de gérer leurs tâches de façon indépendante : chaque utilisateur ne voit que ses propres tâches après s'être connecté.

---

## Stack technique imposée

| Couche | Techno |
|---|---|
| Structure | HTML5 |
| Apparence | CSS3 (pas de framework) |
| Comportement client | JavaScript vanilla (pas de jQuery) |
| Serveur | PHP 8+ |
| Base de données | MySQL |
| Versioning | Git + GitHub |

---

## Fonctionnalités attendues

### Authentification
- Inscription avec email + mot de passe
- Connexion / déconnexion
- Les mots de passe sont **hashés** en base (fonction `password_hash()`)
- Un utilisateur non connecté est redirigé vers la page de connexion
- Chaque utilisateur ne voit que ses propres tâches

### Gestion des tâches
- Créer une tâche avec : titre, description (optionnelle), date d'échéance, priorité (basse / normale / haute)
- Marquer une tâche comme terminée / non terminée
- Modifier une tâche existante
- Supprimer une tâche
- Les actions (ajout, modification, suppression, changement d'état) se font **sans rechargement de page** (fetch + JSON)

### Filtres et affichage
- Filtrer par statut : toutes / en cours / terminées
- Filtrer par priorité : toutes / basse / normale / haute
- Trier par : date de création, date d'échéance, priorité
- Mettre en évidence visuellement les tâches dont la date d'échéance est dépassée
- **Pagination** : afficher les tâches par page avec le choix du nombre de résultats (10 / 25 / 50 / 100 / toutes) — la pagination est gérée côté serveur (PHP + SQL avec `LIMIT` et `OFFSET`), pas en chargeant toutes les tâches côté JS

---

## Structure de la base de données

Vous devez concevoir et créer vous-mêmes les tables. Les entités minimum sont :

- **users** : stocke les comptes utilisateurs
- **tasks** : stocke les tâches, liées à un utilisateur

Le schéma (colonnes, types, clés étrangères) fait partie du travail à réaliser.

---

## Architecture des fichiers

Vous êtes libres d'organiser votre projet comme vous le souhaitez, mais le dépôt doit contenir a minima :

```
todo/
├── index.php         ← point d'entrée (ou index.html)
├── config.php        ← paramètres de connexion BDD
├── api.php           ← endpoints PHP (ou plusieurs fichiers)
├── style.css
├── app.js
└── README.md         ← instructions pour lancer le projet
```

---

## Contraintes techniques

1. **Pas de jQuery** — utiliser `fetch()`, `querySelector()`, etc.
2. **Framework CSS autorisé** (Bootstrap, Tailwind…) mais non obligatoire — le CSS custom est bienvenu
3. **Requêtes préparées PDO obligatoires** — aucune concaténation de variables dans les requêtes SQL
4. **Séparation des responsabilités** — PHP ne génère pas de HTML dans `api.php`, il retourne du JSON
5. **`config.php` ne doit pas être commité** — ajoutez-le dans `.gitignore` et fournissez un `config.example.php` à la place

---

## Critères d'évaluation

### Base de données et PHP `/30`
| Critère | Points |
|---|---|
| Schéma SQL cohérent (types, clés étrangères, contraintes) | 6 |
| Authentification fonctionnelle avec mots de passe hashés | 8 |
| API PHP complète (CRUD tâches) avec requêtes préparées | 10 |
| Gestion des erreurs et codes HTTP corrects (200, 201, 400, 401, 500) | 6 |

### JavaScript `/20`
| Critère | Points |
|---|---|
| Chargement et affichage des tâches sans rechargement | 5 |
| Ajout / modification / suppression via fetch() | 8 |
| Filtres et tri fonctionnels côté client | 5 |
| Gestion des états de chargement et des erreurs réseau | 2 |

### HTML / CSS `/15`
| Critère | Points |
|---|---|
| Structure HTML sémantique | 4 |
| Interface utilisable et lisible | 5 |
| Mise en évidence des tâches en retard | 3 |
| Responsive (utilisable sur mobile) | 3 |

### Qualité du projet `/10`
| Critère | Points |
|---|---|
| README clair (installation, lancement, identifiants de test) | 3 |
| Historique Git propre (commits réguliers, messages explicites) | 4 |
| `config.php` absent du dépôt, `config.example.php` présent | 3 |

**Total : /75**


---

## Rendu

**Délai** : à définir par le formateur.

Le dépôt GitHub doit être accessible et contenir :

1. Le code source complet
2. Un fichier `database.sql` avec le script de création des tables et quelques données de test
3. Un `README.md` avec les instructions complètes pour faire tourner le projet en local
4. Au moins un compte de test utilisable mentionné dans le README (email + mot de passe en clair pour les tests)

---

## Points de vigilance

Ces erreurs courantes seront pénalisées :

- Mots de passe stockés en clair en base
- Variables `$_POST` / `$_GET` concaténées directement dans une requête SQL
- `config.php` avec de vraies credentials présent dans le dépôt
- Un seul commit "projet fini" sans historique
- JavaScript qui recharge la page entière pour chaque action
