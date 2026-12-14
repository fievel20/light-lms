# Architecture

## Stack

| Couche        | Technologie                                                                                     |
| ------------- | ----------------------------------------------------------------------------------------------- |
| Backend       | Laravel 13, PHP 8.4+ ; authentification Fortify (connexion, mot de passe oublié, 2FA, passkeys) |
| Front         | Inertia 3 + Svelte 5 (runes) + TypeScript, Tailwind 4, composants shadcn-svelte                 |
| Routes typées | Laravel Wayfinder : `resources/js/actions` et `resources/js/routes`, générés (non versionnés)   |
| Base          | SQLite en local et en tests, MariaDB en production (VPS partagé avec d’autres sites)            |
| File          | Driver `database` : les emails d'invitation partent en file d'attente                           |
| Tests         | Pest 5 (tests de fonctionnalité sur base SQLite en mémoire)                                     |

L'application suit le starter kit Svelte officiel : les contrôleurs renvoient des pages Inertia (`Inertia::render('dossier/Page', [...props])`) qui correspondent à `resources/js/pages/dossier/Page.svelte`.

## Modèle de données

```mermaid
erDiagram
    users ||--o{ promotion_user : "inscrit"
    promotions ||--o{ promotion_user : "contient"
    frameworks ||--o{ promotions : "affecté à"
    frameworks ||--o{ competencies : "contient"
    competencies ||--o{ scale_levels : "niveaux"
    promotions ||--o{ assessments : ""
    users ||--o{ assessments : "apprenant / évaluateur"
    competencies ||--o{ assessments : ""

    users {
        string first_name
        string last_name
        string email
        string role "trainer | learner"
        string password "nullable tant que non activé"
        timestamp invited_at
        timestamp activated_at
        bigint demo_promotion_id "nullable, unique : compte démo de cette promotion"
        text demo_password "chiffré, relu par le formateur"
    }
    promotions {
        string name "unique"
        bigint framework_id "nullable"
        date starts_on
        date ends_on
        timestamp archived_at
    }
    frameworks {
        string name "unique"
        text description
    }
    competencies {
        bigint framework_id
        string code "unique par référentiel"
        string name
        string type "binary | scale"
        smallint validation_threshold "scale uniquement"
        int position
    }
    scale_levels {
        bigint competency_id
        smallint value "unique par compétence"
        string label
    }
    assessments {
        bigint promotion_id
        bigint learner_id
        bigint competency_id
        bigint assessor_id
        string source "self | trainer"
        smallint value
        text comment
        timestamp created_at
    }
    sequences {
        string title
        string summary "nullable"
        mediumtext content "Markdown"
    }
    learning_paths {
        string name "unique"
        text description
    }
    learning_path_sequence {
        bigint learning_path_id
        bigint sequence_id "unique par parcours"
        int position
    }
    learning_path_promotion {
        bigint learning_path_id
        bigint promotion_id "unique par parcours"
        int position "ordre propre à la promotion"
    }
    sequence_releases {
        bigint promotion_id
        bigint sequence_id "unique par promotion"
        timestamp released_at
        bigint released_by
    }
    sequence_completions {
        bigint promotion_id
        bigint sequence_id
        bigint user_id "unique par promotion et séquence"
        timestamp completed_at "première validation"
    }
    sequence_images {
        bigint sequence_id
        string path "disque privé local"
        string original_name
        string mime_type
        int size
    }
    sequence_attachments {
        bigint sequence_id
        string path "disque privé local"
        string original_name
        string mime_type "d'après l'extension"
        int size
    }
    quizzes {
        bigint sequence_id UK
        string title
        int seconds_per_question "null : sans limite"
    }
    quiz_questions {
        bigint quiz_id
        int position
        text question
        bigint sequence_image_id "image facultative"
        string choice_a
        string choice_b
        string choice_c "facultative"
        string choice_d "facultative"
        char correct "a à d"
    }
    quiz_attempts {
        bigint quiz_id
        bigint promotion_id
        bigint user_id
        int score
        int total
        json questions "copie des questions et réponses données"
        timestamp finished_at
    }
    express_quizzes {
        string title
        smallint seconds_per_question "10 à 300, 20 par défaut"
    }
    express_questions {
        bigint express_quiz_id
        int position
        text question
        bigint express_image_id "nullable"
        string choice_a "à choice_d (C et D facultatives)"
        char correct "a à d"
    }
    express_sessions {
        bigint express_quiz_id
        string code UK "6 caractères"
        string status "lobby, question, ranking, correction, closed"
        json questions "copie au lancement"
        smallint current_position
        timestamp question_started_at "millisecondes"
    }
    express_participants {
        bigint express_session_id
        string name "unique dans la session (sans casse)"
        string token_hash "jeton du cookie, haché"
        int score
    }
    express_answers {
        bigint express_participant_id
        smallint position
        char choice
        smallint points
        timestamp answered_at "millisecondes"
    }
    icons {
        string name UK
        string path "disque privé local, SVG nettoyé"
        bool monochrome "suit la couleur du texte"
        int size
    }
```

