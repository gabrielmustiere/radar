# Plan technique — Aimer ses propres liens, voir au survol ce que fera le cœur, et parcourir le fil sans changer de page, 50 cartes à la fois

> **But** : figer le comment technique de la feature — architecture, périmètre de code, ordre d'exécution.
> **Registre** : technique
> **Story** : `forge/story/029-f-fil-continu-auto-vote/`
> **Amont** : `pitch.md`

## Approche retenue

Le plan couvre trois changements indépendants.

**Auto-vote.** `LinkLiker::like()` ne refuse plus le posteur. `OwnLinkLikeException` et le `catch` de `LinkLikeController` deviennent orphelins et disparaissent. Dans `_like.html.twig`, le bouton n'est plus conditionné que par `admin_actions`, qui sert à exclure la carte doublon, et par un membre connecté. Le compteur, le tri et le top hebdo n'excluent nulle part le posteur. Ils comptent donc l'auto-vote sans modification.

**Survol du cœur.** Le bouton rend les deux icônes (`tabler:heart` et `tabler:heart-filled`) et en affiche une selon l'état et le survol, par `group-hover`. Un cœur vide survolé devient un cœur plein rose. Un cœur aimé survolé devient un contour rose estompé. Tailwind 4 n'applique `hover:` que sur les appareils qui ont un vrai survol : l'écran tactile garde l'affichage actuel sans code de plus.

**Chargement continu.** Le composant `LinkList` remplace sa LiveProp `page`, mappée dans l'URL, par un compteur de lots `lots`, hors URL, que la LiveAction `more()` incrémente. Le dépôt ne renvoie plus une page : il renvoie une fenêtre unique de `PER_PAGE × lots` cartes depuis le début, avec `PER_PAGE = 50`. Chaque rendu live recalcule donc toute la liste dans l'ordre total existant (`likeCount`, `postedAt`, `id`). Il n'y a ni doublon ni trou, même si un vote déplace une carte entre deux lots (règle 7). Le morphing de Live Component garde le DOM des cartes déjà affichées : positions masonry, images et cadres « J'aime » restent en place. Les nouvelles cartes sont des `itemTargets` que `masonry` place par lot.

Sous la grille, le composant rend soit une sentinelle, s'il reste des cartes, soit la mention « Vous avez tout vu ». La sentinelle porte un contrôleur Stimulus. Son `IntersectionObserver`, avec une marge d'environ 600 px, appelle `more()` par `getComponent()`. Un indicateur `data-loading` s'affiche pendant l'appel. `page` disparaît aussi de `FeedQuery` et des deux contrôleurs : une ancienne adresse `?page=N` est une clé inconnue, que `#[MapQueryString]` ignore, et le fil affiche les 50 premières cartes.

### Mécanismes mobilisés

