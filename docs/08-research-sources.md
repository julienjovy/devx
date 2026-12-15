# 08 — Sources

Consultées le 15 décembre 2026, sauf mention. « Officiel » veut dire documentation du projet. Les pages d'éditeurs contiennent aussi du discours commercial : les chiffres qui en viennent ne sont pas des mesures indépendantes.

## Runtimes et environnements

| Source | Type | Intérêt pour l'étude |
| --- | --- | --- |
| https://mise.jdx.dev/ | Officiel | Outils, env, tâches, bootstrap, lecture de `.nvmrc` / `.python-version` |
| https://mise.jdx.dev/tasks/ | Officiel, page datée 22 nov. 2026 dans l'index | `mise run` installe les outils manquants sauf réglage contraire |
| https://mise.jdx.dev/environments/ | Officiel | `[env]`, secrets évoqués, pas de lecture de secret par DevX |
| https://mise.jdx.dev/dev-tools/comparison-to-asdf.html | Officiel mise, 8 oct. 2026 | Différences asdf / mise, mention d'asdf 0.16 en Go |
| https://mise.jdx.dev/dev-tools/backends/asdf | Officiel mise | Plugins asdf non utilisés sur Windows |
| https://asdf-vm.com/guide/introduction.html | Officiel | asdf = versions, pas paquets système |
| https://docs.astral.sh/uv/concepts/python-versions/ | Officiel, page datée 14 oct. 2026 | uv installe CPython/PyPy sur macOS, Linux, Windows |
| https://sdkman.io/install/ | Officiel | Unix, WSL, Git Bash ; pas de Windows natif |
| https://direnv.net/ | Officiel | Chargement de `.envrc`, allow explicite |
| https://direnv.net/man/direnv.1.html | Officiel | Modèle de menace : un repo ne doit pas s'exécuter au `cd` |
| https://direnv.net/man/direnv-stdlib.1.html | Officiel | `layout uv` depuis direnv 2.38.0 |
| https://nix.dev/install-nix.html | Officiel | Linux, macOS Apple Silicon ; Mac Intel arrêtés ; Windows = WSL2 |
| https://devenv.sh/ et https://devenv.sh/getting-started/ | Officiel | Nix, services, `devenv up` ; install Linux, macOS, WSL |
| https://www.jetify.com/devbox et https://www.jetify.com/docs/docs/devbox/quickstart | Éditeur | `devbox.json` + lock, Nix sans langage Nix |
| https://github.com/cachix/devenv/issues/43 | Discussion, 2022 | Comparaison historique devenv / Devbox par l'auteur de devenv. Pas un état 2026 |

## Conteneurs et PHP

| Source | Type | Intérêt |
| --- | --- | --- |
| https://github.com/devcontainers/spec/blob/main/docs/specs/devcontainerjson-reference.md | Spec | Lifecycle, `initializeCommand` sur l'hôte |
| https://docs.ddev.com/en/stable/ | Officiel, contenu indexé avec une mention 8 avr. 2026 | PHP et Node, Docker obligatoire, prérequis, WSL2 |
| https://docs.lando.dev/getting-started/requirements.html | Officiel | Prérequis matériels, WSL2, Docker |
| https://laravel.com/docs/13.x/sail | Officiel Laravel | Sail = Compose + script, macOS, Linux, Windows via WSL2 |
| https://laravel.com/docs/13.x/installation | Officiel Laravel | Herd macOS et Windows, Herd Pro |
| https://herd.laravel.com/docs/macos/getting-started/installation | Éditeur | macOS 14.6, Apple Silicon seulement sur cette page ; chiffre « 85,000 » non vérifié |
| https://symfony.com/doc/current/setup/symfony_cli.html | Officiel | Serveur, `.php-version`, `symfony composer` |
| https://symfony.com/doc/current/setup.html | Officiel | PHP 8.4+ pour Symfony courant ; le serveur CLI sert toute app PHP |
| https://github.com/nicoverbruggen/phpmon | Officiel | macOS 13.5+, Valet, extensions |
| https://github.com/nicoverbruggen/phpmon/discussions/262 | Auteur, 11 sep. 2023 | Pas de plan Windows à cette date. Non contredit par le README actuel, pas reconfirmé par une déclaration 2026 |
| https://getcomposer.org/doc/04-schema.md | Officiel | Schéma `require`, `ext-*`, scripts, platform |

## Plateformes et runners

| Source | Type | Intérêt |
| --- | --- | --- |
| https://ona.com/stories/ona-core-shutdown | Officiel, 13 oct. 2026 | Fermeture d'Ona Cloud le 31 oct. 2026 |
| https://ona.com/docs/ona/runners/ona-cloud | Officiel | Cloud retiré ; runners Enterprise AWS/GCP |
| https://treq.dev/compare/cloud-development-environments/ | Tiers, 9 déc. 2026 | Codespaces, Coder, DevPod, tarifs Codespaces cités de GitHub et non recontrôlés ici |
| https://backstage.io/docs/features/software-catalog/ | Officiel | Catalogue d'ownership, pas un boot local |
| https://backstage.io/docs/features/techdocs/ | Officiel | Docs-as-code ; chiffre Spotify interne |
| https://taskfile.dev/ | Projet | Runner YAML. API non relue ligne à ligne |
| https://jmsche.fr/en/blog/my-taskfile-configuration-for-symfony | Retour, 18 nov. 2020 | Usage réel Task + Symfony + Docker. Ancien |
| https://just.systems/ | Projet | Cité comme runner voisin. Manuel non relu |

## Retours développeurs

| Source | Type | Intérêt |
| --- | --- | --- |
| https://www.reddit.com/r/AskProgramming/comments/1u78r6x/how_do_you_all_handle_onboarding_new_devs_onto_an/ | Fil, 16 juin 2026 | Doc périmée, 2–3 jours cités par l'auteur, parade « un chemin testé » |
| https://www.reddit.com/r/developers/comments/1kduq2u/the_worst_developer_onboarding_experience_ive_had/ | Fil, 3 mai 2025 | Onboarding = demander à quelqu'un |
| https://www.reddit.com/r/developersIndia/comments/1oox5sa/how_painful_is_onboarding_a_new_dev_on_your_team/ | Fil, 5 nov. 2025 | Compose, Make, scripts ; anecdote Node / `.env` |

Ces fils ne sont pas un échantillon. Ils servent à ne pas inventer des douleurs que personne ne raconte, et à séparer ça des hypothèses du brief.

## Non couvert en détail

Volta, fnm, nvm (renvoyés au constat d'asdf : un gestionnaire par langage), Vagrant, Earthly, JetBrains Gateway, la page de prix GitHub Codespaces elle-même, le manuel complet de Task et de Just. Les élargir ne change la recommandation que si l'un d'eux fait déjà un diagnostic sans configuration. Rien dans les pages lues ne le montre ; ce n'est pas une preuve qu'aucun outil au monde ne le fait.
