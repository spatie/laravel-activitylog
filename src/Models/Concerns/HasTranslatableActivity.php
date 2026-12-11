<?php

namespace Spatie\Activitylog\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\Models\Activity;

/**
 * Use this trait instead of `HasActivity` on models that use the
 * `HasTranslations` trait of spatie/laravel-translatable.
 */
trait HasTranslatableActivity
{
    use CausesActivity;
    use LogsTranslatableActivity;

    /** @return MorphMany<Activity, $this> */
    public function activities(): MorphMany
    {
        return $this->activitiesAsSubject();
    }
}
