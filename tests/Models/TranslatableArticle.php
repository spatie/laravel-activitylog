<?php

namespace Spatie\Activitylog\Test\Models;

use Spatie\Activitylog\Models\Concerns\LogsTranslatableActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

class TranslatableArticle extends Article
{
    use HasTranslations;
    use LogsTranslatableActivity;

    public array $translatable = ['name', 'text'];

    public static ?LogOptions $logOptions = null;

    public function getActivitylogOptions(): LogOptions
    {
        return static::$logOptions ?? LogOptions::defaults()->logOnly(['name', 'text', 'status']);
    }
}