Points clés :

- **`users.name`** n'existe plus en base : c'est un attribut calculé (`Prénom Nom`), ajouté à la sérialisation pour les composants du kit.
- **`role`** n'est pas assignable en masse ; il se fixe explicitement (commande `lms:create-trainer`, factory).
- **`assessments`** est en ajout seul : chaque autoévaluation ou validation crée une ligne. L'état courant est la ligne la plus récente par (apprenant, compétence, source). Les évaluations sont rattachées à la promotion : un apprenant inscrit dans deux promotions a deux historiques distincts.
- **`sequences`** (phase 2) : ateliers en Markdown, pas encore reliés aux promotions ; les parcours viennent ensuite (voir le [brief de la phase 2](brief-phase-2.md)).
- **Quiz** : `[Quizz]` seul dans un paragraphe de premier niveau devient un repère (`MarkdownRenderer::QUIZ_MARKER`) ; les pages découpent le HTML dessus (`html_parts`) pour y placer le bouton. Les bonnes réponses ne sont envoyées qu'au formateur (test) ou dans la correction ; `GradeQuiz` corrige côté serveur et copie les questions dans la tentative.
- **`icons`** : bibliothèque commune à toutes les séquences, écrite `![nom](icon:{id})` dans le Markdown. À l'import, `App\Support\SvgIcon` nettoie le SVG (`enshrined/svg-sanitize` : scripts, événements, références distantes), remplace la taille fixe par une `viewBox` et repère les icônes d'une seule couleur. Le rendu (`IconRenderer`) produit une `<img class="icon">`, ou pour une icône monochrome un masque CSS rempli de `currentColor` ; la classe `.icon` (app.css) fixe la hauteur à 1,25 em.
- Clés étrangères : supprimer une compétence évaluée est bloqué en base (`restrictOnDelete`), tout comme supprimer un référentiel affecté à une promotion.

## Règles métier

