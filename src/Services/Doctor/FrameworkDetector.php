<?php

namespace App\Services\Doctor;

class FrameworkDetector
{
    /**
     * More specific packages first (Nuxt before Vue, Next before React).
     *
     * @var array<string, string>
     */
    private const JAVASCRIPT_FRAMEWORKS = [
        'nuxt' => 'nuxt',
        'next' => 'next',
        '@angular/core' => 'angular',
        'react' => 'react',
        'vue' => 'vue',
        'svelte' => 'svelte',
    ];

    public static function detect(array $require): ?string
    {
        if (isset($require['laravel/framework'])) {
            return 'laravel';
        }

        if (isset($require['symfony/framework-bundle'])) {
            return 'symfony';
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $dependencies  package.json dependencies and devDependencies
     */
    public static function detectJavascript(array $dependencies): ?string
    {
        foreach (self::JAVASCRIPT_FRAMEWORKS as $package => $framework) {
            if (array_key_exists($package, $dependencies)) {
                return $framework;
            }
        }

        return null;
    }
}
