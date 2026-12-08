<?php

namespace Spatie\Activitylog\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Use this trait instead of `LogsActivity` on models that use the
 * `HasTranslations` trait of spatie/laravel-translatable. Translatable
 * attributes are logged with all of their translations, keyed by locale,
 * instead of only the translation for the current application locale.
 */
trait LogsTranslatableActivity
{
    use LogsActivity {
        buildChanges as buildChangesWithAllTranslations;
        resolveAttributeValue as resolveNonTranslatableAttributeValue;
    }

    protected static function resolveAttributeValue(Model $model, string $attribute, LogOptions $options): array
    {
        if (! static::shouldLogTranslations($model, $attribute, $options)) {
            return static::resolveNonTranslatableAttributeValue($model, $attribute, $options);
        }

        return [$attribute => $model->getTranslations($attribute)];
    }

    protected static function shouldLogTranslations(Model $model, string $attribute, LogOptions $options): bool
    {
        if (in_array($attribute, $options->attributeRawValues)) {
            return false;
        }

        if (! method_exists($model, 'isTranslatableAttribute')) {
            return false;
        }

        return $model->isTranslatableAttribute($attribute);
    }

    protected function buildChanges(string $processingEvent): array
    {
        $changes = $this->buildChangesWithAllTranslations($processingEvent);

        if (! $this->activitylogOptions->logOnlyDirtyTranslations) {
            return $changes;
        }

        if (! isset($changes['attributes'], $changes['old'])) {
            return $changes;
        }

        foreach ($changes['attributes'] as $attribute => $translations) {
            if (! static::shouldLogTranslations($this, $attribute, $this->activitylogOptions)) {
                continue;
            }

            $dirty = static::filterDirtyTranslations($translations, $changes['old'][$attribute] ?? []);

            $changes['attributes'][$attribute] = $dirty['attributes'];
            $changes['old'][$attribute] = $dirty['old'];
        }

        return $changes;
    }

    /**
     * A locale that is missing on one side is logged as null on that side.
     *
     * @return array{attributes: array<string, mixed>, old: array<string, mixed>}
     */
    protected static function filterDirtyTranslations(array $translations, array $oldTranslations): array
    {
        $dirty = ['attributes' => [], 'old' => []];

        foreach (array_keys($translations + $oldTranslations) as $locale) {
            $new = $translations[$locale] ?? null;
            $old = $oldTranslations[$locale] ?? null;

            if ($new === $old) {
                continue;
            }

            $dirty['attributes'][$locale] = $new;
            $dirty['old'][$locale] = $old;
        }

        return $dirty;
    }
}