| Règle                                              | Où                                                                                                                                                                              |
| -------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Valeurs admises d'une compétence                   | `Competency::acceptsValue()` / `allowedValues()`                                                                                                                                |
| Compétence acquise                                 | `Competency::isAcquiredWith()` — validation formateur seulement                                                                                                                 |
| Écart / à examiner                                 | `App\Support\CompetencyCell`                                                                                                                                                    |
| Inscription d'un apprenant                         | `App\Actions\Learners\EnrollLearner`                                                                                                                                            |
| Import CSV                                         | `App\Actions\Learners\ImportLearners`                                                                                                                                           |
| Création / modification d'une compétence           | `App\Actions\Frameworks\SaveCompetency`                                                                                                                                         |
| Import JSON                                        | `App\Actions\Frameworks\ImportFramework`                                                                                                                                        |
| Validation d'une compétence (formulaire et import) | `App\Validation\CompetencyRules`                                                                                                                                                |
| Enregistrement d'une évaluation                    | `App\Actions\Assessments\RecordAssessment`                                                                                                                                      |
| Progression                                        | `App\Queries\PromotionProgress`, `LearnerCompetencies`, `LatestAssessments`                                                                                                     |
| Compétences nouvellement acquises à fêter          | `App\Actions\Progress\PullCelebrations`                                                                                                                                         |
| Séquences lisibles par un apprenant                | `Sequence::isReadableBy()`, `App\Queries\LearnerLearningPaths`                                                                                                                  |
| Import d'un dossier de Markdown                    | `resources/js/lib/folder-import.ts` (lecture, liens), `SequenceImportController`                                                                                                |
| Rendu Markdown sûr (HTML échappé, liens externes)  | `App\Support\MarkdownRenderer`                                                                                                                                                  |
| Fil d'activité de l'apprenant                      | `App\Queries\LearnerActivity`                                                                                                                                                   |
| Compte démo : création, remise à zéro              | `App\Actions\Demo\SaveDemoAccount`, `ResetDemoAccount`                                                                                                                          |
| Quiz express : déroulé, arrivée, points            | `App\Actions\Express\ExpressGame`, `ExpressSession::pointsNow()`                                                                                                                |
| Quiz express : ce que lisent les écrans            | `App\Support\ExpressState` (projeté, téléphone)                                                                                                                                 |
| Texte des questions en images, émojis compris      | `App\Support\TextImage` (GD + FreeType, `config/express.php`)                                                                                                                   |
| Émojis des quiz en images                          | `App\Support\EmojiImages` (Twemoji, `resources/emoji/twemoji-72.zip`, extension PHP zip), servies par `emoji.show` (`/emoji/{code}.png`, public, en cache) ; `EmojiText.svelte` |

Détail des définitions :

