# devx

[![Latest Version on Packagist](https://img.shields.io/packagist/v/julienjovy/devx.svg?style=flat-square)](https://packagist.org/packages/julienjovy/devx)
[![PHP Version](https://img.shields.io/badge/php-%5E8.3-blue?logo=php&style=flat-square)](https://www.php.net/)
[![License](https://img.shields.io/github/license/julienjovy/devx?style=flat-square)](LICENSE)

A CLI to get a development machine under control quickly: skip hand-tuning, install a PHP/JS stack in one command, and inspect a project right away.

## What runs today

### `scan`, `doctor`, `plan`

Read a repository without modifying it and without printing environment values.

```bash
devx scan
devx doctor
devx plan
```

`doctor` exits with a non-zero status when it proves a blocker (version, binary, or extension). `--json` prints the same report for a script.

### Aliases

Write Docker and kubectl alias files so you do not recreate them by hand.

```bash
devx alias:docker
devx alias:kubectl
devx alias:all
```

### `install:laragon`

Download the latest Laragon installer. It does not run it.

```bash
devx install:laragon
```

### `fresh`

Detect the package manager on this machine. It installs nothing.

```bash
devx fresh
```

### `update`

Update the global Composer install of devx. It does not change the current directory.

```bash
devx update
```

## Not there yet

`install` only starts one stack, `laravel-nuxt`, and the command is unfinished: it continues after a failed step, and `--mode` is ignored. Installing any PHP/JS stack in one line is the goal, not the current behavior.

```bash
devx install --stack=laravel-nuxt --project=my-app
```

## Installation

```bash
composer global require julienjovy/devx
devx --help
```

Make sure your global Composer bin directory is in your `$PATH`:

- **Linux/macOS**:

  ```bash
  export PATH="$HOME/.config/composer/vendor/bin:$PATH"
  ```

- **Windows (PowerShell)**:

  ```powershell
  set PATH=%APPDATA%\Composer\vendor\bin;%PATH%
  ```

## Feedback

[Julien Jovy](https://github.com/julienjovy)
