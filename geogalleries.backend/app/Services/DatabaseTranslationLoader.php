<?php

namespace App\Services;

use Illuminate\Contracts\Translation\Loader;
use Throwable;

/** Laravel's file loader, with the admin-entered translations (TranslationCatalog) merged over the files. */
class DatabaseTranslationLoader implements Loader
{
    public function __construct(private readonly Loader $files, private readonly TranslationCatalog $catalog) {}

    public function load($locale, $group, $namespace = null)
    {
        $lines = $this->files->load($locale, $group, $namespace);
        if ($namespace !== null && $namespace !== '*') {
            return $lines; // package translations are never edited
        }
        try {
            $overrides = $this->catalog->overrides($locale)[$group] ?? [];
        } catch (Throwable $e) {
            report($e); // database not ready (fresh install, migrations): the files still work

            return $lines;
        }
        if ($group === '*') {
            return array_merge($lines, $overrides);
        }
        foreach ($overrides as $key => $value) {
            TranslationCatalog::setLine($lines, (string) $key, $value);
        }

        return $lines;
    }

    public function addNamespace($namespace, $hint)
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->files->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->files->namespaces();
    }
}