- **Acquise** : binaire → dernière validation = 1 ; échelle → dernière validation ≥ `validation_threshold`.
- **À examiner** : une autoévaluation existe et elle est plus récente que la dernière validation (ou il n'y a pas de validation).
- **Écart** : autoévaluation et validation existent et diffèrent.
- **Compte démo** : un apprenant (`users.demo_promotion_id`) inscrit à sa promotion. `Promotion::learners()` l'exclut (listes, suivi, résultats, comptes) ; `Promotion::members()` l'inclut pour les droits de lecture. Le listener `ResetDemoAccountOnSession` efface ses tentatives, séquences terminées, évaluations et célébrations à chaque `Logout` et `Login`.
- **Import d'un dossier** : le navigateur lit le dossier et crée une séquence par `.md` (titre = premier `# …`), envoie un à un les fichiers de ses liens relatifs (images vers `sequences.images.store`, autres vers `sequences.attachments.store`, 5 Mo chacun : la limite d'envoi du VPS est de 8 Mo par requête), puis enregistre le texte avec les liens réécrits en `image:{id}` et `fichier:{id}`. Pièces jointes : extensions acceptées et refusées dans **`config/attachments.php`** (une extension refusée l'emporte), type annoncé d'après l'extension ; les extensions listées dans `inline` (PDF, texte, MP3, MP4) s'ouvrent dans le navigateur, le reste est téléchargé. Sur un serveur, sans toucher au fichier (il arrive avec chaque version) : `ATTACHMENTS_ACCEPTED="html,r"` et `ATTACHMENTS_REFUSED="zip"` dans `shared/.env`, puis `php artisan config:cache` dans `current/`. Une extension acceptée dans le `.env` passe même si elle est refusée par défaut (`html`…), sauf si `ATTACHMENTS_REFUSED` la refuse aussi. Les pages web (`.html`, `.htm` : `SequenceAttachment::PAGES`) s'ouvrent dans le navigateur, **isolées** par l'en-tête `Content-Security-Policy: sandbox allow-scripts…` sans `allow-same-origin` : leurs scripts tournent dans une origine à part, sans accès aux cookies, au `localStorage` ni au site avec la session du lecteur. Une page en un seul fichier fonctionne ; ses fichiers voisins (CSS, scripts, images à côté d'elle) ne sont pas servis. SVG et scripts (`NEVER_INLINE`) sont toujours téléchargés. Le navigateur reçoit la même liste (`attachmentExtensions`, partagé avec les pages du formateur) pour l'import et l'éditeur.
- **Quiz express** : une session garde une copie des questions ; bonne réponse = 500 + jusqu'à 500 de bonus selon le temps écoulé (une seconde de grâce : les téléphones interrogent le serveur chaque seconde) ; réponse refusée après le temps + la grâce ; une seule réponse par question ; arrivée possible jusqu'au classement ; session fermée d'office après 12 h. Les bonnes réponses n'atteignent les téléphones qu'au classement.
- **Progression** : compétences acquises / compétences du référentiel, arrondi à l'entier ; moyenne simple des apprenants pour une promotion.

Verrous :

- promotion archivée → plus d'inscription ni d'évaluation ;
- compétence évaluée → type et valeurs de niveaux figés, suppression interdite ;
- promotion évaluée → référentiel figé ;
- parcours affecté → suppression interdite ; promotion archivée → plus d'affectation ni d'ouverture ;
- référentiel affecté → suppression interdite.

## Sécurité et accès

| Mécanisme            | Rôle                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Inscription publique | Désactivée (`Features::registration()` commenté dans `config/fortify.php`)                                                                                                                                                                                                                                                                                                                                                                                                      |
| Middleware `trainer` | `EnsureUserIsTrainer` : 403 pour tout autre utilisateur                                                                                                                                                                                                                                                                                                                                                                                                                         |
| Middleware `learner` | `EnsureUserIsLearner` : 403 pour tout autre utilisateur                                                                                                                                                                                                                                                                                                                                                                                                                         |
| Liens d'invitation   | URL signée temporaire (7 jours), routes `guest` + `signed`, usage unique (refus si activé), limitée à 6 essais/min                                                                                                                                                                                                                                                                                                                                                              |
| Appartenance         | Les contrôleurs vérifient qu'un apprenant appartient à la promotion (404 sinon) et qu'une compétence appartient à son référentiel                                                                                                                                                                                                                                                                                                                                               |
| Compte démo          | `ProtectDemoAccount` (groupe `web`) : profil, mot de passe, double authentification et clés d'accès verrouillés ; mot de passe de 4 caractères minimum, sans règle de complexité                                                                                                                                                                                                                                                                                                |
| Quiz express         | Routes publiques `/q/{code}` : le participant est reconnu par un jeton aléatoire (cookie chiffré `express_{session}`, haché en base) ; arrivée limitée à 120/min par IP (une classe entière derrière une seule IP) ; textes des questions servis en PNG (`TextImage`) aux seuls participants, et pas avant que la question soit posée. Police : `EXPRESS_FONT`, sinon DejaVu Sans (`fonts-dejavu-core`) ou Arial ; sans GD ni police, le texte est envoyé avec `translate="no"` |
| Compte non activé    | Mot de passe `null` : connexion impossible                                                                                                                                                                                                                                                                                                                                                                                                                                      |
| Mode observateur     | `ObserveLearner` (groupe `web`) : la session reste celle du formateur, seul l'utilisateur de chaque requête GET devient l'apprenant observé ; toute autre méthode est refusée (sauf `observer.stop` et `logout`), les pages formateur renvoient à l'accueil, les célébrations ne sont pas consommées                                                                                                                                                                            |

## Routes métier

| Accès        | Routes                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| ------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Tous         | `GET /dashboard` (accueil formateur ou apprenant selon le rôle)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
| Formateur    | `promotions.*` (CRUD sans suppression, `archive`, `unarchive`, `progress` = `/promotions/{id}/suivi`)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| Formateur    | `current-promotion.update` (`PUT /promotion-active`) : promotion active mémorisée                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    |
| Formateur    | `promotions.competencies.index / show` (`/promotions/{id}/competences[/{competence}]`)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| Formateur    | `promotions.learners.index / show` (`/promotions/{id}/apprenants[/{apprenant}]`)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     |
| Formateur    | `promotions.demo-account.update / reset / destroy` (`/promotions/{id}/compte-demo[/remise-a-zero]`)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  |
| Formateur    | `promotions.learners.store / import / destroy`, `promotions.learners.assessments.store` (`quiet`)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    |
| Formateur    | `learners.invitation.resend`, `observer.start` (POST `/observateur/{apprenant}`), `learners.index / edit` (`/comptes-apprenants`), `learners.email.update`, `learners.password.reset-link` (6 par minute), `learners.password.update`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| Formateur    | `frameworks.*`, `frameworks.import`, `frameworks.competencies.*` (liaisons imbriquées)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| Formateur    | `sequences.*`, `sequences.preview` (aperçu JSON), `sequences.duplicate`, `sequences.images.store / show`, `sequences.attachments.store / show` (`/sequences/{id}/fichiers[/{fichier}]`), `sequences.import.store / update` (import d'un dossier, JSON), `sequences.quiz.edit / update / destroy` (`/sequences/{id}/quiz`, le quiz entier enregistré d'un bloc ; le test se fait dans `sequences.show`, sans enregistrement), `learning-paths.*`, `learning-paths.sequences.store / reorder / destroy`, `promotions.learning-paths.index / store / reorder / destroy` (`/promotions/{id}/parcours`), `promotions.sequences.release`, `promotions.sequence-completions.index` (`/promotions/{id}/sequences-realisees`), `promotions.quizzes.index / show / attempt` (`/promotions/{id}/quiz[/{séquence}[/tentatives/{id}]]`), `icons.index / store / update / destroy` |
| Formateur    | `express-quizzes.index / store / edit / update / destroy / duplicate` (`/quiz-express`), `express-quizzes.images.store / show`, `express-quizzes.sessions.index / store`, `express-sessions.show / state / next / correct / close / results / destroy / participants.destroy` (`/quiz-express/sessions/{id}[/etat\|suivante\|correction\|terminer\|resultats]`)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
| Public       | `express.play.find` (`/q`, code tapé), `express.play.show / join / state / answer / text / picture` (`/q/{code}[/etat\|reponse\|texte/{n}/{q\|a…d}\|image/{n}]`)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     |
| Apprenant    | `my-competencies.index` (`/mes-competences`), `my-competencies.store`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| Apprenant    | `my-learning-paths.index` (`/mes-parcours`), `my-learning-paths.show` (`/mes-parcours/{promotion}/{parcours}/{séquence}`), `my-learning-paths.complete` (PUT `…/terminee`), `my-learning-paths.quiz.store` (POST `…/quiz`, puis retour à la séquence avec `?tentative={id}` pour la correction)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
| Connecté     | `sequences.images.show` : formateur, ou apprenant à qui la séquence est ouverte (404 sinon) ; `icons.show` (SVG servi avec une CSP `default-src 'none'`)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| Invité signé | `invitation.show`, `invitation.accept` (`/invitation/{user}`)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        |

Liste complète : `php artisan route:list --except-vendor`.

## Organisation du code

```
app/
├── Actions/          # opérations métier (Learners, Frameworks, Assessments)
├── Console/Commands/ # lms:create-trainer
├── Enums/            # Role, CompetencyType, AssessmentSource, ExpressStatus
├── Http/
│   ├── Controllers/  # contrôleurs fins : validation → action → redirection / page
│   ├── Middleware/   # trainer, learner
│   └── Requests/     # FormRequest (promotion, référentiel, compétence, apprenant)
├── Models/           # User, Promotion, Framework, Competency, ScaleLevel, Assessment, Sequence, SequenceImage, LearningPath, SequenceRelease
├── Notifications/    # LearnerInvitation (email, en file d'attente)
├── Queries/          # lectures complexes (progression, dernières évaluations)
├── Support/          # CompetencyCell, MarkdownRenderer
└── Validation/       # CompetencyRules (partagé formulaire / import JSON)

resources/js/
├── pages/            # une page Svelte par écran (promotions/, frameworks/, learner/, trainer/…)
├── components/       # composants métier (promotions/, learners/, frameworks/, assessments/, progress/)
│   └── ui/           # composants shadcn-svelte du kit
├── lib/              # utilitaires (dates FR, libellés de compétences, classes de champs)
└── types/            # types TypeScript des props
```

Conventions :

- les messages d'erreur métier sont levés comme `ValidationException` pour s'afficher dans les formulaires Inertia ;
- les notifications de succès passent par `Inertia::flash('toast', …)` ;
- le front est mobile first : cartes sur mobile, grilles ou tableaux à partir de `md`/`lg`, zones tactiles de 44 px (`h-11`) ramenées à 36 px (`sm:h-9`) sur grand écran.
