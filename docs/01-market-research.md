# 01 — État de l'art

Date de consultation : 15 décembre 2026. Les capacités décrites viennent des pages citées. Un chiffre publié par l'éditeur est marqué comme tel. Les outils non relus en détail sont nommés comme tels, sans fiche inventée.

Question utile pour chaque outil : **aide-t-il un dépôt qui n'a rien prévu pour lui ?**

## Gestion des versions et de l'environnement

### mise

[mise](https://mise.jdx.dev/) installe les outils d'un projet, pose des variables, lance des tâches, et peut bootstrapper une machine (paquets, dotfiles, services). Une `mise.toml` décrit le tout. `mise run` charge cette config et, sauf réglage contraire, installe les outils manquants avant la tâche. Le site indique que mise sait lire un `.nvmrc` ou un `.python-version` une fois cette lecture activée, et parle de « 1 000+ tools » : c'est un argument de l'éditeur, pas un décompte indépendant.

Limites pertinentes : il faut installer mise et accepter son modèle. Les plugins asdf hérités ne tournent pas sous Windows ([doc mise](https://mise.jdx.dev/dev-tools/backends/asdf)). Le bootstrap machine va plus loin que ce que DevX devrait faire. Inspiration : un fichier unique outils + env + tâches, et l'idée que la tâche affiche la commande qu'elle lance.

### asdf

[asdf](https://asdf-vm.com/guide/introduction.html) aligne les versions via `.tool-versions` et des plugins. Le projet se définit comme un gestionnaire de versions, pas comme un gestionnaire de paquets système : les dépendances amont restent à la charge de l'utilisateur. La doc mise sur la [migration](https://mise.jdx.dev/dev-tools/comparison-to-asdf.html) indique qu'asdf 0.16 a été réécrit en Go et que `asdf local` / `asdf global` ont cédé la place à `asdf set`. Cette information vient de mise, pas d'une page asdf relue ici.

asdf ne sait rien d'un `.env`, d'une base, ni d'une commande de boot. Il règle le problème « tout le monde n'a pas la même version », à condition que l'équipe ait déjà choisi asdf.

### uv

[uv](https://docs.astral.sh/uv/concepts/python-versions/) découvre le Python du système et peut télécharger le sien (CPython et PyPy) pour macOS, Linux et Windows. `uv python install` et `uv venv --python` fixent une version. Un `.python-version` sert de demande par défaut, avec une recherche qui s'arrête aux frontières du projet. Les versions téléchargeables sont figées par version d'uv.

uv est le contre-exemple utile : pour Python, le problème « je n'ai pas le bon runtime » a déjà un outil qui n'exige pas Docker. DevX ne doit pas le réécrire. Il peut constater `requires-python` et la présence ou l'absence d'`uv`.

### SDKMAN!

[SDKMAN!](https://sdkman.io/install/) s'installe sur macOS, Linux, et Windows via WSL ou Git Bash + MinGW. Pas d'installation native Windows ; Cygwin n'est plus supporté. C'est un gestionnaire de SDK JVM et assimilés, pas un diagnostic de dépôt.

### direnv

[direnv](https://direnv.net/) charge et décharge des variables selon le répertoire, via un `.envrc` exécuté dans un sous-shell bash, après un `direnv allow` explicite. La page le dit : sans cet accord, un dépôt cloné pourrait exécuter du code au simple `cd`. Les hooks couvrent bash, zsh, tcsh et fish. Depuis direnv 2.38.0, `layout uv` fait un `uv sync --frozen` ([stdlib](https://direnv.net/man/direnv-stdlib.1.html)).

direnv ne découvre pas un projet. Il exécute ce qu'un humain a écrit, et il a déjà tranché la question de sécurité que DevX va rencontrer : **un fichier du dépôt n'est pas fiable tant qu'il n'est pas autorisé.**

### Nix, devenv, Devbox

[Nix](https://nix.dev/install-nix.html) s'installe sur Linux (x86_64, aarch64) et macOS Apple Silicon. Les Mac Intel ne sont plus supportés depuis Nix 2.36 et Nixpkgs 26.11. Windows passe par WSL2 ; WSL1 n'est pas supporté.

[devenv](https://devenv.sh/) déclare langages, services, processus, tâches et secrets dans un `devenv.nix`. La doc d'installation couvre Linux, macOS et WSL, pas Windows natif. `devenv up` lance les processus. Le site annonce 66 langages et 43 services : chiffres de l'éditeur.

[Devbox](https://www.jetify.com/devbox) (Jetify) produit un shell isolé à partir d'un `devbox.json`, en s'appuyant sur Nix sans écrire de Nix. Le `devbox.json` et le lock sont prévus pour être commités ([quickstart](https://www.jetify.com/docs/docs/devbox/quickstart)).

Ces outils répondent à la reproductibilité, au prix d'une dépendance lourde (Nix) et d'un fichier que quelqu'un doit écrire. Ils ratent le dépôt legacy qui n'a rien de tout ça, et ils ratent Windows natif.

### nvm et les gestionnaires d'un seul langage

La doc asdf décrit elle-même nvm, n et rbenv comme l'ancien modèle : un outil, une API, un fichier de version. Les relire un par un n'apporte rien à DevX. Volta et fnm sont dans la même famille « Node seulement ». Ils restent les fichiers que DevX doit **lire** (`.nvmrc`, `.node-version`) quand un dépôt les a déjà.

## Conteneurs et environnements isolés

### Docker Compose et Dev Containers

Un `compose.yaml` est déjà une carte des services. Le [Dev Container spec](https://github.com/devcontainers/spec/blob/main/docs/specs/devcontainerjson-reference.md) ajoute une image, des features, et des commandes de cycle de vie (`initializeCommand` sur l'hôte, puis `onCreateCommand`, `updateContentCommand`, `postCreateCommand` dans le conteneur). Ce fichier **est** la procédure d'installation, quand il existe.

Il ne dit pas si l'hôte a Docker, ni pourquoi un collègue sans ce fichier n'y arrive pas. `initializeCommand` tourne sur la machine qui détient les sources : un dépôt malveillant ou simplement faux peut donc lancer une commande hôte. Même leçon que direnv.

### DDEV

[DDEV](https://docs.ddev.com/en/stable/) ouvre des environnements web locaux, documentés pour PHP et Node.js, sur macOS, Windows (WSL2 ou Docker Desktop avec backend WSL2), Linux, et GitHub Codespaces. Il exige un fournisseur Docker. La config se commit, les collègues lancent `ddev start`. Prérequis annoncés : 8 Go de RAM, 256 Go de disque. Des modes réseau WSL2 (Mirrored, VirtioProxy) ont des limites documentées, dont des coupures réseau.

DDEV est le meilleur « clone puis start » **si l'équipe a accepté Docker et DDEV**. Ce n'est pas un diagnostic de l'hôte, et ce n'est pas gratuit en infra.

### Lando

[Lando](https://docs.lando.dev/getting-started/requirements.html) est un environnement Docker plus lourd. La doc le présente comme un PaaS local, déconseillé sans machine confortable (préféré : 16 Go de RAM, 100 Go libres). Windows exige WSL2. L'installateur macOS/Windows peut installer Docker. Même famille que DDEV : utile une fois choisi, hors sujet pour un dépôt qui ne l'utilise pas.

### Laravel Sail et Herd

[Sail](https://laravel.com/docs/13.x/sail) est le Compose par défaut de Laravel, plus un script `sail`. Support : macOS, Linux, Windows via WSL2. La doc 13.x dit que les nouvelles applications Laravel incluent Sail. `sail:install` publie le Compose et modifie le `.env`. Sail suppose qu'on puisse déjà `composer require` : le cercle « pas de PHP, pas de Composer, pas de Sail » reste entier.

[Herd](https://herd.laravel.com/docs/macos/getting-started/installation) est un environnement natif, sans Docker. La page macOS exige macOS 14.6 et Apple Silicon, et affirme « more than 85,000 web developers » : chiffre de l'éditeur, non vérifié. La [doc Laravel](https://laravel.com/docs/13.x/installation) décrit aussi un installeur Windows, avec PHP, nginx, Node, et des domaines `.test`. Herd Pro ajoute MySQL, Postgres, Redis, mail et logs. Herd est un produit Laravel, GUI, payant sur une partie des services. Ce n'est pas un inspecteur de dépôts arbitraires.

### Vagrant

Non relu en détail dans cette passe. C'est une VM, donc l'inverse de la contrainte « pas d'infra lourde ». Pas une piste pour le MVP.

## Lancement de commandes

Make est disponible partout où un POSIX l'est, et pénible sous Windows natif. Un `Makefile` vivant vaut mieux qu'une doc, parce qu'il casse quand on l'oublie. Il ne se écrit pas tout seul.

[Task](https://taskfile.dev/) est un lanceur YAML (Taskfile), avec dépendances et support Windows. Un exemple public Symfony montre le motif réel : `docker compose`, `symfony serve`, fixtures, et des tâches sautées si le lock n'a pas changé ([jmsche, 2020](https://jmsche.fr/en/blog/my-taskfile-configuration-for-symfony)). L'article date de 2020 ; il illustre l'usage, pas l'API actuelle.

mise tasks couvre le même besoin avec les outils et l'env dans le même fichier. Les scripts Composer (`composer.json` clé `scripts`) sont le runner que les projets PHP ont déjà.

Just ([just.systems](https://just.systems/)) et Earthly sont dans la même zone « quelqu'un a déjà écrit les commandes ». Leur manuel n'a pas été relu ici. Aucun de ces outils ne déduit un boot à partir d'un dépôt silencieux.

## Onboarding distant et catalogues

[GitHub Codespaces](https://docs.github.com/en/codespaces) s'appuie sur un dev container. Un comparatif relu le 9 décembre 2026 ([Treq](https://treq.dev/compare/cloud-development-environments/)) rapporte, d'après la page de facturation GitHub, 120 heures et 15 Go-mois offerts sur un compte Free, puis 0,18 USD/heure pour une machine 2 cœurs. Ce sont des chiffres d'une page tierce qui cite GitHub ; ils n'ont pas été recontrôlés sur la page de prix GitHub dans cette étude.

[Ona](https://ona.com/stories/ona-core-shutdown), ex-Gitpod, a fermé Ona Cloud le 31 octobre 2026. L'annonce officielle dit que les environnements ne migrent pas seuls vers Codex, et que les nouveaux inscrits étaient déjà fermés. La doc actuelle indique qu'Ona Cloud n'est plus disponible et que les organisations Enterprise peuvent garder des runners dans leur propre AWS ou GCP. Un cloud IDE n'est donc pas un socle stable pour DevX, et il ne répond pas au développeur qui doit faire tourner le projet **sur sa machine**.

Coder et DevPod apparaissent dans les mêmes comparatifs comme self-hosted ou client Dev Container. Pas relus au-delà de ces pages.

[Backstage](https://backstage.io/docs/features/software-catalog/) catalogue la propriété des logiciels d'une entreprise à partir de YAML commités. TechDocs publie de la documentation Markdown. C'est de la découverte organisationnelle, pas un boot local. Le chiffre « 5000+ documentation sites » sur la page TechDocs est celui de Spotify pour son usage interne.

## Écosystème PHP

[Symfony CLI](https://symfony.com/doc/current/setup/symfony_cli.html) fournit un serveur local (HTTPS, HTTP/2, certificats, proxy de domaines), choisit le PHP via `.php-version`, et proxy `symfony composer` / `symfony console` vers cette version. La doc dit aussi que `symfony proxy` et Docker peuvent s'intégrer, et que le serveur sert **n'importe quelle application PHP**, pas seulement Symfony. Il gère des processus longs (`symfony run`). Il ne détecte pas un `.env` incomplet et n'installe pas les extensions manquantes.

[PHP Monitor](https://github.com/nicoverbruggen/phpmon) est une app macOS (13.5+, Apple Silicon et Intel) branchée sur Homebrew et, pour une partie des fonctions, Laravel Valet. En septembre 2023, l'auteur écrivait qu'il n'y avait pas de plan Windows, Valet étant macOS seulement ([discussion](https://github.com/nicoverbruggen/phpmon/discussions/262)). Le README actuel décrit toujours macOS uniquement. Gratuit, dons bienvenus.

Composer reste le point de vérité PHP : contrainte `php`, extensions `ext-*`, scripts, et `config.platform` pour mentir utilement à la résolution. DevX doit lire ce fichier, pas le remplacer. Schéma : [getcomposer.org/doc/04-schema.md](https://getcomposer.org/doc/04-schema.md).

## Ce qui est déjà résolu, et ce qui ne l'est pas

| Besoin | Déjà bien couvert par | Trou |
| --- | --- | --- |
| Même version de runtime | mise, asdf, uv, `.php-version` + Symfony CLI | Savoir quelle version le dépôt demande quand aucun de ces fichiers n'existe, ou quand plusieurs se contredisent |
| Environnement reproductible | Nix, devenv, Devbox, Docker, DDEV | Dépôt sans aucun de ces fichiers ; Windows natif sans Docker |
| Variables par répertoire | direnv, mise `[env]`, `.env` | Liste des clés manquantes sans exécuter de script et sans afficher les valeurs |
| Commandes de boot | Make, Task, mise tasks, Composer scripts, `postCreateCommand` | Les déduire quand elles ne sont écrites nulle part |
| Boot PHP « clone et go » | Sail, DDEV, Herd, Symfony CLI | Uniquement après avoir choisi l'outil et pouvoir l'installer |
| Doc d'entreprise | Backstage TechDocs | N'aide pas le soir où le README ment |

Le marché n'a pas besoin d'un autre installeur de PHP. Il a besoin d'un lecteur qui, sur un dépôt froid, dit ce qui est déjà là, ce qui manque, et quel outil existant prendre.
