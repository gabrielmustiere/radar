# Report — Aimer ses propres liens, voir au survol ce que fera le cœur, et parcourir le fil sans changer de page, 50 cartes à la fois

> **But** : garder la trace de ce qui a dérivé entre l'intention et le livré, et de ce qui reste à faire.
> **Registre** : factuel
> **Story** : `forge/story/029-f-fil-continu-auto-vote/`
> **Amont** : `pitch.md` · `plan.md` · `review.md`

## Synthèse

- **Écarts** : 5 — 4 réalignés dans `plan.md`, 1 laissé tel quel.
- **Critères** : 18 / 18 atteints, cochés dans `pitch.md`. Les 7 critères de sortie sont cochés dans `plan.md`.
- **Non livré** : aucun.
- **Dette** : 2 items, aucun critique.

Le livré suit le plan. Les écarts sont de l'outillage de test ajouté en cours d'implémentation, plus un correctif de review sur l'estompage de la liste. Restent deux vérifications hors du code : le démarrage des workers en local et le ressenti en prod.

## Écarts avec le plan

### Écarts volontaires

| Prévu | Réalisé | Raison | Réaligné dans |
|---|---|---|---|
| L'estompage existant de la racine du composant (`data-loading`) conservé tel quel | Estompage limité à la recherche : `model(q)\|delay\|addClass(opacity-60)` | Review [BUG] « Toute la liste s'estompe pendant le chargement d'un lot », mesuré avec 600 ms de latence simulée | `plan.md` §Mécanismes mobilisés, §Fichiers à modifier |
| `tests/E2E/LinkLikeTest.php` ajusté si besoin | Non modifié | Non nécessaire : le parcours vote sur le lien d'un autre membre (entrée `Implémentation`) | `plan.md` §Fichiers à modifier |

### Non implémenté

| Élément prévu | Raison | Action requise |
|---|---|---|
| Aucun | — | — |

### Ajouts non prévus

| Élément ajouté | Raison | Réaligné dans |
|---|---|---|
| `LinkWebTestCase::createLinks()` | Créer plus de 50 liens par le formulaire bute sur le plafond de 30 liens par heure, et c'est lent (entrée `Implémentation`) | `plan.md` §Fichiers à modifier |
| `assertColumnByColumn()` remontée de `MasonryTest` dans `E2ETestCase` | Partagée avec `InfiniteScrollTest`, pour ne pas la dupliquer (entrée `Implémentation`) | `plan.md` §Fichiers à modifier |
| Assertions sur la carte doublon dans `LinkDuplicateTest` | Vérifier que la carte doublon reste un compteur seul une fois l'auto-vote permis (prévu en §Stratégie de test, absent du §Périmètre) | `plan.md` §Fichiers à modifier |
| Docblock de `getLikedLinkIds()` | Review [DOC] « Docblock de `getLikedLinkIds` resté sur « la page » » | — (détail interne au fichier déjà listé) |

## Dette technique identifiée

1. **Workers Messenger non démarrés par `symfony serve -d` en local** — `.symfony.local.yaml` — Sans worker, les aperçus restent « en cours » et `RichCardTest` échoue. À diagnostiquer séparément : sans lien avec la story (point « Hors review »).
2. **Ressenti du chargement continu en prod** — Chaque lot renvoie toutes les cartes déjà chargées. À observer après déploiement sur un fil de plus de 150 liens. Si c'est lent, le repli est l'ajout par Turbo Stream décrit au plan (point « Hors review » et risque du plan).

## Leçons apprises

- **Un `data-loading` sans cible s'applique à toutes les actions du composant** : ajouter une LiveAction à un composant existant oblige à revoir ses `data-loading` globaux. En local, le `delay` de 200 ms masque l'effet ; il ne se voit qu'avec une latence simulée (`page.route` dans un E2E).
- **Les E2E tournent sur la base de dev** : une migration non appliquée y casse tout le parcours, jusqu'à la connexion. Et `make db-reset` efface aussi la base de test (`db-drop`), qu'il faut ensuite recréer avec `make db-test` avant `make phpunit` ciblé.
