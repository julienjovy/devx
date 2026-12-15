# 06 — MVP et feuille de route

## Intention

Un développeur clone un dépôt PHP ou Node qu'il ne connaît pas, lance une commande, et obtient un rapport vrai. Il ne gagne pas un environnement tout fait. Il gagne de ne plus deviner la première commande.

Si le rapport est faux, le MVP a échoué, même s'il est riche.

## Dedans

1. **`devx scan`** — carte en lecture seule (module A), texte et `--json`.
2. **`devx doctor`** — écart machine (module B) pour PHP, Composer, Node, npm, et la présence de Docker si un Compose est détecté. Clés `.env.example` manquantes, noms seulement. Code de sortie non nul s'il y a un bloquant. `--no-interaction` est le mode normal : il n'y a pas de question.
3. **`devx plan`** — liste des commandes recommandées, non exécutées, avec l'effet de chacune. Si Sail, DDEV, mise, un dev container ou Symfony CLI est détecté, la première ligne est la leur.
4. **Preuves** sur chaque finding.
5. **« Non déterminé »** dès que la règle ne s'applique pas.
6. **Tests** sur des arborescences fixtures, sans réseau. Une sonde PHP réelle en test d'intégration local, marquée comme telle.

Langages du MVP : PHP (Composer, `ext-*`, `.php-version`) et Node (`engines`, `packageManager`, `.nvmrc` / `.node-version`). Compose : détection du fichier et des noms de services si le parse est simple, sinon détection du fichier seul plutôt qu'un parse à moitié faux.

OS annoncés : Windows natif et Linux, parce qu'ils sont testables dans la CI habituelle. macOS : même code, non promis tant qu'il n'y a pas eu un essai réel. WSL2 traité comme Linux.

Intégrations : aucune API. Les seuls processus sont `php`, `composer`, `node`, `npm`, `docker` en `--version` / `version`. Pas de winget, pas de brew, pas de Packagist.

## Dehors

- `apply`, migrations, fixtures, copie de `.env` ;
- installation de runtimes et d'extensions ;
- Python, Go, Java, au-delà d'une ligne « manifest vu, non diagnostiqué » ;
- hook de shell, alias, Laragon, Herd ;
- IA ;
- documentation générée commitée ;
- réparation du prototype `install` (Fortify + Passport + migrate). On n'étend pas cette commande. On cesse de la présenter comme le boot universel. La réécrire est un chantier d'après, seulement si `plan` a prouvé qu'un boot Laravel déterministe existe.

## Scénarios de démo

Les dépôts sont des fixtures ou des clones jetables. Succès = le rapport, pas un site qui s'affiche.

1. **Laravel récent avec `.env.example` et `composer.json`.** `doctor` liste les clés manquantes, la contrainte PHP, et `php artisan` comme commande du projet, sans lancer `migrate`. Si `vendor/` manque, le plan dit `composer install` et rappelle que les scripts Composer ne seront pas lancés par DevX.
2. **Symfony ancien.** `require.php` figé, `.php-version` absent ou contradictoire. `doctor` montre les deux contraintes s'il y en a deux, et le PHP du PATH. Il ne propose pas de télécharger PHP.
3. **Node avec `compose.yaml`.** `scan` nomme les services écrits dans le fichier. `doctor` dit si `node` satisfait `engines` et si le daemon Docker répond. Le plan dit `docker compose up -d` comme action non lancée. Il ne construit pas les images.
4. **Dépôt sans README utile.** Le rapport ne se plaint pas du README. Il dit ce que les manifests prouvent, et « pas de commande de boot identifiée » si aucun script `dev` ou `start` n'existe.
5. **Deux machines.** Même fixture, deux PATH (PHP 8.2 vs 8.3). Les JSON diffèrent sur le finding de version et sur rien d'autre. C'est le scénario « chez moi oui ». Il se démontre par les fixtures, pas par une anecdote.

Scénario d'échec assumé, à montrer tel quel : un dépôt Python seul. Sortie : `pyproject.toml` vu, diagnostic Python non disponible, code de sortie 0 s'il n'y a pas de bloquant dans un écosystème supporté. Inventer un `uv sync` serait une régression.

## Critères de réussite

- Sur les fixtures, zéro finding sans preuve.
- Aucun test ne crée de fichier dans la fixture.
- Un dépôt avec DDEV ne produit pas un plan `composer install` comme première action.
- Temps : `doctor` reste sous quelques secondes hors timeouts de binaires absents. Les binaires absents expirent vite.
- Un développeur qui n'est pas l'auteur, sur un dépôt réel de son choix, dit si le premier bloquant du rapport était le bon. Cinq essais suffisent. On note les faux positifs un par un. Pas de pourcentage inventé.
- Il relance l'outil la semaine suivante sur un autre dépôt. S'il ne le fait pas, le MVP n'est pas encore utile : on corrige la vérité du rapport avant d'ajouter un module.

## Après le MVP, dans l'ordre

1. Corriger les faux positifs des cinq essais réels.
2. Python via lecture de `requires-python` et présence d'`uv`, toujours sans l'invoquer pour installer.
3. `apply` limité à deux actions non destructives : `composer install --no-scripts`, `npm ci`. Toujours confirmées. Journal des codes de retour.
4. Seulement ensuite, copie de `.env.example` si `.env` absent.
5. Jamais dans la même étape : migrations, seed, installation système, IA.

Le prototype actuel (`doctor` interactif, suggestions Packagist, `install` Laravel+Nuxt) peut rester le temps du MVP, à condition de ne pas être le chemin qu'on démontre. Le nouveau chemin est `scan` / `doctor` / `plan`.
