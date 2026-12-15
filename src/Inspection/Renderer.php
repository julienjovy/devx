<?php

declare(strict_types=1);

namespace App\Inspection;

final class Renderer
{
    public static function scan(ProjectMap $map): string
    {
        $lines = ['Carte', 'Racine : '.$map->root, ''];
        $lines[] = 'Manifests';
        $lines = array_merge($lines, self::rows($map->manifests, static fn (array $item): string => $item['path'].' ('.$item['kind'].')'));
        $lines[] = '';
        $lines[] = 'Versions';
        $lines = array_merge($lines, self::rows($map->versions, static fn (array $item): string => $item['runtime'].' '.$item['raw'].' — '.$item['source']));
        $lines[] = '';
        $lines[] = 'Frameworks';
        $lines = array_merge($lines, self::rows($map->frameworks, static fn (array $item): string => $item['name'].' — '.$item['source'].' '.$item['package']));
        $lines[] = '';
        $lines[] = 'Services';

        if ($map->composes === []) {
            $lines[] = '  aucun';
        }

        foreach ($map->composes as $compose) {
            $names = $compose['determined'] ? (implode(', ', $compose['names']) ?: 'aucun') : 'non déterminé';
            $lines[] = '  '.$compose['file'].' : '.$names;
        }

        $lines[] = '';
        $lines[] = 'Outils';
        $lines = array_merge($lines, self::rows($map->tools, static fn (array $item): string => $item['id'].' — '.$item['source']));
        $lines[] = '';
        $lines[] = 'Scripts';
        $lines = array_merge($lines, self::rows($map->scripts, static fn (array $item): string => $item['runner'].' '.$item['name'].' — '.$item['command']));
        $lines[] = '';
        $lines[] = $map->toArray()['limit'];

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  list<Finding>  $findings
     */
    public static function doctor(array $findings): string
    {
        if ($findings === []) {
            return "Aucun constat.\n";
        }

        $lines = [];

        foreach ($findings as $finding) {
            $level = match ($finding->severity) {
                Severity::Blocker => 'bloquant',
                Severity::Warning => 'attention',
                Severity::Info => 'info',
            };
            $state = $finding->determined ? '' : ' non déterminé';
            $lines[] = $level.$state.' — '.$finding->message;
            $lines[] = '  preuve : '.self::evidence($finding->evidence);
        }

        return implode("\n", $lines)."\n";
    }

    public static function plan(Plan $plan): string
    {
        $lines = ['Plan'];

        if ($plan->stoppedBecause !== null) {
            $lines[] = 'Arrêté : '.$plan->stoppedBecause;
        }

        if ($plan->actions === []) {
            $lines[] = 'Aucune commande suivante.';
        }

        foreach ($plan->actions as $index => $action) {
            $lines[] = ($index + 1).'. '.($action->command ?? '(commande non déterminée)');
            $lines[] = '   outil : '.$action->tool;
            $lines[] = '   effet : '.$action->effect;
            $lines[] = '   '.$action->note;
            $lines[] = '   preuve : '.self::evidence($action->evidence);
        }

        $lines[] = $plan->bootNote;

        if ($plan->bootCommand !== null) {
            $lines[] = 'Boot : '.$plan->bootCommand;
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function json(array $payload): string
    {
        return json_encode(
            $payload,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        )."\n";
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  callable(array<string, mixed>): string  $format
     * @return list<string>
     */
    private static function rows(array $rows, callable $format): array
    {
        if ($rows === []) {
            return ['  aucun'];
        }

        return array_map(static fn (array $row): string => '  '.$format($row), $rows);
    }

    /**
     * @param  list<Evidence>  $evidence
     */
    private static function evidence(array $evidence): string
    {
        $parts = [];

        foreach ($evidence as $item) {
            $parts[] = $item->detail === null || $item->detail === ''
                ? $item->source
                : $item->source.' ('.$item->detail.')';
        }

        return $parts === [] ? 'aucune' : implode(' ; ', $parts);
    }
}
