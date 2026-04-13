/*
  JAVASCRIPT — LE COMPORTEMENT
  =============================
  JS s'exécute dans le NAVIGATEUR de l'utilisateur.
  Il peut modifier la page sans la recharger et
  communiquer avec le serveur via fetch().

  Ce fichier fait trois choses :
    1. Charger les notes au démarrage (GET vers api.php)
    2. Intercepter la soumission du formulaire (POST via fetch)
    3. Gérer la suppression d'une note (POST via fetch)

  Concepts clés illustrés ici :
    - fetch() et les Promises
    - async / await (syntaxe plus lisible que .then())
    - Manipulation du DOM (créer, insérer, supprimer des éléments)
    - Gestion des erreurs (try/catch)
*/


/* ============================================================
   SÉLECTION DES ÉLÉMENTS DU DOM
   
   On récupère les éléments HTML dont on a besoin.
   On le fait UNE FOIS ici, plutôt que de les chercher
   à chaque fois dans les fonctions.
============================================================ */
const formulaire   = document.getElementById('form-note');
const listeNotes   = document.getElementById('liste-notes');
const zoneMessage  = document.getElementById('message');


/* ============================================================
   UTILITAIRE : Afficher un message de feedback
   
   On utilise les classes CSS 'succes' ou 'erreur' définies
   dans style.css pour changer l'apparence du message.
============================================================ */
function afficherMessage(texte, type = 'succes') {
  zoneMessage.textContent = texte;
  zoneMessage.className   = `message ${type}`; // ex: "message succes"
  zoneMessage.style.display = 'block';

  // Le message disparaît automatiquement après 3 secondes
  setTimeout(() => {
    zoneMessage.style.display = 'none';
  }, 3000);
}


/* ============================================================
   UTILITAIRE : Formater une date
   
   La BDD retourne "2024-01-15 10:30:00"
   On la transforme en "15 janvier 2024 à 10:30"
============================================================ */
function formaterDate(dateStr) {
  const date = new Date(dateStr.replace(' ', 'T')); // ISO 8601
  return date.toLocaleDateString('fr-FR', {
    day:    'numeric',
    month:  'long',
    year:   'numeric',
    hour:   '2-digit',
    minute: '2-digit'
  });
}


/* ============================================================
   CRÉER UNE CARTE HTML POUR UNE NOTE
   
   Cette fonction reçoit un objet note (venant du JSON PHP)
   et retourne un élément HTML prêt à être inséré dans la page.
   
   On crée les éléments avec createElement() plutôt que innerHTML
   pour éviter les injections XSS : si le titre contient du HTML,
   textContent l'affiche comme du texte, pas comme du code.
============================================================ */
function creerCarteNote(note) {
  // Création de l'élément principal
  const carte = document.createElement('div');
  carte.classList.add('note-carte');
  carte.dataset.id = note.id; // on stocke l'id pour la suppression

  // Titre
  const titre = document.createElement('h3');
  titre.textContent = note.titre; // textContent = sécurisé (pas d'XSS)

  // Contenu
  const contenu = document.createElement('p');
  contenu.textContent = note.contenu;

  // Date
  const date = document.createElement('p');
  date.classList.add('note-date');
  date.textContent = '📅 ' + formaterDate(note.cree_le);

  // Bouton supprimer
  const btnSupprimer = document.createElement('button');
  btnSupprimer.classList.add('btn-supprimer');
  btnSupprimer.textContent = '🗑️';
  btnSupprimer.title = 'Supprimer cette note';

  /*
    On attache un écouteur d'événement au bouton.
    Quand on clique, on appelle supprimerNote() avec l'id de la note.
    
    On passe "carte" en paramètre pour pouvoir la retirer du DOM
    sans avoir à la rechercher.
  */
  btnSupprimer.addEventListener('click', () => supprimerNote(note.id, carte));

  // On assemble la carte
  carte.appendChild(btnSupprimer);
  carte.appendChild(titre);
  carte.appendChild(contenu);
  carte.appendChild(date);

  return carte;
}


/* ============================================================
   CHARGER TOUTES LES NOTES (GET)
   
   async/await : façon moderne d'écrire du code asynchrone.
   Sans async/await, on utiliserait .then().then().catch()
   (les "Promises chaînées"), moins lisible.
   
   fetch() fait une requête HTTP et retourne une Promise.
   "await" attend que la Promise soit résolue avant de continuer.
============================================================ */
async function chargerNotes() {
  try {
    /*
      fetch('api.php') → GET api.php (méthode par défaut)
      La réponse arrive comme un objet Response, pas directement du JSON.
      .json() lit le corps et le parse → on obtient un tableau JS.
    */
    const reponse = await fetch('api.php');
    const notes   = await reponse.json();

    // On vide la zone avant d'insérer (supprime "Chargement...")
    listeNotes.innerHTML = '';

    if (notes.length === 0) {
      listeNotes.innerHTML = '<p class="chargement">Aucune note pour l\'instant. Créez-en une !</p>';
      return;
    }

    /*
      Pour chaque note reçue du serveur, on crée une carte
      et on l'ajoute dans #liste-notes.
    */
    notes.forEach(note => {
      const carte = creerCarteNote(note);
      listeNotes.appendChild(carte);
    });

  } catch (erreur) {
    /*
      catch attrape :
        - Les erreurs réseau (pas de connexion)
        - Les erreurs JSON (réponse mal formée)
    */
    listeNotes.innerHTML = '<p class="chargement">❌ Impossible de charger les notes.</p>';
    console.error('Erreur chargerNotes :', erreur);
  }
}


