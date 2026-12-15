# 04 — Spécifications fonctionnelles

Les modules sont décrits pour le produit cible. Le MVP n'en réalise qu'une partie, indiquée dans [06-mvp-roadmap.md](06-mvp-roadmap.md). Rien ici n'est implémenté.

Chaque affirmation de DevX doit porter sa preuve : chemin de fichier, clé, ou sortie de commande. Sans preuve, la phrase est « non déterminé ».

## A. Découverte (`scan`)

Lecture seule du répertoire. Aucune commande du projet n'est exécutée. Aucun fichier n'est écrit.

DevX produit une carte :

- manifests : `composer.json`, `composer.lock`, `package.json`, `pnpm-lock.yaml`, `yarn.lock`, `package-lock.json`, `pyproject.toml`, `go.mod`, `Cargo.toml` quand ils sont présents ;
- versions demandées quand le fichier les écrit : contrainte Composer `php`, `engines` Node, `packageManager`, `.php-version`, `.nvmrc`, `.node-version`, `.python-version` ;
- extensions PHP demandées via `ext-*` ;
- frameworks seulement si une dépendance le prouve (`laravel/framework`, `symfony/framework-bundle`, `nuxt`, `next`, `vue`, `react`, et une liste fermée). Pas de devinette sur le style du code ;
- services seulement s'ils sont déclarés : services d'un Compose, services DDEV, image Sail. Pas d'« il faut probablement Redis » ;
- commandes déjà écrites : scripts Composer, scripts npm, cibles d'un Makefile ou d'un Taskfile si le fichier est là (le MVP peut se limiter à les lister, pas à parser Make) ;
- outil d'environnement déjà choisi : `compose.yaml` / `docker-compose.yml`, `.ddev/`, `vendor/bin/sail` ou `compose.yaml` publié par Sail, `.devcontainer/`, `mise.toml`, `.tool-versions`, `devbox.json`, `devenv.nix`, `symfony.lock` ou binaire attendu. La détection est un fichier, pas une impression.

Monorepo : la carte visite les manifests trouvés à une profondeur bornée (MVP : racine + un niveau). Au-delà, « non parcouru ».

Sortie humaine et sortie JSON. Le JSON est le contrat pour la CI.

## B. Diagnostic (`doctor`)

Compare la carte à la machine. N'installe rien. N'imprime aucune valeur de variable, seulement des noms.

| Constat | Preuve |
| --- | --- |
| Binaire absent ou version incompatible | `php -v`, `node -v`, `composer -V`, `docker version` comparés à la contrainte lue. Si la contrainte est une plage illisible, « non comparé ». |
| Extension PHP absente | `php -m` contre `ext-*`. Si le `php` du PATH n'est pas celui du projet, le dire. |
| Clé absente | noms présents dans `.env.example` (ou `.env.dist`) et absents de `.env`. Si l'exemple n'existe pas, « pas d'exemple, comparaison impossible ». |
| Docker | si un Compose existe : daemon injoignable, fichier présent. Ne pas déclarer un service « down » sans `docker compose ps`, et ne pas lancer ce ps sans l'avoir annoncé. |
| Conflit | `.php-version` et `require.php` incompatibles : les deux sont montrés, DevX ne choisit pas. |
| Outil déjà là | « Ce dépôt utilise DDEV. Diagnostic hôte limité. Commande suivante : `ddev start`. » |

Niveaux : bloquant (la contrainte lue n'est pas satisfaite), attention (fichier attendu absent, sans preuve que c'est obligatoire), info. Le code de sortie est non nul s'il existe au moins un bloquant. En `--no-interaction`, aucune question.

`doctor` ne conclut pas que l'application fonctionne.

## C. Plan (`plan`)

Liste ordonnée d'actions, chacune avec :

