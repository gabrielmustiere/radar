# ADR-0004 — URL de webhook Google Chat stockées en clair en base

- **Statut** : accepted
- **Date** : 2026-12-05
- **Déciders** : porteur du projet
- **Story liée** : `forge/story/027-t-correctifs-audit-securite/`

## Contexte

Depuis la story 026, les channels d'annonce sont déclarés dans Radar par les admins et stockés en base (`App\Entity\AnnouncementChannel::$webhookUrl`, colonne `webhook_url`). L'URL d'un webhook entrant Google Chat contient `key` et `token` : la connaître suffit pour poster dans l'espace au nom de Radar. L'audit de sécurité du 2026-12-03 a demandé s'il fallait chiffrer ces URL. La base SQLite et `APP_SECRET` vivent sur le même VPS, dans le même conteneur. Aucune sauvegarde n'existe pour l'instant (`forge/stack.md`).

## Decision drivers

- **Driver 1** — Une protection réelle contre ce qu'on craint : une copie de la base qui fuit sans le reste du serveur.
- **Driver 2** — Pas de migration de données pour un gain incertain.
- **Driver 3** — Une exploitation simple : pas de clé supplémentaire à gérer, à faire tourner ni à sauvegarder.

## Options considérées

### Option A — Chiffrer les URL avec une clé tirée d'`APP_SECRET`

Chiffrement symétrique (libsodium) à l'écriture, déchiffrement au moment de construire le transport ; migration de données pour chiffrer les channels existants.

- Aligne avec **Driver 1** : partiel — protège une copie isolée de la base, mais pas un accès au serveur, où la clé se trouve à côté de la base.
- Aligne avec **Driver 2** : non — migration de données, et une rotation d'`APP_SECRET` rendrait les URL illisibles.
- Aligne avec **Driver 3** : non — la clé devient critique : la perdre, c'est perdre tous les channels.

### Option B — En clair, risque accepté et exposition réduite

L'URL reste en clair en base. Les mesures qui limitent son exposition sont en place : URL jamais affichée dans l'interface (seul le nom du channel est montré), canal Monolog `http_client` exclu des logs de prod (les requêtes vers `chat.googleapis.com?key=…&token=…` n'y figurent plus), `GOOGLE_CHAT_DSN` retiré de la configuration.

- Aligne avec **Driver 1** : partiel — une copie de la base donne les webhooks ; le scénario d'une copie seule est jugé peu probable (pas de sauvegarde exportée, base sur un volume Docker du VPS).
- Aligne avec **Driver 2** : oui.
- Aligne avec **Driver 3** : oui.

## Décision

**Option retenue : B**

Le chiffrement (A) n'apporte de protection que contre la fuite d'une base seule, puisque la clé serait sur le même serveur. Il coûte une migration (Driver 2) et une clé critique (Driver 3). Le risque restant est limité : un webhook ne permet que de poster dans un espace interne, et se régénère depuis Google Chat.

## Conséquences

**Positives**

- Aucune clé de chiffrement à gérer, aucune migration ; le transport de chaque channel se construit directement depuis la base (`App\Service\AnnouncementChannelTransportFactory`).
- Les fuites les plus probables sont fermées : affichage dans l'interface et journalisation.

**Négatives / coûts assumés**

- Quiconque obtient une copie de la base peut poster dans les espaces Google Chat de Radar.
- En cas de fuite de la base, il faut régénérer chaque webhook dans Google Chat et le remettre à jour dans Radar.
- Cette décision est à revoir le jour où une sauvegarde de la base quittera le VPS : le scénario d'une « copie seule » devient alors réaliste.

**Suites obligatoires**

_(aucune)_

## Links

- Artifact source : `forge/story/027-t-correctifs-audit-securite/plan.md` (lot E, §Alternatives écartées), `report.md`
- ADR liés : —
- Références externes : Google Chat, webhooks entrants
