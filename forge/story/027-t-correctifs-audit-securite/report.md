# Report — Corriger les points de l'audit de sécurité du 2026-12-03

> **But** : garder la trace de ce qui a dérivé entre l'intention et le livré, et de ce qui reste à faire.
> **Registre** : factuel
> **Story** : `forge/story/027-t-correctifs-audit-securite/`
> **Amont** : `plan.md`

## Synthèse

- **Écarts** : 16 volontaires, tous réalignés dans `plan.md` ; 7 ajouts non prévus, dont 5 réalignés.
- **Critères** : 3 / 6 atteints, cochés dans `plan.md` §Critères de sortie.
- **Non livré** : 7 éléments (bascule prod, CSP bloquante, FAQ de l'extension, test Monolog, recette iOS, suites E2E complètes vertes, métriques à leur cible).
- **Dette** : 8 items, dont 0 critique.
- **Métriques** : avis Composer 35 → 0 (cible 0) ; avis npm 1 → 0 (cible 0) ; image gzip → refus sans décompression, couvert par `PreviewImageStoreTest` (mémoire < 10 Mo non mesurée) ; relève de 1 000 articles neufs → 20 publiés (cible 20) ; liens par membre et par heure illimité → 30 (cible 30) ; clé valide après changement de mot de passe oui → non (cible non) ; `duplicate/{id}/categories` avec `[]` 200 → 422 (cible 422) ; directives CSP 0 → 10 en report-only (cible ≥ 8, **bloquante** : non atteinte) ; URL de webhook dans les logs → non mesuré (configuration vérifiée par `debug:config`, sans test).

Les huit lots sont livrés en un seul commit (`349a790`), publié en `v1.13.0`. Ce qui a dérivé tient surtout aux plafonds de Mago, qui ont déplacé le quota de création et le nettoyage des médias hors des services prévus, et à Turbo, qui a imposé un nonce CSP stable sur la session. Il reste la bascule en production (retrait de `GOOGLE_CHAT_DSN`, vérification des ports, annonce réelle), puis la CSP bloquante une semaine plus tard.

## Écarts avec le plan

### Écarts volontaires

| Prévu | Réalisé | Raison | Réaligné dans |
|---|---|---|---|
| Limiteur dans `LinkManager::add()`/`collect()`, `LinkRateLimitException` mappée en 429 (API) et en erreur de formulaire (web) | `LinkSubmissionThrottleListener` à la requête, après le pare-feu ; page 429 en texte côté web ; toute soumission compte, même refusée ensuite | `LinkManager` et les deux processors au plafond Mago (paramètres, méthodes, complexité) — implem lot B | `plan.md` §Approche retenue (lot B), §Périmètre |
| Refus explicite de toute réponse portant un `Content-Encoding` | `Accept-Encoding: identity` seul ; des octets gzip échouent au contrôle du type | Avec l'en-tête, Symfony ne décompresse plus — implem lot B | `plan.md` §Approche retenue (lot B), §Périmètre |
| Articles RSS écartés par le plafond journalisés | Pas de journalisation | 6e dépendance de `SourcePublisher` refusée par Mago — implem lot B | `plan.md` §Approche retenue (lot B) |
| `Count(min: 1, max: 3)` sur `ExtensionLink::$categories` | `Count(max: 3)` ; `validate: false` retiré pour que API Platform valide | non tracée | `plan.md` §Approche retenue (lot C) |
| Limiteur `EmailLoginRateLimiter` : 5 essais / 15 min + 20 par email / h | `LoginRateLimiter` : 25 par adresse, 5 par email + adresse sur 15 min, 20 par email sur 1 h | Reprise du `DefaultLoginRateLimiter` complété — implem lot D | `plan.md` §Approche retenue (lot D), §Périmètre |
| `TimingSafeUserProvider` (hash factice vérifié dans le provider) | `UnknownUserTimingListener` qui hache le mot de passe essayé pour un email inconnu | non tracée ; temps alignés mesurés en local (0,68 à 0,70 s) | `plan.md` §Approche retenue (lot D), §Périmètre |
| Déconnexion par formulaire POST | Lien GET portant le jeton (`logout_path()`) | Le CSRF sans état vérifie `Sec-Fetch-Site` : un lien venu d'un autre site ne déconnecte pas (testé) — implem lot D | `plan.md` §Approche retenue (lot D) |
| Drapeau de changement forcé posé à la création et à la réinitialisation | Aussi posé par `app:user:create`, levé par le changement du membre, redirection seulement avec un cookie de session | Pas de session démarrée sur les réponses publiques — implem lot D | `plan.md` §Approche retenue (lot D) |
| Nonce CSP tiré à chaque requête | Nonce stable sur la session (HMAC du cookie de session et de `kernel.secret`) | Turbo recopie le nonce de chaque réponse alors que la politique reste celle du premier chargement (même choix que Rails) — implem lot E | `plan.md` §Approche retenue (lot E) |
| CSS importées par le JS | `app.css` et `live.min.css` liées par `<link>` dans les layouts | AssetMapper en faisait des modules `data:` bloqués par Chrome malgré le nonce — implem lot E | `plan.md` §Approche retenue (lot E), §Périmètre |
| `/csp-report` ouvert aux rapports de toutes les pages | Réservé aux membres connectés | non tracée ; conséquence consignée : les violations de la page de connexion ne remontent pas — implem lot E | `plan.md` §Approche retenue (lot E) |
| `AiLinkPass::LINK_LIMIT` ramené de 30 à 10 | 30 liens par passage, envoyés par lots de 10 (`BATCH_SIZE`) | Deux passages par jour ouvré : 10 liens auraient divisé la capacité par trois — implem lot F | `plan.md` §Approche retenue (lot F) |
| Session dédiée par un `.claude/settings.json` en allow/deny | `claude --tools "" --strict-mcp-config --mcp-config radar-mcp.json`, fichier fourni par `/aide/mcp` | Plus simple et plus fermé — implem lot F | `plan.md` §Approche retenue (lot F) |
| Plafond de révision dans `src/Mcp/ReviewTools.php` | `AiLinkReviser::MAX_REVISIONS_PER_PASS` | non tracée | `plan.md` §Approche retenue (lot F), §Périmètre |
| `packagedManifest()` retire `radar.wip` | `host_permissions` du paquet dérivées de `DEFAULT_URI` ; le manifest source garde `radar.wip` pour la recette | non tracée | `plan.md` §Approche retenue (lot G) |
| Images orphelines nettoyées dans `LinkManager::remove()` ; jeton MCP court refusé | `LinkMediaCleanupListener` (`postRemove` de `Link`), `count()` natif faute de place dans `LinkRepository` ; jeton refusé à l'appel, pas au démarrage | `LinkRepository` au plafond Mago ; une erreur de configuration ne doit pas faire tomber le site — implem lot H | `plan.md` §Approche retenue (lot H), §Périmètre |

### Non implémenté

| Élément prévu | Raison | Action requise |
|---|---|---|
| Étape 9 — bascule prod : retrait de `GOOGLE_CHAT_DSN`, `curl -D` sur `/login`, vérification des ports joignables depuis le conteneur (I8), annonce réelle, extension 0.3.0 installée, build iOS distribuée | Aucune trace de déploiement de `v1.13.0` | dette n°1 |
| Étape 10 — CSP bloquante | Reportée par construction : une semaine après la phase 1 en production, sans violation | dette n°2 |
| Étape 11 — FAQ de l'extension (clé révoquée au changement de mot de passe) | Oubliée : `templates/extension_key/_faq.html.twig` non modifié ; `forge/stack.md` et `ios/README.md` sont à jour | dette n°3 |
| Test Monolog (aucune entrée contenant `token=` après un échec d'annonce) | Non écrit : configuration de prod vérifiée par `debug:config` — implem lot E | dette n°6 |
| Recette iOS sur Simulateur ou iPhone (partage, « Annuler », « Oublier la clé », migration du trousseau) | Non jouée : seul le build Debug Simulateur a été vérifié — implem lot G | dette n°4 |
| Critère « `make phpunit` et `make playwright` verts » | PHPUnit 739 verts, lint sans finding ; E2E 66/69, 3 erreurs `RichCardTest` (enrichissement > 45 s, fragilité préexistante notée depuis la story 022) | dette n°8 |
| Critère « toutes les métriques à leur cible » | CSP en report-only (cible bloquante) ; URL de webhook dans les logs non mesurée | dettes n°2 et n°6 |

### Ajouts non prévus

| Élément ajouté | Raison | Réaligné dans |
|---|---|---|
| La bulle de l'extension affiche le `detail` du 429 renvoyé par le serveur | Sinon le plafond de 30 liens par heure s'affichait comme un refus de clé — implem lot C | — |
| Limiteurs de création et de connexion en pool mémoire en dev et en test | Un compteur persistant faisait échouer la suite E2E en 429 au 3e passage — implem lots D et E | `plan.md` §Périmètre |
| Canal Monolog `csp` et handler dédié sur stderr | Journaliser les rapports de violation sans passer par `fingers_crossed` — implem lot E | `plan.md` §Approche retenue (lot E) |
| Google Fonts autorisées dans `style-src` et `font-src` | Polices chargées par les layouts — implem lot E | `plan.md` §Approche retenue (lot E) |
| Entrée « Reprendre un lien de Chat » masquée aux non-admins | Suite de Q4 — implem lot H | — |
| `deploy.sh --reset` crée le compte en `www-data` ; le premier compte d'une installation doit changer son mot de passe | Conteneur non root ; `app:user:create` passe par `UserManager::create` — implem lots D et H | `plan.md` §Périmètre |
| Nom du serveur retiré aussi de `forge/stack.md` | Q5 — implem lot H | `plan.md` §Approche retenue (lot H) |

## Dette technique identifiée

1. **Bascule en production de `v1.13.0`** — retirer `GOOGLE_CHAT_DSN` du `.env` de prod, `./deploy.sh`, vérifier les en-têtes (`curl -D` sur `/login`), le worker sur trois transports, une annonce réelle ; depuis le conteneur, `curl` vers l'IP publique du VPS sur les ports non exposés, et règle `DOCKER-USER` si un service répond (I8, SSRF).
2. **CSP bloquante** — `src/EventListener/SecurityHeadersListener.php` — une semaine après la mise en production, sans violation sur le canal `csp`, passer de `Content-Security-Policy-Report-Only` à `Content-Security-Policy`, puis jouer `make playwright` en CSP bloquante. Vérifier d'abord la page de connexion à la main : `/csp-report` ne reçoit pas les rapports des pages anonymes.
3. **FAQ de l'extension** — `templates/extension_key/_faq.html.twig` — ajouter qu'un changement de mot de passe ou une désactivation révoque la clé, et qu'il faut en générer une nouvelle.
4. **Recette iOS manuelle** — `ios/README.md` — jouer le partage d'une note contenant un lien (seule l'URL part), « Annuler », « Oublier la clé » et la relecture de la clé après la migration de l'accessibilité du trousseau, puis distribuer la build.
5. **Retrait de `SharedLink::$text`** — le champ reste accepté pour les anciennes builds iOS ; à retirer quand toutes les apps auront été réinstallées.
6. **Test de la configuration Monolog de prod** — aucun test ne garantit qu'un échec d'annonce n'écrit pas `token=` dans les logs.
7. **Nom du serveur dans l'historique git et les stories antérieures** — Q5 garde le dépôt public : seule une réécriture d'historique l'effacerait ; à arbitrer, ou à accepter explicitement.
8. **E2E `RichCardTest` fragile** — l'enrichissement dépasse 45 s quand des aperçus d'exécutions précédentes sont encore en file ; préexistant (stories 022 à 026), il empêche une suite E2E entièrement verte.

## Décisions architecturales

- ADR-0001 — Nonce CSP stable sur la session (accepted) — `forge/adr/0001-nonce-csp-par-session.md`
- ADR-0002 — Plafond de création de liens vérifié à la réception de la requête (accepted) — `forge/adr/0002-plafond-creation-liens-a-la-requete.md`
- ADR-0003 — Un seul worker, file `announce` consommée en premier (accepted) — `forge/adr/0003-worker-unique-file-announce-prioritaire.md`
- ADR-0004 — URL de webhook Google Chat stockées en clair en base (accepted) — `forge/adr/0004-webhooks-chat-en-clair-en-base.md`

## Leçons apprises

- **Les plafonds de Mago dessinent le code** : `LinkManager`, les processors de l'API, `SourcePublisher`, `LinkRepository` et `UserManagerTest` étaient déjà au plafond (paramètres, méthodes, dépendances). Quatre écarts du plan en découlent : quota en listener, pas de log RSS, nettoyage en listener Doctrine, tests séparés. Un plan qui ajoute une responsabilité à ces classes doit prévoir d'emblée un listener ou un service dédié.
- **Un test en `debug: false` garde un conteneur compilé périmé** : après une mise à jour de `vendor/` ou un changement de service, vider `var/cache/test`, sinon des tests échouent sans rapport avec le changement (rencontré aux lots A et E).
- **Les limiteurs persistants cassent la suite E2E** : en dev et en test, un limiteur sur un parcours que l'E2E rejoue (création, connexion) doit vivre dans un pool mémoire ; les plafonds se testent alors en consommant les jetons dans la même requête.
- **CSP à nonce avec Turbo et AssetMapper** : Turbo impose un nonce stable sur la session, et les CSS importées par le JS deviennent des modules `data:` que la CSP bloque. Il faut les lier par `<link>`.
- **Les workers locaux tournent sur du code ancien** : le consumer du scheduler local tournait sur le code du 2026-11-22. Il faut relancer les workers après une mise à jour de `vendor/`, avant de juger un résultat E2E.
