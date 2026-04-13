# 📝 Mini Blog — Guide étudiant

## Structure du projet

```
miniblog/
├── index.html   ← Structure de la page (HTML)
├── style.css    ← Apparence (CSS)
├── api.php      ← Serveur + base de données (PHP)
├── app.js       ← Comportement côté client (JavaScript)
└── notes.db     ← Créé automatiquement par PHP au premier lancement
```

---

## Qui fait quoi ?

| Fichier | Techno | Rôle | S'exécute où ? |
|---------|--------|------|----------------|
| `index.html` | HTML | Structure la page | Navigateur |
| `style.css` | CSS | Donne l'apparence | Navigateur |
| `api.php` | PHP | Lit/écrit en BDD, répond en JSON | **Serveur** |
| `app.js` | JS | Anime la page, appelle l'API | Navigateur |

---

## Comment lancer le projet

### XAMPP / WAMP / Laragon
Copier le dossier dans `htdocs/` et ouvrir `http://localhost/miniblog/`

---

## Le cycle complet d'une requête

```
[Navigateur]           [Serveur PHP]          [Base SQLite]
     |                      |                       |
     |--- fetch('api.php') →|                       |
     |                      |--- SELECT * FROM ---> |
     |                      |<-- [{id:1, ...}] ---- |
     |<-- JSON [{...}] -----|                       |
     |                      |                       |
     | JS crée les cartes   |                       |
     | et les insère dans   |                       |
     | le DOM               |                       |
```

---

## Erreurs fréquentes

| Erreur | Cause probable |
|--------|----------------|
| Page blanche | Erreur PHP — activer `display_errors` ou regarder les logs |
| `fetch` échoue (CORS) | On ouvre le HTML sans serveur, pas via `localhost` |
| `notes.db` non créé | PHP n'a pas les droits d'écriture dans le dossier |
| JSON invalide | PHP a affiché un warning avant le json_encode() |