- la commande exacte ;
- l'outil qui la porte (Composer, npm, Docker, mise, DDEV, Symfony CLI, humain) ;
- l'effet (lecture, écriture de dépendances, écriture de `.env`, destruction possible) ;
- si DevX accepte de la lancer plus tard, ou si elle reste manuelle.

Exemples de plan, pas une liste fermée :

- `composer install` quand `composer.json` et un PHP compatible sont là ;
- `npm ci` quand un lock npm est là, sinon `npm install` marqué « modifie le lock » ;
- copier `.env.example` vers `.env` seulement si `.env` est absent, marqué écriture ;
- `docker compose up -d` marqué « démarre des conteneurs », jamais implicite ;
- migrations et fixtures marquées **destructives ou irréversibles**, jamais dans le flux par défaut.

Le plan s'arrête à la première inconnue bloquante au lieu d'inventer la suite. Relancer `plan` est idempotent : il ne fait qu'afficher.

L'exécution (`devx apply`) n'est pas le MVP. Quand elle existera : une action à la fois, confirmation, journal, arrêt au premier code non nul, pas de « succès » global si une étape a échoué. Pas de retour arrière magique. Les actions destructives restent opt-in même dans `apply`.

## D. Vérification (`verify`)

Hors MVP. Quand il existera, il ne dira « up » que sur une preuve :

- un healthcheck que le dépôt déclare (Compose `healthcheck`, route documentée, script nommé `smoke` ou `health`) ;
- une connexion base seulement si une commande du projet le permet sans afficher l'URL complète (le DSN contient souvent le mot de passe).

À défaut de preuve déclarée, `verify` dit « rien à vérifier » plutôt que de tenter un `curl` deviné sur le port 8000.

## E. Transmission (`record`)

Hors MVP, et volontairement pauvre. Un fichier généré dans le dépôt (`DEVX.md` ou équivalent) vieillit comme un README.

La forme qui vieillit moins : ne pas committer de prose. Le prochain développeur relance `devx doctor`. S'il faut une trace, c'est le JSON de la dernière exécution, daté, avec les versions des binaires, gardé local et gitignoré. Une doc commitée n'est pertinente que si une CI échoue quand `doctor` et le fichier divergent. Sans ce test, on ne génère pas de documentation.

## F. Assistance

Trois couches, dans cet ordre. On ne saute pas.

1. **Déterministe.** La carte et l'écart. Seule couche du MVP.
2. **Heuristique fermée.** Liste maintenue par DevX : `laravel/framework` implique `artisan`, pas « installe Passport ». Chaque heuristique a un test et une preuve. Si la liste ne contient pas le cas, silence.
3. **IA optionnelle.** On lui donne le JSON du diagnostic et un log que l'utilisateur colle. Elle rédige une explication. Elle ne lance rien, n'écrit rien, ne voit pas les valeurs d'environnement. Désactivée par défaut. Le texte est présenté comme une hypothèse.

L'IA n'est pas nécessaire pour que le produit soit vrai. Elle est nuisible si elle comble les trous du déterministe.

## Contrôle du développeur

Toujours vrais :

- rien n'est exécuté sans un sous-commande distinct et, hors CI, une confirmation par action à effet ;
- les secrets ne sont pas lus pour être affichés ; un `.env` n'est ouvert que pour comparer des noms de clés ;
- un script du dépôt (Composer `scripts`, `initializeCommand`, `.envrc`) est montré, pas lancé ;
- DevX peut répondre « je ne sais pas » sans code de sortie d'erreur. L'erreur est réservée aux bloquants prouvés ou à une panne de DevX lui-même.

## Cas où DevX s'arrête

- pas de manifest reconnu ;
- plusieurs outils d'environnement (DDEV et Sail) : les citer, ne pas choisir ;
- contrainte de version non parsable ;
- binaire présent mais non exécutable (permission, mauvais OS) : rapporter la sortie, ne pas réparer ;
- dépôt qui exige un secret humain (token, VPN, licence) : nommer la clé, dire que la valeur ne se déduit pas.
