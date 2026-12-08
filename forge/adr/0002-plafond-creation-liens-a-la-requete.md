# ADR-0002 — Plafond de création de liens vérifié à la réception de la requête

- **Statut** : accepted
- **Date** : 2026-12-05
- **Déciders** : porteur du projet
- **Story liée** : `forge/story/027-t-correctifs-audit-securite/`

## Contexte

L'audit de sécurité du 2026-12-03 (point 6) a relevé qu'aucune limite ne bornait la création de liens. Une clé d'extension volée pouvait inonder Radar et Google Chat. La story 027 fixe un plafond de 30 liens par heure et par membre, sur les trois canaux de saisie : le formulaire web (`POST /liens/ajouter`), l'extension (`/api/extension/links`) et l'app iPhone (`/api/extension/shared-links`). Le plan plaçait ce plafond dans `LinkManager::add()` et `collect()`, avec une `LinkRateLimitException` traduite en 429. À l'implémentation, `LinkManager` et les deux processors d'API Platform étaient déjà au plafond de Mago (nombre de paramètres, de méthodes, complexité). Or le projet impose zéro finding, sans baseline.

## Decision drivers

- **Driver 1** — Un seul point de contrôle qui couvre les trois canaux : un canal oublié rend le plafond inutile.
- **Driver 2** — Mago à zéro finding, sans baseline (`CLAUDE.md`).
- **Driver 3** — Ne pas démarrer de session sur les réponses publiques (bandeaux des annonces).

## Options considérées

### Option A — Dans `LinkManager` (prévu au plan)

Le limiteur est injecté dans `LinkManager` ; `add()` et `collect()` lèvent `LinkRateLimitException`, traduite en 429 par API Platform et en erreur de formulaire côté web.

- Aligne avec **Driver 1** : oui — les trois canaux passent par ces deux méthodes.
- Aligne avec **Driver 2** : non — une dépendance de plus dans un service déjà au plafond.
- Aligne avec **Driver 3** : oui.
- Coût / trade-off : il faudrait d'abord découper `LinkManager`, un refacto hors du périmètre d'un correctif de sécurité.

### Option B — Dans chaque point d'entrée

Le contrôleur d'ajout et les deux processors consomment chacun le limiteur.

- Aligne avec **Driver 1** : partiel — trois points à garder alignés à la main.
- Aligne avec **Driver 2** : non — les deux processors sont eux aussi au plafond.
- Aligne avec **Driver 3** : oui.

### Option C — Listener `kernel.request` sur les trois chemins

`App\EventListener\LinkSubmissionThrottleListener` (priorité 4, après le pare-feu) consomme `limiter.link_submission` avec l'identifiant du membre, sur les `POST` vers les trois chemins. Au-delà du plafond, il répond 429 : JSON `{detail}` pour l'API, texte pour le web.

- Aligne avec **Driver 1** : oui — un seul point, la liste des chemins est visible dans une constante.
- Aligne avec **Driver 2** : oui — nouvelle classe, rien d'ajouté aux classes au plafond.
- Aligne avec **Driver 3** : oui — l'utilisateur n'est lu que sur les chemins visés.
- Coût / trade-off : le contrôle se fait sur la requête, avant toute validation métier.

## Décision

**Option retenue : C**

C'est la seule option qui respecte le Driver 2 sans refacto préalable. Elle tient aussi le Driver 1 mieux que B, puisque le contrôle est en un seul endroit. Le Driver 3 est préservé en limitant la lecture de l'utilisateur aux chemins visés.

## Conséquences

**Positives**

- Le plafond couvre les trois canaux de saisie sans toucher à `LinkManager` ni aux processors.
- Les sources suivies (plafonnées à 20 articles par relève dans `SourcePublisher`) et la reprise de l'historique Chat n'y sont pas soumises : elles ne passent pas par ces chemins.
- La bulle de l'extension affiche le `detail` du 429, ce qui distingue le plafond d'un refus de clé.

**Négatives / coûts assumés**

- Côté web, un dépassement affiche une page 429 en texte, et non une erreur dans le formulaire.
- Toute soumission compte, même celle que la validation refuse ensuite (URL invalide, doublon).
- Un nouveau canal de saisie doit ajouter son chemin à `PATHS`, sinon il échappe au plafond.
- Le compteur vit dans le cache de l'application ; en dev et en test, il passe dans un pool mémoire (`config/packages/rate_limiter.yaml`), sans quoi la suite E2E dépasse le plafond.

**Suites obligatoires**

_(aucune)_

## Links

- Artifact source : `forge/story/027-t-correctifs-audit-securite/plan.md` (lot B), `report.md`
- ADR liés : —
- Références externes : Symfony RateLimiter (`sliding_window`)
