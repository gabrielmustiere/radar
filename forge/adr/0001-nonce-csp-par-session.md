# ADR-0001 — Nonce CSP stable sur la session

- **Statut** : accepted
- **Date** : 2026-12-05
- **Déciders** : porteur du projet
- **Story liée** : `forge/story/027-t-correctifs-audit-securite/`

## Contexte

L'audit de sécurité du 2026-12-03 a relevé une CSP limitée à `frame-ancestors` : rien ne bloque l'exécution d'un script injecté. La story 027 pose une CSP complète, avec des scripts autorisés par nonce. Elle est d'abord en `Content-Security-Policy-Report-Only`, puis passera en mode bloquant. Radar navigue avec Turbo : après le premier chargement, Turbo garde la politique de ce chargement, mais recopie sur les scripts des pages suivantes le nonce de **leur** réponse. Un nonce tiré à chaque requête ne correspond donc plus à la politique en vigueur dès la deuxième page, et la CSP bloquante casserait la navigation.

## Decision drivers

- **Driver 1** — Une CSP bloquante qui ne casse pas la navigation Turbo (Live Components, modale, vidéo YouTube).
- **Driver 2** — Aucune nouvelle dépendance (règle de la story : existant uniquement).
- **Driver 3** — Ne pas démarrer de session sur les réponses publiques, qui deviendraient privées et ne seraient plus mises en cache (bandeaux des annonces).

## Options considérées

### Option A — Nonce tiré à chaque requête

Le schéma classique : `random_bytes()` à chaque requête principale, posé dans l'en-tête et passé à `importmap()`.

- Aligne avec **Driver 1** : non — sous Turbo, les scripts des pages suivantes portent un nonce que la politique du premier chargement ne reconnaît pas.
- Aligne avec **Driver 2** : oui.
- Aligne avec **Driver 3** : oui.
- Coût / trade-off : il faudrait désactiver Turbo Drive ou recharger la page à chaque navigation.

### Option B — `nelmio/security-bundle`

Le bundle gère la CSP et ses nonces par configuration.

- Aligne avec **Driver 1** : non — il tire lui aussi un nonce par requête, le problème de Turbo reste entier.
- Aligne avec **Driver 2** : non — nouvelle dépendance, pour une politique qui tient dans le listener existant.
- Aligne avec **Driver 3** : oui.

### Option C — Nonce dérivé du cookie de session

Nonce = HMAC-SHA256 du cookie de session et de `kernel.secret`, tronqué à 32 caractères. Il est lu sur le cookie, sans démarrer la session. Sans cookie de session, le nonce est tiré au hasard. C'est le choix de Rails pour Turbo.

- Aligne avec **Driver 1** : oui — toutes les pages d'une même session portent le même nonce, donc la politique du premier chargement reste valable.
- Aligne avec **Driver 2** : oui — quelques lignes dans `App\EventListener\SecurityHeadersListener`.
- Aligne avec **Driver 3** : oui — le cookie est lu, la session n'est pas ouverte.
- Coût / trade-off : un nonce divulgué reste valable jusqu'à la fin de la session.

### Option D — Statu quo

Garder `frame-ancestors` seul. Rien à maintenir, mais un XSS s'exécuterait sans aucun filet : c'est le point 12 de l'audit.

## Décision

**Option retenue : C**

C'est la seule option qui satisfait le Driver 1 : A et B tirent un nonce par requête, ce que Turbo ne supporte pas. Elle respecte aussi les Drivers 2 et 3 sans compromis. Un nonce valable toute la session affaiblit la CSP : pour s'en servir, un attaquant doit d'abord lire le nonce dans une page de la session (donc déjà disposer d'un vecteur de lecture), puis injecter un script dans cette même session. Ce risque est jugé acceptable pour un outil interne derrière authentification.

## Conséquences

**Positives**

- La CSP peut devenir bloquante sans toucher à Turbo ni aux Live Components.
- Toute la politique tient dans un listener : nonce à la requête (priorité 64, après la session et avant le pare-feu, pour qu'une page de refus ait aussi son nonce), en-têtes à la réponse.
- Les templates lisent le nonce dans l'attribut de requête `csp_nonce` et le passent à `importmap()` et à la meta `csp-nonce` lue par Turbo (`templates/base.html.twig`, `templates/security.html.twig`).

**Négatives / coûts assumés**

- Un nonce divulgué reste valable jusqu'à la fin de la session (cookie « se souvenir de moi » compris, puisqu'il rouvre une session).
- Changer `kernel.secret` change tous les nonces : sans conséquence, la page suivante en reçoit un nouveau.
- Les CSS ne peuvent plus être importées par le JS : AssetMapper en fait des modules `data:` que la CSP bloque. Elles sont liées par `<link>` dans les layouts.
- `/csp-report` est réservé aux membres connectés : les violations de la page de connexion ne remontent pas.

**Suites obligatoires**

- [ ] Passer la politique en `Content-Security-Policy` bloquante une semaine après la mise en production, sans violation sur le canal `csp` ; vérifier d'abord la page de connexion à la main (story 027, étape 10, dette n°2).
- [ ] Jouer `make playwright` en CSP bloquante en local avant la bascule.

## Links

- Artifact source : `forge/story/027-t-correctifs-audit-securite/plan.md` (lot E), `report.md`
- ADR liés : —
- Références externes : Turbo, « Content Security Policy » (meta `csp-nonce`) ; Rails, `content_security_policy_nonce_generator` réglé sur l'identifiant de session pour Turbo
