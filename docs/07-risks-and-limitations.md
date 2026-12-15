# 07 — Risques et limites

## Le concept

Le risque principal n'est pas technique. C'est de construire un petit mise, un petit DDEV et un petit Composer, moins bons que les trois, pendant que le seul trou — lire un dépôt qui n'a rien adopté — reste un README généré.

L'étude ne justifie pas un outil universel. Elle justifie un rapport. Si les cinq essais réels du MVP montrent que les gens ont déjà Compose ou mise et n'ouvrent pas le rapport, on s'arrête ou on se réduit à « détecte l'outil déjà là ». C'est une issue acceptable.

## Technique

| Risque | Pourquoi | Parade |
| --- | --- | --- |
| Heuristique fausse sur un legacy | Un `composer.json` vieux ne ressemble pas au squelette actuel | Liste fermée, « non déterminé », tests de fixtures anciennes |
| Faux sentiment de santé | `vendor/` présent ≠ application up | `doctor` n'a pas le droit de dire que ça fonctionne |
| PHP requis pour diagnostiquer PHP | Cercle d'installation | Assumé. Pas de promesse « machine vierge » |
| Windows | Process, PATH, Docker Desktop vs daemon | OS du MVP, pas un portage ultérieur |
| Parse Compose / Makefile | Les deux langages sont des pièges | Détecter le fichier avant de parser. Parser peu, ou pas |
| Dérive vers `apply` | Chaque utilisateur demandera « et lance-le » | `apply` seulement après un rapport cru sur de vrais dépôts |

## Sécurité

Un dépôt cloné peut contenir un `composer.json` dont le script `post-install-cmd` est hostile, un `initializeCommand` de dev container, un `.envrc`, un Compose qui monte le socket Docker. DevX devient dangereux le jour où il lance ces fichiers pour être « utile ».

Parades non négociables : pas d'exécution au scan ; pas de valeurs de `.env` à l'écran ni dans un JSON ; pas de réseau pendant le diagnostic ; pas d'envoi du dépôt à un modèle ; confirmation par commande le jour où quelque chose s'exécute ; `--no-scripts` si Composer est un jour invoqué.

Le prototype qui interroge Packagist et propose un `composer require` va dans l'autre sens. Il ne doit pas être le modèle du MVP.

## Adoption

- **Épisodique.** Personne ne lancera DevX tous les jours. Le distribuer comme un daemon ou un plugin d'éditeur augmente le coût d'essai sans augmenter le besoin.
- **Confiance fragile.** Un bloquant inventé et l'outil est désinstallé. Mieux vaut un rapport court.
- **Concurrence par le bas.** Un bon README et un `make setup` répondent au même besoin pour une équipe qui tient son dépôt. DevX ne les remplace pas. Il les trouve.
- **Concurrence par le haut.** mise + direnv, ou DDEV, couvrent l'équipe qui a déjà décidé d'un outil. Se battre contre eux sur l'installation est perdu.
- **PHP comme canal de distribution.** Les développeurs Node n'installeront pas Composer pour un diagnostic Node. Le MVP peut assumer un public qui a déjà PHP, et le dire. Étendre le public exigera un binaire, pas plus de fonctionnalités.

## Limites assumées

DevX ne fera pas tourner un projet à lui seul dans le MVP. Il ne choisira pas entre deux outils présents. Il ne récupérera pas un secret. Il ne saura pas qu'un VPN est requis. Il ne maintiendra pas une documentation vivante. Il ne gérera pas les certificats (Symfony CLI le fait pour son propre serveur). Il ne promet pas macOS tant qu'il n'a pas été exécuté dessus.

La liste du brief (Elasticsearch, RabbitMQ, fixtures, SSL, shells) est réelle comme douleur possible. Elle n'est pas un backlog. Chaque entrée n'entre que lorsqu'un fichier du dépôt la prouve.

## Contradiction utile

« Ne pas imposer plus de configuration que les projets » interdit à DevX d'exiger un `devx.toml` pour être utile. Dès qu'une fonction a besoin de ce fichier, elle n'est plus le produit : elle est un task runner de plus. Le fichier, s'il apparaît un jour, ne peut que **réduire** des faux positifs (ignorer une clé, désigner un smoke test), jamais **débloquer** le scan.
