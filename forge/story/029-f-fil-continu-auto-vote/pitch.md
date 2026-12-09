# Aimer ses propres liens, voir au survol ce que fera le cœur, et parcourir le fil sans changer de page, 50 cartes à la fois

> **But** : figer l'intention métier de la feature — ce qu'on livre et pour qui, jamais comment.
> **Registre** : fonctionnel
> **Story** : `forge/story/029-f-fil-continu-auto-vote/`
> **Amont** : aucun

Trois ajustements du fil, livrés après les votes de la story 028. Le posteur peut aimer son propre lien comme n'importe quel autre. Au survol, le cœur montre ce que fera le clic. Le fil et les pages catégorie chargent les cartes 50 par 50 en continu, au lieu de pages « Plus récents / Plus anciens » de 24 cartes.

## Contexte

La story 028 a introduit le « j'aime » en interdisant au posteur d'aimer son propre lien. Sur ses cartes, le posteur ne voit qu'un compteur inerte, à côté de cœurs cliquables sur les cartes de ses collègues. À l'usage, cette exception gêne plus qu'elle ne protège. Le posteur ne peut pas signaler qu'il tient à un lien qu'il a lui-même trouvé, et le même cœur se comporte différemment d'une carte à l'autre.

Le survol du cœur n'annonce pas l'action. Survolé sur un lien pas encore aimé, il fonce seulement en gris. Survolé sur un lien aimé, il ne change pas, et rien n'indique qu'un clic retirera le « j'aime ». Sur un lien du posteur, il ne réagit pas du tout. Le membre ne sait pas ce que son clic va faire avant de cliquer.

Enfin, le fil se parcourt par pages de 24 cartes, avec des liens « Plus récents / Plus anciens » en bas de liste. Pour remonter le temps, il faut cliquer à chaque page et repartir du haut. Le membre perd ainsi le fil de ce qu'il vient de parcourir.

## Alignement vision

- **Problème adressé** : indirect. « Retrouver par besoin » passe par le parcours du fil et d'une catégorie. Un fil continu rend ce parcours moins coûteux. L'auto-vote enrichit le signal d'appréciation sur lequel repose le tri « Plus appréciés ».
- **Audience servie** : tous les membres qui parcourent le fil ou une catégorie. Les posteurs réguliers, qui pourront aimer leurs propres trouvailles.
- **Principes respectés** : principe 1, rien ne change à l'ajout. Principe 2, la carte reste lisible sans clic et le cœur dit ce qu'il fera. Anti-objectif « outil de reporting » et règle R9 : le vote du posteur reste anonyme, comme tous les autres.
- **Hypothèse testée** : aucune.
- **Impact North Star** : indirect. Un fil plus facile à parcourir fait remonter plus de liens anciens.

## Utilisateurs concernés

- **Membre** (tout compte actif) : parcourt le fil et les pages catégorie en continu, 50 cartes à la fois. Au survol, le cœur lui montre s'il va aimer ou retirer son « j'aime ».
- **Posteur** : peut aimer ou ne plus aimer son propre lien, comme celui d'un collègue. Son « j'aime » compte comme les autres.
- **Admin** : la liste admin des liens ne change pas. Elle garde ses pages de 50 liens.
- **Lecteur de Google Chat** : le top hebdo peut désormais retenir un lien aimé seulement par son posteur. Le message ne change pas.

## User Stories

- En tant que **posteur**, je veux aimer mon propre lien afin de signaler à l'équipe que j'y tiens, comme je le ferais pour celui d'un collègue.
- En tant que **posteur**, je veux retirer le « j'aime » de mon propre lien afin de corriger un clic par erreur.
- En tant que **membre**, je veux voir au survol du cœur s'il va aimer ou retirer mon « j'aime » afin de savoir ce que fera mon clic avant de cliquer.
- En tant que **membre**, je veux que les 50 cartes suivantes du fil se chargent seules quand j'arrive en bas de la liste afin de remonter le temps sans cliquer ni repartir du haut.
- En tant que **membre**, je veux le même chargement continu sur une page catégorie afin de parcourir tout un besoin d'un seul trait.
- En tant que **membre**, je veux savoir que je suis arrivé au bout de la liste afin de ne pas attendre des cartes qui ne viendront pas.
- En tant que **membre**, je veux NE PAS voir qui a aimé un lien, posteur compris, afin que le vote reste anonyme.

## Règles métier

