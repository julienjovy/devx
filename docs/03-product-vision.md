# 03 — Vision produit

## La phrase juste

« Un outil pour les faire fonctionner tous » décrit le résultat voulu : un dépôt inconnu finit par tourner. Elle décrit mal le moyen. Faire fonctionner tous les projets suppose d'installer des runtimes, des services, des bases, des certificats, sur trois OS. Ce travail est déjà découpé entre mise, uv, Docker, DDEV, Sail, Herd, Symfony CLI, Composer et npm. Le refaire est une usine à gaz, et une usine moins bonne que ces outils sur leur terrain.

La phrase opératoire :

**DevX dit ce qu'il faut pour faire fonctionner ce dépôt, sur cette machine, puis s'efface devant l'outil qui sait le faire.**

## Proposition de valeur

Sur un répertoire fraîchement cloné, sans fichier DevX :

- une carte : langages, manifests, services déclarés, commandes déjà écrites, outil d'environnement déjà choisi ;
- un écart : versions, binaires, clés d'environnement (noms seulement), daemon Docker si un Compose existe ;
- un plan : commandes explicites, dans l'ordre, avec celles que DevX refuse de lancer ;
- une preuve : le fichier et la ligne qui motivent chaque phrase.

La valeur se mesure en temps avant la première commande juste, pas en nombre de stacks supportées.

## Pourquoi l'installer plutôt que mise, Compose ou Make

Parce que ces outils ne parlent pas tant que le dépôt ne les a pas adoptés.

- Pas de `mise.toml` : mise n'a rien à installer, sauf si quelqu'un active la lecture des fichiers de version et accepte d'entrer dans son modèle.
- Pas de Compose : Docker ne sait pas qu'il faut Postgres.
- Pas de Makefile : Make ne sait pas quoi cibler.
- Un README faux : aucun de ces outils ne le contredit.

DevX se justifie sur ce dépôt-là. Si le dépôt a déjà DDEV, Sail, un dev container ou mise, la bonne sortie est « lance `ddev start` », pas un deuxième environnement. Cette délégation est le produit, pas un repli.

Démontrable : prendre trois dépôts publics, un avec Sail, un avec seulement `composer.json` et `.env.example`, un sans rien de reconnaissable. `devx doctor` doit nommer l'outil existant dans le premier, lister les manques dans le deuxième, et dire « je ne sais pas » dans le troisième. Aucune de ces trois sorties n'exige d'écrire une config DevX dans le dépôt.

## Positionnements envisagés

### A. Inspecteur d'onboarding — recommandé

- **Valeur :** lecture et écart, plan non exécuté par défaut.
- **Public :** développeur qui clone un repo qu'il ne connaît pas ; lead qui veut un rapport avant d'aider.
- **Problème :** les heures perdues quand la doc ment et qu'aucun outil d'environnement n'est en place.
- **Avantage :** ne concurrence pas mise ni DDEV ; marche sans infra ; utile le jour même sur un vieux dépôt.
- **Difficulté :** les heuristiques se trompent. Le produit doit préférer le silence à l'invention.
- **Adoption :** facile à essayer (`composer global require` ou phar), facile à jeter si le rapport est faux. La confiance se joue au premier dépôt.
- **Risque :** rester un rapport que personne ne relance. Acceptable : l'usage est épisodique.

### B. Gestionnaire d'environnements cross-OS

- **Valeur :** `devx use php 8.2` installe et sélectionne.
- **Public :** équipes sans mise ni Herd.
- **Problème déjà couvert** par mise (et uv pour Python), avec des années d'avance et un binaire qui n'exige pas PHP.
- **Difficulté :** shims, Windows, extensions PHP, désinstallation. PHP est un mauvais hôte pour ce travail.
- **Adoption :** faible face à mise, sauf à être clairement meilleur, ce qui n'est pas crédible.
- **Risque :** construire un asdf de moins bonne qualité.

### C. Orchestrateur qui exécute le boot

- **Valeur :** une commande installe, copie `.env`, migre, seed.
- **Public :** projets que l'équipe contrôle.
- **Problème :** c'est Make, Task, mise tasks, Sail, DDEV.
- **Difficulté :** irréversibilité (`migrate`, `db:wipe`), scripts Composer arbitraires, secrets.
- **Adoption :** seulement si l'équipe commit un fichier DevX. On retombe sur « il faut avoir adopté l'outil ».
- **Risque :** un demi-boot annoncé comme un succès. Le code actuel d'`install` montre déjà ce travers (Fortify, Passport et `migrate` enchaînés).

### D. Plateforme (cloud, catalogue, doc vivante)

- **Valeur :** tous les dépôts de l'entreprise, owners, docs.
- **Déjà couvert** par Backstage, et par Codespaces / dev containers pour le boot distant.
- **Adoption :** un déploiement à opérer. Contredit « pas plus de configuration que les projets ».
- **Risque :** ne jamais arriver au diagnostic local, qui est le vrai manque.

### E. Assistant IA

- **Valeur :** expliquer un log, deviner un boot.
- **Public :** dépôts sans convention.
- **Difficulté :** le modèle invente une commande plausible. Sur un legacy, c'est pire qu'un « je ne sais pas ».
- **Adoption :** haute curiosité, faible confiance pour exécuter.
- **Risque :** sécurité (le modèle propose d'exécuter un script du dépôt) et coût. À garder optionnel, après un diagnostic déterministe, et sans droit d'exécution.

## Ce que DevX n'est pas

Un orchestrateur mince **au-dessus** d'outils existants, doublé d'un diagnostic. Pas un gestionnaire d'environnements. Pas une plateforme.

Le slogan « les gouverner tous » reste vrai seulement ainsi : DevX décide **lequel** appeler, et appelle rarement lui-même.

## Conséquences des contraintes initiales

| Contrainte | Conséquence |
| --- | --- |
| Cœur PHP | Le diagnostic des fichiers est confortable (Composer, JSON, YAML). Le produit ne démarre pas sans PHP 8.3. Assumé au MVP. |
| Cross-environment | Les sondes (binaire, version, Docker, chemin) sont par OS. Le rapport, lui, ne l'est pas. |
| Projets très différents | Le MVP n'en couvre que deux familles (PHP, Node) plus Compose. Le reste doit tomber sur « détecté, non diagnostiqué ». |
| Anciens et récents | Pas d'hypothèse « il y a un lock et un `.env.example` ». Les deux absences sont des résultats, pas des erreurs de DevX. |
| Pas d'infra lourde | Docker n'est jamais exigé. S'il est là et qu'un Compose existe, on le dit. |
| Simplicité | Zéro fichier DevX obligatoire. Zéro hook de shell. Une commande. |
| Pas plus de config que le projet | Interdit un agent résident, un daemon, un compte cloud. |

La contrainte PHP et la promesse « machine vide » se contredisent. On ne la résout pas en réécrivant DevX en Rust pour le MVP. On la documente, et on évite les fonctions qui prétendent installer PHP pour pouvoir se lancer.
