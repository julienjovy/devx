<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "uses()" function to bind a different classes or traits.
|
*/

// uses(Tests\TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function devx_fixture(array $files): string
{
    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'devx-'.bin2hex(random_bytes(6));
    mkdir($root);

    foreach ($files as $path => $content) {
        $relative = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        $full = $root.DIRECTORY_SEPARATOR.$relative;
        $directory = dirname($full);

        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        if ($content === null) {
            if (! is_dir($full)) {
                mkdir($full, 0777, true);
            }

            continue;
        }

        file_put_contents($full, $content);
    }

    return $root;
}

function devx_tree(string $root): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    );

    foreach ($iterator as $file) {
        $relative = substr($file->getPathname(), strlen($root) + 1);
        $files[] = str_replace('\\', '/', $relative).($file->isDir() ? '/' : '');
    }

    sort($files);

    return $files;
}
