# Guide utilisateur

Light LMS distingue deux rôles :

- **le formateur**, compte unique qui administre tout ;
- **les apprenants**, créés et invités par le formateur.

Il n'existe pas d'inscription publique.

---

## Parcours du formateur

### 1. Créer le compte formateur

Sur le serveur, une seule fois :

```bash
php artisan lms:create-trainer
```

La commande demande prénom, nom, email et mot de passe (saisie masquée). Elle refuse de créer un second formateur. En production, le mot de passe doit faire au moins 12 caractères avec majuscules, minuscules, chiffres et symboles, et ne pas figurer dans une fuite connue.

Options non interactives : `--first-name`, `--last-name`, `--email`, `--password` (déconseillé : le mot de passe reste dans l'historique du shell).

### 2. Créer un référentiel de compétences

Menu **Référentiels**.

- **Nouveau référentiel** : nom et description, puis ajout des compétences une par une.
- **Importer un référentiel (JSON)** : crée le référentiel et toutes ses compétences en une fois. Voir le [format JSON](formats-import.md#référentiel-json) et l'exemple [`exemples/referentiel-dwwm.json`](exemples/referentiel-dwwm.json). L'import est « tout ou rien » : à la moindre erreur, rien n'est créé et chaque erreur indique la compétence concernée.

Chaque compétence a un **code** (unique dans le référentiel), un **intitulé**, une description facultative et un **type** :

| Type                | Valeurs possibles                       | Acquise quand…                                   |
| ------------------- | --------------------------------------- | ------------------------------------------------ |
| Acquis / non acquis | 0 (non acquis) ou 1 (acquis)            | la validation du formateur vaut 1                |
| Échelle de niveaux  | 2 à 10 niveaux (valeur 0-100 + libellé) | la validation atteint le **seuil d'acquisition** |

Le seuil d'acquisition vaut par défaut le niveau le plus élevé. Sur la fiche du référentiel, les niveaux qui valent « acquis » sont mis en évidence.

> **Compétence déjà évaluée** : son type et les valeurs de ses niveaux sont verrouillés et elle ne peut plus être supprimée. L'intitulé, la description, les libellés des niveaux et le seuil restent modifiables.
>
> Un référentiel affecté à une promotion ne peut pas être supprimé.

### 3. Créer une promotion

Menu **Promotions** → **Nouvelle promotion** : nom (unique), dates de début et de fin, référentiel (facultatif, modifiable plus tard).

- Une promotion n'est jamais supprimée : on l'**archive** (onglet « Archivées », bouton « Désarchiver »). Dans une promotion archivée, les évaluations sont en lecture seule et on ne peut plus ajouter d'apprenants.
- Le référentiel d'une promotion ne peut plus changer dès qu'une évaluation y a été saisie.

### 4. Inscrire et inviter les apprenants

Cliquez sur le nom d'une promotion pour ouvrir sa fiche.

- **Ajouter un apprenant** : prénom, nom, email.
- **Importer un fichier CSV** : colonnes `nom;prenom;email` (voir le [format CSV](formats-import.md#apprenants-csv)). Un rapport indique les apprenants créés, ceux déjà connus ajoutés à la promotion et les lignes en erreur.

Pour chaque **nouvel** apprenant, un email d'invitation part automatiquement. Il contient un lien personnel valable **7 jours** pour choisir son mot de passe. Un apprenant déjà existant (même email) est simplement ajouté à la promotion, sans nouvelle invitation : un apprenant peut appartenir à plusieurs promotions.

Sur la fiche promotion, chaque apprenant porte l’étiquette **Activé** ou **Invité le …**. Le bouton **Renvoyer l'invitation** génère un nouveau lien. **Retirer** enlève l'apprenant de la promotion sans supprimer son compte.

**Comptes apprenants.** Menu **Comptes apprenants** (sur mobile : lien sous le titre de la page Promotions) : tous les apprenants, toutes promotions confondues, avec une recherche par nom, email ou promotion. La fiche d'un apprenant permet de :

- **Corriger son email.** S'il n'a pas encore activé son compte, l'invitation est renvoyée à la nouvelle adresse.
- **Envoyer un lien de réinitialisation** du mot de passe : l'apprenant choisit lui-même son nouveau mot de passe. Pour un compte pas encore activé, c'est l'invitation qu'il faut renvoyer.
- **Définir un mot de passe provisoire**, à lui donner de vive voix s'il n'a pas accès à sa boîte mail. Le bouton **Générer** propose un mot de passe facile à lire (« Pomme-Tigre-4827! »). L'apprenant est déconnecté de ses autres appareils ; un compte invité est activé du même coup. Il pourra changer ce mot de passe dans son profil.

**Mode observateur.** Le bouton **Voir comme l’apprenant** (sur la fiche d’un apprenant dans une promotion, ou dans Comptes apprenants) ouvre son espace tel qu’il le voit : accueil, compétences, parcours, séquences. Un bandeau rappelle en permanence qui tu observes. C’est en **lecture seule** : autoévaluer, valider une séquence ou modifier le profil est refusé, et ses félicitations restent à découvrir. **Quitter** te ramène là où tu étais.

**Compte démo.** Sur la fiche d'une promotion, la carte **Compte démo** crée un faux apprenant pour montrer l'espace apprenant (à un visiteur, en réunion, à un financeur) :

- Choisis une adresse email **inventée** (par exemple `demo@formation.test`) et un mot de passe simple, de **4 caractères au moins** (par exemple `demo`). Aucun email n'est envoyé.
- L'email et le mot de passe restent affichés sur la carte, pour les donner facilement. **Modifier** les change.
- Le compte démo voit les parcours et séquences ouverts de la promotion, fait les quiz, valide les séquences et s'autoévalue, comme un apprenant.
- **À chaque déconnexion, tout est remis à zéro** : tentatives de quiz, séquences terminées, autoévaluations et félicitations. Si la personne ferme simplement l'onglet, la remise à zéro se fait à la connexion suivante. **Remettre à zéro** la fait tout de suite.
- Il n'apparaît ni dans la liste des apprenants, ni dans le suivi, ni dans les résultats des quiz, ni dans Comptes apprenants.
- Il ne peut changer ni son profil ni son mot de passe. Un bandeau lui rappelle que rien n'est gardé.
- Une seule connexion à la fois est conseillée : la déconnexion de l'un efface aussi ce que fait l'autre.

### 5. Valider les compétences

Deux points d'entrée, dans le menu de la promotion active :

- **Par compétence** : la liste des compétences (dans l'ordre du référentiel, avec « acquis / apprenants » et le nombre d'autoévaluations à examiner), puis, pour une compétence, **tous les apprenants** ;
- **Par apprenant** : la liste des apprenants (progression, à examiner), puis, pour un apprenant, **toutes ses compétences dans l'ordre**.

Les flèches ‹ › en haut à droite passent à la compétence ou à l'apprenant précédent / suivant.

Chaque ligne montre l'autoévaluation (« s'estime : … », point ambre si elle n'a pas encore été examinée) et un sélecteur de niveau : **un appui enregistre la validation** (pas de bouton, pas de confirmation ; une coche apparaît sur la ligne, en vert si le niveau atteint le seuil). L'icône 💬 ouvre un commentaire, enregistré en quittant le champ (il faut d'abord avoir choisi un niveau). Le libellé de chaque niveau s'affiche au survol et dans la légende en tête de la vue par compétence.

Chaque validation est conservée dans l'historique ; c'est **la plus récente** qui compte.

| Indicateur     | Signification                                                                      |
| -------------- | ---------------------------------------------------------------------------------- |
| **À examiner** | L'apprenant s'est autoévalué et vous n'avez pas validé depuis                      |
| **Écart**      | Autoévaluation et validation diffèrent                                             |
| **Acquise**    | Votre dernière validation atteint le seuil (ou vaut 1 pour une compétence binaire) |

### 6. Suivre les promotions

- **Promotion active** : le sélecteur en haut du menu (en-tête sur mobile) choisit la promotion sur laquelle tu travailles ; ce choix est mémorisé. Les promotions archivées sont regroupées en bas, en gris.
- **Accueil** : vue d’ensemble de la promotion active (apprenants, progression moyenne, autoévaluations à examiner, invitations en attente) et accès au suivi et aux apprenants.
- **Suivi de la promotion** (bouton « Suivi » sur la fiche promotion) :
    - tri des apprenants par nom ou par progression, filtre « À examiner seulement » ;
    - sur mobile, une carte par apprenant avec sa progression et une bande de couleurs (une par compétence) ;
    - sur grand écran, une **carte de chaleur apprenants × compétences** : vert = acquise, ambre plus ou moins soutenu = niveau validé plus ou moins proche du seuil, violet clair = autoévaluée seulement, pointillés = pas encore évaluée, point orange = à examiner ; la dernière ligne compte les apprenants ayant acquis chaque compétence.

La progression d'un apprenant est le pourcentage de compétences acquises ; celle de la promotion est la moyenne de ses apprenants.

### 7. Écrire des séquences pédagogiques

Menu **Séquences** (sur mobile : lien sous le titre de la page Promotions). Une séquence est un atelier écrit en Markdown : un titre, un résumé facultatif et le contenu.

- La **barre d'outils** met en forme la sélection : titre, gras, italique, **étapes numérotées**, liste à puces, lien, encadré (pour un « Cadre commun », par exemple).
- Les **emojis** (🎯 objectif, 🔥 difficulté…) se tapent directement dans le texte.
- L'**aperçu** montre le rendu final pendant l'écriture : à côté de l'éditeur sur grand écran, dans l'onglet « Aperçu » sur mobile.
- Les adresses web deviennent des liens, ouverts dans un nouvel onglet.
- Un **bloc de code** (texte entre deux lignes ```) s'affiche tel quel, avec un bouton **Copier** en haut à droite : les apprenants copient la commande ou le code d'un clic. Le bouton apparaît aussi dans l'aperçu.
- Les **icônes** s'insèrent avec le bouton 🙂 : d'abord les tiennes (menu **Icônes**, voir ci-dessous), puis les emojis courants (🎯 objectif, 🔥 difficulté, 💡 astuce, ⚠️ attention…).
- Les **images** (JPEG, PNG, WebP ou GIF, 5 Mo maximum) s'ajoutent avec le bouton image, par glisser-déposer ou en **collant une capture** (Ctrl+V) dans l'éditeur. Il faut avoir enregistré la séquence une première fois. Elles ne sont visibles que par les personnes connectées.
- Les **pièces jointes** (PDF, Word, Excel, PowerPoint, LibreOffice, texte, CSV, ZIP, MP3, MP4, scripts Python `.py` et carnets `.ipynb` ; 5 Mo maximum ; liste réglable, voir l'architecture) s'ajoutent avec le bouton trombone ou en glissant le fichier dans l'éditeur : un lien de téléchargement est inséré. Les apprenants les ouvrent depuis la séquence (les PDF et les pages HTML dans un nouvel onglet) ; comme les images, elles ne sont visibles que dans les séquences qui leur sont ouvertes.
- **Dupliquer** (sur la page de la séquence) crée une copie, images et pièces jointes comprises, à modifier pour en faire une variante (« Google Lens 2 »…).

**Pages HTML.** Si l'administrateur les autorise sur le serveur (`ATTACHMENTS_ACCEPTED="html,htm"`), une page HTML jointe s'ouvre directement dans le navigateur, isolée du reste du site par sécurité : ses scripts fonctionnent, mais elle ne peut ni garder de données dans le navigateur (`localStorage`), ni accéder au compte de l'apprenant. Préfère une page en **un seul fichier** (styles et scripts dedans) : les fichiers à côté d'elle ne sont pas servis.

**Importer un dossier.** En haut de la liste des séquences, **glisse un dossier** de cours depuis ton ordinateur (ou **Choisir un dossier**) :

- Chaque fichier **Markdown** (`.md`), sous-dossiers compris, devient une **nouvelle séquence**, dans l'ordre des noms de fichiers. Un import ne remplace jamais une séquence existante.
- Le **titre** est le premier titre `# …` du fichier (retiré du texte), sinon le nom du fichier.
- Les **images** (`![Légende](images/capture.png)`) et les **pièces jointes** (`[Fiche](pieces-jointes/fiche.pdf)`) des liens sont importées avec leur séquence ; les chemins sont relatifs au fichier `.md`. Un simple lien vers une image (`[Ma photo](photos/moi.jpg)`) ou une image cliquable est importé comme image : le lien ouvre l'image. Les autres fichiers du dossier (scripts, brouillons…) sont ignorés.
- Avant l'import, la liste des séquences à créer indique pour chacune le nombre d'images et de pièces jointes, et signale les fichiers introuvables, refusés ou de plus de 5 Mo. **Importer** crée les séquences une à une ; chacune s'ouvre d'un clic à la fin.

**Bibliothèque d'icônes.** Menu **Icônes** (sur mobile : lien sous le titre de la page Promotions). Importe un ou plusieurs fichiers **SVG** à la fois (512 Ko maximum chacun) : le nom du fichier devient le nom de l'icône. Quelle que soit la taille du dessin, l'icône s'affiche **à la taille du texte**, sur la ligne. Une icône d'une seule couleur prend la couleur du texte (elle reste lisible en mode sombre) ; décoche « Prendre la couleur du texte » pour garder ses couleurs d'origine. Chaque icône indique les séquences qui l'utilisent ; la supprimer la fait disparaître de ces séquences. Les scripts éventuellement contenus dans un SVG sont retirés à l'import.

**Quiz.** Bouton **Quiz** sur la page d'une séquence (un quiz par séquence) :

- Donne un **titre** et un **temps par question** (de 10 s à 5 min, ou sans limite).
- **Ajoute les questions à la main** : énoncé, réponses A et B (C et D facultatives, pour un vrai/faux par exemple), et touche la **lettre de la bonne réponse**. Les flèches réordonnent les questions ; une question peut avoir une **image**.
- Ou **colle un JSON** (`{"title": …, "questions": [{"question", "choice_a" … "choice_d", "correct": "a"…"d"}]}`) puis **Analyser** : la liste des questions reconnues et les erreurs s'affichent ; choisis **Ajouter à la suite** ou **Remplacer**.
- Les **émojis** (👍, ❤️, drapeaux…) s'affichent dans les questions et les réponses, sur un petit fond blanc qui les garde lisibles sur toutes les tuiles ; de même dans les quiz express. Leur dessin dépend de l'appareil. Les drapeaux de pays (🇫🇷, et ceux d'Angleterre, d'Écosse et du pays de Galles dans les quiz) sont fournis avec l'application, car Windows ne les a pas.
- Rien n'est enregistré avant **Enregistrer le quiz**, en bas de l'écran.
- Écris `[Quizz]` (ou `[Quiz]`) **seul sur une ligne** dans le texte de la séquence : le bouton **Lancer le quiz** apparaît à cet endroit. Sans ce code, il apparaît à la fin de la séquence.
- Sur la page de la séquence, **Tester le quiz** le lance sur place comme un apprenant, avec la correction à la fin ; rien n'est enregistré.

**Résultats des quiz.** Menu **Quiz** (promotion active), ou bouton **Quiz** sur la fiche d'une promotion : les quiz des séquences ouvertes, avec le nombre d'apprenants qui l'ont fait, le nombre de tentatives et la moyenne (dernière tentative de chacun). Le détail d'un quiz a deux onglets :

- **Par apprenant** : **toutes ses tentatives** dans l'ordre (ex. 3/8 → 5/8 → 7/8), en rouge sous 50 %, en ambre sous 80 %, en vert au-dessus. Touche un score pour voir la correction de cette tentative.
- **Par question** : combien d'apprenants ont trouvé la bonne réponse à leur dernière tentative, pour repérer les questions mal comprises.

### 8. Construire des parcours

Menu **Parcours** (sur mobile : lien sous le titre de la page Promotions). Un parcours est une suite ordonnée de séquences ; une même séquence peut servir dans plusieurs parcours.

- Crée le parcours (nom, description facultative), puis **ajoute ses séquences** depuis la liste en bas de page : chacune s'ajoute à la fin.
- **Réordonne** avec les flèches, ou par glisser-déposer sur grand écran. L'ordre est enregistré aussitôt.
- La croix **retire** une séquence du parcours sans la supprimer de la bibliothèque.
- Supprimer une séquence la retire de tous ses parcours : la page de modification les liste avant confirmation.

### 9. Ouvrir les séquences à une promotion

Menu **Séquences ouvertes** (promotion active), ou bouton **Parcours** sur la fiche d'une promotion.

- **Affecte** un ou plusieurs parcours à la promotion. Leurs séquences arrivent toutes **masquées** : les apprenants ne les voient pas.
- **Réordonne** les parcours de la promotion avec les flèches ↑ ↓ : les apprenants les voient dans cet ordre. Un parcours affecté arrive en dernier ; chaque promotion a son propre ordre.
- Rends chaque séquence **visible** (ou masque-la à nouveau) avec son bouton, au rythme des ateliers. La date de première ouverture est conservée.
- L'ouverture vaut pour la promotion : chaque promotion avance à son rythme, et une séquence présente dans deux parcours affectés est ouverte pour les deux.
- Une séquence ajoutée plus tard à un parcours affecté arrive masquée.
- Retirer un parcours de la promotion masque à nouveau ses séquences. Un parcours affecté ne peut pas être supprimé.
- Promotion archivée : les séquences ouvertes restent lisibles, plus rien ne s'ouvre.

**Séquences réalisées.** Menu **Séquences réalisées** (promotion active), ou bouton **Réalisées** sur la fiche d'une promotion. Les apprenants valident eux-mêmes chaque séquence qu'ils terminent ; cette page montre où en est la promotion, sur les séquences ouvertes :

- **Par séquence** : combien d'apprenants l'ont terminée ; touche la séquence pour voir qui l'a validée (avec la date) et qui pas encore.
- **Par apprenant** : combien de séquences chacun a terminées, et lesquelles.

Une séquence présente dans deux parcours ne compte qu'une fois. Une séquence masquée à nouveau disparaît du suivi, mais les validations sont conservées.

---

### 10. Quiz express

Menu **Quiz express** (Administration). Un quiz express se joue **en salle, tous ensemble** : tu projettes un QR code, les participants répondent sur leur téléphone **sans compte**, et tu fais défiler les questions.

**Préparer.** **Nouveau quiz express** ouvre l'éditeur, le même que pour le quiz d'une séquence : titre, questions à la main ou en collant un JSON, images, flèches pour réordonner, puis **Enregistrer le quiz**. Le **temps par question** est obligatoire (20 s par défaut) : plus un participant répond vite, plus il gagne de points. **Dupliquer** copie un quiz avec ses questions et ses images.

**Lancer.** **Lancer** ouvre l'écran à projeter (le bouton en haut à droite le passe en plein écran) :

- **Salle d'attente** : un grand QR code et le **code** de la session (ex. `K7P2QX`), à taper sur l'adresse affichée par ceux qui ne scannent pas. Les noms des participants arrivent à mesure ; la croix retire un nom inapproprié. **Démarrer** lance la première question pour tout le monde.
- **Questions** : la question, l'image, les tuiles, le compte à rebours et « Réponses : 12 / 18 ». Le QR code et le code restent sur le côté pour les retardataires. **Question suivante** passe à la suivante, même avant la fin du temps ; à la dernière, le bouton devient **Voir le classement**.
- **Points** : bonne réponse = 500 points + jusqu'à 500 selon la rapidité (1 000 pour une réponse immédiate) ; mauvaise réponse ou pas de réponse = 0. La bonne réponse n'est pas montrée pendant les questions.
- **Classement** : le podium puis la liste. **Correction** fait défiler les questions avec la bonne réponse et le nombre de réponses sur chaque tuile (**Précédente** / **Suivante**). **Terminer la session** la ferme : on ne peut plus la rejoindre.
- La flèche en haut à gauche ramène à la liste **sans arrêter** la session : **Lancer** y revient. Une session oubliée se ferme d'elle-même au bout de 12 heures.

**Résultats.** Sous chaque quiz, le lien **sessions · résultats** liste les sessions passées ; chacune garde son classement et sa correction, et peut être supprimée.

## Parcours de l'apprenant

### 1. Activer son compte

Ouvrir le lien reçu par email, choisir un mot de passe : le compte est activé et l'apprenant est connecté. Le lien ne sert qu'une fois ; s'il a expiré, demander au formateur de renvoyer l'invitation. Ensuite, connexion classique avec email et mot de passe (« Mot de passe oublié » disponible).

### 2. Accueil

Pour chaque promotion en cours : un **anneau de progression** (pourcentage de compétences acquises), trois chiffres clés (acquises, autoévaluées, en attente du formateur) et une seule action proposée, par exemple « 2 compétences t'attendent », qui ouvre directement les compétences à faire. Les promotions archivées sont listées plus bas.

**Célébration** : quand le formateur a validé une compétence au niveau requis, l'apprenant est félicité (confettis et liste des compétences nouvellement acquises) à sa prochaine visite. Chaque compétence n'est célébrée qu'une fois.

### 3. Mes compétences

Onglet **Compétences** (choix de la promotion s'il y en a plusieurs).

- Des **filtres** avec compteur : _Toutes_, _À faire_ (pas encore autoévaluée), _En attente_ (autoévaluation pas encore examinée par le formateur), _Acquises_.
- Chaque compétence affiche son statut et ses **pastilles de niveau** : toucher une pastille enregistre son autoévaluation. 🏁 marque le niveau à atteindre, la coche verte le niveau validé par le formateur. Le commentaire du formateur s'affiche dessous.
- On peut se repositionner à tout moment tant que la promotion n'est pas archivée.

Une compétence n'est **acquise** que lorsque le formateur l'a validée au niveau requis : l'autoévaluation sert à lui signaler où l'on pense en être.

### 4. Activité récente

Sur l'accueil, **Activité récente** liste les dernières validations du formateur (niveau, commentaire), de la plus récente à la plus ancienne.

### 5. Mes parcours

Onglet **Parcours** (choix de la promotion s'il y en a plusieurs).

- Chaque parcours de la promotion liste ses **séquences ouvertes**, dans l'ordre ; celles ouvertes depuis moins de 7 jours portent la mention **Nouveau**.
- Une séquence masquée par le formateur n'apparaît pas, même avec son adresse.
- Le bouton **Copier** d'un bloc de code copie son contenu, pour le coller dans un terminal ou un éditeur.
- La page d'une séquence se lit sur téléphone : toucher une image l'agrandit, les liens s'ouvrent dans un nouvel onglet, et les boutons **Précédente / Suivante** passent d'une séquence ouverte à l'autre.
- À la fin d'une séquence, le bouton **J'ai terminé** la valide : le formateur le voit, et la séquence porte une coche dans la liste (avec le compte « 2 / 5 terminées » par parcours). **Annuler** retire la validation en cas d'erreur. Dans une promotion archivée, on ne valide plus.

### 6. Quiz

Dans une séquence, **Lancer le quiz** démarre le quiz **à sa place dans la séquence** : le texte reste au-dessus et en dessous, tu peux remonter le relire pendant le quiz.

- Les questions arrivent **une par une**, avec la progression (« Question 3 / 8 ») et, si le formateur l'a réglé, un **chronomètre** : à zéro, la question compte sans réponse et la suivante s'affiche.
- Un appui sur une tuile A, B, C ou D choisit la réponse ; on ne revient pas en arrière.
- À la fin, le **score** s'affiche avec la **correction** : ta réponse, la bonne réponse, et « Temps écoulé » pour les questions sans réponse. La correction **reste affichée** dans la séquence.
- **Recommencer** autant de fois que tu veux, en quittant la séquence puis en y revenant : le bouton réapparaît. Un quiz quitté avant la fin n'est pas compté. Toutes tes tentatives restent consultables, avec leur correction. Près du bouton, la séquence rappelle ton dernier score.
- Dans une promotion archivée, les corrections restent lisibles, mais on ne recommence plus.

### 7. Quiz express (sans compte)

En salle, le formateur projette un QR code : **scanne-le** (ou va sur l'adresse affichée et tape le code), puis entre **ton nom**. Pas besoin de compte.

- « **Patiente, le quiz va commencer** » : la page passe toute seule à la première question. Garde-la ouverte ; si tu la recharges, tu retrouves ta place.
- Chaque question s'affiche sur ton téléphone avec ses réponses (en images : la traduction du navigateur ne les change pas). Touche ta réponse : elle est définitive.
- Plus tu réponds vite et juste, plus tu marques de points.
- À la fin : ton **rang** et tes **points**, puis ta **correction** question par question.
