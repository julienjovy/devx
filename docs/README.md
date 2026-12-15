# Étude DevX — décembre 2026

Consultation des sources : 15 décembre 2026. Le code du dépôt n'a pas été modifié. Cette étude décrit un produit à construire, pas l'implémentation actuelle.

Le dépôt `julienjovy/devx` est aujourd'hui une CLI PHP 8.3 (Symfony Console) orientée Laravel + Nuxt : `install`, `doctor`, `fresh`, des alias Docker/kubectl, et un résolveur Windows Chocolatey puis winget. macOS et Linux n'y ont pas encore de gestionnaire. Ce code est un prototype, pas le périmètre recommandé.

## Réponses courtes

1. **Le problème est réel.** Remettre en route un dépôt inconnu ou mal documenté coûte des heures à des jours. Les fils Reddit cités le décrivent comme une taxe récurrente, pas comme un cas isolé. Ce ne sont pas des mesures statistiques.
2. **Le besoin prioritaire** est de savoir, avant toute installation, ce que le dépôt réclame, ce que la machine a, et quelle commande existante lancer. Les clés d'environnement manquantes et les versions de runtime dominent les récits.
3. **Le provisioning est déjà occupé.** mise, asdf, uv, Nix/devenv/Devbox, Docker, Dev Containers, DDEV, Lando, Sail, Herd et Symfony CLI installent ou isolent. Make, Task et les scripts Composer lancent ce que le dépôt a déjà nommé.
4. **La valeur qui reste** est le diagnostic sans configuration préalable, sur un dépôt qui n'a ni `mise.toml`, ni `compose.yaml`, ni `.ddev`. DevX lit, compare, explique, et délègue. Il ne réinstalle pas le monde.
5. **Positionnement recommandé :** inspecteur d'onboarding. Pas un gestionnaire d'environnements, pas une plateforme, pas un cloud IDE.
6. **Architecture :** CLI PHP modulaire. Détecteurs purs sur les fichiers, sondes système séparées, plan de commandes affiché avant toute exécution. Pas de hook de shell en v1.
7. **MVP :** `scan`, `doctor` et `plan` en lecture seule, PHP/Composer et Node d'abord, plus la détection d'un Compose ou d'un outil déjà présent (Sail, DDEV, Symfony CLI, mise).
8. **Trois fonctions qui peuvent le rendre difficile à lâcher :**
   - la cartographie d'un dépôt froid, sans fichier DevX ;
   - l'écart machine/projet, versions et noms de variables manquantes, sans afficher les secrets ;
   - le plan qui dit « ce repo a déjà un outil, lance ceci » ou « je ne sais pas », et n'exécute rien tout seul.

## Contradiction à trancher

Le cœur en PHP ne peut pas diagnostiquer une machine qui n'a pas PHP. Un paquet Composer global ne résout pas le problème qu'il prétend traiter le jour où PHP manque. Le MVP doit l'assumer : DevX s'installe là où PHP 8.3 est déjà disponible, et il signale les autres runtimes. Un binaire autonome est une question de distribution, pas une raison de réécrire l'outil.

## Documents

| Document | Contenu |
| --- | --- |
| [01-market-research.md](01-market-research.md) | État de l'art et ce qui est déjà couvert |
| [02-developer-needs.md](02-developer-needs.md) | Besoins documentés et hypothèses |
| [03-product-vision.md](03-product-vision.md) | Positionnements et recommandation |
| [04-functional-specifications.md](04-functional-specifications.md) | Modules fonctionnels |
| [05-technical-architecture.md](05-technical-architecture.md) | Architecture PHP, limites, sécurité |
| [06-mvp-roadmap.md](06-mvp-roadmap.md) | MVP, démos, critères |
| [07-risks-and-limitations.md](07-risks-and-limitations.md) | Risques et limites |
| [08-research-sources.md](08-research-sources.md) | Sources et dates |

Le PDF `docs/devx-tour-horizon.pdf` reprend ces conclusions pour une lecture hors dépôt. Il n'est pas versionné. Les fichiers Markdown restent la source.
