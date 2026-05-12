<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Spatie\Browsershot\Browsershot;
use Symfony\Component\Process\Process;

/**
 * Builds a Browsershot instance pre-configured with this app's local Node
 * modules and an explicit Chrome path.
 *
 * Why explicit Chrome path: Puppeteer's auto-resolution sometimes fails
 * inside Browsershot's subprocess (the subprocess env strips or scopes
 * vars Puppeteer expects), giving a confusing "Could not find Chrome"
 * even though the binary is installed. Asking Node directly via
 * `puppeteer.executablePath()` always returns the truth, so we cache
 * that and pass it to Browsershot as a hard override.
 *
 * Override the resolved path with `BROWSERSHOT_CHROME_PATH` if you need
 * to point at a different Chrome (e.g. on a server where the bundled
 * binary isn't installed).
 */
class BrowsershotFactory
{
    public static function html(string $html): Browsershot
    {
        return Browsershot::html($html)
            ->setNodeModulePath(base_path('node_modules'))
            ->setChromePath(self::resolveChromePath());
    }

    private static function resolveChromePath(): string
    {
        $override = env('BROWSERSHOT_CHROME_PATH');
        if (is_string($override) && $override !== '') {
            return $override;
        }

        return Cache::rememberForever('browsershot.chrome_path', function (): string {
            $process = new Process([
                'node',
                '-e',
                "process.stdout.write(require('puppeteer').executablePath());",
            ], base_path());
            $process->setEnv([
                'PATH' => getenv('PATH').':/usr/local/bin:/opt/homebrew/bin',
            ]);
            $process->run();

            $path = trim($process->getOutput());
            if (! $process->isSuccessful() || $path === '' || ! is_file($path)) {
                throw new \RuntimeException(
                    'Unable to resolve a Chrome binary via puppeteer. Run '
                    .'`npm run puppeteer:install` or set BROWSERSHOT_CHROME_PATH.'
                    ."\nError: ".$process->getErrorOutput(),
                );
            }

            return $path;
        });
    }
}
