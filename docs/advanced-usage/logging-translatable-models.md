---
title: Logging translatable models
weight: 2
---

When a model uses the `HasTranslations` trait of [spatie/laravel-translatable](https://spatie.be/docs/laravel-translatable), reading a translatable attribute returns the translation for the current application locale. With the regular `LogsActivity` trait, only that single translation ends up in the activity log, and changes made to another locale are logged as if nothing changed.

Use the `LogsTranslatableActivity` trait instead of `LogsActivity` to log every translation of a translatable attribute.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsTranslatableActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

class NewsItem extends Model
{
    use HasTranslations;
    use LogsTranslatableActivity;

    protected $fillable = ['name', 'status'];

    public array $translatable = ['name'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'status']);
    }
}
```

`LogsTranslatableActivity` includes everything `LogsActivity` does, so there is no need to use both traits. All [log options](/docs/laravel-activitylog/v5/advanced-usage/log-options) keep working the same way.

## Models that also cause activities

`HasActivity` already includes `LogsActivity`, so it cannot be combined with `LogsTranslatableActivity` on the same model. If your translatable model both causes and logs activities, use `HasTranslatableActivity` instead of `HasActivity`. It combines `LogsTranslatableActivity` and `CausesActivity` and provides the same `activities()`, `activitiesAsSubject()` and `activitiesAsCauser()` relationships.

```php
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\HasTranslatableActivity;
use Spatie\Translatable\HasTranslations;

class User extends Model
{
    use HasTranslations;
    use HasTranslatableActivity;

    public array $translatable = ['bio'];
}
```

## What gets logged

Translatable attributes are logged as an array of translations keyed by locale. Attributes that are not translatable are logged exactly like they are with `LogsActivity`.

```php
$newsItem = NewsItem::create([
    'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
    'status' => 'draft',
]);

$newsItem->setTranslation('name', 'nl', 'Nieuwe naam');
$newsItem->save();

$activity = Activity::all()->last();

$activity->attribute_changes;
```

```php
[
    'attributes' => [
        'name' => ['en' => 'English name', 'nl' => 'Nieuwe naam'],
        'status' => 'draft',
    ],
    'old' => [
        'name' => ['en' => 'English name', 'nl' => 'Nederlandse naam'],
        'status' => 'draft',
    ],
]
```

When `logOnlyDirty()` is used, a translatable attribute is logged as soon as the translation for any locale was added, changed or removed. The log then contains the translations for all locales of that attribute, not only the ones that changed.

## Logging only the translations that changed

To log only the locales that actually changed, use `logOnlyDirtyTranslations()` instead of `logOnlyDirty()`. It behaves like `logOnlyDirty()` for all other attributes, so there is no need to call both.

```php
public function getActivitylogOptions(): LogOptions
{
    return LogOptions::defaults()
        ->logOnly(['name', 'status'])
        ->logOnlyDirtyTranslations();
}
```

Updating only the Dutch name of the news item from the example above now logs this:

```php
[
    'attributes' => [
        'name' => ['nl' => 'Nieuwe naam'],
    ],
    'old' => [
        'name' => ['nl' => 'Nederlandse naam'],
    ],
]
```

A translation that was added is logged as `null` in `old`, and a translation that was removed is logged as `null` in `attributes`. The `created` and `deleted` events still log the translations for all locales.

## Logging the raw value

Attributes passed to `useAttributeRawValues()` are logged as they are stored in the database. For a translatable attribute that is the JSON string holding all translations.

```php
public function getActivitylogOptions(): LogOptions
{
    return LogOptions::defaults()
        ->logOnly(['name'])
        ->useAttributeRawValues(['name']);
}
```
