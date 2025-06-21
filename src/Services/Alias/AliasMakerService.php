<?php

namespace App\Services\Alias;

use App\Utils\Path;
use App\Utils\Shell;
use Symfony\Component\Console\Style\StyleInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\Process;

abstract class AliasMakerService implements AliasMakerInterface
{
    protected static string $name;

    protected static array $potentialAliasFiles = [
        '.bashrc',
        '.bash_profile',
        '.profile',
        '.zshrc',
        '.zprofile',
        '.aliases',
        '.bash_aliases',
        '.zsh_aliases',
        '.config/fish/config.fish',
        '.devx_kubectl_aliases',
    ];

    /**
     * @return string
     */
    protected static function getHome(): string
    {
        return getenv('HOME') ?: getenv('USERPROFILE') ?: throw new \RuntimeException('Unable to determine the home directory');
    }

    /**
     * @return array|string[]
     */
    protected static function getPotentialAliasFiles(): array
    {
        return self::$potentialAliasFiles;
    }

    /**
     * @return string
     */
    public static function getName(): string
    {
        return static::$name;
    }

    /**
     * @param string $command
     * @param array $aliases
     * @param array $seen
     * @return string
     */
    protected static function resolveAliasCommand(string $command, array $aliases, array $seen = []): string
    {
        if (in_array($command, $seen, true)) {
            return $command;
        }

        $parts = explode(' ', $command);
        if (empty($parts)) {
            return $command;
        }
        $first = $parts[0];
        $rest = array_slice($parts, 1);

        if (isset($aliases[$first])) {
            $seen[] = $first;
            $resolved = self::resolveAliasCommand($aliases[$first]['command'], $aliases, $seen);

            return trim($resolved.' '.implode(' ', $rest));
        }

        return $command;
    }

    /**
     * @param SymfonyStyle $io
     * @return void
     */
    protected static function checkForAliases(SymfonyStyle $io): void
    {
        $finder = new Finder;
        $finder->in(self::getHome())
            ->depth('== 0')
            ->files()
            ->ignoreDotFiles(false)
            ->filter(fn (\SplFileInfo $file) => in_array($file->getFilename(), self::getPotentialAliasFiles(), true));

        $allAliases = [];

        foreach ($finder as $file) {
            $path = $file->getRealPath();
            $lines = @file($path);

            if (! $lines) {
                continue;
            }

            foreach ($lines as $line) {
                if (preg_match('/^\s*alias\s+([a-zA-Z0-9_\-]+)=["\'](.+)["\']/', $line, $matches)) {
                    $allAliases[$matches[1]] = [
                        'command' => $matches[2],
                        'path' => $file->getFilename(),
                    ];
                }
            }
        }

        $aliases = [];

        foreach ($allAliases as $alias => $data) {
            $visited = [];
            if (self::isToolRelatedAlias($alias, $allAliases, $visited)) {
                $resolved = self::resolveAliasCommand($data['command'], $allAliases);

                $aliases[] = [
                    'alias' => $alias,
                    'path' => $data['path'],
                    'command' => "<comment>$resolved</comment>",
                ];
            }
        }

        if (! empty($aliases)) {
            $io->table(['Alias', 'File', 'Command'], $aliases);
            $io->writeln('<comment>'.ucfirst(self::getName()).'-related aliases found</comment>');
//            $io->confirm('Do you want to continue?', false);
        } else {
            $io->writeln('<info>No ' . ucfirst(self::getName()) .  'related aliases found.</info>');
        }
    }

    /**
     * @param StyleInterface $io
     * @return void
     */
    public static function generateAliasFile(StyleInterface $io): void
    {
        static::checkForAliases($io);

        $aliasFile = static::getHome() . '/.devx_'.static::getName().'_aliases';
        $resourceFile = Path::resourcePath('.'.static::getName().'_aliases.sh', 'aliases');


        if (! file_exists($aliasFile)) {
            $io->writeln(sprintf('<info>Generating aliases for %s in file: %s</info>', static::$name, $aliasFile));
            copy($resourceFile, $aliasFile);
            if($io->confirm("Do you want to source " . $aliasFile . "?", false)) {

                var_dump(Process::fromShellCommandline("source $aliasFile")->run());
                die();+
            }
        } else {
            $io->writeln(sprintf('<comment>Alias file %s already exists</comment>', $aliasFile));
        }
    }

    /**
     * @param string $alias
     * @param array $aliases
     * @param array $visited
     * @return bool
     */

    private static function isToolRelatedAlias(string $alias, array $aliases, array &$visited): bool
    {
        if (isset($visited[$alias]) || ! isset($aliases[$alias])) {
            return false;
        }

        $visited[$alias] = true;
        $command = $aliases[$alias]['command'];

        if (str_starts_with($command, self::getName())) {
            return true;
        }

        foreach (array_keys($aliases) as $otherAlias) {
            // If the command calls another alias (naively — could be improved with token parsing)
            if (preg_match('/\b'.preg_quote($otherAlias, '/').'\b/', $command)) {
                if (self::isToolRelatedAlias($otherAlias, $aliases, $visited)) {
                    return true;
                }
            }
        }

        return false;
    }
}
