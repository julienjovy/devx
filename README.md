# devx

[![Latest Version on Packagist](https://img.shields.io/packagist/v/julienjovy/devx.svg?style=flat-square)](https://packagist.org/packages/julienjovy/devx)
[![PHP Version](https://img.shields.io/badge/php-%5E8.3-blue?logo=php&style=flat-square)](https://www.php.net/)
[![License](https://img.shields.io/github/license/julienjovy/devx?style=flat-square)](LICENSE)

CLI pour prendre une machine de développement en main vite : éviter de la reparamétrer à la main, installer une stack PHP/JS en une commande, et contrôler un projet tout de suite.

## Ce qui tourne

### `scan`, `doctor`, `plan`

Lis un dépôt sans le modifier et sans afficher de valeur d'environnement.

```bash
devx scan
devx doctor
devx plan
```

`doctor` quitte avec un code non nul s'il y a un bloquant prouvé (version, binaire, extension). `--json` rend la même information pour un script.

### Alias

Écrit des fichiers d'alias Docker et kubectl, pour ne pas les refaire à la main.

```bash
devx alias:docker
devx alias:kubectl
devx alias:all
```

### `install:laragon`

Télécharge le dernier installeur Laragon. Il ne le lance pas.

```bash
devx install:laragon
```

### `fresh`

Repère le gestionnaire de paquets de la machine. Il n'installe rien.

```bash
devx fresh
```

## Pas encore là

`install` ne lance qu'une stack, `laravel-nuxt`, et la commande n'est pas terminée : elle continue si une étape échoue, et `--mode` est ignoré. Installer n'importe quelle stack PHP/JS en une ligne reste le but, pas l'état actuel.

```bash
devx install --stack=laravel-nuxt --project=my-app
```

## Installation

```bash
composer global require julienjovy/devx
devx --help
```

## Feedback

[Julien Jovy](https://github.com/julienjovy)