1. **Auto-vote autorisé** : le posteur peut aimer son propre lien et retirer ce « j'aime », comme pour le lien d'un collègue. Cette règle remplace la règle 2 de la story 028 (« le posteur ne peut pas aimer son propre lien »).
2. **Auto-vote compté partout** : le « j'aime » du posteur compte dans le compteur de la carte, dans le tri « Plus appréciés » et dans la sélection et le classement du top hebdo, exactement comme celui d'un autre membre. Un lien aimé seulement par son posteur peut donc entrer dans le top.
3. **Anonymat inchangé** : rien ne distingue le « j'aime » du posteur de celui d'un autre membre. Aucun écran ne dit qui a aimé un lien (R9).
4. **Carte doublon** : la carte affichée dans la modale d'ajout quand un lien existe déjà reste un compteur seul. On n'y vote pas.
5. **Le cœur annonce l'action** : au survol, un cœur vide prend l'apparence « aimé » (« J'aime ») et un cœur plein prend l'apparence « retirer » (« Je n'aime plus »). Tous les cœurs cliquables réagissent de la même façon, quel que soit le posteur. Sans survol (écran tactile), l'affichage ne change pas.
6. **Chargement continu** : le fil et les pages catégorie affichent 50 cartes à l'ouverture. Quand le membre approche de la dernière carte, les 50 suivantes s'ajoutent sous les précédentes, sans clic ni changement de page. Les liens « Plus récents / Plus anciens » disparaissent.
7. **Même ordre qu'avant** : les cartes chargées suivent le tri et les filtres en cours (recherche, catégorie, équipe, type, famille, à classer, tri), sans doublon ni carte manquante entre deux lots.
8. **Retour au début** : changer la recherche, un filtre ou le tri repart des 50 premières cartes.
9. **Pendant le chargement** : un indicateur discret signale que des cartes arrivent.
10. **Fin de liste** : quand il n'y a plus de cartes à charger, une courte mention (« Vous avez tout vu ») le dit sous la dernière carte. Une liste de 50 cartes ou moins l'affiche d'emblée.
11. **Adresse sans page** : l'adresse du fil ne porte plus de numéro de page. Une ancienne adresse avec un numéro de page affiche les 50 premières cartes avec ses filtres, sans erreur.
12. **Retour arrière** : revenir sur le fil depuis une autre page de Radar peut le réafficher depuis le début. Retrouver sa position n'est pas garanti.
13. **Liste admin inchangée** : la liste admin des liens garde ses pages de 50 et ses actions groupées.

## Critères d'acceptation

- [x] Le posteur aime son propre lien : le compteur augmente de 1 et la carte montre qu'il l'a aimé.
- [x] Un second clic retire son « j'aime » et le compteur diminue de 1.
- [x] Le « j'aime » du posteur compte dans le tri « Plus appréciés ».
- [x] Un lien aimé seulement par son posteur peut figurer dans le top hebdo.
- [x] Aucun écran ne montre qui a aimé un lien, posteur compris.
- [x] La carte doublon de la modale d'ajout affiche le compteur sans permettre de voter.
- [x] Au survol d'un cœur vide, le cœur annonce « J'aime » ; au survol d'un cœur plein, il annonce « Je n'aime plus ».
- [x] Tous les cœurs cliquables réagissent de la même façon au survol, qu'il s'agisse de son lien ou de celui d'un collègue.
- [x] Le fil affiche 50 cartes à l'ouverture.
- [x] En arrivant en bas du fil, les 50 cartes suivantes s'ajoutent sans clic, dans l'ordre du tri en cours, sans doublon.
- [x] Le chargement continu fonctionne sur une page catégorie et avec une recherche, un filtre ou le tri « Plus appréciés ».
- [x] Changer la recherche, un filtre ou le tri réaffiche les 50 premières cartes.
- [x] Un indicateur est visible pendant le chargement des cartes suivantes.
- [x] Une fois toutes les cartes affichées, la mention « Vous avez tout vu » apparaît sous la dernière carte et plus rien ne se charge.
- [x] Les liens « Plus récents / Plus anciens » n'apparaissent plus sur le fil ni sur les pages catégorie.
- [x] Une ancienne adresse du fil avec un numéro de page affiche les 50 premières cartes, filtres conservés, sans erreur.
- [x] Une carte arrivée par chargement continu se vote comme les autres.
- [x] La liste admin des liens garde ses pages de 50.

## Hors scope

- **Liste admin des liens en chargement continu** : ses actions groupées portent sur une page sélectionnée.
- **Retrouver sa position au retour arrière** : les cartes s'ouvrent dans un nouvel onglet, on quitte rarement le fil en plein parcours.
- **Bouton « Voir plus » de secours** : le chargement est automatique uniquement.
- **Taille de lot réglable** : 50, fixe.
- **Distinguer le « j'aime » du posteur** (compté à part, exclu du top) : il compte comme les autres.
- **Voter depuis l'extension navigateur, l'app iPhone, le serveur MCP ou Google Chat** : inchangé depuis la story 028.
- **Nouvel effet sur écran tactile** : pas de survol, pas de changement.

## Impacts transverses

- **Traduction / langues** : non, l'interface reste en français seul. Nouveaux libellés : mention de fin de liste (« Vous avez tout vu ») et libellé accessible de l'indicateur de chargement. Les libellés « J'aime » / « Je n'aime plus » existent déjà.
- **Droits d'accès** : inchangés. Voter reste ouvert à tout membre connecté, désormais sur ses propres liens aussi.
- **Cloisonnement des données** : non concerné, Radar est mono-organisation.
- **Apparence / déclinaisons** : le nouveau survol du cœur s'applique à toutes les variantes de carte (GitHub, YouTube, X, image, article, source suivie, carte de repli, carte « à classer »). Le chargement continu respecte la disposition en colonnes du fil.
- **Exposition à des tiers** : le top hebdo envoyé dans Google Chat peut retenir un lien aimé seulement par son posteur. Le message ne change pas et ne nomme personne.
- **Emails / notifications** : non.
- **Données existantes** : aucune reprise. Les « j'aime » existants restent tels quels.
- **Comportement par défaut** : le fil s'ouvre sur 50 cartes au lieu de 24, triées du plus récent au plus ancien.

## Questions ouvertes

- **Rendu exact du survol** : quelle apparence pour « J'aime » (cœur rose plein, contour rose) et pour « Je n'aime plus » (cœur estompé, contour) ? À prototyper, recommandé : cœur rose au survol d'un cœur vide, cœur plein estompé au survol d'un cœur aimé, pour rester dans le rose déjà utilisé pour l'état aimé. → tranché au plan : cœur vide → plein rose, cœur aimé → contour rose estompé.

---

## Annexe — Pistes pour le plan

- Auto-vote : retirer la garde de `App\Service\LinkLiker::like()` (`OwnLinkLikeException`, probablement orpheline ensuite) et la condition `link.postedBy.id != app.user.id` de `templates/link/_like.html.twig:4`. Garder `admin_actions` pour la carte doublon. Les tests de la story 028 qui vérifient le refus (unitaires et E2E `LinkLikeTest`) sont à inverser.
- Top hebdo : vérifier que `WeeklyTopRepository::findTopLinks` n'exclut pas les votes du posteur (a priori non, puisque le refus était en amont).
- Survol : classes `hover:` du bouton dans `_like.html.twig:12`. L'état « aimé » n'a aujourd'hui aucune variante `hover:`.
- Chargement continu : `App\Twig\Components\LinkList` (LiveProp `page` en URL, `resetPage` sur `q`) et `LinkRepository::PER_PAGE = 24` → 50. Pistes : une LiveAction « charger plus » déclenchée par un observateur de visibilité (Stimulus, `IntersectionObserver`) qui fait grandir la fenêtre, ou des lots ajoutés via Turbo Stream. Le `page` sorti de l'URL ne doit pas casser une ancienne adresse `?page=N`.
- La grille utilise le contrôleur Stimulus `masonry` (`data-masonry-target="item"`, variable `--i` pour l'animation d'entrée) : les cartes ajoutées doivent être replacées, et l'animation ne doit pas rejouer sur tout le lot.
- `computed.likedLinkIds` ne porte que sur la page courante : à étendre aux cartes chargées ensuite, sans N+1.
- `templates/link/_pager.html.twig` n'est plus inclus que par `LinkList` : probablement orphelin après la modification. La liste admin a son propre rendu de pagination, à vérifier.
- La pagination par fenêtre (`WindowPage`, sous-requête pour garder les catégories entières) reste valable par lot. Tri « Plus appréciés » : un vote entre deux lots peut décaler l'ordre et faire réapparaître une carte. La règle 7 (« sans doublon ») impose de le traiter, par exemple en ignorant côté affichage une carte déjà présente.