- **`#[LiveAction]` + `#[LiveProp]` non mappée** (`lots`) : même composant, mêmes filtres et même `likedLinkIds` qu'au premier rendu, sans route en plus. La LiveProp n'est pas `writable` : seul `more()` la fait grandir. La remise à 1 passe par le hook `onUpdated` existant de `q`.
- **`OffsetPaginator` / `WindowPage` existants**, appelés avec `Window::fromPageNumberAndSize(1, $size)` : la sous-requête qui garde des cartes complètes, avec toutes leurs catégories, reste valable. `hasNextPage` dit s'il reste des cartes.
- **Contrôleur Stimulus + `getComponent()`** de `@symfony/ux-live-component` : déjà le modèle de `search_filter_controller.js:7` sur ce même composant.
- **`data-loading`** de Live Component : indicateur affiché pendant l'action `more()`. L'estompage de la racine du composant est limité à la recherche (`model(q)`), pour que les cartes déjà lues restent nettes pendant le chargement d'un lot.
- **Morphing de Live Component** avec une clé stable par carte (`id` sur l'enveloppe `data-masonry-target="item"`) : une carte est reconnue par son lien, pas par sa position, quand le tri « Plus appréciés » réordonne.
- **`masonry_controller.js` inchangé** : `itemTargetConnected` suivi d'un seul `assignColumns` par lot (microtâche) gère déjà l'arrivée des cartes.
- **Variantes `group-hover` de Tailwind 4**, limitées aux appareils qui ont un vrai survol : rendu au survol sans JavaScript.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| Ajout par Turbo Stream (route dédiée qui ne renvoie que le lot suivant) | Route et rendu de plus. Doublons possibles en tri « Plus appréciés ». Les cartes ajoutées disparaîtraient au rendu live suivant du composant. À reprendre si le rendu complet devient lent (voir risques). |
| `data-poll` du composant | Charge à intervalle régulier, pas à l'approche du bas de la liste (règle 6 du pitch). |
| Garder `page` dans l'URL en mode « fenêtre jusqu'à la page N » | Le pitch décide que l'adresse ne porte plus de page et que le retour repart du début (règles 11 et 12). |
| Survol par la couleur seule, sans changer d'icône | Moins explicite. Le pitch demande que le cœur annonce l'état qu'il va prendre. |

## Modèle de données

Aucun impact modèle.

## Périmètre

### Fichiers à créer

| Fichier | Rôle |
|---|---|
| `assets/controllers/infinite_scroll_controller.js` | Observe la sentinelle sous la grille et appelle la LiveAction `more()` de `LinkList` quand elle approche de l'écran, sauf pendant un chargement. |
| `tests/Twig/Components/LinkListTest.php` | Composant : `more()` ajoute 50 cartes dans l'ordre sans doublon, y compris en tri « Plus appréciés ». Mention de fin et absence de sentinelle sur le dernier lot. Changer `q` repart du premier lot. |
| `tests/E2E/InfiniteScrollTest.php` | Défiler jusqu'en bas charge le lot suivant. La grille masonry reste en ordre de lecture. Une carte du deuxième lot se vote. |

### Fichiers à modifier

| Fichier | Modification |
|---|---|
| `src/Service/LinkLiker.php` | Retirer le refus du posteur dans `like()` et mettre à jour le docblock (le vote n'est plus « refusé au posteur »). |
| `src/Exception/OwnLinkLikeException.php` | Supprimé : plus aucun appelant. |
| `src/Controller/LinkLikeController.php` | Retirer le `try/catch` sur `OwnLinkLikeException` et l'import. |
| `templates/link/_like.html.twig` | `can_like` sans condition sur le posteur. Bouton en `group` avec les deux icônes alternées au survol (vide → plein rose, plein → contour rose estompé). Commentaire d'en-tête mis à jour. |
| `src/Repository/LinkRepository.php` | `PER_PAGE` passe à 50. `findFiltered(LinkFilter $filter, int $size = self::PER_PAGE)` renvoie la fenêtre des `$size` premières cartes. `paginate()` prend une taille au lieu d'un numéro de page. |
| `src/Twig/Components/LinkList.php` | LiveProp `page` remplacée par `lots` (int, hors URL, 1 par défaut). LiveAction `more()`. `resetPage` → remise de `lots` à 1. `getResults()` demande `PER_PAGE × lots`. Docblocks de la classe et de `getLikedLinkIds()` mis à jour. |
| `templates/components/LinkList.html.twig` | Estompage de la racine limité à la recherche (`data-loading="model(q)|delay|addClass(opacity-60)"`). `id` stable par carte sur l'enveloppe masonry. `--i` = index modulo 50, pour que chaque lot ait son apparition décalée. Pager retiré. Sentinelle (`data-controller="infinite-scroll"`, indicateur `data-loading`) s'il reste des cartes, sinon « Vous avez tout vu » (`data-test="feed-end"`). |
| `templates/link/_pager.html.twig` | Supprimé : il n'était inclus que par `LinkList`. |
| `src/Search/FeedQuery.php` | Retirer `page` et son `#[Assert\Positive]`. |
| `src/Controller/PageController.php` | Ne plus lire `page`. Retirer le 404 « page au-delà de la dernière » et la variable `page` du rendu. |
| `src/Controller/CategoryController.php` | Même retrait que `PageController`. |
| `templates/page/index.html.twig` | Retirer `:page="page"` de `<twig:LinkList>`. |
| `templates/category/show.html.twig` | Retirer `:page="page"` de `<twig:LinkList>`. |
| `src/Search/FeedSelection.php` | Docblock de `current()` : plus de « première page ». |
| `fixtures/AppFixtures.php` | Ajouter un lot de liens de membres légers (carte de repli, sans aperçu réseau, répartis entre membres et catégories) pour dépasser 100 cartes dans le fil par défaut. |
| `tests/Service/LinkLikerTest.php` | `testThePosterCannotLikeTheirOwnLink` inversé : le posteur aime son lien, le compteur passe à 1, et `unlike()` le ramène à 0. |
| `tests/Controller/LinkLikeTest.php` | `testThePosterSeesTheCountWithoutAButtonAndIsRefused` inversé : le posteur voit le bouton et son vote est pris en compte. Docblock de la classe mis à jour. |
| `tests/Controller/FeedTest.php` | Tests de pagination réécrits : 50 cartes au premier rendu, pas de pager, mention de fin quand tout tient en un lot, `?page=3` et `?page=0` en 200 avec les premières cartes et les filtres conservés. |
| `tests/Controller/LinkWebTestCase.php` | Ajout de `createLinks()` : liens d'un membre créés en base, sans le formulaire ni son plafond horaire. Utilisé par `FeedTest` et `LinkListTest`. |
| `tests/Controller/LinkDuplicateTest.php` | La carte doublon affiche le compteur sans bouton « J'aime ». |
| `tests/E2E/E2ETestCase.php` | Accueille `assertColumnByColumn()`, remontée de `MasonryTest` pour être partagée avec `InfiniteScrollTest`. |
| `tests/E2E/MasonryTest.php` | Utilise `assertColumnByColumn()` hérité d'`E2ETestCase`. |

## Hors scope

- **Liste admin** (`AdminLinkRepository`, son propre pager) : inchangée.
- **Ajout par Turbo Stream** : repli seulement si le rendu complet devient lent.
- **Conservation de la position au retour arrière** : non garantie (pitch, règle 12). Le comportement de la restauration Turbo n'est pas modifié.
- **Toilettage de `FeedSelection` / `FeedLink` au-delà du docblock** : aucun paramètre de page n'y circule.

## Impacts transverses

- **Cloisonnement des données** : non concerné (mono-organisation). Les filtres de `LinkFilter` ne changent pas.
- **Déclinaisons / thèmes** : le survol vaut pour toutes les variantes de carte, puisque `_like.html.twig` est commun. Le mode sombre est à prévoir pour les deux couleurs de survol (`dark:`).
- **Traduction / i18n** : libellés en dur en français, comme le reste du fil (« Vous avez tout vu », libellé `sr-only` de l'indicateur, par exemple « Chargement des liens suivants »).
- **API / exposition externe** : non. L'API de l'extension et le serveur MCP ne votent pas et ne paginent pas le fil.
- **Droits d'accès** : inchangés. `LinkLikeController` reste derrière `ROLE_USER` + CSRF. La LiveAction `more()` est sur un composant déjà réservé aux membres connectés.
- **Emails / notifications** : non. Le top hebdo (`WeeklyTopRepository::findTopLinks`) ne filtre pas sur le posteur et compte l'auto-vote tel quel.
- **Migration de données** : aucune.
- **Comportement par défaut** : 50 cartes à l'ouverture au lieu de 24, triées du plus récent au plus ancien.

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| `src/Service/LinkLiker.php` | unit | Le posteur aime son propre lien, le compteur passe à 1. `unlike()` le ramène à 0. Les cas existants (double vote, retrait absent) restent verts. |
| `src/Controller/LinkLikeController.php` + `templates/link/_like.html.twig` | functional | Le posteur voit le bouton dans le cadre `link-like-{id}`, vote et voit `aria-pressed="true"` avec le compteur à 1. La carte doublon de la modale d'ajout reste un compteur seul. |
| `src/Controller/PageController.php`, `CategoryController.php` | functional | 50 cartes au premier rendu sur le fil et sur une catégorie. Pas de `[data-test="pager"]`. `feed-end` présent quand tout tient en un lot, absent sinon. `?page=3` et `?page=0` en 200 avec les premières cartes et les filtres de l'adresse. |
| `src/Twig/Components/LinkList.php` | functional (`InteractsWithLiveComponents`) | `more()` affiche 100 cartes, dont les 50 premières dans l'ordre du premier rendu, sans doublon. Même chose avec `sort = liked` et une recherche. Dernier lot : `feed-end` présent et pas de sentinelle. Mettre à jour `q` après `more()` revient à 50 cartes. |
| `assets/controllers/infinite_scroll_controller.js` + grille | E2E | Défiler jusqu'en bas du fil ajoute un lot. Les cartes restent en ordre colonne par colonne (même assertion que `MasonryTest`). Une carte du deuxième lot se vote. |

**Hors scope tests** :

- Pas de test automatisé du rendu au survol : il dépend du style calculé, ce qui le rendrait fragile. Il est validé à la main par une capture en clair et en sombre pendant l'implem.
- Pas de test du retour arrière : le comportement n'est pas garanti (pitch, règle 12).
- Pas de test du plafond de lots : la LiveProp n'est pas inscriptible par le client. Un `more()` après le dernier lot rend la même liste.

## Ordre d'exécution

1. [x] **Auto-vote**
   - Objectif : le posteur aime et retire son « j'aime » sur son lien. La carte doublon reste un compteur seul.
   - Fichiers : `LinkLiker.php`, `OwnLinkLikeException.php` (supprimé), `LinkLikeController.php`, `_like.html.twig` (condition `can_like`), `tests/Service/LinkLikerTest.php`, `tests/Controller/LinkLikeTest.php`.
   - Vérification : `make phpunit` vert sur les tests de vote, Mago à zéro finding.
   - Commitable seule : oui.

2. [x] **Survol du cœur**
   - Objectif : le cœur annonce au survol l'état qu'il va prendre, en clair et en sombre.
   - Fichiers : `_like.html.twig`.
   - Vérification : capture au survol d'un cœur vide et d'un cœur aimé, en clair et en sombre. Les tests de vote restent verts.
   - Commitable seule : oui.

3. [x] **Fenêtre qui grandit côté serveur**
   - Objectif : `findFiltered()` renvoie une fenêtre de taille donnée. `LinkList` porte `lots` et `more()`. `page` disparaît de `FeedQuery`, des contrôleurs et des templates de page.
   - Fichiers : `LinkRepository.php`, `LinkList.php`, `FeedQuery.php`, `PageController.php`, `CategoryController.php`, `page/index.html.twig`, `category/show.html.twig`, `FeedSelection.php` (docblock), `tests/Controller/FeedTest.php`, `tests/Twig/Components/LinkListTest.php`.
   - Vérification : tests `FeedTest` et `LinkListTest` verts, dont `?page=3` en 200 (ce qui vérifie que `#[MapQueryString]` ignore la clé inconnue).
   - Commitable seule : non, le pager pointerait encore vers `?page=` (à livrer avec l'étape 4).

4. [x] **Chargement continu côté client**
   - Objectif : la sentinelle déclenche `more()`, l'indicateur s'affiche pendant le chargement, la mention de fin apparaît, les cartes ont une clé stable et `--i` va par lot. Le pager est retiré.
   - Fichiers : `infinite_scroll_controller.js`, `components/LinkList.html.twig`, `_pager.html.twig` (supprimé).
   - Vérification : en dev, défiler le fil et une catégorie jusqu'à « Vous avez tout vu ». Aucun doublon en tri « Plus appréciés » après un vote en cours de défilement.
   - Commitable seule : oui, avec l'étape 3.

5. [x] **Fixtures + E2E**
   - Objectif : plus de 100 cartes dans le fil de dev. Le parcours de défilement est couvert en E2E.
   - Fichiers : `fixtures/AppFixtures.php`, `tests/E2E/InfiniteScrollTest.php`, `tests/E2E/LinkLikeTest.php` si besoin.
   - Vérification : `make db-reset` puis `make playwright` vert, dont `MasonryTest` et `LinkLikeTest`.
   - Commitable seule : oui.

6. [x] **QA finale**
   - Objectif : suite complète et analyse statique propres.
   - Fichiers : —
   - Vérification : `make quality` et `make phpunit` verts, Mago à zéro finding sans baseline.
   - Commitable seule : oui.

## Critères de sortie

- [x] `OwnLinkLikeException` n'existe plus, aucune référence restante dans `src/` ni `tests/`.
- [x] `_pager.html.twig` supprimé, aucune référence à `page` dans `FeedQuery`, `LinkList`, `PageController` ni `CategoryController`.
- [x] Le fil et une catégorie affichent 50 cartes au premier rendu, et `more()` en ajoute 50 sans doublon, y compris en tri « Plus appréciés ».
- [x] `/?page=3` répond 200 avec les 50 premières cartes et ses filtres.
- [x] Le survol du cœur est validé sur capture, en clair et en sombre.
- [x] Suite PHPUnit (`make phpunit`) et E2E (`make playwright`) vertes, sans nouvelle régression.
- [x] Mago à zéro finding, sans baseline (`make quality`).

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| Chaque `more()` rend à nouveau toutes les cartes déjà chargées : réponse et morphing qui grossissent avec le défilement (environ 3 à 5 Ko par carte). | moyenne | Sans effet aux volumes actuels (quelques centaines de liens visibles par défaut). Si un rendu dépasse le ressenti acceptable, le repli est l'ajout par Turbo Stream (alternative écartée), sans toucher au contrat du pitch. |
| Le morphing associe les cartes par position et échange leur contenu quand le tri réordonne (cadres « J'aime », images rechargées). | moyenne | `id` stable par carte sur l'enveloppe masonry. Vérifié par le test E2E qui vote sur une carte du deuxième lot. |
| La sentinelle déclenche plusieurs `more()` pendant un même chargement : lots sautés ou appels en rafale. | moyenne | Le contrôleur ignore l'intersection tant qu'un rendu est en cours, et reprend après le rendu, ce qui déclenche le lot suivant si la sentinelle est encore visible. Un lot sauté resterait sans doublon puisque la fenêtre est recalculée. |
| `#[MapQueryString]` rejette la clé `page` inconnue au lieu de l'ignorer. | faible | Couvert par `FeedTest` (`?page=3` en 200). Repli : garder `page` dans `FeedQuery` sans l'utiliser. |
| Animation d'entrée rejouée sur les cartes existantes quand `--i` change. | faible | `--i` = index modulo 50, stable pour une carte tant que l'ordre ne bouge pas. Contrôle visuel à l'étape 4. |
| Fixtures plus lourdes : `make db-reset` plus long, complexité Mago d'`AppFixtures` (déjà au plafond selon la story 028). | faible | Liens de repli sans aperçu réseau, générés par une boucle simple. Si Mago bloque, extraction dans une méthode privée. |

## Questions ouvertes

_(aucune — toutes les branches du cadrage technique ont été tranchées.)_
