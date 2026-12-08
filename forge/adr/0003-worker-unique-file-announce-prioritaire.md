# ADR-0003 — Un seul worker, file `announce` consommée en premier

- **Statut** : accepted
- **Date** : 2026-12-05
- **Déciders** : porteur du projet
- **Story liée** : `forge/story/027-t-correctifs-audit-securite/`

## Contexte

Jusqu'à la story 027, un seul transport Messenger `async` recevait tout : aperçus, relèves de sources, annonces Google Chat et passages de l'IA. L'audit de sécurité du 2026-12-03 (point 6) a relevé qu'une rafale d'aperçus, ou un flux RSS qui publie beaucoup d'articles, retardait toutes les annonces derrière elle. Les aperçus passent par un limiteur par domaine (`preview_host`), dont l'état vit dans le cache local du conteneur. Un second worker aurait son propre cache, donc son propre compteur.

## Decision drivers

- **Driver 1** — Une annonce Chat ou un passage IA ne doit plus attendre la fin d'une rafale d'aperçus.
- **Driver 2** — Le limiteur par domaine des aperçus doit rester cohérent.
- **Driver 3** — Pas de nouveau service à exploiter sur le VPS.

## Options considérées

### Option A — Second conteneur worker dédié aux annonces

Un service `worker-announce` dans `environments/prod/compose.yaml` consomme un transport dédié, en parallèle du worker existant.

- Aligne avec **Driver 1** : oui — les deux files avancent en parallèle.
- Aligne avec **Driver 2** : non — deux conteneurs, deux caches locaux : si l'un des deux traite aussi des aperçus, le limiteur par domaine compte en double.
- Aligne avec **Driver 3** : non — un service de plus à surveiller, redémarrer et dimensionner.

### Option B — Transport `announce`, un seul consumer ordonné

`SendAnnouncement` et `RunAiPass` sont routés sur un transport `announce` (même DSN Doctrine, `queue_name: announce`). L'unique worker lit `messenger:consume scheduler_default announce async` : à chaque tour, Messenger vide d'abord les transports placés en tête de liste.

- Aligne avec **Driver 1** : oui — une annonce en attente passe avant le prochain aperçu.
- Aligne avec **Driver 2** : oui — un seul conteneur, un seul cache.
- Aligne avec **Driver 3** : oui — aucune modification de schéma (seulement une nouvelle valeur de `queue_name`), aucun service ajouté.
- Coût / trade-off : pas de parallélisme.

### Option C — Statu quo

Une seule file `async`. Simple, mais une rafale d'aperçus retarde les annonces : c'est exactement le point relevé par l'audit.

## Décision

**Option retenue : B**

C'est la seule option qui satisfait à la fois le Driver 1 et le Driver 2 : A casse la cohérence du limiteur et ajoute un service (Driver 3). L'absence de parallélisme est acceptable au volume de Radar : un message `async` est borné par les délais du client HTTP des aperçus.

## Conséquences

**Positives**

- Annonces et passages IA prioritaires, sans nouveau service ni changement de schéma.
- Le même ordre s'applique en local (`.symfony.local.yaml` : `messenger:consume announce async`) et en prod.
- `tests/MessageHandler/MessageRoutingTest.php` vérifie le routage.

**Négatives / coûts assumés**

- Pas de parallélisme : une annonce peut attendre la fin du message `async` en cours (au plus sa durée), mais plus la file entière.
- L'ordre des transports dans la commande du worker est porteur de sens : le changer change les priorités.
- Ajouter un second worker plus tard imposera de déplacer le limiteur `preview_host` vers un cache partagé (base ou Redis).

**Suites obligatoires**

_(aucune)_

## Links

- Artifact source : `forge/story/027-t-correctifs-audit-securite/plan.md` (lot B, §Alternatives écartées), `report.md`
- ADR liés : —
- Références externes : Symfony Messenger, « Prioritized Transports »