/* ============================================================
   SOUMETTRE LE FORMULAIRE (POST via fetch)
   
   On "intercepte" la soumission du formulaire avant qu'elle
   ne recharge la page, et on envoie les données nous-mêmes
   avec fetch().
============================================================ */
formulaire.addEventListener('submit', async function(evenement) {

  /*
    preventDefault() empêche le comportement par défaut du navigateur
    (recharger la page avec action="api.php").
    On prend le contrôle de l'envoi.
  */
  evenement.preventDefault();

  const bouton = formulaire.querySelector('button[type="submit"]');

  // Désactiver le bouton pendant l'envoi → évite le double-clic
  bouton.disabled    = true;
  bouton.textContent = 'Envoi en cours...';

  try {
    /*
      FormData récupère automatiquement toutes les valeurs
      du formulaire (y compris le champ hidden "action").
      Pratique : pas besoin de les lister une par une.
    */
    const donnees = new FormData(formulaire);

    const reponse = await fetch('api.php', {
      method: 'POST',
      body:   donnees,
      /*
        Pas besoin de Content-Type ici :
        FormData le définit tout seul avec le bon "boundary"
        pour l'encodage multipart.
      */
    });

    const resultat = await reponse.json();

    if (resultat.succes) {
      /* 
        Succès ! On :
          1. Affiche un message vert
          2. Remet le formulaire à zéro
          3. INSÈRE la nouvelle carte EN HAUT de la liste
             (sans recharger toutes les notes depuis la BDD)
      */
      afficherMessage('Note ajoutée avec succès ! ✅');
      formulaire.reset();

      const nouvelleCarte = creerCarteNote(resultat.note);

      /*
        insertBefore(nouvelleCarte, listeNotes.firstChild)
        → insère avant le premier enfant (= en haut de la liste)
        
        Si la liste est vide, firstChild = null → appendChild
      */
      if (listeNotes.firstChild && listeNotes.firstChild.tagName !== 'P') {
        listeNotes.insertBefore(nouvelleCarte, listeNotes.firstChild);
      } else {
        listeNotes.innerHTML = ''; // supprime le message "Aucune note"
        listeNotes.appendChild(nouvelleCarte);
      }

    } else {
      afficherMessage(resultat.erreur || 'Erreur inconnue.', 'erreur');
    }

  } catch (erreur) {
    afficherMessage('Erreur réseau, réessayez.', 'erreur');
    console.error('Erreur submit :', erreur);

  } finally {
    /*
      "finally" s'exécute TOUJOURS, qu'il y ait eu une erreur ou non.
      On réactive le bouton dans tous les cas.
    */
    bouton.disabled    = false;
    bouton.textContent = 'Ajouter la note';
  }
});


/* ============================================================
   SUPPRIMER UNE NOTE (POST via fetch)
   
   Appelée quand on clique sur 🗑️ dans une carte.
============================================================ */
async function supprimerNote(id, carteElement) {

  // Confirmation avant suppression
  if (!confirm('Supprimer cette note ?')) return;

  try {
    /*
      Pour envoyer juste quelques champs, on peut construire
      un FormData manuellement plutôt que de lier un formulaire.
    */
    const donnees = new FormData();
    donnees.append('action', 'supprimer');
    donnees.append('id', id);

    const reponse = await fetch('api.php', {
      method: 'POST',
      body:   donnees,
    });

    const resultat = await reponse.json();

    if (resultat.succes) {
      /*
        On retire la carte du DOM directement, sans recharger la liste.
        carteElement.remove() → supprime l'élément HTML de la page.
      */
      carteElement.remove();
      afficherMessage('Note supprimée. 🗑️');

      // Si plus aucune note, afficher le message vide
      if (listeNotes.children.length === 0) {
        listeNotes.innerHTML = '<p class="chargement">Aucune note pour l\'instant. Créez-en une !</p>';
      }

    } else {
      afficherMessage(resultat.erreur || 'Erreur lors de la suppression.', 'erreur');
    }

  } catch (erreur) {
    afficherMessage('Erreur réseau.', 'erreur');
    console.error('Erreur supprimerNote :', erreur);
  }
}


/* ============================================================
   INITIALISATION
   
   On charge les notes dès que le script est exécuté.
   Le script étant en bas du <body>, le DOM est déjà prêt.
============================================================ */
chargerNotes();
