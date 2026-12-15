# 05 — Architecture technique

## État du dépôt

CLI PHP `^8.3`, Symfony Console 6, Symfony Process, Filesystem, Guzzle. Point d'entrée `bin/devx`. Les commandes sont découvertes par parcours de `src/Commands`. Le métier utile est encore concentré dans les commandes (`DoctorCommand` interroge le dossier courant, lance des processus, pose des questions). Les services `Doctor` commencent à extraire le mode, la détection de framework et la lecture JSON. Ce n'est pas l'architecture cible : la détection, la sonde et l'affichage sont encore liés, et `install` enchaîne des effets de bord sans plan.

Cette étude ne modifie pas ce code. L'architecture ci-dessous est une cible pour un MVP neuf à l'intérieur du même binaire, pas une réécriture préalable.

## Forme

Une CLI. Pas de daemon, pas de serveur, pas de hook de shell. L'utilisateur lance `devx`. Le processus lit, sonde, affiche, sort.

```
bin/devx
  Commandes (scan | doctor | plan)
        |
        v
  Workspace -------- fichiers uniquement, chemins bornés au projet
        |
        +--> Detectors   purs : fichier -> faits typés
        |
        +--> Probes      effets : processus OS -> faits typés
        |
        v
  Report / Plan    seules structures que les commandes impriment
```

Règle : un detector ne lance pas de processus. Une probe ne parse pas le projet au-delà de la commande qu'on lui a donnée. Ni l'un ni l'autre n'écrit sur le disque. L'affichage ne décide pas.

Cela se teste sans Docker et sans réseau. Les probes se testent avec un faux exécuteur.

## Modules

| Module | Rôle | Dépend de |
| --- | --- | --- |
| Workspace | Racine, lecture de fichiers, refus de sortir du projet via des liens | filesystem |
| Detectors | Un par manifeste ou marqueur (`ComposerManifest`, `NpmManifest`, `ComposeFile`, `EnvExample`, `ToolMarker`) | Workspace |
| Probes | `BinaryProbe`, `PhpModulesProbe`, `DockerDaemonProbe` | Symfony Process |
| Compare | Contrainte × fait machine → finding | rien de l'OS |
| Plan | Findings → actions ordonnées, avec classe d'effet | Compare |
| Console | Texte et JSON, codes de sortie | Report |

Pas de système de plugins public au MVP. Un detector nouveau est une classe et un test. Un registre interne suffit. Un marché de plugins exécuterait du code tiers : hors sujet tant que le produit n'a pas de politique de signature.

## Compatibilité

| Environnement | MVP | Notes |
| --- | --- | --- |
| Windows natif | oui | Première cible réelle de l'auteur. Process, `where`, encodage, pas de `#!/usr/bin/env`. Les tests CI doivent en avoir un. |
| WSL2 | oui, comme un Linux | Ne pas confondre les binaires Windows et ceux de la distro. Le rapport dit lequel a répondu. |
| Linux | oui | — |
| macOS | oui | Même code de sonde que Linux, tests à prévoir. Herd et PHP Monitor y vivent ; DevX ne les pilote pas. |
| Shells | aucun en particulier | DevX n'édite pas le profil. PowerShell, bash ou zsh ne changent que la façon dont l'utilisateur invoque le phar. |
| Distant (Codespaces, SSH) | pas spécifique | Si les fichiers et les binaires sont visibles, `doctor` marche. Pas de produit « remote ». |

Les chemins passent par des API PHP (`DIRECTORY_SEPARATOR` seulement à l'affichage si nécessaire). Les commandes sondées sont des argv (`['php', '-v']`), pas une chaîne shell, pour éviter l'injection.

## PHP, honnêtement

PHP convient au cœur :

- le premier écosystème à lire est Composer ;
- JSON et les processus sont déjà dans les dépendances ;
- une CLI Symfony est assez bonne pour une commande épisodique ;
- les detectors purs sont du PHP de test, sans extension exotique.

PHP convient mal à autre chose :

- **Distribution.** `composer global require` exige PHP et Composer. Le jour où ils manquent, DevX est absent. Un phar statique (static-php-cli ou équivalent) est le seul moyen de casser ce cercle, et c'est un projet de packaging, pas une raison de changer de langage tout de suite.
- **Shims et activation de shell.** mise et direnv sont des binaires prévus pour s'accrocher au prompt. Reproduire ça en PHP serait lent à démarrer et fragile. On ne le fait pas.
- **Installer des paquets système.** winget, brew, apt ont des politiques, des droits admin, des redémarrages. Les piloter est un produit en soi. Le plan peut *afficher* `winget install …`. Il ne l'enveloppe pas au MVP.
- **PTY, couleurs Windows, processus longs.** Inutile pour scan/doctor. Le jour d'`apply`, Symfony Process suffit pour des commandes finies ; un serveur à suivre (`npm run dev`) doit rester dans le terminal de l'utilisateur.
- **Performance.** Lire un dépôt et lancer cinq `--version` est largement dans le budget. Pas besoin d'un autre langage pour ça.

Un composant non-PHP ne se justifie que pour un binaire d'installation unique, plus tard, si l'essai utilisateur montre que « installe PHP d'abord » bloque l'adoption. Pas avant d'avoir un diagnostic que les gens relancent.

Bibliothèques suffisantes au MVP : Symfony Console, Process, Filesystem, et le parseur JSON de PHP. YAML de Compose : Symfony Yaml le jour où l'on parse les services pour de vrai ; en attendant, la présence du fichier est l'information. Pas de Guzzle dans le chemin diagnostic : pas de réseau au scan.

## Sécurité

Modèle de menace : le dépôt est non fiable. Il a été cloné, pas audité.

| Action | Règle |
| --- | --- |
| Lire les sources | oui, borné à l'arbre du projet, taille max par fichier |
| Exécuter un script du dépôt | non, jamais au scan. Plus tard, seulement après accord explicite sur la commande affichée |
| `composer install` | exécute les scripts du paquet. Donc pas dans le MVP. Quand `apply` existera, `--no-scripts` par défaut, scripts montrés à part |
| Copier `.env.example` | écriture, hors MVP |
| Afficher `.env` | jamais les valeurs. Comparaison de noms. Un parseur qui « log la ligne » est un bug |
| `docker compose` | peut construire et lancer ce que le fichier dit. Affiché, pas lancé |
| Variables d'environnement du processus DevX | ne pas les dump. Ne pas les envoyer à un service |
| IA | le jour où elle existe : envoi du JSON de findings uniquement, après accord, sans `.env`. La réponse n'est pas une commande exécutable automatiquement |
| Réseau | le diagnostic n'appelle pas Packagist. Le prototype actuel qui récupère des descriptions de paquets n'a pas sa place dans `doctor` |

direnv et le Dev Container spec ont déjà documenté le même risque : un fichier du dépôt exécuté trop tôt. DevX ne sera pas le troisième outil à se faire surprendre.

Journal : stdout pour le rapport, stderr pour les pannes de DevX. Pas de fichier de log contenant l'environnement. Mode verbose : commandes sondées et codes de retour, pas leur environnement.

## Évolution

Si un jour `apply` existe, il consomme le même `Plan`. Il n'ajoute pas une deuxième façon de décider. Les detectors nouveaux (Python/uv, Go) s'ajoutent sans toucher aux probes. Les probes nouvelles (extensions par `php --ri`) s'ajoutent sans toucher aux detectors.
