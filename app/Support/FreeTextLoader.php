<?php

namespace App\Support;

use Illuminate\Translation\FileLoader;

/** Lays lang/free over the normal JSON texts while the reader is on the free side. */
final class FreeTextLoader extends FileLoader
{
    protected function loadJsonPaths($locale)
    {
        $lines = parent::loadJsonPaths($locale);
        $free = lang_path("free/{$locale}.json");

        return FreeMode::on() && $this->files->exists($free)
            ? array_merge($lines, json_decode($this->files->get($free), true, flags: JSON_THROW_ON_ERROR))
            : $lines;
    }
}
